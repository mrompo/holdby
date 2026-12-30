<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Access\EmailJustTaken;
use App\Application\Access\OrganizationAccount;
use App\Application\Access\SetUpHoldByAdmin;
use App\Application\Access\WeakPassword;
use App\Console\Terminal;
use App\Infrastructure\Access\Person;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Console\Question\Question;

/** La primera cuenta se crea, y se recupera, desde la consola del servidor (ADR 0015). */
final class SetUpHoldByAdminCommand extends Command
{
    private const string ORGANIZATION_ACCOUNT = 'Ese correo es de una persona de una organización. Usa otro.';

    protected $signature = 'holdby:admin {email? : El correo de la cuenta}';

    protected $description = 'Crea una cuenta que administra HoldBy, o le pone una contraseña nueva';

    public function handle(SetUpHoldByAdmin $setUp, Terminal $terminal): int
    {
        // Sin terminal, lo que se escribe lo enseña quien lo recoge: la contraseña no se llega a pedir.
        if (! $terminal->canHideInput()) {
            return $this->refuse('Este comando pide la contraseña sin mostrarla y para eso necesita un terminal. Ejecútalo sin «-T», o con «docker exec -it».');
        }

        $given = $this->argument('email');
        $email = trim((string) (is_string($given) ? $given : $this->ask('Correo')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:254']])->fails()) {
            return $this->refuse('Escribe un correo válido.');
        }

        $person = Person::findByEmail($email);
        $name = $person->name ?? '';

        if ($person !== null) {
            if (! $person->is_holdby_admin) {
                return $this->refuse(self::ORGANIZATION_ACCOUNT);
            }

            if (! $this->confirm('Ya hay una cuenta que administra HoldBy con ese correo. ¿Ponerle una contraseña nueva?')) {
                $this->info('No se ha cambiado nada.');

                return self::SUCCESS;
            }
        } else {
            $name = trim((string) $this->ask('Nombre'));

            if (Validator::make(['name' => $name], ['name' => ['required', 'max:100', 'regex:/\A[^\p{Cc}]+\z/u']])->fails()) {
                return $this->refuse('Escribe un nombre.');
            }
        }

        $password = $this->askPassword('Contraseña');

        if ($password !== $this->askPassword('Repite la contraseña')) {
            return $this->refuse('Las dos contraseñas no coinciden.');
        }

        try {
            // Si la cuenta ya estaba, se ha confirmado arriba.
            $setUp->handle($email, $name, $password, recover: $person !== null);
        } catch (WeakPassword $exception) {
            return $this->refuse($exception->problem->message());
        } catch (OrganizationAccount) {
            return $this->refuse(self::ORGANIZATION_ACCOUNT);
        } catch (EmailJustTaken) {
            return $this->refuse('Alguien acaba de crear una cuenta con ese correo. Vuelve a ejecutar el comando.');
        }

        $this->info('Hecho. Ya puedes entrar en '.rtrim(config()->string('app.url'), '/').route('login', absolute: false));

        return self::SUCCESS;
    }

    private function askPassword(string $label): string
    {
        // Sin alternativa visible: si el terminal no puede ocultarla, mejor fallar que enseñarla. Y sin
        // recortar: la web guarda los espacios, y la misma contraseña tiene que valer en los dos sitios.
        $question = (new Question($label))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false);
        $answer = $this->output->askQuestion($question);

        return rtrim(is_string($answer) ? $answer : '', "\r\n");
    }

    private function refuse(string $reason): int
    {
        $this->error($reason);

        return self::FAILURE;
    }
}
