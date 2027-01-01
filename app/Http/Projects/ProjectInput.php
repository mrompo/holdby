<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Domain\Projects\RepeatedPerson;
use App\Domain\Projects\Team;
use App\Domain\Projects\TooManyMembers;
use App\Http\Organizations\OrganizationInput;
use App\Infrastructure\Projects\Project;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Lo que llega de los formularios de un proyecto: el de crear y el de cambiar. */
final class ProjectInput
{
    /** Los errores de los dos formularios. Cada uno está en su página, así que no se mezclan. */
    public const string BAG = 'project';

    /** Sitio de sobra para los campos que no son miembros. */
    private const int OTHER_INPUTS = 20;

    private const string LEADER = 'Elige quién lo lidera: un proyecto no puede quedarse sin nadie al frente.';

    /** Lo escrito y elegido, con todos los errores de una vez. */
    public static function read(Request $request, string $back): ProjectForm
    {
        self::rejectTooManyMembers($request, $back);

        $id = fn (string $message) => function (string $attribute, mixed $value, callable $fail) use ($message): void {
            if (OrganizationInput::id($value) === null) {
                $fail($message);
            }
        };

        try {
            $data = Validator::make($request->only(['name', 'leader', 'deputy', 'members']), [
                'name' => ['bail', 'required', 'string', 'max:'.Project::NAME_MAX_LENGTH, OrganizationInput::PRINTABLE],
                'leader' => ['bail', 'required', $id(self::LEADER)],
                'deputy' => ['nullable', $id('No se ha entendido quién lo suple. Vuelve a elegirlo.')],
                'members' => [function (string $attribute, mixed $value, callable $fail): void {
                    if (OrganizationInput::ids($value) === null) {
                        $fail('No se ha entendido quiénes son los miembros. Vuelve a marcarlos.');
                    }
                }],
            ], [
                'name.required' => 'Escribe el nombre del proyecto.',
                'name.string' => 'Escribe el nombre del proyecto.',
                'name.max' => 'Es demasiado largo: '.Project::NAME_MAX_LENGTH.' caracteres como máximo.',
                'name.regex' => OrganizationInput::UNUSABLE,
                'leader.required' => self::LEADER,
            ])->validate();
        } catch (ValidationException $exception) {
            throw $exception->errorBag(self::BAG)->redirectTo($back);
        }

        /** @var array{name: string} $data */
        return new ProjectForm(
            $data['name'],
            OrganizationInput::id($request->input('leader')),
            OrganizationInput::id($request->input('deputy')),
            OrganizationInput::ids($request->input('members')) ?? [],
        );
    }

    /**
     * PHP descarta sin avisar los campos que pasan de «max_input_vars», y guardar una lista de miembros
     * recortada quitaría a quien falta. El tope de un equipo deja sitio para los demás campos; si el servidor
     * admitiera menos, manda lo que admite. Es el mismo al crear y al cambiar. Vuelve sin lo enviado, que puede estar ya recortado.
     */
    private static function rejectTooManyMembers(Request $request, string $back): void
    {
        $id = OrganizationInput::id(...);
        $members = $request->input('members');
        // Como quedaría el equipo: quien deja de liderar o de suplir pasa a ser miembro.
        $people = [
            ...(is_array($members) ? array_map($id, array_values($members)) : []),
            $id($request->input('current_leader')),
            $id($request->input('current_deputy')),
        ];
        $count = count(array_diff(array_unique($people), [null, $id($request->input('leader')), $id($request->input('deputy'))]));
        $max = min(Team::MAX_MEMBERS, (int) ini_get('max_input_vars') - self::OTHER_INPUTS);

        if ($count > $max) {
            throw new HttpResponseException(redirect($back)->withErrors(
                ['members' => "Son demasiados miembros: caben {$max} como máximo. No se ha guardado nada."], self::BAG,
            ));
        }
    }

    /**
     * Los miembros que se veían, en un solo campo y separados por comas: uno por cada uno, además de su
     * casilla, llenaría el formulario con la mitad de personas.
     *
     * @return list<int>|null
     */
    private static function seenMembers(mixed $value): ?array
    {
        return match (true) {
            $value === null => [],
            is_string($value) => OrganizationInput::ids(explode(',', $value)),
            default => null,
        };
    }

    /** El equipo que se veía al abrir el formulario, para no pisar un cambio de otra persona. */
    public static function seenTeam(Request $request, string $back): Team
    {
        $leader = OrganizationInput::id($request->input('current_leader'));
        $deputy = $request->input('current_deputy');
        $deputyId = OrganizationInput::id($deputy);
        $members = self::seenMembers($request->input('current_members'));

        try {
            if ($leader !== null && $members !== null && ($deputy === null || $deputyId !== null)) {
                return new Team($leader, $deputyId, $members);
            }
        } catch (RepeatedPerson|TooManyMembers) {
            // Solo a mano puede llegar un equipo imposible.
        }

        throw OrganizationInput::reject(self::BAG, 'name', 'No se ha podido comprobar qué había antes. Vuelve a abrir el proyecto.', $back);
    }

    /**
     * Lo que se había escrito, si se acaba de rechazar. Lo que no se entiende sale vacío.
     *
     * @param  string  $prefix  «current_» para lo que se veía al abrirlo.
     */
    public static function old(Request $request, string $prefix = ''): ?ProjectForm
    {
        if (session()->missing('errors') || session()->get('errors')->getBag(self::BAG)->isEmpty() || $request->old() === []) {
            return null;
        }

        $name = $request->old("{$prefix}name");

        return new ProjectForm(
            is_string($name) ? $name : '',
            OrganizationInput::id($request->old("{$prefix}leader")),
            OrganizationInput::id($request->old("{$prefix}deputy")),
            ($prefix === '' ? OrganizationInput::ids($request->old('members')) : self::seenMembers($request->old("{$prefix}members"))) ?? [],
        );
    }
}
