<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\HoldByAdmins;
use App\Infrastructure\Access\IssuedLink;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Corrige el correo del primer administrador mientras no se haya activado, y le da otro enlace.
 * Nadie más podría hacerlo.
 */
final class CorrectFirstAdminEmail
{
    public function __construct(private readonly ActivationLinks $links, private readonly HoldByAdmins $admins) {}

    /**
     * @param  string  $seenEmail  El correo que veía quien lo corrige.
     *
     * @throws ChangedMeanwhile
     * @throws EmailTaken
     * @throws AccountAlreadyActivated
     * @throws SameEmail
     */
    public function handle(Person $actor, int $organizationId, int $personId, string $seenEmail, string $email): IssuedLink
    {
        try {
            return DB::transaction(function () use ($actor, $organizationId, $personId, $seenEmail, $email): IssuedLink {
                $giver = $this->admins->lock($actor);
                $organization = Organization::query()->findOrFail($organizationId);
                // Con la fila bloqueada: quien está activando la cuenta termina antes, o espera.
                $person = Person::query()->where('organization_id', $organizationId)->lockForUpdate()->findOrFail($personId);

                if ($organization->first_admin_id !== $person->id || ! $person->is_organization_admin) {
                    throw new AuthorizationException('Solo puedes corregir el correo del primer administrador.');
                }

                if ($person->first_activated_at !== null) {
                    throw new AccountAlreadyActivated;
                }

                // Con la fila bloqueada: la segunda corrección no pisa la primera ni da otro enlace.
                if (Person::normalizedEmail($person->email) !== Person::normalizedEmail($seenEmail)) {
                    throw new ChangedMeanwhile;
                }

                if (Person::normalizedEmail($person->email) === Person::normalizedEmail($email)) {
                    throw new SameEmail;
                }

                $person->update(['email' => $email]);
                $this->links->record($person, $giver, LinkEventType::EmailCorrected);

                // Al dar el nuevo se borra el anterior, que fue al correo equivocado.
                return $this->links->issue($person, $giver);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'people_email_unique') ? new EmailTaken : $exception;
        }
    }
}
