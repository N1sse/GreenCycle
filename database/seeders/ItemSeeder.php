<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        Item::updateOrCreate(
            ['name' => 'Agua revitalizante'],
            [
                'price' => 20,
                'effect_type' => 'heal',
                'duration_minutes' => null,
            ]
        );
    }
}
