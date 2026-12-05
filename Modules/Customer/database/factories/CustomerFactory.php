<?php

namespace Modules\Customer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Customer\Models\Customer;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => fake('fr_FR')->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake('fr_FR')->phoneNumber(),
        ];
    }
}
