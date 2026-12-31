<?php

declare(strict_types=1);

namespace App\Infrastructure\Projects;

use Illuminate\Database\Eloquent\Model;

/**
 * Quién lo lidera no se guarda aquí: es un rol de la librería, para que no haya dos sitios que puedan
 * decir cosas distintas (ADR 0010).
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 */
final class Project extends Model
{
    /** El de la columna, en caracteres (RF-01). */
    public const int NAME_MAX_LENGTH = 255;

    protected $fillable = ['organization_id', 'name'];
}
