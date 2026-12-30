<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\IssuedLink;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Corrige el nombre de una persona y, mientras nunca haya activado su cuenta, su correo. Con un correo
 * nuevo le da otro enlace: el anterior fue a la dirección equivocada (RF-01).
 */
final class UpdatePerson
{
    public function __construct(private readonly OrganizationAdmins $admins, private readonly ActivationLinks $links) {}

    /**
     * @param  string  $seenName  El nombre y el correo que veía quien los cambia.
     * @return IssuedLink|null El enlace nuevo, si ha cambiado el correo.
     *
     * @throws AccountDeactivated
     * @throws ChangedMeanwhile
     * @throws AccountAlreadyActivated
     * @throws EmailTaken
     */
    public function handle(Person $actor, int $personId, string $seenName, string $seenEmail, string $name, string $email): ?IssuedLink
    {
        try {
            return DB::transaction(function () use ($actor, $personId, $seenName, $seenEmail, $name, $email): ?IssuedLink {
                [$admin, $people] = $this->admins->lock($actor);
                $person = $people->get($personId);

                if ($person->deactivated_at !== null) {
                    throw new AccountDeactivated;
                }

                $current = Person::normalizedEmail($person->email);
                $wanted = Person::normalizedEmail($email);

                if (($person->name !== $seenName && $person->name !== $name)
                    || ($current !== Person::normalizedEmail($seenEmail) && $current !== $wanted)) {
                    throw new ChangedMeanwhile;
                }

                $person->update(['name' => $name]);

                // El mismo, aunque cambien las mayúsculas: no hay nada que corregir ni que apuntar.
                if ($current === $wanted) {
                    return null;
                }

                if ($person->first_activated_at !== null) {
                    throw new AccountAlreadyActivated;
                }

                $person->update(['email' => $email]);
                $this->links->record($person, $admin, LinkEventType::EmailCorrected);

                return $this->links->issue($person, $admin);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'people_email_unique') ? new EmailTaken : $exception;
        }
    }
}
