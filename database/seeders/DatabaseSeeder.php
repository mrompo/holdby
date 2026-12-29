<?php

namespace Database\Seeders;

use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo inventados, para desarrollar. Se pueden cargar varias veces.
 * Nada los carga solos. La contraseña es pública: si se cargan en producción está por decidir (hito 3).
 */
final class DatabaseSeeder extends Seeder
{
    public const string PASSWORD = 'holdby-de-ejemplo';

    private const array PEOPLE = [
        'Organización Norte' => ['Leo' => 'leo@norte.example', 'Vera' => 'vera@norte.example'],
        'Organización Sur' => ['Nico' => 'nico@sur.example'],
    ];

    public function run(): void
    {
        foreach (self::PEOPLE as $organizationName => $people) {
            $organization = Organization::firstOrCreate(['name' => $organizationName]);

            foreach ($people as $name => $email) {
                Person::firstOrCreate(
                    ['email' => $email],
                    ['organization_id' => $organization->id, 'name' => $name, 'password' => self::PASSWORD],
                );
            }
        }
    }
}
