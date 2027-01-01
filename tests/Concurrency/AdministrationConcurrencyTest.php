<?php

// Lo que pasa cuando dos personas administran a la vez, o una lo hace mientras otra activa o recupera su cuenta.

use App\Application\Access\ActivateAccount;
use App\Application\Access\EmailJustTaken;
use App\Application\Access\SetUpHoldByAdmin;
use App\Application\Organizations\AccountAlreadyActivated;
use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\AccountNotDeactivated;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\CorrectFirstAdminEmail;
use App\Application\Organizations\CreateArea;
use App\Application\Organizations\CreateOrganization;
use App\Application\Organizations\CreatePerson;
use App\Application\Organizations\DeactivatePerson;
use App\Application\Organizations\EmailTaken;
use App\Application\Organizations\LastAdministrator;
use App\Application\Organizations\NameTaken;
use App\Application\Organizations\ReactivatePerson;
use App\Application\Organizations\RegenerateAdminLink;
use App\Application\Organizations\RegeneratePersonLink;
use App\Application\Organizations\RenameArea;
use App\Application\Organizations\RenameOrganization;
use App\Application\Organizations\SetAdministrator;
use App\Application\Organizations\SetPersonAreas;
use App\Application\Organizations\UpdatePerson;
use App\Application\Projects\CreateProject;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';
require_once __DIR__.'/../Connections.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
});

afterEach(function () {
    DB::connection('second')->rollBack();
    DB::purge('second');
});

const CHOSEN_PASSWORD = 'otra-contraseña-de-prueba';

/** Una acción de la app, para hacerla cuando toque. */
function doing(string $action, mixed ...$arguments): Closure
{
    return fn () => app($action)->handle(...$arguments);
}

/** Elige contraseña con un enlace. */
function activating(string $link, string $password = CHOSEN_PASSWORD): Closure
{
    return doing(ActivateAccount::class, secretOf($link), $password);
}

/** Recupera desde la consola la cuenta de quien administra HoldBy. */
function recovering(Person $admin): Closure
{
    return doing(SetUpHoldByAdmin::class, $admin->email, $admin->name, CHOSEN_PASSWORD, true);
}

/** @return list<string> Lo apuntado de los enlaces de esa persona, en orden. */
function linkEvents(Person $person): array
{
    return DB::table('link_events')->where('person_id', $person->id)->orderBy('id')->pluck('type')->all();
}

// Nombres y correos repetidos: la que llega después espera a saber si la primera se queda, y lo impide el índice.

test('RF-01: dos áreas con el mismo nombre no se crean tampoco a la vez', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);

    oneAfterTheOther(doing(CreateArea::class, $admin, 'Legal'), doing(CreateArea::class, $boss, 'LEGAL'), NameTaken::class);
    expect(DB::table('areas')->pluck('name')->all())->toBe(['Legal']);
});

test('RF-01: un área no toma el nombre que otra toma a la vez', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    $area = area($organization, 'Compras');

    oneAfterTheOther(doing(CreateArea::class, $admin, 'Legal'), doing(RenameArea::class, $boss, $area->id, 'Compras', 'LEGAL'), NameTaken::class);
    expect($area->fresh()->name)->toBe('Compras');
});

test('RF-01: dos proyectos con el mismo nombre no se crean tampoco a la vez', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    $create = fn (Person $actor, string $name): Closure => doing(CreateProject::class, $actor, $name, $admin->id, null, []);

    oneAfterTheOther($create($admin, 'Tienda web'), $create($boss, 'TIENDA WEB'), NameTaken::class);
    expect(DB::table('projects')->pluck('name')->all())->toBe(['Tienda web']);
});

test('CA-56: un correo solo puede tener una cuenta, aunque dos organizaciones la creen a la vez', function () {
    [[, $admin], [, $boss]] = [orgAdmin(), orgAdmin('Tienda Sur')];

    oneAfterTheOther(
        doing(CreatePerson::class, $admin, 'Iris Ejemplo', 'iris@tienda.example', []),
        doing(CreatePerson::class, $boss, 'Otra Iris', 'IRIS@tienda.example', []),
        EmailTaken::class,
    );
    expect(Person::query()->where('email', 'ilike', 'iris@tienda.example')->pluck('name')->all())->toBe(['Iris Ejemplo']);
});

test('RF-01: un correo no se corrige hacia uno que otra organización usa a la vez', function () {
    [[, $admin], [$other, $boss]] = [orgAdmin(), orgAdmin('Tienda Sur')];
    $person = member($other, ['email' => 'nico@tienda.example'], activated: false);

    oneAfterTheOther(
        doing(CreatePerson::class, $admin, 'Iris Ejemplo', 'iris@tienda.example', []),
        doing(UpdatePerson::class, $boss, $person->id, $person->name, $person->email, $person->name, 'IRIS@tienda.example'),
        EmailTaken::class,
    );
    expect($person->fresh()->email)->toBe('nico@tienda.example');
});

test('RF-36: dos organizaciones no toman a la vez el mismo nombre ni el mismo correo', function (string $action, string $refusal) {
    [$ada, $eva] = [holdByAdmin(), holdByAdmin(['email' => 'eva@holdby.example'])];
    [$organization, $person] = organizationWithAdmin('Tienda Sur');

    oneAfterTheOther(
        doing(CreateOrganization::class, $ada, 'Tienda Norte', 'Iris Ejemplo', 'iris@tienda.example'),
        match ($action) {
            'crear, el nombre' => doing(CreateOrganization::class, $eva, 'TIENDA NORTE', 'Otra Iris', 'otra@tienda.example'),
            'crear, el correo' => doing(CreateOrganization::class, $eva, 'Tienda Este', 'Otra Iris', 'IRIS@tienda.example'),
            'corregir el nombre' => doing(RenameOrganization::class, $eva, $organization->id, 'Tienda Sur', 'TIENDA NORTE'),
            'corregir el correo' => doing(CorrectFirstAdminEmail::class, $eva, $organization->id, $person->id, $person->email, 'IRIS@tienda.example'),
        },
        $refusal,
    );
    expect(DB::table('organizations')->orderBy('id')->pluck('name')->all())->toBe(['Tienda Sur', 'Tienda Norte'])
        ->and($person->fresh()->email)->toBe($person->email);
})->with([
    ['crear, el nombre', NameTaken::class],
    ['crear, el correo', EmailTaken::class],
    ['corregir el nombre', NameTaken::class],
    ['corregir el correo', EmailTaken::class],
]);

test('RF-37: dos ejecuciones a la vez crean una sola cuenta, con la contraseña de la primera', function () {
    $create = fn (string $password): Closure => doing(SetUpHoldByAdmin::class, 'ada@holdby.example', 'Ada Ejemplo', $password, false);

    oneAfterTheOther($create(CHOSEN_PASSWORD), $create('la-de-quien-llega-después'), EmailJustTaken::class);
    expect(Hash::check(CHOSEN_PASSWORD, Person::query()->sole()->password))->toBeTrue();
});

// Dos cambios de lo mismo: la segunda persona espera, y después ve que ha cambiado.

test('RF-01: dos administradores cambian a la vez lo mismo y el segundo no pisa al primero', function (string $what) {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    $person = member($organization, ['email' => 'nico@tienda.example'], activated: false);
    $areas = ['Legal' => area($organization, 'Legal', $person)->id, 'Ventas' => area($organization, 'Ventas')->id, 'Compras' => area($organization, 'Compras')->id];
    $change = fn (Person $actor, string $new): Closure => match ($what) {
        'el nombre de un área' => doing(RenameArea::class, $actor, $areas['Legal'], 'Legal', "Nueva {$new}"),
        'el correo de una persona' => doing(UpdatePerson::class, $actor, $person->id, $person->name, $person->email, $person->name, "{$new}@tienda.example"),
        'las áreas de una persona' => doing(SetPersonAreas::class, $actor, $person->id, [$areas['Legal']], [$areas[$new]]),
    };

    oneDuringTheOther($change($admin, 'Ventas'), $change($boss, 'Compras'), ChangedMeanwhile::class);
    expect([areaNames($person), $person->fresh()->email, linkEvents($person)])->toBe(match ($what) {
        'el nombre de un área' => [['Nueva Ventas'], 'nico@tienda.example', []],
        'el correo de una persona' => [['Legal'], 'Ventas@tienda.example', ['email_corrected', 'given']],
        'las áreas de una persona' => [['Ventas'], 'nico@tienda.example', []],
    });
})->with(['el nombre de un área', 'el correo de una persona', 'las áreas de una persona']);

test('RF-36: quienes administran HoldBy cambian a la vez lo mismo y la segunda no pisa a la primera', function (string $what) {
    [$ada, $eva] = [holdByAdmin(), holdByAdmin(['email' => 'eva@holdby.example'])];
    [$organization, $person] = organizationWithAdmin();
    $change = fn (Person $actor, string $new): Closure => $what === 'el nombre'
        ? doing(RenameOrganization::class, $actor, $organization->id, 'Tienda Norte', $new)
        : doing(CorrectFirstAdminEmail::class, $actor, $organization->id, $person->id, $person->email, $new);

    oneDuringTheOther($change($ada, 'uno@tienda.example'), $change($eva, 'dos@tienda.example'), ChangedMeanwhile::class);
    expect($what === 'el nombre' ? $organization->fresh()->name : $person->fresh()->email)->toBe('uno@tienda.example')
        ->and(linkEvents($person))->toBe($what === 'el nombre' ? [] : ['email_corrected', 'given']);
})->with(['el nombre', 'el correo']);

test('CA-33: dos administradores no se quitan a la vez', function (string $whom, string $refusal) {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    [$first, $second] = $whom === 'el uno al otro' ? [$boss, $admin] : [$admin, $boss];

    oneDuringTheOther(doing(SetAdministrator::class, $admin, $first->id, false), doing(SetAdministrator::class, $boss, $second->id, false), $refusal);
    expect(Person::query()->where('is_organization_admin', true)->pluck('id')->all())->toBe([$second->id]);
})->with([
    ['el uno al otro', AuthorizationException::class],
    ['cada uno a sí mismo', LastAdministrator::class],
]);

test('RF-46: dos administradores vuelven a activar a la vez una cuenta y solo se da un enlace', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    $person = member($organization);
    doing(DeactivatePerson::class, $admin, $person->id)();

    oneDuringTheOther(doing(ReactivatePerson::class, $admin, $person->id), doing(ReactivatePerson::class, $boss, $person->id), AccountNotDeactivated::class);
    expect(linkEvents($person))->toBe(['given'])
        ->and(DB::table('activation_links')->sole()->given_by_id)->toBe($admin->id);
});

// Perder el permiso mientras se guarda: lo que estaba a medias termina antes.

test('RF-38: dejar de administrar espera a lo que se estaba guardando', function (string $action, array $data) {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    $create = doing($action, $boss, ...$data);

    oneDuringTheOther($create, doing(SetAdministrator::class, $admin, $boss->id, false));
    // Los enlaces que dio dejan de valer, también el que estaba dando.
    expect($boss->fresh()->is_organization_admin)->toBeFalse()
        ->and(DB::table('activation_links')->count())->toBe(0)
        ->and($create)->toThrow(AuthorizationException::class);
})->with([
    'crear un área' => [CreateArea::class, ['Legal']],
    'crear una persona' => [CreatePerson::class, ['Iris Ejemplo', 'iris@tienda.example', []]],
]);

test('RF-37: recuperar la cuenta espera a lo que se estaba guardando con ella, y anula el enlace que dio', function (string $action) {
    $ada = holdByAdmin();
    [$organization, $person] = organizationWithAdmin();
    $save = match ($action) {
        'crear una organización' => doing(CreateOrganization::class, $ada, 'Tienda Sur', 'Iris Ejemplo', 'iris@tienda.example'),
        'corregir su nombre' => doing(RenameOrganization::class, $ada, $organization->id, 'Tienda Norte', 'Tienda Sur'),
        'corregir un correo' => doing(CorrectFirstAdminEmail::class, $ada, $organization->id, $person->id, $person->email, 'nueva@tienda.example'),
        'dar un enlace' => doing(RegenerateAdminLink::class, $ada, $organization->id, $person->id),
    };

    oneDuringTheOther($save, recovering($ada));
    expect(Hash::check(CHOSEN_PASSWORD, $ada->fresh()->password))->toBeTrue()
        ->and(DB::table('activation_links')->count())->toBe(0)
        ->and($save)->toThrow(AuthorizationException::class);
})->with(['crear una organización', 'corregir su nombre', 'corregir un correo', 'dar un enlace']);

test('RF-37: lo que se pide mientras se recupera la cuenta espera, y no se aplica', function () {
    $ada = holdByAdmin();
    [$organization, $person] = organizationWithAdmin();

    oneDuringTheOther(recovering($ada), doing(RegenerateAdminLink::class, $ada, $organization->id, $person->id), AuthorizationException::class);
    expect(linkEvents($person))->toBe([]);
});

// Un enlace que se da, se usa o se anula a la vez.

test('RF-04: dos personas regeneran a la vez el mismo enlace y solo vale el último', function (string $who) {
    [$organization, $admin] = orgAdmin();
    [$one, $two] = $who === 'de la organización'
        ? [$admin, member($organization, admin: true)]
        : [holdByAdmin(), holdByAdmin(['email' => 'eva@holdby.example'])];
    $regenerate = fn (Person $actor): Closure => $who === 'de la organización'
        ? doing(RegeneratePersonLink::class, $actor, $admin->id)
        : doing(RegenerateAdminLink::class, $actor, $organization->id, $admin->id);

    $last = oneDuringTheOther($regenerate($one), $regenerate($two));
    expect(DB::table('activation_links')->sole()->token_hash)->toBe(hash('sha256', $last->token))
        ->and(linkEvents($admin))->toBe(['given', 'given']);
})->with(['de la organización', 'de HoldBy']);

test('RF-46: dar un enlace a la vez que se desactiva la cuenta no deja ninguno que valga', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    $person = member($organization);

    oneDuringTheOther(doing(RegeneratePersonLink::class, $admin, $person->id), doing(DeactivatePerson::class, $boss, $person->id));
    expect($person->fresh()->deactivated_at)->not->toBeNull()
        ->and(DB::table('activation_links')->count())->toBe(0)
        ->and(linkEvents($person))->toBe(['given', 'revoked']);
});

test('CA-155: el enlace que da HoldBy a la vez que se deja de administrar no vale', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);

    oneDuringTheOther(doing(RegenerateAdminLink::class, holdByAdmin(), $organization->id, $boss->id), doing(SetAdministrator::class, $admin, $boss->id, false));
    expect(DB::table('activation_links')->count())->toBe(0)
        ->and(linkEvents($boss))->toBe(['given', 'revoked']);
});

test('CA-60: un enlace enviado dos veces a la vez solo sirve una', function () {
    [$organization] = orgAdmin();
    $person = member($organization, activated: false);
    $link = linkFor($person);

    $second = oneDuringTheOther(activating($link), activating($link, 'la-de-quien-llega-después'));
    expect($second)->toBeNull()
        ->and(Hash::check(CHOSEN_PASSWORD, $person->fresh()->password))->toBeTrue()
        ->and(linkEvents($person))->toBe(['given', 'used']);
});

test('RF-01: los datos de una persona no cambian mientras activa su cuenta', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['email' => 'nico@tienda.example'], activated: false);

    oneDuringTheOther(activating(linkFor($person)), doing(UpdatePerson::class, $admin, $person->id, $person->name, $person->email, 'Otro nombre', $person->email));
    expect($person->fresh()->name)->toBe('Otro nombre')
        ->and($person->fresh()->first_activated_at)->not->toBeNull();
});

/** Corrige el correo del primer administrador de una organización, desde HoldBy o desde la propia organización. */
function correctingEmail(string $who, Person $person): Closure
{
    return $who === 'HoldBy'
        ? doing(CorrectFirstAdminEmail::class, holdByAdminOrExisting(), $person->organization_id, $person->id, $person->email, 'nueva@tienda.example')
        : doing(UpdatePerson::class, member(Organization::query()->findOrFail($person->organization_id), admin: true), $person->id, $person->name, $person->email, $person->name, 'nueva@tienda.example');
}

test('RF-04: el enlace que fue al correo equivocado no activa nada si se usa mientras se corrige', function (string $who) {
    [, $person] = organizationWithAdmin();
    $link = linkFor($person);

    expect(oneDuringTheOther(correctingEmail($who, $person), activating($link)))->toBeNull()
        ->and($person->fresh()->first_activated_at)->toBeNull()
        ->and($person->fresh()->email)->toBe('nueva@tienda.example');
})->with(['HoldBy', 'su organización']);

test('CA-161: si la cuenta se activa a la vez, HoldBy ya no corrige su correo', function () {
    [, $person] = organizationWithAdmin();

    oneDuringTheOther(activating(linkFor($person)), correctingEmail('HoldBy', $person), AccountAlreadyActivated::class);
    expect($person->fresh()->email)->toBe($person->email)->and(linkEvents($person))->toBe(['given', 'used']);
});

test('RF-01: si la cuenta se activa a la vez, su organización ya no corrige su correo', function () {
    [, $person] = organizationWithAdmin();

    oneDuringTheOther(activating(linkFor($person)), correctingEmail('su organización', $person), AccountAlreadyActivated::class);
    expect($person->fresh()->email)->toBe($person->email)->and(linkEvents($person))->toBe(['given', 'used']);
});

test('RF-37: un enlace que se usa mientras se recupera la cuenta de quien lo dio no se apunta como anulado', function () {
    $ada = holdByAdmin();
    [, $person] = organizationWithAdmin();

    oneDuringTheOther(activating(linkFor($person, $ada)), recovering($ada));
    expect($person->fresh()->first_activated_at)->not->toBeNull()
        ->and(linkEvents($person))->toBe(['given', 'used']);
});

test('RF-04: lo que se pide mientras se recupera la cuenta con un enlace espera, y no se aplica', function () {
    [, $admin] = orgAdmin();

    oneDuringTheOther(activating(linkFor($admin)), doing(CreatePerson::class, $admin, 'Iris Ejemplo', 'iris@tienda.example', []), AuthorizationException::class);
    expect(Person::query()->where('email', 'iris@tienda.example')->exists())->toBeFalse();
});

test('RF-04: con la sesión anterior tampoco se envía un bloqueo mientras se recupera la cuenta', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $feature = feature(project($admin, $admin, members: [$person]));

    oneDuringTheOther(activating(linkFor($person, $admin)), fn () => blocker($person, $feature), AuthorizationException::class);
    expect(DB::table('blockers')->count())->toBe(0);
});

// Desactivar una cuenta, o dejar de administrar, mientras otra persona hace algo con ella.

test('CA-155: HoldBy no da un enlace a quien deja de administrar a la vez', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);

    oneDuringTheOther(
        doing(SetAdministrator::class, $admin, $boss->id, false),
        doing(RegenerateAdminLink::class, holdByAdmin(), $organization->id, $boss->id),
        AuthorizationException::class,
    );
    expect(linkEvents($boss))->toBe([]);
});

test('RF-46: a quien se desactiva a la vez ya no se le cambia nada', function (string $what) {
    [$organization, $admin] = orgAdmin();
    [$boss, $person, $area] = [member($organization, admin: true), member($organization), area($organization, 'Legal')];
    $change = match ($what) {
        'sus áreas' => doing(SetPersonAreas::class, $boss, $person->id, [], [$area->id]),
        'sus datos' => doing(UpdatePerson::class, $boss, $person->id, $person->name, $person->email, 'Otro nombre', $person->email),
        'administrar' => doing(SetAdministrator::class, $boss, $person->id, true),
        'su enlace' => doing(RegeneratePersonLink::class, $boss, $person->id),
    };

    oneDuringTheOther(doing(DeactivatePerson::class, $admin, $person->id), $change, AccountDeactivated::class);
    $now = $person->fresh();
    expect([$now->name, $now->is_organization_admin, areaNames($now), linkEvents($now)])->toBe([$person->name, false, [], []])
        ->and($now->deactivated_at)->not->toBeNull();
})->with(['sus áreas', 'sus datos', 'administrar', 'su enlace']);

test('RF-46: desactivar una cuenta a la vez que se activa la deja desactivada', function (string $first) {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, activated: false);
    [$activate, $deactivate] = [activating(linkFor($person, $admin)), doing(DeactivatePerson::class, $admin, $person->id)];

    if ($first === 'la activación') {
        oneDuringTheOther($activate, $deactivate);
    } else {
        // Su enlace se anula: ya no activa nada.
        expect(oneDuringTheOther($deactivate, $activate))->toBeNull();
    }

    expect($person->fresh()->deactivated_at)->not->toBeNull()
        ->and($person->fresh()->activated_at)->toBeNull()
        ->and(linkEvents($person))->toBe($first === 'la activación' ? ['given', 'used'] : ['given', 'revoked']);
})->with(['la activación', 'la desactivación']);

test('RF-46: dos administradores que se desactivan a la vez no dejan la organización sin ninguno', function (string $how, string $refusal) {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    [$first, $second, $left] = match ($how) {
        'el uno al otro' => [doing(DeactivatePerson::class, $admin, $boss->id), doing(DeactivatePerson::class, $boss, $admin->id), $admin],
        'cada uno a sí mismo' => [doing(DeactivatePerson::class, $admin, $admin->id), doing(DeactivatePerson::class, $boss, $boss->id), $boss],
        'uno quita y el otro desactiva' => [doing(SetAdministrator::class, $admin, $boss->id, false), doing(DeactivatePerson::class, $boss, $admin->id), $admin],
    };

    oneDuringTheOther($first, $second, $refusal);
    expect(Person::query()->where('is_organization_admin', true)->whereNull('deactivated_at')->pluck('id')->all())->toBe([$left->id]);
})->with([
    ['el uno al otro', AuthorizationException::class],
    ['cada uno a sí mismo', LastAdministrator::class],
    ['uno quita y el otro desactiva', AuthorizationException::class],
]);
