<?php

declare(strict_types=1);

namespace App\Http\Blockers;

use App\Domain\Blockers\BlockerAction;

/** Lo que se decide con un motivo, por su nombre en la dirección, y cómo se cuenta en la pantalla (RF-07). */
enum TurnDown: string
{
    case Return = 'devolver';
    case Discard = 'descartar';

    /** @return BlockerAction::Return|BlockerAction::Discard */
    public function action(): BlockerAction
    {
        return match ($this) {
            self::Return => BlockerAction::Return,
            self::Discard => BlockerAction::Discard,
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::Return => 'Devolver un bloqueo',
            self::Discard => 'Descartar un bloqueo',
        };
    }

    /** Qué pasa después, para quien lo va a decidir. */
    public function consequence(): string
    {
        return match ($this) {
            self::Return => 'Quien lo creó podrá corregirlo, y volverá a quedar por aprobar.',
            self::Discard => 'Descartarlo es definitivo: no se puede deshacer.',
        };
    }

    public function button(): string
    {
        return match ($this) {
            self::Return => 'Devolver',
            self::Discard => 'Descartar para siempre',
        };
    }

    public function done(): string
    {
        return 'El bloqueo está '.match ($this) {
            self::Return => 'devuelto',
            self::Discard => 'descartado',
        }.'. El equipo verá el motivo en el bloqueo.';
    }
}
