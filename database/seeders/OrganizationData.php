<?php

namespace Database\Seeders;

use App\Domain\Projects\Team;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use JsonException;
use RuntimeException;

/**
 * Lee un archivo de organizaciones, el de los ejemplos o el privado, y lo comprueba entero antes de que
 * se escriba nada. Los correos salen en minúsculas, que es como se comparan.
 *
 * @phpstan-type Data array{
 *     name: string,
 *     people: list<array{name: string, email: string, admin: bool}>,
 *     areas: list<array{name: string, people: list<string>}>,
 *     projects: list<array{name: string, leader: string, deputy: string|null, members: list<string>}>
 * }
 */
final class OrganizationData
{
    /** Sin saltos de línea ni otros caracteres de control, como en los formularios. */
    private const string PRINTABLE = 'regex:/\A[^\p{Cc}]+\z/u';

    private const string OBJECT = '«:attribute» tiene que ser un objeto con solo: ';

    private const array MESSAGES = [
        'required' => 'Falta «:attribute».',
        'present' => 'Falta «:attribute».',
        'string' => '«:attribute» tiene que ser un texto.',
        'boolean' => '«:attribute» tiene que ser true o false.',
        'list' => '«:attribute» tiene que ser una lista.',
        'organizations.*.array' => self::OBJECT.'name, people, areas, projects.',
        'organizations.*.people.*.array' => self::OBJECT.'name, email, admin.',
        'organizations.*.areas.*.array' => self::OBJECT.'name, people.',
        'organizations.*.projects.*.array' => self::OBJECT.'name, leader, deputy, members.',
        'min' => '«:attribute» no puede estar vacía.',
        'organizations.*.projects.*.members.max' => '«:attribute» tiene más de :max personas.',
        'max' => '«:attribute» pasa de :max caracteres.',
        'email' => '«:attribute» no es un correo.',
        'regex' => '«:attribute» no puede llevar saltos de línea ni otros caracteres de control.',
    ];

    /**
     * @return list<Data>
     *
     * @throws RuntimeException si no se puede leer o algo está mal, con lo que falla
     */
    public static function fromFile(string $path): array
    {
        $fail = fn (string $reason): RuntimeException => new RuntimeException("El archivo de datos «{$path}» no sirve. {$reason}");

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("No se puede leer el archivo de datos «{$path}».");
        }

        try {
            $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw $fail("Lo que contiene no es JSON válido: {$exception->getMessage()}.");
        }

        if (! is_array($data)) {
            throw $fail('Su contenido tiene que ser un objeto.');
        }

        if (array_diff(array_keys($data), ['organizations']) !== []) {
            throw $fail('Arriba del todo solo puede ir «organizations».');
        }

        // Aparte: Laravel no mira las demás reglas de un texto vacío, y donde va una lista pasaría.
        foreach (Arr::dot($data) as $key => $value) {
            if (is_string($value) && trim($value) === '') {
                throw $fail("«{$key}» está vacío.");
            }
        }

        $validator = Validator::make($data, self::rules(), self::MESSAGES);

        if ($validator->fails()) {
            throw $fail($validator->errors()->first());
        }

        $organizations = array_map(self::normalized(...), $data['organizations']);
        $reason = self::inconsistency($organizations);

        if ($reason !== null) {
            throw $fail($reason);
        }

        return $organizations;
    }

    /** @return array<string, list<string>> */
    private static function rules(): array
    {
        $name = fn (int $max): array => ['bail', 'required', 'string', "max:{$max}", self::PRINTABLE];
        $email = ['bail', 'required', 'string', 'max:254', 'email'];

        return [
            'organizations' => ['bail', 'required', 'list', 'min:1'],
            'organizations.*' => ['array:name,people,areas,projects'],
            'organizations.*.name' => $name(100),
            'organizations.*.people' => ['bail', 'required', 'list', 'min:1'],
            'organizations.*.people.*' => ['array:name,email,admin'],
            'organizations.*.people.*.name' => $name(100),
            'organizations.*.people.*.email' => $email,
            'organizations.*.people.*.admin' => ['boolean'],
            'organizations.*.areas' => ['list'],
            'organizations.*.areas.*' => ['array:name,people'],
            'organizations.*.areas.*.name' => $name(100),
            'organizations.*.areas.*.people' => ['present', 'list'],
            'organizations.*.areas.*.people.*' => $email,
            'organizations.*.projects' => ['list'],
            'organizations.*.projects.*' => ['array:name,leader,deputy,members'],
            'organizations.*.projects.*.name' => $name(Project::NAME_MAX_LENGTH),
            'organizations.*.projects.*.leader' => $email,
            'organizations.*.projects.*.deputy' => ['bail', 'nullable', 'string', 'max:254', 'email'],
            'organizations.*.projects.*.members' => ['bail', 'list', 'max:'.Team::MAX_MEMBERS],
            'organizations.*.projects.*.members.*' => $email,
        ];
    }

    /**
     * @param  array<string, mixed>  $organization  Ya validada.
     * @return Data
     */
    private static function normalized(array $organization): array
    {
        $email = Person::normalizedEmail(...);
        $emails = fn (array $list): array => array_map($email, $list);

        // Sin espacios alrededor, como los deja un formulario: con ellos parecería otro nombre.
        return [
            'name' => trim($organization['name']),
            'people' => array_map(fn (array $person): array => [
                'name' => trim($person['name']),
                'email' => $email($person['email']),
                'admin' => (bool) ($person['admin'] ?? false),
            ], $organization['people']),
            'areas' => array_map(fn (array $area): array => [
                'name' => trim($area['name']),
                'people' => $emails($area['people']),
            ], $organization['areas'] ?? []),
            'projects' => array_map(fn (array $project): array => [
                'name' => trim($project['name']),
                'leader' => $email($project['leader']),
                'deputy' => isset($project['deputy']) ? $email($project['deputy']) : null,
                'members' => $emails($project['members'] ?? []),
            ], $organization['projects'] ?? []),
        ];
    }

    /**
     * Lo que no se ve mirando cada dato por separado.
     *
     * @param  list<Data>  $organizations
     */
    private static function inconsistency(array $organizations): ?string
    {
        $repeated = self::repeated(array_column(array_merge(...array_column($organizations, 'people')), 'email'));

        if ($repeated !== null) {
            return "El correo «{$repeated}» está repetido.";
        }

        foreach ($organizations as $i => $organization) {
            $emails = array_column($organization['people'], 'email');

            if (! in_array(true, array_column($organization['people'], 'admin'), true)) {
                return "«organizations.{$i}» no tiene a nadie que la administre: falta \"admin\": true en alguna persona.";
            }

            $repeated = self::repeated(array_column($organization['areas'], 'name'));

            if ($repeated !== null) {
                return "El área «{$repeated}» está repetida.";
            }

            $repeated = self::repeated(array_column($organization['projects'], 'name'));

            if ($repeated !== null) {
                return "El proyecto «{$repeated}» está repetido.";
            }

            foreach ($organization['areas'] as $j => $area) {
                foreach (array_diff($area['people'], $emails) as $unknown) {
                    return "«{$unknown}», en «organizations.{$i}.areas.{$j}», no está en las personas de su organización.";
                }
            }

            foreach ($organization['projects'] as $j => $project) {
                $team = array_values(array_filter([$project['leader'], $project['deputy'], ...$project['members']]));

                foreach (array_diff($team, $emails) as $unknown) {
                    return "«{$unknown}», en «organizations.{$i}.projects.{$j}», no está en las personas de su organización.";
                }

                $repeated = self::repeated($team);

                if ($repeated !== null) {
                    return "«{$repeated}» tiene dos roles en «organizations.{$i}.projects.{$j}».";
                }
            }
        }

        return null;
    }

    /**
     * El primero que sale dos veces, sin mirar mayúsculas, como lo comparan los índices.
     *
     * @param  list<string>  $values
     */
    private static function repeated(array $values): ?string
    {
        $seen = [];

        foreach ($values as $value) {
            $key = mb_strtolower($value);

            if (isset($seen[$key])) {
                return $value;
            }

            $seen[$key] = true;
        }

        return null;
    }
}
