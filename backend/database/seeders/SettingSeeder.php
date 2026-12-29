<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::setMany([
            'store_name' => 'تاون تك',
            'store_name_en' => 'Town Tech',
            'logo_url' => null,
            'phone' => '01001234567',
            'whatsapp' => '201001234567',
            'address' => '12 شارع أحمد عرابي، العتبة، القاهرة',
            'currency' => 'EGP',
            'free_shipping_threshold' => '0',
            'minimum_order_value' => '0',
            'assembly_fee_default' => '300',
            'facebook_url' => 'https://facebook.com/towntech',
            'instagram_url' => 'https://instagram.com/towntech',
            'tiktok_url' => '',
            'delivery_note' => 'التوصيل خلال 2-4 أيام عمل. يتم تأكيد الطلب هاتفيًا قبل الشحن.',
            'hero_image' => null,
            'hero_mobile_image' => null,
            'paymob_enabled' => '0',
        ]);
    }
}
