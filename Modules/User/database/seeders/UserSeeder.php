<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\User\Enums\UserRole;
use Modules\User\Models\User;

/** One demo account per role. Password for all: SEED_USER_PASSWORD, "password" locally. */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Camille Admin', 'email' => 'admin@atelier-doree.test', 'role' => UserRole::Admin],
            ['name' => 'Louis Boulanger', 'email' => 'boulanger@atelier-doree.test', 'role' => UserRole::Baker],
            ['name' => 'Inès Vendeuse', 'email' => 'vendeur@atelier-doree.test', 'role' => UserRole::Staff],
        ];

        $password = env('SEED_USER_PASSWORD') ?: 'password';

        if ($password === 'password' && app()->isProduction()) {
            throw new \RuntimeException('Set SEED_USER_PASSWORD before seeding in production.');
        }

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [...$account, 'password' => $password, 'email_verified_at' => now()],
            );
        }
    }
}
