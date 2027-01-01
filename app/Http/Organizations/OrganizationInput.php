<?php

declare(strict_types=1);

namespace App\Http\Organizations;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * La validación de los formularios de administración. Cada formulario tiene sus errores aparte y, si se
 * rechaza, vuelve a su página: la de organizaciones salvo que se diga otra.
 */
final class OrganizationInput
{
    public const string UNUSABLE = 'Ese texto tiene caracteres que no se pueden usar.';

    /** Sin caracteres de control. Tampoco pasa lo que no es UTF-8, que PostgreSQL rechaza con un error. */
    public const string PRINTABLE = 'regex:/\A[^\p{Cc}]+\z/u';

    /**
     * @param  array<string, string>  $fields  Qué pedir si falta cada campo, por nombre. Los que acaban en «email» son correos.
     * @return array<string, string>
     */
    public static function validate(Request $request, string $bag, array $fields, ?string $back = null): array
    {
        $rules = [];
        $messages = [];

        foreach ($fields as $field => $missing) {
            $isEmail = str_ends_with($field, 'email');
            $rules[$field] = ['bail', 'required', 'string', 'max:'.($isEmail ? 254 : 100), self::PRINTABLE];
            $messages["{$field}.required"] = $messages["{$field}.string"] = $missing;
            $messages["{$field}.max"] = 'Es demasiado largo.';
            $messages["{$field}.regex"] = self::UNUSABLE;

            if ($isEmail) {
                $rules[$field][] = 'email';
                $messages["{$field}.email"] = 'Escribe un correo válido.';
            }
        }

        try {
            /** @var array<string, string> $data */
            $data = Validator::make($request->only(array_keys($fields)), $rules, $messages)->validate();
        } catch (ValidationException $exception) {
            throw $exception->errorBag($bag)->redirectTo($back ?? route('organizations'));
        }

        return $data;
    }

    /** Lo que se veía al abrir el formulario, para no pisar un cambio de otra persona. */
    public static function seen(Request $request, string $input, string $bag, string $field, ?string $back = null): string
    {
        $value = $request->input($input) ?? '';

        // Solo a mano puede llegar otra cosa, como una lista.
        if (! is_string($value)) {
            throw self::reject($bag, $field, 'No se ha podido comprobar qué había antes. Vuelve a enviar el formulario.', $back);
        }

        return $value;
    }

    public static function reject(string $bag, string $field, string $message, ?string $back = null): ValidationException
    {
        return ValidationException::withMessages([$field => $message])->errorBag($bag)->redirectTo($back ?? route('organizations'));
    }

    /**
     * Las áreas marcadas, como números. Sin ninguna marcada el navegador no envía el campo.
     *
     * @return list<int>
     */
    public static function areaIds(Request $request, string $input, string $bag, ?string $back = null): array
    {
        return self::ids($request->input($input))
            ?? throw self::reject($bag, 'areas', 'No se han podido leer las áreas. Vuelve a marcarlas.', $back);
    }

    /**
     * Los identificadores de una lista de casillas, o nada si no se entiende: solo a mano puede llegar otra cosa.
     *
     * @return list<int>|null
     */
    public static function ids(mixed $values): ?array
    {
        if ($values !== null && ! is_array($values)) {
            return null;
        }

        $ids = [];

        foreach ($values ?? [] as $value) {
            $ids[] = self::id($value) ?? 0;
        }

        // Ninguna fila tiene el cero: es el valor que no se entiende.
        return in_array(0, $ids, true) ? null : array_values(array_unique($ids));
    }

    /** Un identificador, o nada si no lo es. Hasta 18 cifras: más no caben en la base de datos. */
    public static function id(mixed $value): ?int
    {
        return is_string($value) && preg_match('/\A[0-9]{1,18}\z/', $value) === 1 ? (int) $value : null;
    }
}
