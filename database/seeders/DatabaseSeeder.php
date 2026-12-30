<?php

namespace Database\Seeders;

use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Datos de ejemplo inventados, para desarrollar. Se pueden cargar varias veces.
 * Nada los carga solos. La contraseña es pública, así que solo se cargan en local y en pruebas.
 */
final class DatabaseSeeder extends Seeder
{
    public const string PASSWORD = 'holdby-de-ejemplo';

    /** La primera persona de cada organización la administra. */
    private const array PEOPLE = [
        'Organización Norte' => ['Leo' => 'leo@norte.example', 'Vera' => 'vera@norte.example'],
        'Organización Sur' => ['Nico' => 'nico@sur.example'],
    ];

    /** Las áreas de cada organización y el correo de quién está en ellas. */
    private const array AREAS = [
        'Organización Norte' => ['Diseño' => ['vera@norte.example'], 'Legal' => ['leo@norte.example', 'vera@norte.example']],
        'Organización Sur' => ['Producto' => ['nico@sur.example']],
    ];

    /** Quien administra HoldBy: no pertenece a ninguna organización. */
    private const array HOLDBY_ADMIN = ['Ada' => 'ada@holdby.example'];

    public function run(): void
    {
        // Aquí y no en el comando: «--force» se salta la confirmación de Laravel, pero no esto.
        // Una lista de dónde sí: un entorno mal escrito o sin poner no los admite.
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            throw new RuntimeException('Los datos de ejemplo llevan una contraseña pública y solo se cargan en local y en pruebas. La primera cuenta se crea con «php artisan holdby:admin».');
        }

        $activated = ['password' => self::PASSWORD, 'activated_at' => now(), 'first_activated_at' => now()];

        foreach (self::HOLDBY_ADMIN as $name => $email) {
            $this->personWith($email, ['name' => $name, 'is_holdby_admin' => true, ...$activated]);
        }

        foreach (self::PEOPLE as $organizationName => $people) {
            $organization = $this->organizationOf($people) ?? Organization::firstOrCreate(['name' => $organizationName]);

            foreach ($people as $name => $email) {
                $person = $this->personWith($email, ['organization_id' => $organization->id, 'name' => $name, ...$activated]);

                if ($organization->first_admin_id === null) {
                    $person->update(['is_organization_admin' => true]);
                    $organization->update(['first_admin_id' => $person->id]);
                }
            }

            // De una vez: a medias, la siguiente carga las daría por puestas.
            DB::transaction(fn () => $this->areasOf($organization, self::AREAS[$organizationName]));
        }
    }

    /**
     * Solo en una organización sin ninguna: a las que tenga se les puede haber cambiado el nombre.
     *
     * @param  array<string, list<string>>  $areas
     */
    private function areasOf(Organization $organization, array $areas): void
    {
        if (Area::query()->where('organization_id', $organization->id)->exists()) {
            return;
        }

        foreach ($areas as $name => $emails) {
            $area = Area::query()->create(['organization_id' => $organization->id, 'name' => $name]);
            $people = Person::query()
                ->where('organization_id', $organization->id)
                // Quien está desactivada no está en ninguna.
                ->whereNull('deactivated_at')
                ->whereIn(DB::raw('lower(email)'), $emails)
                ->pluck('id');
            $area->people()->attach($people->all(), ['organization_id' => $organization->id]);
        }
    }

    /**
     * La cuenta con ese correo, escrito como sea, sin cambiarle nada; si no hay, se crea.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function personWith(string $email, array $attributes): Person
    {
        // «firstOrCreate» y no buscar y crear: si otra carga se adelanta, devuelve la suya.
        return Person::query()
            ->where(fn (Builder $query) => Person::whereEmail($query, $email))
            ->firstOrCreate([], ['email' => $email, ...$attributes]);
    }

    /**
     * La organización en la que ya está alguien de la lista: se le puede haber cambiado el nombre.
     *
     * @param  array<string, string>  $people
     */
    private function organizationOf(array $people): ?Organization
    {
        foreach ($people as $email) {
            $id = Person::findByEmail($email)?->organization_id;

            if ($id !== null) {
                return Organization::query()->findOrFail($id);
            }
        }

        return null;
    }
}
