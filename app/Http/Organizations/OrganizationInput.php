<?php

declare(strict_types=1);

namespace App\Http\Organizations;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** La validación de los formularios de organizaciones. Cada formulario tiene sus errores aparte. */
final class OrganizationInput
{
    private const string UNUSABLE = 'Ese texto tiene caracteres que no se pueden usar.';

    /** Sin caracteres de control. Tampoco pasa lo que no es UTF-8, que PostgreSQL rechaza con un error. */
    private const string PRINTABLE = 'regex:/\A[^\p{Cc}]+\z/u';

    /**
     * @param  array<string, string>  $fields  Qué pedir si falta cada campo, por nombre. Los que acaban en «email» son correos.
     * @return array<string, string>
     */
    public static function validate(Request $request, string $bag, array $fields): array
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
            throw $exception->errorBag($bag)->redirectTo(route('organizations'));
        }

        return $data;
    }

    /** Lo que se veía al abrir el formulario, para no pisar un cambio de otra persona. */
    public static function seen(Request $request, string $input, string $bag, string $field): string
    {
        $value = $request->input($input) ?? '';

        // Solo a mano puede llegar otra cosa, como una lista.
        if (! is_string($value)) {
            throw self::reject($bag, $field, 'No se ha podido comprobar qué había antes. Vuelve a enviar el formulario.');
        }

        return $value;
    }

    public static function reject(string $bag, string $field, string $message): ValidationException
    {
        return ValidationException::withMessages([$field => $message])->errorBag($bag)->redirectTo(route('organizations'));
    }
}
