<?php

use App\Application\Access\OrganizationAccount;
use App\Application\Access\SetUpHoldByAdmin;
use App\Console\SystemTerminal;
use App\Console\Terminal;
use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Person;
use Illuminate\Console\OutputStyle;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Tester\CommandTester;

require_once __DIR__.'/../SignsIn.php';

beforeEach(function () {
    // Un instante conocido: nada depende del día en que se ejecuta.
    $this->travelTo('2026-01-15 10:00:00');
    withTerminal();
});

test('CA-53: la primera cuenta se crea desde la consola', function () {
    $this->artisan('holdby:admin')
        ->expectsQuestion('Correo', 'leo@norte.example')
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', 'una frase bien larga')
        ->expectsQuestion('Repite la contraseña', 'una frase bien larga')
        ->doesntExpectOutputToContain('una frase bien larga')
        ->expectsOutputToContain('Ya puedes entrar')
        ->assertSuccessful();

    $person = Person::query()->sole();
    expect($person->is_holdby_admin)->toBeTrue()
        ->and($person->organization_id)->toBeNull()
        ->and($person->activated_at)->not->toBeNull();
    signIn($this, ['password' => 'una frase bien larga'])->assertRedirect('/organizaciones');
    $this->get('/organizaciones')->assertOk()->assertSee('Crear organización');
});

test('CA-67: quien administra HoldBy recupera su cuenta desde la consola', function () {
    holdByAdmin(['email' => 'leo@norte.example']);
    $otherDevice = device($this);
    $otherDevice('POST', '/entrar/password', credentials())->assertRedirect('/organizaciones');
    $otherDevice('GET', '/organizaciones')->assertOk();

    $this->artisan('holdby:admin', ['email' => 'LEO@norte.example'])
        ->expectsConfirmation('Ya hay una cuenta que administra HoldBy con ese correo. ¿Ponerle una contraseña nueva?', 'yes')
        ->expectsQuestion('Contraseña', 'una frase bien larga')
        ->expectsQuestion('Repite la contraseña', 'una frase bien larga')
        ->assertSuccessful();

    $otherDevice('GET', '/organizaciones')->assertRedirect('/entrar');
    $otherDevice('POST', '/entrar/password', credentials())->assertSessionHasErrors('login');
    $otherDevice('POST', '/entrar/password', [...credentials(), 'password' => 'una frase bien larga'])->assertRedirect('/organizaciones');
    expect(Person::query()->count())->toBe(1);
});

test('RF-37: sin confirmar, el comando no cambia nada', function () {
    $person = holdByAdmin(['email' => 'leo@norte.example']);
    $otherDevice = device($this);
    $otherDevice('POST', '/entrar/password', credentials());
    [, $member] = organizationWithAdmin();
    $link = linkFor($member, $person);

    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsConfirmation('Ya hay una cuenta que administra HoldBy con ese correo. ¿Ponerle una contraseña nueva?', 'no')
        ->expectsOutputToContain('No se ha cambiado nada')
        ->assertSuccessful();

    expect($person->fresh()->password)->toBe($person->password);
    $otherDevice('GET', '/organizaciones')->assertOk();
    openLink($this, $link)->assertOk();
});

test('RF-37: el comando rechaza el correo de una organización', function () {
    [, $person] = organizationWithAdmin(admin: ['email' => 'leo@norte.example'], activated: true);

    $before = $person->fresh()->getAttributes();

    $this->artisan('holdby:admin', ['email' => 'Leo@norte.example'])
        ->expectsOutputToContain('Ese correo es de una persona de una organización')
        ->assertFailed();

    expect($person->fresh()->getAttributes())->toBe($before);
});

test('RF-37: la contraseña del comando cumple las reglas de la activación', function (string $password, string $repeated, string $message) {
    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', $password)
        ->expectsQuestion('Repite la contraseña', $repeated)
        ->expectsOutputToContain($message)
        ->assertFailed();

    expect(Person::query()->count())->toBe(0);
})->with([
    'corta' => ['once letras', 'once letras', 'Usa 12 caracteres como mínimo, sin contar los espacios de los extremos.'],
    'común' => ['passwordpassword', 'passwordpassword', 'Es una de las contraseñas más usadas'],
    'su correo' => ['LEO@norte.example', 'LEO@norte.example', 'No uses tu correo'],
    'mal repetida' => ['una frase bien larga', 'otra frase bien larga', 'Las dos contraseñas no coinciden.'],
]);

test('RF-37: el comando rechaza una contraseña de más de 72 bytes', function (string $password, string $limit) {
    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', $password)
        ->expectsQuestion('Repite la contraseña', $password)
        ->expectsOutputToContain('La contraseña es demasiado larga')
        ->assertFailed();
    expect(Person::query()->count())->toBe(0);

    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', $limit)
        ->expectsQuestion('Repite la contraseña', $limit)
        ->assertSuccessful();
    expect(Hash::check($limit, Person::query()->sole()->password))->toBeTrue();
})->with([
    'sin acentos' => [str_repeat('a b ', 18).'c', str_repeat('a b ', 18)],
    'con acentos en el límite' => [str_repeat('á', 36).'a', str_repeat('á', 36)],
]);

test('RF-37: sin correo o sin nombre válidos, el comando no crea nada', function (array $arguments, ?string $name, string $message) {
    $command = $this->artisan('holdby:admin', $arguments);

    if ($name !== null) {
        $command->expectsQuestion('Nombre', $name);
    }

    $command->expectsOutputToContain($message)->assertFailed();

    expect(Person::query()->count())->toBe(0);
})->with([
    'un correo que no lo es' => [['email' => 'leo'], null, 'Escribe un correo válido.'],
    'sin nombre' => [['email' => 'leo@norte.example'], '', 'Escribe un nombre.'],
]);

test('RNF-05: la contraseña de la primera cuenta no se guarda como texto', function () {
    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', 'una frase bien larga')
        ->expectsQuestion('Repite la contraseña', 'una frase bien larga')
        ->assertSuccessful();

    $stored = Person::query()->sole()->password;
    expect($stored)->not->toContain('una frase')->and(Hash::check('una frase bien larga', $stored))->toBeTrue();
});

// Con la entrada de verdad, no con la respuesta simulada: la consola recorta por su cuenta lo que se escribe.
test('RF-37: la consola no recorta los espacios de la contraseña, igual que la web', function () {
    $command = new CommandTester(Artisan::all()['holdby:admin']);
    $password = '  una frase bien larga  ';
    $command->setInputs(['Leo Ejemplo', $password, $password]);

    $command->execute(['email' => 'leo@norte.example']);

    expect(Hash::check($password, Person::query()->sole()->password))->toBeTrue();
});

// «docker exec -i» y «compose exec -T» no dan terminal: lo escrito se vería.
test('CA-53: sin un terminal que oculte la contraseña, el comando no la pide', function () {
    withTerminal(false);

    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsOutputToContain('necesita un terminal')
        ->assertFailed();

    expect(Person::query()->count())->toBe(0);
});

test('CA-53: una entrada que no es un terminal no puede ocultar lo escrito', function () {
    app()->forgetInstance(Terminal::class);

    expect(app(Terminal::class))->toBeInstanceOf(SystemTerminal::class)
        ->and((new SystemTerminal(fopen('php://memory', 'r')))->canHideInput())->toBeFalse();
});

test('CA-53: la contraseña se pide oculta, sin alternativa visible y sin recortar', function () {
    $asked = new ArrayObject;
    app()->bind(OutputStyle::class, fn ($app, array $parameters) => new class($parameters['input'], $parameters['output'], $asked) extends OutputStyle
    {
        public function __construct($input, $output, private readonly ArrayObject $asked)
        {
            parent::__construct($input, $output);
        }

        public function askQuestion(Question $question): mixed
        {
            $this->asked[$question->getQuestion()] = [$question->isHidden(), $question->isHiddenFallback(), $question->isTrimmable()];

            return parent::askQuestion($question);
        }
    });
    $command = new CommandTester(Artisan::all()['holdby:admin']);
    $command->setInputs(['Leo Ejemplo', 'una frase bien larga', 'una frase bien larga']);

    $command->execute(['email' => 'leo@norte.example']);

    expect($asked['Contraseña'])->toBe([true, false, false])
        ->and($asked['Repite la contraseña'])->toBe([true, false, false]);
});

// El comando ya lo mira antes de preguntar nada; esto cubre a quien se hace de una organización mientras tanto.
test('RF-37: la cuenta de una persona de una organización no se convierte en la de HoldBy', function () {
    [, $person] = organizationWithAdmin(admin: ['email' => 'leo@norte.example'], activated: true);
    $before = $person->fresh()->getAttributes();

    expect(fn () => app(SetUpHoldByAdmin::class)->handle('leo@norte.example', 'Leo', 'una frase bien larga', recover: true))
        ->toThrow(OrganizationAccount::class)
        ->and($person->fresh()->getAttributes())->toBe($before);
});

test('RF-37: si otra ejecución crea la cuenta a la vez, se explica sin enseñar la consulta', function () {
    // La otra ejecución guarda justo entre que se busca el correo y se inserta.
    Person::creating(function (Person $person): void {
        DB::table('people')->insert([
            'name' => 'Leo', 'email' => $person->email, 'is_holdby_admin' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    });

    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', 'una frase bien larga')
        ->expectsQuestion('Repite la contraseña', 'una frase bien larga')
        ->doesntExpectOutputToContain('insert into')
        ->expectsOutputToContain('Vuelve a ejecutar el comando')
        ->assertFailed();
});

// Quien creaba la cuenta no ha confirmado que quiera cambiar la de nadie.
test('RF-37: si otra ejecución la crea mientras se escribe, no se cambia sin confirmar', function () {
    $password = null;
    DB::listen(function ($query) use (&$password): void {
        // Justo después de que el comando mire si el correo ya tiene cuenta.
        if ($password === null && str_contains($query->sql, 'lower(email)')) {
            $password = holdByAdmin(['email' => 'leo@norte.example'])->password;
        }
    });

    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', 'una frase bien larga')
        ->expectsQuestion('Repite la contraseña', 'una frase bien larga')
        ->expectsOutputToContain('Vuelve a ejecutar el comando')
        ->assertFailed();

    expect(Person::query()->sole()->password)->toBe($password);
});

test('RF-37: en la consola, una contraseña con forma de huella se guarda como cualquier otra', function () {
    $password = password_hash('otra cosa', PASSWORD_BCRYPT, ['cost' => 4]);

    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', $password)
        ->expectsQuestion('Repite la contraseña', $password)
        ->assertSuccessful();

    expect(Hash::check($password, Person::query()->sole()->password))->toBeTrue();
});

test('RF-37: el comando rechaza una contraseña rellenada con espacios', function (string $password) {
    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsQuestion('Nombre', 'Leo Ejemplo')
        ->expectsQuestion('Contraseña', $password)
        ->expectsQuestion('Repite la contraseña', $password)
        ->assertFailed();

    expect(Person::query()->count())->toBe(0);
})->with(['qwerty      ', '      123456', str_repeat("\u{200B}", 12)]);

// Quien entró con la contraseña perdida pudo guardarse enlaces: no pueden sobrevivir a la recuperación.
test('RF-37: recuperar la cuenta anula los enlaces sin usar que dio', function () {
    $admin = holdByAdmin(['email' => 'leo@norte.example']);
    [, $first] = organizationWithAdmin('Tienda Norte');
    [, $second] = organizationWithAdmin('Tienda Sur', activated: true);
    [, $third] = organizationWithAdmin('Tienda Este');
    $given = [linkFor($first, $admin), linkFor($second, $admin)];
    $other = linkFor($third, holdByAdmin(['email' => 'otra@holdby.example']));
    $passwords = [$first->password, $second->password];
    $locked = lockedRows();
    $steps = lockOrder();

    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsConfirmation('Ya hay una cuenta que administra HoldBy con ese correo. ¿Ponerle una contraseña nueva?', 'yes')
        ->expectsQuestion('Contraseña', 'una frase bien larga')
        ->expectsQuestion('Repite la contraseña', 'una frase bien larga')
        ->assertSuccessful();

    // Se copia ya: las peticiones de después también bloquean filas.
    $recovery = $steps->getArrayCopy();
    // La cuenta, las personas y solo entonces sus enlaces, como al usarlos: si no, se esperarían las dos.
    expect($recovery)->toBe(['bloquear people', 'bloquear people', 'escribir activation_links'])
        ->and($locked->getArrayCopy())->toContain(['people', [$first->id, $second->id], true]);

    foreach ($given as $link) {
        openLink($this, $link)->assertNotFound();
        choosePassword($this, $link, ['password' => 'otra frase bien larga', 'password_confirmation' => 'otra frase bien larga'])->assertNotFound();
    }
    openLink($this, $other)->assertOk();
    expect([$first->fresh()->password, $second->fresh()->password])->toBe($passwords);
});

test('RF-37: cada enlace anulado al recuperar la cuenta queda apuntado', function () {
    $this->freezeSecond();
    $admin = holdByAdmin(['email' => 'leo@norte.example']);
    [$north, $first] = organizationWithAdmin('Tienda Norte');
    [$south, $second] = organizationWithAdmin('Tienda Sur', activated: true);
    linkFor($first, $admin);
    linkFor($second, $admin);

    $this->artisan('holdby:admin', ['email' => 'leo@norte.example'])
        ->expectsConfirmation('Ya hay una cuenta que administra HoldBy con ese correo. ¿Ponerle una contraseña nueva?', 'yes')
        ->expectsQuestion('Contraseña', 'una frase bien larga')
        ->expectsQuestion('Repite la contraseña', 'una frase bien larga')
        ->assertSuccessful();

    $revoked = LinkEvent::query()->where('type', LinkEventType::Revoked)->orderBy('id')->get();
    expect($revoked->map(fn (LinkEvent $event) => [$event->organization_id, $event->person_id, $event->actor_id])->all())
        ->toBe([[$north->id, $first->id, $admin->id], [$south->id, $second->id, $admin->id]])
        ->and($revoked->every(fn (LinkEvent $event) => $event->occurred_at->equalTo(now())))->toBeTrue();
});

test('RF-37: si la anulación no se puede apuntar, no se cambia nada', function () {
    $admin = holdByAdmin(['email' => 'leo@norte.example']);
    [, $person] = organizationWithAdmin();
    $link = linkFor($person, $admin);
    LinkEvent::creating(fn () => throw new RuntimeException('Falla al apuntar la anulación.'));
    $password = $admin->fresh()->password;

    expect(fn () => app(SetUpHoldByAdmin::class)->handle('leo@norte.example', 'Leo', 'una frase bien larga', recover: true))
        ->toThrow(RuntimeException::class)
        ->and($admin->fresh()->password)->toBe($password);
    openLink($this, $link)->assertOk();
});

test('RF-37: un enlace que se usa mientras se recupera la cuenta no se apunta como anulado', function () {
    $admin = holdByAdmin(['email' => 'leo@norte.example']);
    [, $first] = organizationWithAdmin('Tienda Norte');
    [, $second] = organizationWithAdmin('Tienda Sur');
    linkFor($first, $admin);
    linkFor($second, $admin);
    // Alguien gasta el suyo después de mirar quién tiene enlace y antes de bloquear a las personas.
    DB::listen(function ($query) use ($first): void {
        if (str_contains($query->sql, '"id" in') && str_ends_with($query->sql, 'for update')) {
            DB::table('activation_links')->where('person_id', $first->id)->delete();
        }
    });

    app(SetUpHoldByAdmin::class)->handle('leo@norte.example', 'Leo', 'una frase bien larga', recover: true);

    expect(LinkEvent::query()->where('type', LinkEventType::Revoked)->pluck('person_id')->all())->toBe([$second->id]);
});
