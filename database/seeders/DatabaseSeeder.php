<?php

namespace Database\Seeders;

use App\Application\Projects\CreateProject;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Datos para desarrollar: los de ejemplo, inventados, y los del archivo privado, si se indica uno. Se
 * pueden cargar varias veces. Nada los carga solos. La contraseña es pública, así que solo se cargan en
 * local y en pruebas.
 *
 * @phpstan-import-type Data from OrganizationData
 */
final class DatabaseSeeder extends Seeder
{
    public const string PASSWORD = 'holdby-de-ejemplo';

    /** Quien administra HoldBy: no pertenece a ninguna organización. */
    private const array HOLDBY_ADMIN = ['Ada' => 'ada@holdby.example'];

    public function run(CreateProject $createProject): void
    {
        // Aquí y no en el comando: «--force» se salta la confirmación de Laravel, pero no esto.
        // Una lista de dónde sí: un entorno mal escrito o sin poner no los admite.
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            throw new RuntimeException('Los datos de ejemplo llevan una contraseña pública y solo se cargan en local y en pruebas. La primera cuenta se crea con «php artisan holdby:admin».');
        }

        // Los dos se leen y se comprueban antes de escribir nada.
        $organizations = OrganizationData::fromFile(__DIR__.'/data/example.json');
        $private = config('holdby.private_data_file');

        if (filled($private)) {
            $organizations = [...$organizations, ...OrganizationData::fromFile((string) $private)];
        }

        // Todo o nada: a medias, la siguiente carga daría por puesto lo que falta.
        DB::transaction(function () use ($organizations, $createProject): void {
            foreach (self::HOLDBY_ADMIN as $name => $email) {
                $this->personWith($email, ['name' => $name, 'is_holdby_admin' => true, ...$this->activated()]);
            }

            $taken = [];

            foreach ($organizations as $data) {
                $organization = $this->peopleOf($data, $taken);
                $taken[] = $organization->id;
                $this->areasOf($organization, $data);
                $this->projectsOf($organization, $data, $createProject);
            }
        });
    }

    /**
     * La organización, con las personas que le falten.
     *
     * @param  Data  $data
     * @param  list<int>  $taken  Las organizaciones que ya son de otra del archivo.
     */
    private function peopleOf(array $data, array $taken): Organization
    {
        // Por el correo, que aguanta un cambio de nombre; si no, por el nombre, como lo compara su índice.
        $organization = $this->organizationOf(array_column($data['people'], 'email'), $taken)
            ?? Organization::query()->whereRaw('lower(name) = lower(?)', [$data['name']])->firstOrCreate([], ['name' => $data['name']]);

        // El archivo privado no puede añadir gente a una de los ejemplos con solo llamarse igual.
        if (in_array($organization->id, $taken, true)) {
            throw new RuntimeException("La organización «{$data['name']}» está repetida.");
        }

        foreach ($data['people'] as $person) {
            $account = $this->personWith($person['email'], [
                'organization_id' => $organization->id,
                'name' => $person['name'],
                'is_organization_admin' => $person['admin'],
                ...$this->activated(),
            ]);

            if ($account->organization_id !== $organization->id) {
                throw new RuntimeException("«{$person['email']}» ya es de otra organización o administra HoldBy.");
            }

            if ($person['admin'] && $organization->first_admin_id === null) {
                $account->update(['is_organization_admin' => true]);
                $organization->update(['first_admin_id' => $account->id]);
            }
        }

        return $organization;
    }

    /**
     * Solo en una organización sin ninguna: a las que tenga se les puede haber cambiado el nombre.
     *
     * @param  Data  $data
     */
    private function areasOf(Organization $organization, array $data): void
    {
        if (Area::query()->where('organization_id', $organization->id)->exists()) {
            return;
        }

        foreach ($data['areas'] as ['name' => $name, 'people' => $emails]) {
            $area = Area::query()->create(['organization_id' => $organization->id, 'name' => $name]);
            $people = $this->activeAccounts($organization, $emails);
            $area->people()->attach(array_values($people), ['organization_id' => $organization->id]);
        }
    }

    /**
     * Como las áreas, solo en una organización sin ninguno. Los crea el mismo caso de uso que la app.
     *
     * @param  Data  $data
     */
    private function projectsOf(Organization $organization, array $data, CreateProject $createProject): void
    {
        if ($data['projects'] === [] || Project::query()->where('organization_id', $organization->id)->exists()) {
            return;
        }

        $admin = Person::query()
            ->where('organization_id', $organization->id)
            ->where('is_organization_admin', true)
            ->whereNull('deactivated_at')
            ->orderBy('id')
            ->first() ?? throw new RuntimeException("Nadie puede crear los proyectos de «{$organization->name}»: no tiene quien la administre.");

        foreach ($data['projects'] as $project) {
            $ids = $this->activeAccounts($organization, array_values(array_filter([$project['leader'], $project['deputy'], ...$project['members']])));

            if (! isset($ids[$project['leader']])) {
                throw new RuntimeException("«{$project['leader']}», con la cuenta desactivada, no puede liderar «{$project['name']}».");
            }

            $createProject->handle(
                $admin,
                $project['name'],
                $ids[$project['leader']],
                $ids[$project['deputy']] ?? null,
                array_values(array_intersect_key($ids, array_flip($project['members']))),
            );
        }
    }

    /**
     * Quien está desactivada no está en ningún área ni en ningún proyecto.
     *
     * @param  list<string>  $emails
     * @return array<string, int> Por correo en minúsculas, el identificador.
     */
    private function activeAccounts(Organization $organization, array $emails): array
    {
        /** @var array<string, int> */
        return Person::query()
            ->where('organization_id', $organization->id)
            ->whereNull('deactivated_at')
            ->whereIn(DB::raw('lower(email)'), $emails)
            ->pluck('id', DB::raw('lower(email) as address'))
            ->all();
    }

    /** @return array<string, mixed> */
    private function activated(): array
    {
        return ['password' => self::PASSWORD, 'activated_at' => now(), 'first_activated_at' => now()];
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
     * @param  list<string>  $emails
     * @param  list<int>  $taken
     */
    private function organizationOf(array $emails, array $taken): ?Organization
    {
        foreach ($emails as $email) {
            $id = Person::findByEmail($email)?->organization_id;

            if ($id !== null && ! in_array($id, $taken, true)) {
                return Organization::query()->findOrFail($id);
            }
        }

        return null;
    }
}
