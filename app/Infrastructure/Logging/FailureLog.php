<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use PDOException;
use Throwable;

/**
 * Apunta cada fallo inesperado con lo necesario para encontrarlo y sin datos de nadie (RNF-10). El de Laravel no
 * sirve: escribe la consulta con sus valores, entre los que hay correos.
 */
final class FailureLog
{
    private const string HIDDEN = '[oculto]';

    private const int MAX_STEPS = 40;

    /** Más cortos no identifican a nadie, y quitarlos dejaría el texto ilegible. */
    private const int SHORTEST_HIDDEN_VALUE = 4;

    /** Los tipos de fallo de PostgreSQL cuya explicación no repite los valores de una fila: conexión, permisos… */
    private const array EXPLAINED_BY_DATABASE = ['08', '28', '40', '42', '53', '55', '57', '58', 'HY'];

    /** El trabajo de la cola que se está haciendo. */
    public ?string $job = null;

    /** La tarea programada que se está haciendo. */
    public ?string $task = null;

    public function __construct(private readonly Application $app) {}

    public function write(Throwable $failure): void
    {
        $route = $this->request()->route();
        $causes = [];

        for ($cause = $failure->getPrevious(); $cause !== null; $cause = $cause->getPrevious()) {
            $causes[] = $this->describe($cause).' en '.self::place($cause->getFile(), $cause->getLine());
        }

        $message = $this->describe($failure);
        $context = array_filter([
            // La ruta y no la dirección, que puede llevar datos.
            'page' => $route === null ? null : $this->request()->method().' '.$route->uri(),
            'job' => $this->job,
            'task' => $this->task,
            'version' => config('holdby.version'),
            'at' => self::place($failure->getFile(), $failure->getLine()),
            'causes' => $causes,
            'steps' => array_map(self::step(...), array_slice($failure->getTrace(), 0, self::MAX_STEPS)),
        ]);

        // Si falla un archivo de configuración, aún no hay registro donde escribir: va a la salida de errores.
        if (Facade::getFacadeApplication() === null) {
            error_log($message.' '.json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return;
        }

        Log::error($message, $context);
    }

    private function describe(Throwable $failure): string
    {
        // El nombre de una clase anónima sigue con la ruta de su archivo.
        $class = strtok($failure::class, "\0");

        return $class.': '.$this->withoutData(match (true) {
            $failure instanceof QueryException => self::explain($failure).' en «'.$failure->getSql().'»',
            $failure instanceof PDOException => self::explain($failure),
            default => $failure->getMessage(),
        });
    }

    /** El código y, si se puede contar sin datos, el motivo. Al repetir una clave, PostgreSQL enseña su valor. */
    private static function explain(PDOException $failure): string
    {
        // Al no poder conectar, el código del fallo es de PDO y no de PostgreSQL.
        $code = (string) ($failure->errorInfo[0] ?? $failure->getCode());
        $detail = (string) ($failure->errorInfo[2] ?? '');

        if (in_array(substr($code, 0, 2), self::EXPLAINED_BY_DATABASE, true)) {
            return "SQLSTATE[{$code}] ".strtok($detail, "\n");
        }

        return "SQLSTATE[{$code}]".(preg_match('/constraint "(\w+)"/', $detail, $found) === 1 ? " {$found[1]}" : '');
    }

    /** En una sola línea y sin lo que se ha enviado en la petición, sin correos y sin secretos de enlaces. */
    private function withoutData(string $text): string
    {
        $sent = array_filter(
            Arr::flatten([$this->request()->all(), $this->request()->cookies->all()]),
            fn (mixed $value): bool => is_string($value) && mb_strlen($value) >= self::SHORTEST_HIDDEN_VALUE,
        );
        $forms = array_merge(...array_map(self::forms(...), array_values($sent)));
        // Los largos primero: uno corto puede ser parte de otro y dejaría el resto a la vista.
        usort($forms, fn (string $one, string $other): int => strlen($other) <=> strlen($one));

        return (string) preg_replace(
            // La arroba, también como se escribe en una dirección.
            ['/[^\s<>"\'(),;:=]+(?:@|%40)[^\s<>"\'(),;:=]+/i', '/[0-9a-f]{64}/i', '/[ \t]*[\r\n]+[ \t]*/'],
            [self::HIDDEN, self::HIDDEN, ' '],
            str_ireplace($forms, self::HIDDEN, $text),
        );
    }

    /**
     * Un valor, como puede acabar en un mensaje. Uno cortado, o cambiado de otra manera, no se reconoce.
     *
     * @return list<string>
     */
    private static function forms(string $value): array
    {
        $json = fn (int $flags): string => substr((string) json_encode($value, $flags | JSON_INVALID_UTF8_SUBSTITUTE), 1, -1);

        // Las mayúsculas sin tilde ya no cuentan al buscarlos.
        return [
            $value, mb_strtolower($value), mb_strtoupper($value),
            urlencode($value), rawurlencode($value),
            $json(0), $json(JSON_UNESCAPED_UNICODE), $json(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    /** @param array{function: string, line?: int, file?: string, class?: class-string, type?: string} $step */
    private static function step(array $step): string
    {
        // Sin los argumentos, que son los datos.
        return self::place($step['file'] ?? 'PHP', $step['line'] ?? 0)
            .' '.strtok($step['class'] ?? '', "\0").($step['type'] ?? '').$step['function'].'()';
    }

    private static function place(string $file, int $line): string
    {
        return str_replace(base_path().'/', '', $file).':'.$line;
    }

    private function request(): Request
    {
        // Si la app se para al arrancar, aún no hay petición.
        return $this->app->bound('request') ? $this->app->make(Request::class) : new Request;
    }
}
