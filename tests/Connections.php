<?php

// Ayudas para probar lo que dos peticiones hacen a la vez, cada una con su conexión.

use App\Infrastructure\Access\Person;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Otra conexión a la misma base de datos, como la de otra petición. */
function secondConnection(): Connection
{
    config(['database.connections.second' => config('database.connections.pgsql')]);

    return DB::connection('second');
}

/** Lo que espera a otra conexión más de medio segundo se rinde, en lugar de quedarse colgado. */
function withoutWaiting(Connection ...$connections): void
{
    foreach ($connections as $connection) {
        $connection->statement("SET lock_timeout = '500ms'");
    }
}

/**
 * Si otra conexión tiene que esperar por la fila de esa persona justo cuando se ejecuta esa consulta.
 *
 * @return bool|null Nada si la consulta no se ha ejecutado.
 */
function rowHeldDuring(Person $person, string $sql, Closure $action): ?bool
{
    // Como al desactivarla. Se cambia el nombre: PostgreSQL mira las restricciones antes de esperar la
    // fila, y la clave ajena no lo impide.
    return heldDuring(fn (Connection $second) => $second->table('people')->where('id', $person->id)->update(['name' => 'Otro nombre']), $sql, $action);
}

/**
 * Si lo que intenta otra conexión justo cuando se ejecuta esa consulta tiene que esperar.
 *
 * @param  Closure(Connection): mixed  $attempt
 * @return bool|null Nada si la consulta no se ha ejecutado.
 */
function heldDuring(Closure $attempt, string $sql, Closure $action): ?bool
{
    $second = secondConnection();
    withoutWaiting($second);
    $held = null;
    DB::listen(function ($query) use (&$held, $second, $attempt, $sql): void {
        if ($held !== null || $query->connectionName !== 'pgsql' || ! str_contains($query->sql, $sql)) {
            return;
        }

        try {
            $attempt($second);
            $held = false;
        } catch (QueryException $exception) {
            $held = str_contains($exception->getMessage(), 'lock timeout');
        }
    });
    $action();

    return $held;
}

/** @return list<string> Las tablas en las que esa acción toma filas, en orden. */
function tablesTaken(Closure $action): array
{
    $from = count(DB::getQueryLog());
    DB::enableQueryLog();
    $action();
    DB::disableQueryLog();
    $taken = [];

    foreach (array_slice(DB::getQueryLog(), $from) as ['query' => $sql]) {
        if (preg_match('/ from "(\w+)" .* for (share|key share|update|no key update)$/', $sql, $found) === 1) {
            $taken[] = $found[1];
        }
    }

    return $taken;
}

/**
 * Dos acciones a la vez: la segunda llega cuando la primera lo ha escrito todo y aún no ha confirmado. Tiene que
 * esperarla y, cuando confirma, sigue con lo que ya había leído. Ver «atOnce» para saber qué nota y qué no.
 *
 * @param  class-string<Throwable>|null  $refusal  Con qué se rechaza la que llega después, si se rechaza.
 */
function oneAfterTheOther(Closure $first, Closure $second, ?string $refusal = null): void
{
    atOnce(fn () => DB::transaction(function () use ($first): void {
        $first();
        DB::select('select 1 as written');
    }), $second, '/^select 1 as written$/', $refusal);
}

/**
 * Lo mismo, pero la segunda llega cuando la primera ya ha leído todo y va a escribir por primera vez: nota además que la
 * primera no tenga tomado lo que ha leído.
 *
 * @param  class-string<Throwable>|null  $refusal  Con qué se rechaza la que llega después, si se rechaza.
 * @return mixed Lo que devuelve la segunda, si no se rechaza.
 */
function oneDuringTheOther(Closure $first, Closure $second, ?string $refusal = null): mixed
{
    return atOnce($first, $second, '/^(insert|update|delete) /', $refusal);
}

/**
 * Cada acción en su proceso, como dos peticiones. Repetir la segunda desde el principio la dejaría leer lo que la
 * primera ya ha cambiado.
 *
 * Nota que la segunda no espere a la primera, y que use algo que leyó antes de esperar, si la primera lo cambia. No
 * nota lo que la primera lea antes de tomar su fila: para eso hace falta otra prueba donde esa acción sea la segunda.
 *
 * @param  string  $arrival  La consulta de la primera en la que llega la segunda.
 * @param  class-string<Throwable>|null  $refusal
 */
function atOnce(Closure $first, Closure $second, string $arrival, ?string $refusal): mixed
{
    $watcher = secondConnection();
    [$here, $there] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
    $process = pcntl_fork();

    if ($process === 0) {
        fclose($here);
        inAnotherProcess($second, $there);
    }

    fclose($there);
    $itsConnection = (int) fgets($here);
    $waited = null;
    DB::connection()->beforeExecuting(function (string $sql) use (&$waited, $watcher, $arrival, $here, $itsConnection): void {
        if ($waited !== null || preg_match($arrival, $sql) !== 1) {
            return;
        }

        $waited = false;
        $ours = DB::scalar('select pg_backend_pid()');
        fwrite($here, "adelante\n");
        $giveUp = microtime(true) + GIVE_UP_AFTER;

        // Hasta que PostgreSQL diga que espera a esta conexión, o hasta que acabe sin esperar.
        do {
            $waited = $watcher->scalar('select ? = any(pg_blocking_pids(?))', [$ours, $itsConnection]);
            [$answered, $none] = [[$here], null];
        } while (! $waited && stream_select($answered, $none, $none, 0, 2000) === 0 && microtime(true) < $giveUp);
    });

    try {
        $first();
    } finally {
        // Si la primera no ha llegado hasta ahí, la segunda no empieza.
        stream_socket_shutdown($here, STREAM_SHUT_WR);
        $answer = fgets($here);
        pcntl_waitpid($process, $status);
    }

    expect($waited)->toBeTrue('La segunda acción no ha esperado a la primera.')
        ->and($answer)->toBeString('El proceso de la segunda acción ha acabado sin responder.');
    ['value' => $value, 'thrown' => $thrown, 'message' => $message] = unserialize(base64_decode((string) $answer));
    expect($thrown)->toBe($refusal, "La segunda acción ha acabado así: {$thrown} {$message}");

    return $value;
}

/** Segundos hasta dar por colgada una prueba. Solo se agotan si algo está roto: nada espera un tiempo fijo. */
const GIVE_UP_AFTER = 30;

/** @param resource $there */
function inAnotherProcess(Closure $action, $there): never
{
    // Las conexiones heredadas son las mismas que usa la primera acción: se guardan sin cerrarlas y se abre otra.
    $GLOBALS['inherited'] = array_map(fn (Connection $connection) => $connection->getRawPdo(), DB::getConnections());
    array_map(DB::purge(...), array_keys($GLOBALS['inherited']));
    DB::statement("SET lock_timeout = '".GIVE_UP_AFTER."s'");
    fwrite($there, DB::scalar('select pg_backend_pid()')."\n");

    if (fgets($there) !== false) {
        $result = ['value' => null, 'thrown' => null, 'message' => null];

        try {
            $result['value'] = $action();
        } catch (Throwable $exception) {
            $result = ['value' => null, 'thrown' => $exception::class, 'message' => $exception->getMessage()];
        }

        fwrite($there, base64_encode(serialize($result))."\n");
    }

    // Sin despedirse: al salir cerraría las conexiones heredadas y ejecutaría lo que PHPUnit deja para el final.
    posix_kill((int) getmypid(), SIGKILL);
    exit;
}
