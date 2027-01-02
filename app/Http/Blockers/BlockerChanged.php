<?php

declare(strict_types=1);

namespace App\Http\Blockers;

use App\Domain\Blockers\BlockerAction;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerEvent;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * El 409 de lo que llega tarde. Responde solo con el motivo, en texto, y no con una página: lo enseña
 * blocker-form.js encima del formulario, que sigue con todo lo escrito (CA-79, CA-82).
 */
final class BlockerChanged extends HttpException
{
    private const string KEPT = 'Este envío no se ha guardado. Lo que has escrito sigue aquí: cópialo antes de salir.';

    /**
     * @param  Person  $person  Quien envía la corrección.
     * @param  BlockerEvent|null  $last  Lo último que se le ha hecho.
     */
    public static function meanwhile(Person $person, Blocker $now, ?BlockerEvent $last): self
    {
        if (! in_array($now->status, BlockerAction::Correct->origins(), true)) {
            return new self(409, self::closed(BlockerAction::Correct, $now).' '.self::KEPT);
        }

        $what = match (true) {
            // Se cortó la red después de guardar, o tiene el formulario en dos pestañas.
            $last?->isCorrectionBy($person) === true => 'Ya habías guardado otra corrección después de abrir este formulario.',
            $last?->action === BlockerAction::Correct => "{$last->actor->name} lo ha corregido mientras lo hacías tú.",
            $last?->action === BlockerAction::Return => $last->actor_id === $person->id
                ? 'Lo has devuelto después de abrir este formulario.'
                : "{$last->actor->name} lo ha devuelto mientras lo corregías.",
            default => 'Otra persona lo ha cambiado mientras lo hacías tú.',
        };

        return new self(409, "{$what} ".self::KEPT.' Después vuelve al bloqueo, mira qué ha cambiado y corrígelo otra vez.');
    }

    /** El de quien aprueba. Qué ha cambiado lo enseña después el formulario. */
    public static function beforeApproving(Blocker $now): self
    {
        return new self(409, in_array($now->status, BlockerAction::Approve->origins(), true)
            ? 'Ha cambiado mientras lo mirabas y no se ha aprobado.'
            : self::closed(BlockerAction::Approve, $now));
    }

    /** El de quien crea un bloqueo y lo aprueba a la vez: el nombre de su feature se hará público con él. */
    public static function beforeCreating(): self
    {
        return new self(409, 'La feature ha cambiado de nombre mientras lo mirabas y no se ha creado nada.');
    }

    /** Por qué no se le puede hacer eso. */
    public static function closed(BlockerAction $action, Blocker $now): string
    {
        return "Está «{$now->status->label()}» y ya no se puede ".match ($action) {
            BlockerAction::Create => 'crear',
            BlockerAction::Correct => 'corregir',
            BlockerAction::Approve => 'aprobar',
            BlockerAction::Return => 'devolver',
            BlockerAction::Discard => 'descartar',
        }.'.';
    }

    public function render(): Response
    {
        return response($this->getMessage(), $this->getStatusCode(), ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
