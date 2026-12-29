<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use Illuminate\Support\Facades\DB;

/**
 * Laravel solo borra una entrada caducada si se vuelve a pedir su clave. La entrada apunta cada
 * correo que se prueba, exista o no: sin esto, cualquiera haría crecer la tabla sin fin.
 */
final class PruneExpiredCache
{
    public function __invoke(): void
    {
        $store = config()->array('cache.stores.database');

        DB::connection($store['connection'])->table($store['table'])
            ->where('expiration', '<=', now()->getTimestamp())
            ->delete();
    }
}
