<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Database\Seeders\CatalogSeeder;
use Modules\Content\Database\Seeders\ContentSeeder;
use Modules\Order\Database\Seeders\OpeningHoursSeeder;
use Modules\Order\Database\Seeders\OrderSeeder;
use Modules\Oven\Database\Seeders\OvenSeeder;
use Modules\User\Database\Seeders\UserSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CatalogSeeder::class,
            OvenSeeder::class,
            ContentSeeder::class,
            OpeningHoursSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
