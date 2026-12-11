<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Client;
use Illuminate\Database\Seeder;

class LegacyBranchSeeder extends Seeder
{
    public function run(): void
    {
        $client = Client::where('client_code', 'RAJNI')
            ->where('is_active', true)
            ->firstOrFail();

        $branches = [
            [
                'name' => 'Main Showroom',
                'address' => 'Near Chandni Chowk Metro, Delhi',
                'hours' => '10:00 AM - 8:00 PM',
                'phone' => '+91 80476 60127',
                'map_url' => 'https://www.google.com/maps/search/?api=1&query=Near+Chandni+Chowk+Metro%2C+Delhi',
            ],
            [
                'name' => 'Wholesale Hub',
                'address' => 'Sadar Bazaar, New Delhi',
                'hours' => '9:30 AM - 7:30 PM',
                'phone' => '+91 80476 60127',
                'map_url' => 'https://www.google.com/maps/search/?api=1&query=Sadar+Bazaar%2C+New+Delhi',
            ],
            [
                'name' => 'Retail Outlet',
                'address' => 'Karol Bagh / South Extension, Delhi',
                'hours' => '11:00 AM - 9:00 PM',
                'phone' => '+91 80476 60127',
                'map_url' => 'https://www.google.com/maps/search/?api=1&query=Karol+Bagh+South+Extension%2C+Delhi',
            ],
        ];

        foreach ($branches as $branch) {
            Branch::firstOrCreate(
                ['app_client_id' => $client->app_client_id, 'name' => $branch['name']],
                $branch + ['is_active' => true],
            );
        }

        $this->command?->info('Added legacy branch locations for '.$client->name.'.');
    }
}
