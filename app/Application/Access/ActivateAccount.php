<?php

declare(strict_types=1);

namespace App\Application\Access;

use App\Domain\Access\LinkEventType;
use App\Domain\Access\PasswordPolicy;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Time\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

/** Usa un enlace: guarda la contraseña elegida y gasta el enlace. */
final class ActivateAccount
{
    public function __construct(private readonly ActivationLinks $links, private readonly Clock $clock) {}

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
            $person = Person::query()->lockForUpdate()->findOrFail($personId);
            $link = $this->links->claim($token);

            if ($link === null) {
                return null;
            }

            $problem = PasswordPolicy::problem($password, $person->name, $person->email);

            if ($problem !== null) {
                throw new WeakPassword($problem);
            }

            $now = $this->clock->now();
            $person->update([
                // Se calcula aquí: el modelo daría por hecha una contraseña con forma de huella.
                'password' => Hash::make($password),
                'activated_at' => $now,
                'first_activated_at' => $person->first_activated_at ?? $now,
            ]);
            $link->delete();
            $this->links->record($person, $person, LinkEventType::Used);

            return $person;
        });
    }
}
