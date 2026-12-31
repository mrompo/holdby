<?php

use App\Infrastructure\Health\RecordQueueHeartbeat;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

test('RNF-14: responde bien si funcionan la base de datos y la cola', function () {
    config(['holdby.version' => 'abc123']);
    dispatch(new RecordQueueHeartbeat);

    $response = $this->getJson('/health')->assertOk()->assertExactJson([
        'status' => 'ok',
        'version' => 'abc123',
        'checks' => ['database' => true, 'queue' => true],
    ]);

    // Una respuesta guardada taparía una caída.
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('RNF-14: falla si la cola nunca ha dado señales', function () {
    $response = $this->getJson('/health')->assertStatus(503)
        ->assertJsonPath('checks', ['database' => true, 'queue' => false]);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('RNF-14: acepta un latido de tres minutos y rechaza uno más antiguo', function () {
    $this->freezeTime();
    dispatch(new RecordQueueHeartbeat);

    $this->travel(180)->seconds();
    $this->getJson('/health')->assertOk();

    $this->travel(1)->seconds();
    $this->getJson('/health')->assertStatus(503);
});

test('RNF-10: si cae la base de datos, falla sin enseñar datos internos', function () {
    DB::shouldReceive('scalar')->andThrow(new RuntimeException('contraseña-secreta'));

    $this->getJson('/health')->assertStatus(503)
        ->assertJsonPath('checks.database', false)
        ->assertDontSee('contraseña-secreta');
});

test('RNF-14: el latido se encola cada minuto', function () {
    Queue::fake();
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => $event->description === RecordQueueHeartbeat::class);

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('* * * * *');

    $events->first()->run(app());

    Queue::assertPushed(RecordQueueHeartbeat::class, 1);
});
