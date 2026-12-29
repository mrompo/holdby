<?php

namespace Database\Factories;

use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Person> */
final class PersonFactory extends Factory
{
    protected $model = Person::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => 'Persona de prueba',
            'email' => fn (): string => Str::lower(Str::random(12)).'@example.com',
            'password' => 'contraseña-de-prueba',
        ];
    }
}
