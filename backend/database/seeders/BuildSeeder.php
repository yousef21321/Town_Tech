<?php

namespace Database\Seeders;

use App\Models\Build;
use App\Models\BuildItem;
use App\Models\Product;
use App\Services\BuildService;
use App\Support\Money;
use Database\Seeders\Support\Artwork;
use Illuminate\Database\Seeder;

class BuildSeeder extends Seeder
{
    public function run(): void
    {
        /** @var BuildService $service */
        $service = app(BuildService::class);

        $builds = [
            [
                'slug' => 'town-tech-gaming-rtx-4060',
                'name' => 'تجميعة تاون تك جيمنج — RTX 4060',
                'description' => "تجميعة جيمنج متكاملة جاهزة للتشغيل فورًا: معالج AMD Ryzen 5 7600 مع مذربورد MSI B650M DDR5 ورام Corsair Vengeance DDR5 16GB بسرعة 6000MHz، وكارت شاشة Gigabyte RTX 4060 EAGLE OC 8GB، وهارد Kingston NV2 1TB NVMe، وباور Cooler Master 650W Bronze، وكيس MSI MAG Forge M100A مع مبرد DeepCool AK400، بالإضافة إلى شاشة Samsung Odyssey G4 25 بوصة 240Hz.\n\nالتجميعة بتتبني وتتختبر بالكامل في معمل تاون تك قبل التسليم، والسعر شامل التجميع والاختبار وتنزيل تعريفات القطع. كل قطعة عليها ضمان الوكيل المعتمد.",
                'use_case' => 'gaming',
                'assembly_fee_egp' => 0,
                'discount_egp' => 1800,
                'is_featured' => true,
                'sort_order' => 1,
                'image' => ['title' => 'GAMING BUILD', 'sub' => 'RYZEN 5 7600 + RTX 4060 + 25" 240HZ', 'color' => '#ff6a2b', 'bg1' => '#161922', 'bg2' => '#2a1e1a'],
                'items' => [
                    ['cpu', 'amd-ryzen-5-7600', 1],
                    ['motherboard', 'msi-pro-b650m-a-wifi', 1],
                    ['ram', 'corsair-vengeance-rgb-ddr5-16gb-6000', 1],
                    ['gpu', 'gigabyte-geforce-rtx-4060-eagle-oc-8g', 1],
                    ['storage', 'kingston-nv2-1tb-nvme-ssd', 1],
                    ['psu', 'cooler-master-mwe-650-bronze-v2', 1],
                    ['case', 'msi-mag-forge-m100a', 1],
                    ['cooler', 'deepcool-ak400', 1],
                    ['monitor', 'samsung-odyssey-g4-25-240hz', 1],
                ],
            ],
            [
                'slug' => 'town-tech-office-core-i5',
                'name' => 'تجميعة تاون تك أوفيس — Core i5',
                'description' => "تجميعة مكتبية سريعة وهادية للعمل والدراسة والاستخدام اليومي: معالج Intel Core i5-13400F بعشرة أنوية مع مذربورد ASUS Prime B760M-K D4 ورام Kingston FURY Beast DDR4 16GB وهارد Kingston NV2 1TB NVMe، مع باور Cooler Master MWE 650 Bronze وكيس MSI MAG Forge M100A ومبرد DeepCool AK400.\n\nمناسبة للبرامج المكتبية والمتصفح وتعدد المهام، وقابلة للتطوير بإضافة كارت شاشة منفصل في أي وقت. السعر شامل التجميع والاختبار وتنزيل الويندوز والتعريفات.",
                'use_case' => 'office',
                'assembly_fee_egp' => 0,
                'discount_egp' => 600,
                'is_featured' => true,
                'sort_order' => 2,
                'image' => ['title' => 'OFFICE BUILD', 'sub' => 'CORE I5-13400F + 16GB + 1TB NVME', 'color' => '#38bdf8', 'bg1' => '#121821', 'bg2' => '#142532'],
                'items' => [
                    ['cpu', 'intel-core-i5-13400f', 1],
                    ['motherboard', 'asus-prime-b760m-k-d4', 1],
                    ['ram', 'kingston-fury-beast-ddr4-16gb-3200', 1],
                    ['storage', 'kingston-nv2-1tb-nvme-ssd', 1],
                    ['psu', 'cooler-master-mwe-650-bronze-v2', 1],
                    ['case', 'msi-mag-forge-m100a', 1],
                    ['cooler', 'deepcool-ak400', 1],
                ],
            ],
        ];

        foreach ($builds as $data) {
            $image = Artwork::store('builds', $data['slug'], function ($im, $w, $h) use ($data) {
                $img = $data['image'];
                Artwork::gradient($im, $w, $h, sscanf($img['bg1'], '#%02x%02x%02x'), sscanf($img['bg2'], '#%02x%02x%02x'), false);
                imagefilledellipse($im, 980, 180, 560, 560, Artwork::hex($im, $img['bg2']));
                imagefilledellipse($im, 980, 180, 380, 380, Artwork::hex($im, '#2a3140'));
                Artwork::pictogram($im, 'cases', 960, 420, 420, $img['color'], '#0e1015');
                Artwork::pictogram($im, 'gpu', 250, 600, 230, $img['color'], '#5b6375');
                Artwork::text($im, 18, 90, 130, Artwork::hex($im, $img['color']), 'TOWN TECH  /  READY TO PLAY');
                Artwork::text($im, 58, 90, 260, Artwork::hex($im, '#ffffff'), $img['title']);
                Artwork::wrapText($im, 20, 90, 330, Artwork::hex($im, '#c3c9d6'), $img['sub'], 560, 36);
                Artwork::roundedRect($im, 90, 430, 330, 437, 3, Artwork::hex($im, $img['color']));
                Artwork::text($im, 17, 90, 492, Artwork::hex($im, '#9aa3b5'), 'ASSEMBLED, TESTED & WARRANTY INCLUDED');
            }, 1200, 800);

            $build = Build::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'image_path' => $image,
                    'use_case' => $data['use_case'],
                    'status' => 'published',
                    'assembly_fee_egp' => Money::decimal($data['assembly_fee_egp']),
                    'discount_egp' => Money::decimal($data['discount_egp']),
                    'is_featured' => $data['is_featured'],
                    'sort_order' => $data['sort_order'],
                ]
            );

            $build->items()->delete();
            foreach ($data['items'] as [$slot, $slug, $qty]) {
                $product = Product::where('slug', $slug)->firstOrFail();
                $unit = $service->itemPricePiasters($product);
                BuildItem::create([
                    'build_id' => $build->id,
                    'product_id' => $product->id,
                    'slot' => $slot,
                    'quantity' => $qty,
                    'unit_price_egp' => Money::fromPiasters($unit),
                ]);
            }
            $service->recompute($build);
        }
    }
}
