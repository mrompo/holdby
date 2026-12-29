<?php

declare(strict_types=1);

namespace App\Http\Access;

use App\Infrastructure\Access\IssuedLink;

/** El enlace completo y el mensaje ya redactado para hacérselo llegar a la persona (RF-04). */
final class ActivationMessage
{
    private function __construct(public readonly string $url, public readonly string $text) {}

    public static function for(IssuedLink $link, string $organization): self
    {
        // La dirección pública de la app, no la que traiga la petición.
        $url = rtrim(config()->string('app.url'), '/').route('activation', $link->token, false);
        $until = $link->expiresAt
            ->setTimezone(config()->string('holdby.timezone'))
            ->settings(['locale' => 'es'])
            ->isoFormat('D [de] MMMM [de] YYYY [a las] H:mm');
        $purpose = $link->recovery ? 'elijas una contraseña nueva' : 'elijas tu contraseña';

        return new self($url, implode("\n", [
            "Hola, {$link->person->name}.",
            '',
            "Tienes una cuenta en HoldBy para administrar «{$organization}». Abre este enlace para que {$purpose}:",
            $url,
            '',
            "Vale hasta el {$until} (hora de Madrid) y solo se puede usar una vez.",
        ]));
    }
}
