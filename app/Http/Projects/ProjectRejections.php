<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Application\Organizations\AccountDeactivated;
use App\Http\Organizations\OrganizationInput;
use Illuminate\Validation\ValidationException;

/** Los rechazos que comparten crear y cambiar un proyecto. */
final class ProjectRejections
{
    public static function nameTaken(string $back): ValidationException
    {
        return self::reject('name', 'Ya hay un proyecto con ese nombre.', $back);
    }

    public static function repeated(ProjectForm $form, string $back): ValidationException
    {
        return $form->leaderId === $form->deputyId
            ? self::reject('deputy', 'Es la misma persona que lo lidera. Elige a otra o déjalo sin suplente.', $back)
            : self::reject('members', 'Quien lo lidera o lo suple no se marca también como miembro.', $back);
    }

    public static function deactivated(AccountDeactivated $exception, ProjectForm $form, string $back): ValidationException
    {
        return match ($exception->personId) {
            $form->leaderId => self::reject('leader', 'Esa cuenta está desactivada. Elige a otra persona.', $back),
            $form->deputyId => self::reject('deputy', 'Esa cuenta está desactivada. Elige a otra persona.', $back),
            default => self::reject('members', 'Alguien que habías marcado tiene la cuenta desactivada y ya no se puede elegir. Revisa quién queda.', $back),
        };
    }

    private static function reject(string $field, string $message, string $back): ValidationException
    {
        return OrganizationInput::reject(ProjectInput::BAG, $field, $message, $back);
    }
}
