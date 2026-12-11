<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Product;
use Illuminate\Database\Seeder;

class LegacyFeaturedProductsSeeder extends Seeder
{
    public function run(): void
    {
        $client = Client::where('client_code', 'RAJNI')
            ->where('is_active', true)
            ->firstOrFail();

        $featuredSlugs = [
            'classic-red-glass-bangles-set',
            'designer-metal-bangle-set',
            'stone-work-glass-bangles',
            'bridal-gold-finish-set',
        ];

        $count = Product::where('app_client_id', $client->app_client_id)
            ->whereIn('slug', $featuredSlugs)
            ->update(['is_featured' => true]);

        $this->command?->info('Featured '.$count.' Rajni products on the homepage.');
    }
}
