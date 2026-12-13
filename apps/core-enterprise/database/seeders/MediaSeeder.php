<?php

namespace Database\Seeders;

use App\Models\Media\RateCard;
use Illuminate\Database\Seeder;

class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            ['code' => 'TV-PRIME-30S', 'name' => 'Prime Time TV Commercial (30 Sec)', 'channel' => 'tv', 'unit_label' => 'per 30s spot', 'unit_rate' => 12000.00],
            ['code' => 'RADIO-MORN', 'name' => 'Morning Drive Radio Mention', 'channel' => 'radio', 'unit_label' => 'per mention', 'unit_rate' => 3500.00],
            ['code' => 'LIVE-EVENT', 'name' => 'Full OB Van & YouTube/FB Live Coverage', 'channel' => 'livestream', 'unit_label' => 'per event day', 'unit_rate' => 45000.00],
            ['code' => 'DIG-SPONSOR', 'name' => 'Digital Social & Newsletter Sponsorship', 'channel' => 'digital', 'unit_label' => 'per week', 'unit_rate' => 8000.00],
        ];

        foreach ($rates as $rate) {
            RateCard::updateOrCreate(['code' => $rate['code']], $rate);
        }
    }
}

