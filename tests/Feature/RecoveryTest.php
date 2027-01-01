<?php

use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\ActivationLink;
use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Person;

require_once __DIR__.'/../SignsIn.php';

const RECOVERED = ['password' => 'una frase recuperada', 'password_confirmation' => 'una frase recuperada'];

/** Un administrador con la cuenta activada, los enlaces que ha dado a dos personas y uno de otra cuenta. */
function adminWithGivenLinks(): array
{
    [$organization, $admin] = orgAdmin();
    $newcomer = member($organization, ['name' => 'Nico Nuevo'], activated: false);
    $active = member($organization, ['name' => 'Leo Activo']);
    $untouched = member($organization, ['name' => 'Vera Ajena'], activated: false);

    return [
        'organization' => $organization,
        'admin' => $admin,
        'given' => [$newcomer, $active],
        'links' => [linkFor($newcomer, $admin), linkFor($active, $admin)],
        'untouched' => $untouched,
        'other' => linkFor($untouched),
        'recovery' => linkFor($admin),
    ];
}

test('RF-04: al recuperar la cuenta con un enlace se anulan los que dio', function () {
    $case = adminWithGivenLinks();
    $passwords = array_map(fn (Person $person) => $person->fresh()->password, $case['given']);

    choosePassword($this, $case['recovery'], RECOVERED)->assertRedirect('/proyectos');

    $this->assertAuthenticatedAs($case['admin']->fresh());
    auth()->logout();
    foreach ($case['links'] as $link) {
        openLink($this, $link)->assertNotFound();
        choosePassword($this, $link, RECOVERED)->assertNotFound();
    }
    openLink($this, $case['other'])->assertOk();
    expect(array_map(fn (Person $person) => $person->fresh()->password, $case['given']))->toBe($passwords);
});

// El que está usando se gasta como siempre, también si se lo dio a sí misma.
test('RF-04: al recuperar la cuenta con un enlace propio, ese se gasta y no se apunta como anulado', function () {
    [, $admin] = orgAdmin();
    $link = linkFor($admin, $admin);

    choosePassword($this, $link, RECOVERED)->assertRedirect('/proyectos');

    expect(ActivationLink::query()->count())->toBe(0)
        ->and(LinkEvent::query()->where('type', LinkEventType::Revoked)->count())->toBe(0);
});

test('RF-04: la primera activación no anula ningún enlace', function () {
    [$organization, $admin] = organizationWithAdmin();
    $person = member($organization, activated: false);
    $kept = linkFor($person, $admin);

    choosePassword($this, linkFor($admin), RECOVERED)->assertRedirect('/proyectos');

    auth()->logout();
    openLink($this, $kept)->assertOk();
    expect(LinkEvent::query()->where('type', LinkEventType::Revoked)->count())->toBe(0);
});

test('RF-04: cada enlace anulado al recuperar la cuenta con un enlace queda apuntado', function () {
    $this->freezeSecond();
    $case = adminWithGivenLinks();

    choosePassword($this, $case['recovery'], RECOVERED);

    $events = LinkEvent::query()->where('type', LinkEventType::Revoked)->orderBy('person_id')->get();
    expect($events->map(fn (LinkEvent $event) => [$event->organization_id, $event->person_id, $event->actor_id])->all())->toBe(
        array_map(fn (Person $person) => [$case['organization']->id, $person->id, $case['admin']->id], $case['given']),
    )->and($events->every(fn (LinkEvent $event) => $event->occurred_at->equalTo(now())))->toBeTrue();
});

test('RF-04: si la anulación no se puede apuntar, la cuenta no se recupera', function () {
    $case = adminWithGivenLinks();
    $before = everythingAdministered();
    LinkEvent::creating(function (LinkEvent $event): void {
        if ($event->type === LinkEventType::Revoked) {
            throw new RuntimeException('Falla al apuntar la anulación.');
        }
    });

    choosePassword($this, $case['recovery'], RECOVERED)->assertServerError();

    expect(everythingAdministered())->toBe($before);
    $this->assertGuest();
    openLink($this, $case['recovery'])->assertOk();
    openLink($this, $case['links'][0])->assertOk();
});

test('RF-04: lo que se pide mientras se recupera la cuenta con un enlace no se aplica', function () {
    [$organization, $admin] = orgAdmin(admin: ['email' => 'leo@norte.example']);
    $person = member($organization, activated: false);
    $recovery = linkFor($admin);
    // La petición en vuelo lleva la cuenta como se autenticó, antes de recuperarla.
    $inFlight = $admin->fresh();
    choosePassword($this, $recovery, RECOVERED)->assertRedirect('/proyectos');
    auth()->logout();
    $before = everythingAdministered();

    asPerson($this, $inFlight)->post("/personas/{$person->id}/enlace")->assertForbidden();
    $this->post('/areas', ['name' => 'Diseño'])->assertForbidden();

    expect(everythingAdministered())->toBe($before);
});

// El mismo orden que las acciones de administración, o las dos se quedarían esperándose.
test('RF-04: al recuperar la cuenta se bloquean la organización, sus personas y el enlace, en ese orden', function () {
    $case = adminWithGivenLinks();
    $locked = lockedRows();

    choosePassword($this, $case['recovery'], RECOVERED)->assertRedirect('/proyectos');

    $rows = array_slice($locked->getArrayCopy(), 0, 3);
    expect(array_column($rows, 0))->toBe(['organizations', 'people', 'activation_links'])
        ->and($rows[0][1])->toBe([$case['organization']->id])
        ->and($rows[1][1])->toBe([$case['organization']->id]);
});

test('RF-04: tras recuperar la cuenta se ve a quién hay que dar un enlace nuevo', function () {
    $case = adminWithGivenLinks();
    [$newcomer, $active] = $case['given'];
    choosePassword($this, $case['recovery'], RECOVERED);
    $rows = function (): array {
        $page = $this->get('/personas')->assertOk()->getContent();
        preg_match_all('#<li[^>]*data-person="(\d+)".*?</li>#s', $page, $found);

        return array_combine(array_map(intval(...), $found[1]), $found[0]);
    };

    $before = $rows();
    expect($before[$newcomer->id])->toContain('Enlace anulado')
        ->and($before[$active->id])->toContain('Enlace anulado')
        ->and($before[$case['untouched']->id])->not->toContain('Enlace anulado');

    $this->post("/personas/{$active->id}/enlace")->assertOk();

    expect($rows()[$active->id])->not->toContain('Enlace anulado');
});
