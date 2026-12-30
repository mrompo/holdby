<?php

namespace Database\Factories;

use App\Infrastructure\Access\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Organization> */
final class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        // No pueden repetirse.
        return ['name' => fn (): string => 'Organización de prueba '.Str::random(8)];
    }
}
