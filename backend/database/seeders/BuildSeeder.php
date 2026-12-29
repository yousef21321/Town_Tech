<?php

namespace Database\Seeders;

use App\Models\Build;
use App\Models\BuildItem;
use App\Models\Product;
use App\Services\BuildService;
use App\Support\Money;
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
                'platform' => 'amd',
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
                'platform' => 'intel',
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
            $build = Build::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'name_en' => $data['slug'] === 'town-tech-gaming-rtx-4060' ? 'TOWN TECH Gaming Build — RTX 4060' : 'TOWN TECH Office Build — Core i5',
                    'description' => $data['description'],
                    'description_en' => $data['slug'] === 'town-tech-gaming-rtx-4060'
                        ? 'A ready-to-use gaming build with an AMD Ryzen 5 7600, MSI B650M DDR5 motherboard, Corsair Vengeance 16GB DDR5-6000 memory, Gigabyte RTX 4060 EAGLE OC 8GB, Kingston NV2 1TB NVMe storage, Cooler Master 650W Bronze power supply, MSI MAG Forge M100A case, DeepCool AK400 cooler and Samsung Odyssey G4 25-inch 240Hz monitor. The build is assembled and tested before delivery.'
                        : 'A quiet everyday build for work, study and multitasking with an Intel Core i5-13400F, ASUS Prime B760M-K D4 motherboard, Kingston FURY Beast 16GB DDR4 memory, Kingston NV2 1TB NVMe storage, Cooler Master MWE 650 Bronze power supply, MSI MAG Forge M100A case and DeepCool AK400 cooler. It can be upgraded with a dedicated graphics card later.',
                    'platform' => $data['platform'],
                    'image_path' => null,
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
