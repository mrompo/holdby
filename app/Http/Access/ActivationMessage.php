<?php

declare(strict_types=1);

namespace App\Http\Access;

use App\Http\LocalTime;
use App\Infrastructure\Access\IssuedLink;

/** El enlace completo y el mensaje ya redactado para hacérselo llegar a la persona (RF-04). */
final class ActivationMessage
{
    private function __construct(public readonly string $url, public readonly string $text) {}

    public static function for(IssuedLink $link, string $organization): self
    {
        // La dirección pública de la app, no la que traiga la petición. Lo que va tras la almohadilla no lo envía
        // el navegador: el secreto no queda en los registros del servidor.
        $url = rtrim(config()->string('app.url'), '/').route('activation', absolute: false).'#'.$link->token;
        $until = LocalTime::dateTime($link->expiresAt);
        $purpose = $link->recovery ? 'elijas una contraseña nueva' : 'elijas tu contraseña';

        $account = $link->person->is_organization_admin ? " para administrar «{$organization}»" : ", en «{$organization}»";

        return new self($url, implode("\n", [
            "Hola, {$link->person->name}.",
            '',
            "Tienes una cuenta en HoldBy{$account}. Abre este enlace para que {$purpose}:",
            $url,
            '',
            "Vale hasta el {$until} (hora de Madrid) y solo se puede usar una vez.",
        ]));
    }
}
