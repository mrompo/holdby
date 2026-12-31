<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use Illuminate\Foundation\Exceptions\Handler;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * Lo que enseña un comando que falla. En producción va al mismo sitio que el registro, donde el fallo ya está: el texto
 * de Laravel repetiría la consulta con sus valores (RNF-10).
 */
final class ConsoleFailures extends Handler
{
    /** @param  OutputInterface  $output */
    public function renderForConsole($output, Throwable $e): void
    {
        // Un comando mal escrito no lleva datos y hay que explicarlo. Si lleva dentro otro fallo, puede tenerlos.
        if (config()->boolean('app.debug') || ($e instanceof ExceptionInterface && $e->getPrevious() === null)) {
            parent::renderForConsole($output, $e);

            return;
        }

        // Laravel no apunta algunos fallos, como el de algo que no existe: el motivo no estaría en ningún sitio.
        if ($this->shouldntReport($e)) {
            app(FailureLog::class)->write($e);
        }

        $output->writeln('<error>Ha fallado. El motivo está en el registro.</error>');
    }
}
