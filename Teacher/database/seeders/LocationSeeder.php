<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'ঢাকা' => [
                'মিরপুর', 'ধানমন্ডি', 'উত্তরা', 'ফার্মগেট', 'গুলশান',
                'বনানী', 'মোহাম্মদপুর', 'মতিঝিল', 'পুরান ঢাকা', 'বাড্ডা', 'খিলগাঁও',
            ],
            'চট্টগ্রাম' => [
                'জিইসি মোড়', 'পাঁচলাইশ', 'হালিশহর', 'আগ্রাবাদ', 'চকবাজার', 'খুলশী',
            ],
            'রাজশাহী' => [
                'বোয়ালিয়া', 'মতিহার', 'রাজপাড়া', 'উপশহর', 'কাজলা',
            ],
            'সিলেট' => [
                'জিন্দাবাজার', 'আম্বরখানা', 'কুমারপাড়া', 'টিলাগড়', 'শিবগঞ্জ',
            ],
            'খুলনা' => [
                'সোনাডাঙ্গা', 'খালিশপুর', 'ডাউনটাউন', 'বটিয়াঘাটা',
            ],
            'বরিশাল' => [
                'বান্দ রোড', 'নথুল্লাবাদ', 'রূপাতলী',
            ],
        ];

        $order = 0;
        foreach ($data as $city => $thanas) {
            foreach ($thanas as $thana) {
                Location::query()->updateOrCreate(
                    ['city' => $city, 'thana' => $thana],
                    ['is_active' => true, 'sort_order' => $order++]
                );
            }
        }
    }
}
