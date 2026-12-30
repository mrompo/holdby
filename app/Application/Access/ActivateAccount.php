<?php

declare(strict_types=1);

namespace App\Application\Access;

use App\Domain\Access\LinkEventType;
use App\Domain\Access\PasswordPolicy;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\OrganizationPeople;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Time\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

/**
 * Usa un enlace: guarda la contraseña elegida y gasta el enlace. Si con él se recupera una cuenta que ya
 * se había activado, anula además los enlaces sin usar que dio: quien la tuviera pudo guardárselos (RF-04).
 */
final class ActivateAccount
{
    public function __construct(
        private readonly ActivationLinks $links,
        private readonly OrganizationPeople $people,
        private readonly Clock $clock,
    ) {}

    /**
     * La persona activada, o nada si el enlace ya no vale.
     *
     * @throws WeakPassword si la contraseña no cumple la regla; el enlace sigue valiendo
     */
    public function handle(#[SensitiveParameter] string $token, #[SensitiveParameter] string $password): ?Person
    {
        return DB::transaction(function () use ($token, $password): ?Person {
            $personId = $this->links->valid($token)?->person_id;

            if ($personId === null) {
                return null;
            }

            // Primero la persona y después su enlace, como al regenerarlo: si no, se esperarían las dos.
            // Al recuperarla se tocan además los enlaces de otras personas: se bloquea la organización
            // entera, en el mismo orden que al administrarla.
            $seen = Person::query()->findOrFail($personId);
            $person = $seen->first_activated_at !== null && $seen->organization_id !== null
                ? $this->people->lock($seen->organization_id)->get($personId)
                : Person::query()->lockForUpdate()->findOrFail($personId);
            $link = $this->links->claim($token);

            if ($link === null) {
                return null;
            }

            $problem = PasswordPolicy::problem($password, $person->name, $person->email);

            if ($problem !== null) {
                throw new WeakPassword($problem);
            }

            $recovery = $person->first_activated_at !== null;
            $now = $this->clock->now();
            $person->update([
                // Se calcula aquí: el modelo daría por hecha una contraseña con forma de huella.
                'password' => Hash::make($password),
                'activated_at' => $now,
                'first_activated_at' => $person->first_activated_at ?? $now,
            ]);
            $link->delete();
            $this->links->record($person, $person, LinkEventType::Used);

            // El que se ha usado ya no está. Si no se puede apuntar, tampoco cambia la contraseña.
            if ($recovery) {
                $this->links->revokeGivenBy($person);
            }

            return $person;
        });
    }
}
