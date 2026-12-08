<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RealisticCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        // Illustrative NZD prices, not verified retailer listings or specifications.
        $catalogue = [
            ['Wireless Over Ear Headphones', 'Audio', 'Comfortable wireless headphones with cushioned ear cups, clear sound and a rechargeable battery for everyday listening.', 149.00, 119.00, 'bose_headphone_image.png'],
            ['Wireless Earbuds with Charging Case', 'Audio', 'Compact wireless earbuds with touch controls and a pocket sized charging case for music and calls on the go.', 89.00, 69.00, 'apple_earphone_image.png'],
            ['Portable Bluetooth Speaker', 'Audio', 'A portable rechargeable speaker for music at home or outdoors, with simple wireless pairing and easy volume controls.', 79.00, 59.00, 'jbl_soundbox_image.png'],
            ['Everyday 15 Inch Laptop', 'Computers', 'A practical laptop for study, web browsing and office work, with a full keyboard and a clear display.', 899.00, 799.00, 'asus_laptop_image.png'],
            ['Lightweight Study Laptop', 'Computers', 'A lightweight laptop for lectures, writing and video calls. Its compact design makes it easy to carry between classes.', 1199.00, 1099.00, 'macbook_image.png'],
            ['Digital Camera Starter Kit', 'Cameras', 'A digital camera kit for learning photography and capturing everyday moments, with a comfortable grip and straightforward controls.', 749.00, 699.00, 'cannon_camera_image.png'],
            ['Home Gaming Console', 'Gaming', 'A home console for playing games and enjoying entertainment on your television. Includes one wireless controller.', 799.00, 749.00, 'playstation_image.png'],
            ['Wireless Game Controller', 'Gaming', 'A rechargeable wireless controller with responsive buttons and a comfortable grip for long gaming sessions.', 99.00, 79.00, 'md_controller_image.png'],
            ['Compact Home Projector', 'Home Entertainment', 'A compact projector for films, presentations and casual gaming. Connect a compatible device to enjoy a larger picture.', 349.00, 299.00, 'projector_image.png'],
            ['Everyday On Ear Headphones', 'Audio', 'Lightweight on ear headphones with soft padding and simple controls, designed for daily music, podcasts and calls.', 69.00, 49.00, 'bose_headphone_image.png'],
        ];
        DB::transaction(function () use ($catalogue) {
            $existing = Product::orderBy('id')->get();
            for ($index = 0; $index < max(count($catalogue), $existing->count()); $index++) {
                [$name, $category, $description, $price, $offer, $image] = $catalogue[$index % count($catalogue)];
                $edition = intdiv($index, count($catalogue));
                if ($edition > 0) {
                    $name .= ' - Edition '.($edition + 1);
                }
                $record = $existing->get($index) ?? Product::firstOrNew(['name' => $name]);
                $record->fill([
                    'name' => $name, 'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'description' => $description, 'price' => $price, 'offer_price' => $offer,
                    'date' => '2026-12-08',
                ]);
                if (! $record->exists) {
                    $record->stock_quantity = 25;
                }
                $record->save();
                $record->images()->updateOrCreate(['id' => $record->images()->min('id')], ['url' => '/catalogue/'.$image]);
            }
        });
    }
}
