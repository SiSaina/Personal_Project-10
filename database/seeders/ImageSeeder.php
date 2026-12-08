<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (\App\Models\Product::doesntHave('images')->get() as $product) {
            $product->images()->create(['url' => '/catalogue/bose_headphone_image.png']);
        }
    }
}
