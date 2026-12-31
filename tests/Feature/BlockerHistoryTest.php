<?php

// El historial de los bloqueos y lo que la base de datos no deja guardar (RF-18, RNF-02).

use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Blockers\NewBlocker;
use App\Domain\Features\FeatureDetails;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerEvent;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    $this->ana = member($this->organization, ['name' => 'Ana']);
    $this->project = project($this->admin, $this->ana);
    $this->feature = feature($this->project);
});

/** Lo que falla dentro de su propio punto de guardado, para que la prueba pueda seguir. */
function rejected(Closure $write, string $reason): void
{
    expect(fn () => DB::transaction($write))->toThrow(QueryException::class, $reason);
}

test('CA-24: cada cambio deja un evento', function () {
    $blocker = blocker($this->ana, $this->feature);

    $event = BlockerEvent::query()->sole();
    expect([$event->blocker_id, $event->organization_id, $event->actor_id, $event->action])
        ->toBe([$blocker->id, $this->organization->id, $this->ana->id, BlockerAction::Create])
        ->and($event->occurred_at->equalTo('2026-12-31 10:00:00 UTC'))->toBeTrue();
    // La hora, la de España.
    $this->actingAs($this->ana)->get("/bloqueos/{$blocker->id}")
        ->assertSeeInOrder(['Historial', 'Ana lo creó y quedó por aprobar', '31 de diciembre de 2026', '11:00']);

    // Y al corregirlo, otro. El primero sigue igual.
    correct($this->ana, $blocker, ['decision' => 'Otra']);
    expect(BlockerEvent::query()->orderBy('id')->get()->map(fn (BlockerEvent $event): array => [$event->actor_id, $event->action])->all())
        ->toBe([[$this->ana->id, BlockerAction::Create], [$this->ana->id, BlockerAction::Correct]]);
});

test('CA-24: cada bloqueo enseña solo su historial', function () {
    $leo = member($this->organization, ['name' => 'Leo']);
    $project = project($this->admin, $this->ana, $leo, name: 'Web');
    $first = blocker($this->ana, feature($project));
    blocker($leo, feature($project, 'Avisos'));

    $this->actingAs($this->ana)->get("/bloqueos/{$first->id}")->assertSee('Ana lo creó')->assertDontSee('Leo lo creó');
});

test('CA-24: si el evento no se puede guardar, el bloqueo tampoco', function () {
    $before = everythingBlocked();
    BlockerEvent::creating(fn () => throw new RuntimeException('No se ha podido guardar'));

    try {
        expect(fn () => blocker($this->ana, $this->feature))->toThrow(RuntimeException::class, 'No se ha podido guardar')
            ->and(everythingBlocked())->toEqual($before);
    } finally {
        BlockerEvent::flushEventListeners();
    }
});

test('RF-18: el historial solo lo ve el equipo del proyecto', function () {
    $blocker = blocker($this->ana, $this->feature);
    [, $foreign] = orgAdmin('Tienda Sur');
    $this->actingAs($foreign);
    $missing = $this->get('/bloqueos/999999999999999999')->assertNotFound();

    asPerson($this, member($this->organization))->get("/bloqueos/{$blocker->id}")->assertForbidden()->assertDontSee('Ana')->assertDontSee('La pantalla de pago');
    $page = asPerson($this, $foreign)->get("/bloqueos/{$blocker->id}")->assertNotFound()->assertDontSee('Ana')->assertDontSee('La pantalla de pago');
    expect($page->getContent())->toBe($missing->getContent());
});

test('RF-18: el historial no se cambia ni se borra', function (Closure $change) {
    blocker($this->ana, $this->feature);
    $before = everythingBlocked();

    rejected($change, 'solo crece');
    expect(everythingBlocked())->toEqual($before);
})->with([
    'cambiarlo desde la app' => fn () => BlockerEvent::query()->sole()->update(['occurred_at' => now()->subYear()]),
    'borrarlo desde la app' => fn () => BlockerEvent::query()->sole()->delete(),
    'cambiarlo en la base de datos' => fn () => DB::statement('UPDATE blocker_events SET actor_id = actor_id'),
    'borrarlo en la base de datos' => fn () => DB::statement('DELETE FROM blocker_events'),
    'vaciarlo en la base de datos' => fn () => DB::statement('TRUNCATE blocker_events'),
    'vaciar los bloqueos con lo que cuelga' => fn () => DB::statement('TRUNCATE blockers CASCADE'),
]);

test('RF-18: un bloqueo con historial no se borra', function () {
    $blocker = blocker($this->ana, $this->feature, ['answerType' => AnswerType::FreeText, 'options' => []]);
    rejected(fn () => DB::table('blockers')->where('id', $blocker->id)->delete(), 'foreign key');
});

test('RNF-02: la base de datos no mezcla organizaciones ni proyectos', function () {
    [$south, $southAdmin] = orgAdmin('Tienda Sur');
    $foreign = feature(project($southAdmin, $southAdmin, name: 'Sur'));
    $otherProject = feature(project($this->admin, $this->ana, name: 'Web'));
    $blocker = blocker($this->ana, $this->feature);
    $row = fn (array $data): array => [...collect((array) DB::table('blockers')->find($blocker->id))->except('id')->all(), 'submission_id' => (string) Str::uuid(), ...$data];

    // La misma fila, sin mezclar nada, sí entra: lo que se rechaza es la mezcla.
    DB::table('blockers')->insert($row([]));
    rejected(fn () => DB::table('blockers')->insert($row(['feature_id' => $foreign->id])), 'blockers_feature_foreign');
    rejected(fn () => DB::table('blockers')->insert($row(['feature_id' => $otherProject->id])), 'blockers_feature_foreign');
    rejected(fn () => DB::table('blockers')->insert($row(['created_by_id' => $southAdmin->id])), 'blockers_created_by_foreign');
    rejected(fn () => DB::table('blockers')->insert($row(['suggested_area_id' => area($south, 'Legal')->id])), 'blockers_suggested_area_foreign');
    rejected(fn () => DB::table('features')->insert(['organization_id' => $south->id, 'project_id' => $this->project->id, 'name' => 'Mezcla', 'read_as' => 'mezcla']), 'features_project_foreign');
    rejected(fn () => DB::table('blocker_options')->insert(['organization_id' => $south->id, 'blocker_id' => $blocker->id, 'position' => 3, 'text' => 'Mezcla']), 'blocker_options_blocker_foreign');
    $event = ['blocker_id' => $blocker->id, 'action' => 'created', 'occurred_at' => now()];
    rejected(fn () => DB::table('blocker_events')->insert([...$event, 'organization_id' => $south->id, 'actor_id' => $southAdmin->id]), 'blocker_events_blocker_foreign');
    rejected(fn () => DB::table('blocker_events')->insert([...$event, 'organization_id' => $this->organization->id, 'actor_id' => $southAdmin->id]), 'blocker_events_actor_foreign');
});

test('RF-05: la base de datos no guarda un bloqueo a medias', function (string $table, array $data, string $constraint) {
    blocker($this->ana, $this->feature);
    // En una sola fila, para que no lo rechace otra regla. Las dos recomendadas, en cambio, necesitan las dos.
    $rows = DB::table($table)->when($constraint !== 'blocker_options_one_recommended', fn ($query) => $query->where('id', DB::table($table)->min('id')));
    rejected(fn () => $rows->update($data), $constraint);
})->with([
    'un texto vacío' => ['blockers', ['context' => '  '], 'blockers_texts_check'],
    'un estado que no existe' => ['blockers', ['status' => 'otro'], 'blockers_status_check'],
    'otra forma de responder' => ['blockers', ['answer_type' => 'otra'], 'blockers_answer_type_check'],
    'un contador del texto por delante' => ['blockers', ['text_version' => 2], 'blockers_versions_check'],
    'una sexta opción' => ['blocker_options', ['position' => 6], 'blocker_options_position_check'],
    'dos recomendadas' => ['blocker_options', ['is_recommended' => true], 'blocker_options_one_recommended'],
    'una feature sin nombre' => ['features', ['name' => ' '], 'features_name_check'],
    'un enlace sin https' => ['features', ['task_url' => 'javascript:alert(1)'], 'features_task_url_check'],
]);

test('T1: la base de datos y el dominio conocen los mismos valores', function (string $constraint, array $values) {
    $definition = (string) DB::scalar('SELECT pg_get_constraintdef(oid) FROM pg_constraint WHERE conname = ?', [$constraint]);
    preg_match_all("/'([a-z_]+)'/", $definition, $found);

    expect($found[1])->toEqualCanonicalizing($values);
})->with([
    ['blockers_status_check', array_column(BlockerStatus::cases(), 'value')],
    ['blockers_answer_type_check', array_column(AnswerType::cases(), 'value')],
    ['blocker_events_action_check', array_column(BlockerAction::cases(), 'value')],
]);

test('RNF-04: la base de datos y el dominio admiten el mismo largo', function (string $table, string $column, int $max) {
    expect(DB::table('information_schema.columns')->where('table_schema', 'public')->where('table_name', $table)->where('column_name', $column)->value('character_maximum_length'))->toBe($max);
})->with([
    ['features', 'name', FeatureDetails::NAME_MAX_LENGTH],
    ['features', 'task_url', FeatureDetails::URL_MAX_LENGTH],
    ['blockers', 'stopped', NewBlocker::STOPPED_MAX_LENGTH],
    ['blockers', 'decision', NewBlocker::TEXT_MAX_LENGTH],
    ['blockers', 'context', NewBlocker::TEXT_MAX_LENGTH],
    ['blockers', 'consequence', NewBlocker::TEXT_MAX_LENGTH],
    ['blocker_options', 'text', NewBlocker::OPTION_MAX_LENGTH],
]);

test('T6: un estado al que no lleva ninguna acción no se guarda', function () {
    $blocker = blocker($this->ana, $this->feature);

    expect(fn () => $blocker->update(['status' => BlockerStatus::Resolved]))->toThrow(DomainException::class, 'Por aprobar')
        ->and(Blocker::query()->sole()->status)->toBe(BlockerStatus::PendingApproval);
});
