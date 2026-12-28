<?php

namespace Database\Seeders;

use App\Models\MainCategory;
use Database\Seeders\Support\Artwork;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /** Shared palette so product/category artwork matches its department. */
    public const CATEGORIES = [
        ['slug' => 'processors', 'name' => 'المعالجات', 'name_en' => 'Processors', 'kind' => 'cpu', 'accent' => '#ff6a2b', 'description' => 'معالجات AMD و Intel بأحدث الأجيال لتجميعة قوية للألعاب والعمل والتصميم.'],
        ['slug' => 'motherboards', 'name' => 'المذربوردات', 'name_en' => 'Motherboards', 'kind' => 'motherboard', 'accent' => '#3b82f6', 'description' => 'مذربوردات AM5 و LGA1700 من أفضل الماركات، بمنافذ M.2 وواي فاي و DDR4 أو DDR5.'],
        ['slug' => 'memory', 'name' => 'الرامات', 'name_en' => 'Memory', 'kind' => 'memory', 'accent' => '#8b5cf6', 'description' => 'رامات DDR4 و DDR5 بسرعات عالية وأحجام تناسب التصميم والألعاب والاستخدام اليومي.'],
        ['slug' => 'graphics-cards', 'name' => 'كروت الشاشة', 'name_en' => 'Graphics Cards', 'kind' => 'gpu', 'accent' => '#ef4444', 'description' => 'كروت شاشة لأقوى الألعاب والرندر، بذاكرة VRAM كافية ودعم أحدث التقنيات.'],
        ['slug' => 'storage', 'name' => 'وحدات التخزين', 'name_en' => 'Storage', 'kind' => 'storage', 'accent' => '#10b981', 'description' => 'هاردات SSD من نوع NVMe و SATA بسرعات قراءة عالية ومساحات تخزين كبيرة.'],
        ['slug' => 'power-supplies', 'name' => 'الباور سبلاي', 'name_en' => 'Power Supplies', 'kind' => 'power-supplies', 'accent' => '#f59e0b', 'description' => 'مزودات طاقة موثوقة بشهادات 80 PLUS وقدرات وات مناسبة لكل تجميعة.'],
        ['slug' => 'cases', 'name' => 'الكيسات', 'name_en' => 'Cases', 'kind' => 'cases', 'accent' => '#06b6d4', 'description' => 'كيسات بتصميمات عصرية وتهوية ممتازة تدعم مختلف مقاسات المذربوردات والكروت.'],
        ['slug' => 'cooling', 'name' => 'التبريد', 'name_en' => 'Cooling', 'kind' => 'cooling', 'accent' => '#14b8a6', 'description' => 'مبردات هوائية ومائية للحفاظ على درجات حرارة منخفضة وأداء ثابت.'],
        ['slug' => 'monitors', 'name' => 'الشاشات', 'name_en' => 'Monitors', 'kind' => 'monitors', 'accent' => '#6366f1', 'description' => 'شاشات جيمنج ومكتبية بدقات مختلفة ومعدلات تحديث عالية.'],
        ['slug' => 'keyboards', 'name' => 'الكيبوردات', 'name_en' => 'Keyboards', 'kind' => 'keyboards', 'accent' => '#ec4899', 'description' => 'كيبوردات ميكانيكية ومكتبية للجيمنج والكتابة اليومية.'],
        ['slug' => 'mice', 'name' => 'الماوسات', 'name_en' => 'Mice', 'kind' => 'mice', 'accent' => '#84cc16', 'description' => 'ماوسات جيمنج بدقة استشعار عالية وتصميم مريح.'],
        ['slug' => 'laptops', 'name' => 'اللابتوبات', 'name_en' => 'Laptops', 'kind' => 'default', 'accent' => '#64748b', 'description' => 'لابتوبات للدراسة والعمل والألعاب من ماركات عالمية.'],
        ['slug' => 'desktops', 'name' => 'أجهزة مكتبية', 'name_en' => 'Desktop PCs', 'kind' => 'cases', 'accent' => '#0ea5e9', 'description' => 'أجهزة كمبيوتر متكاملة جاهزة للاستخدام المكتبي والمنزلي.'],
        ['slug' => 'networking', 'name' => 'الشبكات', 'name_en' => 'Networking', 'kind' => 'default', 'accent' => '#a855f7', 'description' => 'راوترات ومقسمات شبكة ومحولات واي فاي لتغطية منزلك أو مكتبك.'],
        ['slug' => 'accessories', 'name' => 'الإكسسوارات', 'name_en' => 'Accessories', 'kind' => 'default', 'accent' => '#eab308', 'description' => 'إكسسوارات وملحقات متنوعة لتكملة تجهيزاتك.'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $i => $c) {
            $image = Artwork::store('categories', $c['slug'], function ($im, $w, $h) use ($c) {
                $tint = self::lighten($c['accent'], 0.88);
                imagefilledrectangle($im, 0, 0, $w, $h, Artwork::hex($im, $tint));
                imagefilledellipse($im, $w - 40, 40, 380, 380, Artwork::hex($im, self::lighten($c['accent'], 0.78)));
                Artwork::pictogram($im, $c['kind'], (int) ($w / 2), (int) ($h / 2) - 55, 250, $c['accent']);
                Artwork::text($im, 27, (int) ($w / 2), $h - 62, Artwork::hex($im, '#1b1f27'), strtoupper($c['name_en']), 'center');
                Artwork::roundedRect($im, (int) ($w / 2) - 34, $h - 42, (int) ($w / 2) + 34, $h - 36, 3, Artwork::hex($im, $c['accent']));
            }, 800, 600);

            MainCategory::updateOrCreate(
                ['slug' => $c['slug']],
                [
                    'name' => $c['name'],
                    'name_en' => $c['name_en'],
                    'description' => $c['description'],
                    'image_url' => $image,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );

            // A couple of useful subtypes for the slot categories used by the builder.
            $types = match ($c['slug']) {
                'processors' => [['معالجات AMD', 'AMD Processors'], ['معالجات Intel', 'Intel Processors']],
                'graphics-cards' => [['كروت NVIDIA', 'NVIDIA Graphics Cards'], ['كروت AMD', 'AMD Graphics Cards']],
                'storage' => [['SSD NVMe', 'NVMe SSDs'], ['SSD SATA', 'SATA SSDs']],
                'memory' => [['ذاكرة DDR5', 'DDR5 Memory'], ['ذاكرة DDR4', 'DDR4 Memory']],
                default => [],
            };
            foreach ($types as $ti => $t) {
                \App\Models\ProductType::updateOrCreate(
                    ['main_category_id' => MainCategory::where('slug', $c['slug'])->value('id'), 'name' => $t[0]],
                    [
                        'name_en' => $t[1],
                        'slug' => \Illuminate\Support\Str::slug($t[1]),
                        'is_active' => true,
                        'sort_order' => $ti + 1,
                    ]
                );
            }
        }
    }

    public static function lighten(string $hex, float $amount): string
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $mix = fn ($c) => (int) round($c + (255 - $c) * $amount);
        return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
    }
}
