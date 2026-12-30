<?php

declare(strict_types=1);

namespace App\Application\Access;

use App\Domain\Access\PasswordPolicy;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use App\Infrastructure\Time\Clock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

/** Crea una cuenta que administra HoldBy, o le pone una contraseña nueva y anula sus enlaces (RF-37). */
final class SetUpHoldByAdmin
{
    public function __construct(private readonly ActivationLinks $links, private readonly Clock $clock) {}

    /**
     * El nombre solo se usa al crear la cuenta. Con $recover, quien lo pide ha confirmado que la cuenta ya
     * existía y quiere cambiarle la contraseña; sin él, solo se crea.
     *
     * @throws EmailJustTaken
     * @throws OrganizationAccount
     * @throws WeakPassword
     */
    public function handle(string $email, string $name, #[SensitiveParameter] string $password, bool $recover): void
    {
        try {
            DB::transaction(function () use ($email, $name, $password, $recover): void {
                $person = Person::query()
                    ->where(fn (Builder $query) => Person::whereEmail($query, $email))
                    // Sin su clave: apuntar a su nombre una anulación la pide (ver «HoldByAdmins»).
                    ->lock('for no key update')
                    ->first();

                if ($person !== null && ! $person->is_holdby_admin) {
                    throw new OrganizationAccount;
                }

                // Apareció mientras se escribían los datos: nadie ha confirmado que quiera cambiarla.
                if ($person !== null && ! $recover) {
                    throw new EmailJustTaken;
                }

                $problem = PasswordPolicy::problem($password, $person->name ?? $name, $person->email ?? $email);

                if ($problem !== null) {
                    throw new WeakPassword($problem);
                }

                $now = $this->clock->now();
                $person ??= new Person(['name' => $name, 'email' => $email, 'is_holdby_admin' => true]);
                $person->fill([
                    // Se calcula aquí: el modelo daría por hecha una contraseña con forma de huella.
                    'password' => Hash::make($password),
                    'activated_at' => $now,
                    'first_activated_at' => $person->first_activated_at ?? $now,
                ])->save();
                // Quien tuviera la cuenta pudo guardarse enlaces que dio: dejan de valer.
                $this->links->revokeGivenBy($person);
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Una cuenta que aún no existe no se puede bloquear: lo impide el índice.
            throw UniqueIndex::broke($exception, 'people_email_unique') ? new EmailJustTaken : $exception;
        }
    }
}
