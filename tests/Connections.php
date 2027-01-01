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

/**
 * Dos acciones a la vez: la primera, en la otra conexión, se queda sin confirmar; la segunda tiene que
 * esperarla, y cuando la primera confirma, se repite.
 *
 * @param  class-string<Throwable>|null  $refusal  Con qué se rechaza la que llega después, si se rechaza.
 */
function oneAfterTheOther(Closure $first, Closure $second, ?string $refusal = null): void
{
    $other = secondConnection();
    withoutWaiting(DB::connection());
    $other->beginTransaction();
    DB::setDefaultConnection('second');

    try {
        $first();
    } finally {
        DB::setDefaultConnection('pgsql');
    }

    expect($second)->toThrow(QueryException::class, 'lock timeout');
    $other->commit();
    $refusal === null ? $second() : expect($second)->toThrow($refusal);
}
