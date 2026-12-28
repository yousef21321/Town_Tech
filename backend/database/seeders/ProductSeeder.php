<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\ProductVariant;
use Database\Seeders\Support\Artwork;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Exactly 12 real PC parts with real specifications (prices in EGP).
     */
    public const PRODUCTS = [
        [
            'category' => 'processors', 'brand' => 'amd', 'type' => 'AMD Processors',
            'name' => 'معالج AMD Ryzen 5 7600', 'name_en' => 'AMD Ryzen 5 7600',
            'slug' => 'amd-ryzen-5-7600', 'sku' => 'AMD-R5-7600',
            'price' => 10000, 'build_price' => 9000, 'compare_at' => 10800,
            'stock' => 12, 'low_stock_alert' => 3, 'warranty' => 36,
            'specs_line' => 'AM5 - 6 CORES / 12 THREADS - UP TO 5.1 GHZ',
            'description' => 'معالج AMD Ryzen 5 7600 بستة أنوية و12 خيط، مبني على معمارية Zen 4 ومقبس AM5. أداء ممتاز للألعاب والاستخدام اليومي مع كارت شاشة مدمج وكفاءة عالية في استهلاك الطاقة.',
            'description_en' => 'AMD Ryzen 5 7600 processor with 6 cores and 12 threads on the AM5 platform (Zen 4). Great gaming and everyday performance with integrated graphics and 65W TDP.',
            'attributes' => [
                'socket' => 'AM5', 'cores' => 6, 'threads' => 12, 'base_clock_ghz' => 3.8,
                'boost_clock_ghz' => 5.1, 'tdp_watts' => 65, 'integrated_graphics' => 'AMD Radeon Graphics',
                'supported_ram_type' => 'DDR5',
            ],
        ],
        [
            'category' => 'processors', 'brand' => 'intel', 'type' => 'Intel Processors',
            'name' => 'معالج Intel Core i5-13400F', 'name_en' => 'Intel Core i5-13400F',
            'slug' => 'intel-core-i5-13400f', 'sku' => 'INT-I5-13400F',
            'price' => 9500, 'build_price' => 8700, 'compare_at' => 10200,
            'stock' => 10, 'low_stock_alert' => 3, 'warranty' => 36,
            'specs_line' => 'LGA1700 - 10 CORES / 16 THREADS - UP TO 4.6 GHZ',
            'description' => 'معالج Intel Core i5-13400F بعشرة أنوية و16 خيط (6 أداء + 4 كفاءة) ومقبس LGA1700. خيار ممتاز لتجميعات الألعاب والمكتبية مع كارت شاشة منفصل.',
            'description_en' => 'Intel Core i5-13400F with 10 cores (6P + 4E) and 16 threads, LGA1700 socket, up to 4.6 GHz. A great value gaming and office CPU paired with a dedicated graphics card.',
            'attributes' => [
                'socket' => 'LGA1700', 'cores' => 10, 'threads' => 16, 'base_clock_ghz' => 2.5,
                'boost_clock_ghz' => 4.6, 'tdp_watts' => 65, 'integrated_graphics' => 'No',
                'supported_ram_type' => 'DDR4, DDR5',
            ],
        ],
        [
            'category' => 'motherboards', 'brand' => 'msi', 'type' => null,
            'name' => 'مذربورد MSI PRO B650M-A WIFI', 'name_en' => 'MSI PRO B650M-A WIFI',
            'slug' => 'msi-pro-b650m-a-wifi', 'sku' => 'MSI-B650M-A-WIFI',
            'price' => 7500, 'build_price' => 6800, 'compare_at' => 8000,
            'stock' => 8, 'low_stock_alert' => 3, 'warranty' => 36,
            'specs_line' => 'AM5 - MICRO-ATX - DDR5 - WIFI 6E',
            'description' => 'مذربورد MSI PRO B650M-A WIFI بمقاس Micro-ATX ومقبس AM5، تدعم رامات DDR5 بسرعة تصل إلى 6400 ميجاهرتز ومنفذين M.2 مع واي فاي 6E وشبكة 2.5G.',
            'description_en' => 'MSI PRO B650M-A WIFI Micro-ATX motherboard for AM5 processors with DDR5 support up to 6400 MHz, two M.2 slots, Wi-Fi 6E and 2.5G LAN.',
            'attributes' => [
                'socket' => 'AM5', 'chipset' => 'AMD B650', 'form_factor' => 'Micro-ATX', 'ram_type' => 'DDR5',
                'ram_slots' => 4, 'max_ram_gb' => 128, 'max_ram_speed_mhz' => 6400, 'm2_slots' => 2,
                'sata_ports' => 4, 'pcie_version' => 'PCIe 4.0',
            ],
        ],
        [
            'category' => 'motherboards', 'brand' => 'asus', 'type' => null,
            'name' => 'مذربورد ASUS Prime B760M-K D4', 'name_en' => 'ASUS Prime B760M-K D4',
            'slug' => 'asus-prime-b760m-k-d4', 'sku' => 'ASUS-B760M-K-D4',
            'price' => 6000, 'build_price' => 5500, 'compare_at' => 6500,
            'stock' => 9, 'low_stock_alert' => 3, 'warranty' => 36,
            'specs_line' => 'LGA1700 - MICRO-ATX - DDR4',
            'description' => 'مذربورد ASUS Prime B760M-K D4 بمقاس Micro-ATX ومقبس LGA1700 مع دعم رامات DDR4 حتى 5333 ميجاهرتز ومنفذين M.2. أساس قوي واقتصادي لتجميعة Intel.',
            'description_en' => 'ASUS Prime B760M-K D4 Micro-ATX motherboard for LGA1700 with DDR4 memory support up to 5333 MHz and dual M.2 slots. A solid value foundation for Intel builds.',
            'attributes' => [
                'socket' => 'LGA1700', 'chipset' => 'Intel B760', 'form_factor' => 'Micro-ATX', 'ram_type' => 'DDR4',
                'ram_slots' => 2, 'max_ram_gb' => 64, 'max_ram_speed_mhz' => 5333, 'm2_slots' => 2,
                'sata_ports' => 4, 'pcie_version' => 'PCIe 4.0',
            ],
        ],
        [
            'category' => 'memory', 'brand' => 'corsair', 'type' => 'ذاكرة DDR5',
            'name' => 'رام Corsair Vengeance RGB DDR5 16GB 6000', 'name_en' => 'Corsair Vengeance RGB DDR5 16GB 6000',
            'slug' => 'corsair-vengeance-rgb-ddr5-16gb-6000', 'sku' => 'COR-VEN-RGB-D5-16-6000',
            'price' => 3200, 'build_price' => 2800, 'compare_at' => 3500,
            'stock' => 20, 'low_stock_alert' => 4, 'warranty' => 60,
            'specs_line' => 'DDR5 - 16GB (2X8GB) - 6000 MHZ CL36',
            'description' => 'طقم رام Corsair Vengeance RGB DDR5 بسعة 16 جيجابايت (شريحتان 8 جيجا) وسرعة 6000 ميجاهرتز وتوقيت CL36، مع إضاءة RGB قابلة للتخصيص وتصميم معدني أنيق.',
            'description_en' => 'Corsair Vengeance RGB DDR5 kit, 16GB (2x8GB) at 6000 MHz CL36 with customizable RGB lighting and a low-profile aluminium heat spreader.',
            'attributes' => [
                'ram_type' => 'DDR5', 'capacity_gb' => 16, 'speed_mhz' => 6000, 'sticks' => 2,
                'cas_latency' => 36, 'rgb' => true,
            ],
        ],
        [
            'category' => 'memory', 'brand' => 'kingston', 'type' => 'ذاكرة DDR4',
            'name' => 'رام Kingston FURY Beast DDR4 16GB 3200', 'name_en' => 'Kingston FURY Beast DDR4 16GB 3200',
            'slug' => 'kingston-fury-beast-ddr4-16gb-3200', 'sku' => 'KIN-FURY-BEAST-D4-16',
            'price' => 2000, 'build_price' => 1700, 'compare_at' => 2200,
            'stock' => 18, 'low_stock_alert' => 4, 'warranty' => 60,
            'specs_line' => 'DDR4 - 16GB (2X8GB) - 3200 MHZ CL16',
            'description' => 'طقم رام Kingston FURY Beast DDR4 بسعة 16 جيجابايت (شريحتان 8 جيجا) وسرعة 3200 ميجاهرتز وتوقيت CL16 مع دعم XMP للأداء العالي.',
            'description_en' => 'Kingston FURY Beast DDR4 kit, 16GB (2x8GB) at 3200 MHz CL16 with XMP profiles and a sleek low-profile heat spreader.',
            'attributes' => [
                'ram_type' => 'DDR4', 'capacity_gb' => 16, 'speed_mhz' => 3200, 'sticks' => 2,
                'cas_latency' => 16, 'rgb' => false,
            ],
        ],
        [
            'category' => 'graphics-cards', 'brand' => 'gigabyte', 'type' => null,
            'name' => 'كارت شاشة Gigabyte GeForce RTX 4060 EAGLE OC 8G', 'name_en' => 'Gigabyte GeForce RTX 4060 EAGLE OC 8G',
            'slug' => 'gigabyte-geforce-rtx-4060-eagle-oc-8g', 'sku' => 'GIG-RTX4060-EAGLE-OC-8G',
            'price' => 15500, 'build_price' => 14500, 'compare_at' => 16500,
            'stock' => 6, 'low_stock_alert' => 8, 'warranty' => 36,
            'specs_line' => '8GB GDDR6 - 272 MM - DLSS 3 - 2X FAN',
            'description' => 'كارت شاشة Gigabyte GeForce RTX 4060 EAGLE OC بذاكرة 8 جيجابايت GDDR6 وتبريد ثنائي المراوح بطول 272 مم. أداء ممتاز بدقة 1080p مع تقنية DLSS 3 وتتبع الأشعة وتصميم موفر للطاقة.',
            'description_en' => 'Gigabyte GeForce RTX 4060 EAGLE OC with 8GB GDDR6, a 272 mm dual-fan cooler, DLSS 3 and ray tracing. Excellent 1080p gaming performance at 115W TDP.',
            'attributes' => [
                'gpu_length_mm' => 272, 'tdp_watts' => 115, 'vram_gb' => 8, 'recommended_psu_watts' => 450,
                'max_refresh_rate_hz' => 240, 'max_resolution' => '7680x4320',
            ],
        ],
        [
            'category' => 'storage', 'brand' => 'kingston', 'type' => 'SSD NVMe',
            'name' => 'هارد Kingston NV2 1TB NVMe SSD', 'name_en' => 'Kingston NV2 1TB NVMe SSD',
            'slug' => 'kingston-nv2-1tb-nvme-ssd', 'sku' => 'KIN-SNV2S-1000G',
            'price' => 2700, 'build_price' => 2300, 'compare_at' => 2900,
            'stock' => 25, 'low_stock_alert' => 5, 'warranty' => 60,
            'specs_line' => '1TB - M.2 2280 - PCIE 4.0 - 3500 MB/S',
            'description' => 'هارد SSD من Kingston موديل NV2 بسعة 1 تيرابايت ومقاس M.2 2280 وواجهة PCIe 4.0 NVMe بسرعة قراءة تصل إلى 3500 ميجابايت/ثانية. سرعة إقلاع وتحميل ممتازة للويندوز والألعاب.',
            'description_en' => 'Kingston NV2 1TB M.2 2280 NVMe SSD with PCIe 4.0 interface and up to 3500 MB/s read speeds. Fast boots and game loading in a compact form factor.',
            'attributes' => [
                'storage_interface' => 'NVMe PCIe Gen4', 'capacity_gb' => 1000, 'form_factor' => 'M.2 2280',
                'read_speed_mbs' => 3500,
            ],
        ],
        [
            'category' => 'power-supplies', 'brand' => 'cooler-master', 'type' => null,
            'name' => 'باور سبلاي Cooler Master MWE 650 Bronze V2', 'name_en' => 'Cooler Master MWE 650 Bronze V2',
            'slug' => 'cooler-master-mwe-650-bronze-v2', 'sku' => 'CM-MWE650-BZ-V2',
            'price' => 3400, 'build_price' => 2900, 'compare_at' => 3600,
            'stock' => 14, 'low_stock_alert' => 3, 'warranty' => 60,
            'specs_line' => '650W - 80 PLUS BRONZE - 120MM FAN',
            'description' => 'مزود طاقة Cooler Master MWE 650 Bronze V2 بقدرة 650 وات وشهادة كفاءة 80 PLUS Bronze ومروحة 120 مم منخفضة الضوضاء. مثالي للتجميعات المتوسطة والكروت حتى RTX 4060.',
            'description_en' => 'Cooler Master MWE 650 Bronze V2 power supply with 650W output, 80 PLUS Bronze efficiency and a quiet 120mm fan. Ideal for mainstream gaming builds.',
            'attributes' => [
                'wattage' => 650, 'efficiency_rating' => '80 PLUS Bronze', 'modular' => 'None', 'pcie_8pin_count' => 2,
            ],
        ],
        [
            'category' => 'cases', 'brand' => 'msi', 'type' => null,
            'name' => 'كيس MSI MAG Forge M100A', 'name_en' => 'MSI MAG Forge M100A',
            'slug' => 'msi-mag-forge-m100a', 'sku' => 'MSI-MAG-FORGE-M100A',
            'price' => 2300, 'build_price' => 1800, 'compare_at' => 2500,
            'stock' => 11, 'low_stock_alert' => 3, 'warranty' => 12,
            'specs_line' => 'MID TOWER - ATX / M-ATX - 4X ARGB FANS',
            'description' => 'كيس MSI MAG Forge M100A بتصميم Mid Tower أنيق، يدعم المذربوردات حتى ATX مع أربع مراوح ARGB وتهوية ممتازة وشباك جانبي شفاف لإظهار التجميعة.',
            'description_en' => 'MSI MAG Forge M100A Mid Tower case supporting ATX and Micro-ATX boards, bundled with four ARGB fans and a tempered-glass side panel.',
            'attributes' => [
                'case_size' => 'Mid Tower', 'supported_mb_form_factors' => 'Micro-ATX, ATX', 'max_gpu_length_mm' => 300,
                'max_cooler_height_mm' => 160, 'drive_bays' => '2x 2.5" + 1x 3.5"',
            ],
            'variants' => [
                ['name' => 'أسود', 'sku' => 'MSI-M100A-BLK', 'price_delta_egp' => 0, 'stock_quantity' => 7, 'is_active' => true],
                ['name' => 'أبيض', 'sku' => 'MSI-M100A-WHT', 'price_delta_egp' => 150, 'stock_quantity' => 4, 'is_active' => true],
            ],
        ],
        [
            'category' => 'cooling', 'brand' => 'deepcool', 'type' => null,
            'name' => 'مبرد DeepCool AK400', 'name_en' => 'DeepCool AK400',
            'slug' => 'deepcool-ak400', 'sku' => 'DP-AK400',
            'price' => 1500, 'build_price' => 1200, 'compare_at' => 1650,
            'stock' => 16, 'low_stock_alert' => 4, 'warranty' => 12,
            'specs_line' => 'AIR COOLER - 155 MM - 220W TDP',
            'description' => 'مبرد هوائي DeepCool AK400 بأربع أنابيب حرارية ومروحة 120 مم وارتفاع 155 مم فقط، يزيل حتى 220 وات حرارة ويتوافق مع مقابس AM5 و AM4 و LGA1700 و LGA1200.',
            'description_en' => 'DeepCool AK400 air cooler with four heat pipes, a 120mm fan, 155mm height and up to 220W heat dissipation. Supports AM5, AM4, LGA1700 and LGA1200.',
            'attributes' => [
                'cooler_type' => 'Air', 'cooler_height_mm' => 155, 'radiator_size_mm' => 0,
                'socket_support' => 'AM5, AM4, LGA1700, LGA1200',
            ],
        ],
        [
            'category' => 'monitors', 'brand' => 'samsung', 'type' => null,
            'name' => 'شاشة Samsung Odyssey G4 25 بوصة 240Hz', 'name_en' => 'Samsung Odyssey G4 25" 240Hz',
            'slug' => 'samsung-odyssey-g4-25-240hz', 'sku' => 'SAM-LS25BG400',
            'price' => 12500, 'build_price' => 11500, 'compare_at' => 13500,
            'stock' => 7, 'low_stock_alert' => 8, 'warranty' => 36,
            'specs_line' => '25" IPS - 1920X1080 - 240HZ - 1MS GAMING MONITOR',
            'description' => 'شاشة جيمنج Samsung Odyssey G4 بمقاس 25 بوصة ودقة 1920×1080 ومعدل تحديث 240 هرتز وزمن استجابة 1 مللي ثانية مع لوحة IPS ودعم G-Sync المتوافق.',
            'description_en' => 'Samsung Odyssey G4 25-inch gaming monitor with 1920x1080 resolution, 240Hz refresh rate, 1ms response time and IPS panel with G-Sync compatibility.',
            'attributes' => [
                'screen_size_inch' => 25, 'resolution' => '1920x1080', 'refresh_rate_hz' => 240,
                'panel_type' => 'IPS', 'response_time_ms' => 1,
            ],
        ],
    ];

    public function run(): void
    {
        $categoryMeta = collect(CategorySeeder::CATEGORIES)->keyBy('slug');

        foreach (self::PRODUCTS as $index => $p) {
            $category = MainCategory::where('slug', $p['category'])->firstOrFail();
            $brand = Brand::where('slug', $p['brand'])->firstOrFail();
            $meta = $categoryMeta[$p['category']];

            $typeId = null;
            if (! empty($p['type'])) {
                $typeId = ProductType::where('main_category_id', $category->id)->where('name', $p['type'])->value('id');
            }

            $product = Product::updateOrCreate(
                ['slug' => $p['slug']],
                [
                    'name' => $p['name'],
                    'name_en' => $p['name_en'],
                    'description' => $p['description'],
                    'description_en' => $p['description_en'],
                    'brand_id' => $brand->id,
                    'main_category_id' => $category->id,
                    'product_type_id' => $typeId,
                    'price_egp' => $p['price'],
                    'build_price_egp' => $p['build_price'],
                    'price_usd' => number_format($p['price'] / 50, 2, '.', ''),
                    'compare_at_price_egp' => $p['compare_at'] ?? null,
                    'sku' => $p['sku'],
                    'stock_quantity' => $p['stock'],
                    'low_stock_alert' => $p['low_stock_alert'],
                    'warranty_months' => $p['warranty'],
                    'status' => 'published',
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );

            // Attribute values
            $attrs = $category->attributes()->get()->keyBy('key');
            // remove values not in the dictionary any more
            $product->attributeValues()->delete();
            foreach ($p['attributes'] as $key => $value) {
                $attr = $attrs->get($key);
                if (! $attr) {
                    continue;
                }
                $isNumber = $attr->data_type === 'number';
                ProductAttributeValue::create([
                    'product_id' => $product->id,
                    'attribute_id' => $attr->id,
                    'value_text' => $isNumber ? null : (is_bool($value) ? ($value ? '1' : '0') : (string) $value),
                    'value_number' => $isNumber ? $value : null,
                ]);
            }

            // Variants
            $product->variants()->delete();
            foreach (($p['variants'] ?? []) as $v) {
                ProductVariant::create(array_merge($v, ['product_id' => $product->id]));
            }

            // Images: main + spec sheet
            $accent = $meta['accent'];
            $kind = $meta['kind'];
            $dir = 'products/'.$p['slug'];

            $main = Artwork::store($dir, 'main', function ($im, $w, $h) use ($p, $accent, $kind, $brand) {
                imagefilledrectangle($im, 0, 0, $w, $h, Artwork::hex($im, '#f7f8fa'));
                imagefilledellipse($im, 850, 470, 620, 620, Artwork::hex($im, CategorySeeder::lighten($accent, 0.86)));
                imagefilledellipse($im, 850, 470, 440, 440, Artwork::hex($im, CategorySeeder::lighten($accent, 0.78)));
                Artwork::pictogram($im, $kind, 850, 470, 390, $accent);
                Artwork::text($im, 18, 80, 108, Artwork::hex($im, '#5a6272'), strtoupper($brand->name));
                Artwork::wrapText($im, 34, 80, 196, Artwork::hex($im, '#161a22'), $p['name_en'], 570, 50);
                Artwork::roundedRect($im, 80, 312, 176, 320, 4, Artwork::hex($im, $accent));
                Artwork::wrapText($im, 17, 80, 378, Artwork::hex($im, '#5a6272'), $p['specs_line'], 520, 34);
                Artwork::text($im, 16, 80, 838, Artwork::hex($im, '#161a22'), 'TOWN TECH');
                Artwork::text($im, 14, 1120, 838, Artwork::hex($im, '#7b8496'), 'EGYPT', 'right');
            }, 1200, 900);

            $alt = Artwork::store($dir, 'alt', function ($im, $w, $h) use ($p, $accent, $kind, $brand) {
                imagefilledrectangle($im, 0, 0, $w, $h, Artwork::hex($im, CategorySeeder::lighten($accent, 0.90)));
                Artwork::roundedRect($im, 56, 56, 1144, 844, 36, Artwork::hex($im, '#ffffff'));
                Artwork::text($im, 18, 112, 132, Artwork::hex($im, $accent), 'TECH SPECS  /  '.strtoupper($brand->name));
                Artwork::wrapText($im, 32, 112, 216, Artwork::hex($im, '#161a22'), $p['name_en'], 560, 48);
                Artwork::roundedRect($im, 112, 336, 190, 343, 3, Artwork::hex($im, $accent));
                Artwork::wrapText($im, 17, 112, 400, Artwork::hex($im, '#5a6272'), $p['specs_line'], 520, 34);
                Artwork::text($im, 15, 112, 780, Artwork::hex($im, '#7b8496'), 'TOWN TECH  -  WARRANTY '.$p['warranty'].' MONTHS');
                imagefilledellipse($im, 850, 470, 480, 480, Artwork::hex($im, CategorySeeder::lighten($accent, 0.88)));
                Artwork::pictogram($im, $kind, 850, 470, 340, $accent);
            }, 1200, 900);

            $product->images()->delete();
            ProductImage::create(['product_id' => $product->id, 'path' => $main, 'sort_order' => 1]);
            ProductImage::create(['product_id' => $product->id, 'path' => $alt, 'sort_order' => 2]);
        }
    }
}
