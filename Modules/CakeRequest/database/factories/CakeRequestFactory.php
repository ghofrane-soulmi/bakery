<?php

namespace Modules\CakeRequest\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\CakeRequest\Enums\CakeRequestStatus;
use Modules\CakeRequest\Models\CakeRequest;
use Modules\Customer\Models\Customer;

/** @extends Factory<CakeRequest> */
class CakeRequestFactory extends Factory
{
    protected $model = CakeRequest::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'occasion' => fake()->randomElement(['Anniversaire', 'Mariage', 'Baptême', 'Départ en retraite']),
            'servings' => fake()->numberBetween(4, 60),
            'flavors' => fake()->randomElement(['Chocolat noir et framboise', 'Vanille, fraises', 'Praliné noisette']),
            'desired_date' => now()->addDays(fake()->numberBetween(4, 30)),
            'budget' => fake()->randomElement([null, 45, 80, 150]),
            'status' => CakeRequestStatus::New,
        ];
    }
}
