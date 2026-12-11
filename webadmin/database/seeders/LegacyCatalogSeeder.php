<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Client;
use App\Models\Gallery;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LegacyCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $client = Client::where('is_active', true)->firstOrFail();
        $clientId = $client->app_client_id;
        $categories = [
            ['Glass Bangles', 'glass-bangles', 'Classic colorful glass bangles in 50+ shades. Lightweight, traditional and perfect for everyday ethnic wear and festivals.', 'photo-1605100804763-247f67b3557e'],
            ['Metal Bangles', 'metal-bangles', 'Durable alloy and metal bangles with gold and silver finish, for daily wear and party looks.', 'photo-1611591437281-460bfbe1220a'],
            ['Lac Bangles', 'lac-bangles', 'Handcrafted lac bangles with traditional artistry in festive colors.', 'photo-1535632066927-ab7c9ab60908'],
            ['Designer Collection', 'designer-collection', 'Trendy designs with stone work, dotted patterns and modern aesthetics.', 'photo-1515562141207-7a88fb7ce338'],
            ['Bridal Sets', 'bridal-sets', 'Complete bridal bangle sets with rich gold finish and traditional motifs.', 'photo-1599643478518-a784e5dc4c8f'],
            ['Velvet & Fancy', 'velvet-fancy', 'Soft velvet-touch and fancy glass and metal combinations, elegant and comfortable.', 'photo-1602173574767-37ac01994b2a'],
        ];
        $categoryIds = [];
        DB::transaction(function () use ($categories, $clientId, &$categoryIds): void {
            foreach ($categories as [$name, $slug, $description, $image]) {
                $category = Category::updateOrCreate(['app_client_id' => $clientId, 'slug' => $slug], [
                    'name' => $name, 'description' => $description,
                    'image' => "https://images.unsplash.com/{$image}?w=700&q=80", 'image_link_type' => 1,
                    'is_active' => true, 'is_published' => true,
                ]);
                $categoryIds[$slug] = $category->id;
            }

            $products = [
                ['Classic Red Glass Bangles Set', 'classic-red-glass-bangles-set', 90, 'Box', 'glass-bangles', 'photo-1605100804763-247f67b3557e', 'Festive traditional red glass bangles.'],
                ['Designer Metal Bangle Set', 'designer-metal-bangle-set', 180, 'Box', 'metal-bangles', 'photo-1611591437281-460bfbe1220a', 'Gold-finish designer metal bangles.'],
                ['Stone Work Glass Bangles', 'stone-work-glass-bangles', 65, 'Box', 'designer-collection', 'photo-1515562141207-7a88fb7ce338', 'Glass bangles with elegant stone work.'],
                ['Bridal Gold Finish Set', 'bridal-gold-finish-set', 450, 'Set', 'bridal-sets', 'photo-1599643478518-a784e5dc4c8f', 'A statement gold-finish bridal bangle set.'],
                ['Lac Handcrafted Bangles', 'lac-handcrafted-bangles', 120, 'Set', 'lac-bangles', 'photo-1535632066927-ab7c9ab60908', 'Traditional handcrafted lac bangles.'],
                ['Fancy Dotted Glass Set', 'fancy-dotted-glass-set', 35, 'Dozen', 'glass-bangles', 'photo-1611652022419-a9419f74343d', 'Colorful dotted glass bangles for daily wear.'],
                ['Velvet Glass Bangles', 'velvet-glass-bangles', 115, 'Box', 'velvet-fancy', 'photo-1602173574767-37ac01994b2a', 'Elegant velvet-finish glass bangles.'],
                ['Heart Shape Designer Bangles', 'heart-shape-designer-bangles', 200, 'Box', 'metal-bangles', 'photo-1605100804763-247f67b3557e', 'Unique heart-shape designer bangles.'],
            ];
            foreach ($products as [$name, $slug, $price, $unit, $category, $image, $description]) {
                Product::updateOrCreate(['app_client_id' => $clientId, 'slug' => $slug], [
                    'category_id' => $categoryIds[$category], 'name' => $name, 'description' => $description,
                    'price' => $price, 'unit' => $unit,
                    'image' => "https://images.unsplash.com/{$image}?w=700&q=80", 'image_link_type' => 1,
                    'is_active' => true, 'is_published' => true,
                ]);
            }

            $gallery = [
                ['Gold Finish Metal', 'Gold Finish', 'photo-1605100804763-247f67b3557e'],
                ['Vibrant Glass Sets', 'Colorful', 'photo-1515562141207-7a88fb7ce338'],
                ['Bridal Grandeur', 'Bridal', 'photo-1599643478518-a784e5dc4c8f'],
                ['Designer Stacks', 'Designer', 'photo-1611652022419-a9419f74343d'],
                ['Complete Bridal Sets', 'Bridal Collection', 'photo-1602173574767-37ac01994b2a'],
                ['Handcrafted Lac', 'Lac', 'photo-1535632066927-ab7c9ab60908'],
                ['Daily Wear', 'Daily', 'photo-1611591437281-460bfbe1220a'],
            ];
            foreach ($gallery as $index => [$title, $alt, $image]) {
                Gallery::updateOrCreate(['app_client_id' => $clientId, 'title' => $title], [
                    'alt_text' => $alt, 'image' => "https://images.unsplash.com/{$image}?w=700&q=80", 'image_link_type' => 1,
                    'sort_order' => $index + 1, 'is_active' => true,
                ]);
            }
        });
        $this->command?->info('Catalog seeded for '.$client->name.': '.Category::where('app_client_id', $clientId)->count().' categories, '.Product::where('app_client_id', $clientId)->count().' products, '.Gallery::where('app_client_id', $clientId)->count().' gallery images.');
    }
}
