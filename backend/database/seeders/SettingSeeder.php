<?php

namespace Database\Seeders;

use App\Models\Setting;
use Database\Seeders\Support\Artwork;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $disk->makeDirectory('settings');

        // Brand logo (dark wordmark on transparent-look white card)
        $logo = Artwork::store('settings', 'logo', function ($im, $w, $h) {
            imagealphablending($im, false);
            imagesavealpha($im, true);
            $transparent = imagecolorallocatealpha($im, 0, 0, 0, 127);
            imagefilledrectangle($im, 0, 0, $w, $h, $transparent);
            imagealphablending($im, true);
            $ink = Artwork::hex($im, '#111318');
            $accent = Artwork::hex($im, '#ff6a2b');
            // mark: rounded dark square with accent chip
            Artwork::roundedRect($im, 28, 34, 118, 124, 22, $ink);
            Artwork::roundedRect($im, 50, 56, 96, 102, 10, $accent);
            Artwork::roundedRect($im, 64, 70, 82, 88, 4, Artwork::hex($im, '#ffffff'));
            Artwork::text($im, 34, 142, 82, $ink, 'TOWN');
            Artwork::text($im, 34, 142, 122, $ink, 'TECH');
            imagefilledellipse($im, 318, 112, 14, 14, $accent);
        }, 400, 160);

        // Default Open Graph image
        $og = Artwork::store('settings', 'og-default', function ($im, $w, $h) {
            Artwork::gradient($im, $w, $h, [17, 19, 24], [34, 39, 52]);
            imagefilledellipse($im, 1020, 130, 520, 520, Artwork::hex($im, '#2a2f3c'));
            imagefilledellipse($im, 1020, 130, 360, 360, Artwork::hex($im, '#343a4a'));
            Artwork::roundedRect($im, 88, 96, 150, 158, 14, Artwork::hex($im, '#ff6a2b'));
            Artwork::text($im, 56, 600, 290, Artwork::hex($im, '#ffffff'), 'TOWN TECH', 'center');
            Artwork::text($im, 24, 600, 356, Artwork::hex($im, '#ff8a55'), 'PC BUILDS & PARTS', 'center');
            Artwork::text($im, 17, 600, 410, Artwork::hex($im, '#aab1c0'), 'EGYPT - EGYPTIAN POUND - TAX INVOICE', 'center');
            Artwork::roundedRect($im, 520, 452, 680, 460, 4, Artwork::hex($im, '#ff6a2b'));
            Artwork::pictogram($im, 'cases', 200, 430, 260, '#ff6a2b', '#5b6375');
            Artwork::pictogram($im, 'gpu', 990, 450, 260, '#ff6a2b', '#5b6375');
        }, 1200, 630);

        // Hero (desktop)
        $hero = Artwork::store('settings', 'hero-desktop', function ($im, $w, $h) {
            Artwork::gradient($im, $w, $h, [15, 17, 22], [31, 36, 48]);
            // soft accent glow
            imagefilledellipse($im, 1220, 220, 760, 760, Artwork::hex($im, '#3a2a25'));
            imagefilledellipse($im, 1220, 220, 560, 560, Artwork::hex($im, '#4a2f27'));
            imagefilledellipse($im, 1220, 220, 360, 360, Artwork::hex($im, '#5c3328'));
            Artwork::pictogram($im, 'cases', 1180, 390, 430, '#ff6a2b', '#0e1015');
            Artwork::pictogram($im, 'gpu', 320, 500, 280, '#ff6a2b', '#5b6375');
            Artwork::text($im, 20, 80, 110, Artwork::hex($im, '#ff8a55'), 'TOWN TECH  /  CAIRO');
            Artwork::text($im, 62, 80, 250, Artwork::hex($im, '#ffffff'), 'BUILD.');
            Artwork::text($im, 62, 80, 335, Artwork::hex($im, '#ffffff'), 'UPGRADE.');
            Artwork::text($im, 62, 80, 420, Artwork::hex($im, '#ff6a2b'), 'PLAY.');
            Artwork::roundedRect($im, 80, 470, 300, 476, 3, Artwork::hex($im, '#ff6a2b'));
            Artwork::text($im, 20, 80, 530, Artwork::hex($im, '#c3c9d6'), 'CUSTOM BUILDS - GENUINE PARTS - WARRANTY');
            imagefilledrectangle($im, 0, $h - 8, $w, $h, Artwork::hex($im, '#ff6a2b'));
        }, 1600, 700);

        // Hero (mobile)
        $heroMobile = Artwork::store('settings', 'hero-mobile', function ($im, $w, $h) {
            Artwork::gradient($im, $w, $h, [15, 17, 22], [31, 36, 48], true);
            imagefilledellipse($im, 560, 300, 600, 600, Artwork::hex($im, '#3a2a25'));
            imagefilledellipse($im, 560, 300, 420, 420, Artwork::hex($im, '#5c3328'));
            Artwork::pictogram($im, 'cases', 560, 330, 400, '#ff6a2b', '#0e1015');
            Artwork::text($im, 20, 64, 110, Artwork::hex($im, '#ff8a55'), 'TOWN TECH  /  CAIRO');
            Artwork::text($im, 54, 64, 650, Artwork::hex($im, '#ffffff'), 'BUILD.');
            Artwork::text($im, 54, 64, 725, Artwork::hex($im, '#ffffff'), 'UPGRADE.');
            Artwork::text($im, 54, 64, 800, Artwork::hex($im, '#ff6a2b'), 'PLAY.');
            Artwork::roundedRect($im, 64, 838, 300, 844, 3, Artwork::hex($im, '#ff6a2b'));
            Artwork::text($im, 18, 64, 892, Artwork::hex($im, '#c3c9d6'), 'CUSTOM BUILDS - GENUINE PARTS - WARRANTY');
            imagefilledrectangle($im, 0, $h - 8, $w, $h, Artwork::hex($im, '#ff6a2b'));
        }, 800, 1000);

        Setting::setMany([
            'store_name' => 'تاون تك',
            'store_name_en' => 'Town Tech',
            'logo_url' => $logo,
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
            'hero_image' => $hero,
            'hero_mobile_image' => $heroMobile,
            'paymob_enabled' => '0',
        ]);
    }
}
