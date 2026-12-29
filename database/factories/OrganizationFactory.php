<?php

namespace Database\Factories;

use App\Infrastructure\Access\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Organization> */
final class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Organización de prueba'];
    }
}
