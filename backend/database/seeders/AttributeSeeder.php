<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\MainCategory;
use Illuminate\Database\Seeder;

class AttributeSeeder extends Seeder
{
    /**
     * Compatibility attribute dictionary. Keys are shared across categories via the pivot.
     * Each entry: [key, label_ar, label_en, data_type, unit, options, is_required, is_filterable]
     */
    public const DICTIONARY = [
        'processors' => [
            ['socket', 'المقبس (السوكيت)', 'Socket', 'enum', null, ['AM5', 'AM4', 'LGA1700', 'LGA1200'], true, true],
            ['cores', 'عدد الأنوية', 'Cores', 'number', null, null, false, true],
            ['threads', 'عدد الخيوط', 'Threads', 'number', null, null, false, false],
            ['base_clock_ghz', 'التردد الأساسي', 'Base Clock', 'number', 'GHz', null, false, false],
            ['boost_clock_ghz', 'أقصى تردد', 'Boost Clock', 'number', 'GHz', null, false, false],
            ['tdp_watts', 'استهلاك الطاقة', 'TDP', 'number', 'W', null, false, false],
            ['integrated_graphics', 'كرت شاشة مدمج', 'Integrated Graphics', 'text', null, null, false, false],
            ['supported_ram_type', 'أنواع الرام المدعومة', 'Supported RAM', 'text', null, ['DDR5', 'DDR4', 'DDR4, DDR5'], false, false],
        ],
        'motherboards' => [
            ['socket', 'المقبس (السوكيت)', 'Socket', 'enum', null, ['AM5', 'AM4', 'LGA1700', 'LGA1200'], true, true],
            ['chipset', 'الشرائح', 'Chipset', 'text', null, null, false, false],
            ['form_factor', 'حجم اللوحة', 'Form Factor', 'text', null, null, true, true],
            ['ram_type', 'نوع الرام', 'RAM Type', 'enum', null, ['DDR4', 'DDR5'], true, true],
            ['ram_slots', 'عدد فتحات الرام', 'RAM Slots', 'number', null, null, false, false],
            ['max_ram_gb', 'أقصى سعة رام', 'Max RAM', 'number', 'GB', null, false, false],
            ['max_ram_speed_mhz', 'أقصى سرعة رام', 'Max RAM Speed', 'number', 'MHz', null, false, false],
            ['m2_slots', 'منافذ M.2', 'M.2 Slots', 'number', null, null, false, false],
            ['sata_ports', 'منافذ SATA', 'SATA Ports', 'number', null, null, false, false],
            ['pcie_version', 'نسخة PCIe', 'PCIe Version', 'text', null, null, false, false],
        ],
        'memory' => [
            ['ram_type', 'نوع الرام', 'RAM Type', 'enum', null, ['DDR4', 'DDR5'], true, true],
            ['capacity_gb', 'السعة', 'Capacity', 'number', 'GB', null, true, true],
            ['speed_mhz', 'السرعة', 'Speed', 'number', 'MHz', null, false, true],
            ['sticks', 'عدد الشرائح', 'Sticks', 'number', null, null, false, false],
            ['cas_latency', 'زمن الاستجابة CAS', 'CAS Latency', 'number', null, null, false, false],
            ['rgb', 'إضاءة RGB', 'RGB', 'bool', null, null, false, false],
        ],
        'graphics-cards' => [
            ['gpu_length_mm', 'طول الكارت', 'Length', 'number', 'mm', null, false, false],
            ['tdp_watts', 'استهلاك الطاقة', 'TDP', 'number', 'W', null, false, false],
            ['vram_gb', 'ذاكرة الكارت', 'VRAM', 'number', 'GB', null, false, true],
            ['recommended_psu_watts', 'الباور الموصى به', 'Recommended PSU', 'number', 'W', null, false, false],
            ['max_refresh_rate_hz', 'أقصى معدل تحديث', 'Max Refresh Rate', 'number', 'Hz', null, false, false],
            ['max_resolution', 'أقصى دقة', 'Max Resolution', 'text', null, null, false, false],
        ],
        'storage' => [
            ['storage_interface', 'واجهة التوصيل', 'Interface', 'enum', null, ['NVMe PCIe Gen4', 'NVMe PCIe Gen3', 'SATA III'], true, true],
            ['capacity_gb', 'السعة', 'Capacity', 'number', 'GB', null, false, true],
            ['form_factor', 'الحجم', 'Form Factor', 'text', null, null, false, true],
            ['read_speed_mbs', 'سرعة القراءة', 'Read Speed', 'number', 'MB/s', null, false, false],
        ],
        'power-supplies' => [
            ['wattage', 'القدرة', 'Wattage', 'number', 'W', null, true, true],
            ['efficiency_rating', 'شهادة الكفاءة', 'Efficiency', 'text', null, null, false, false],
            ['modular', 'نوع الكابلات', 'Modular', 'enum', null, ['Full', 'Semi', 'None'], false, false],
            ['pcie_8pin_count', 'منافذ PCIe 8-pin', 'PCIe 8-pin', 'number', null, null, false, false],
        ],
        'cases' => [
            ['case_size', 'حجم الكيس', 'Case Size', 'text', null, null, false, false],
            ['supported_mb_form_factors', 'المذربوردات المدعومة', 'Supported Boards', 'text', null, null, false, false],
            ['max_gpu_length_mm', 'أقصى طول كارت', 'Max GPU Length', 'number', 'mm', null, false, false],
            ['max_cooler_height_mm', 'أقصى ارتفاع مبرد', 'Max Cooler Height', 'number', 'mm', null, false, false],
            ['drive_bays', 'أماكن الهاردات', 'Drive Bays', 'text', null, null, false, false],
        ],
        'cooling' => [
            ['cooler_type', 'نوع المبرد', 'Cooler Type', 'enum', null, ['Air', 'AIO Liquid'], true, true],
            ['cooler_height_mm', 'ارتفاع المبرد', 'Height', 'number', 'mm', null, false, false],
            ['radiator_size_mm', 'حجم الرادياتير', 'Radiator Size', 'number', 'mm', null, false, false],
            ['socket_support', 'المقابس المدعومة', 'Socket Support', 'text', null, null, false, false],
        ],
        'monitors' => [
            ['screen_size_inch', 'حجم الشاشة', 'Screen Size', 'number', 'inch', null, false, false],
            ['resolution', 'الدقة', 'Resolution', 'enum', null, ['1920x1080', '2560x1440', '3840x2160'], true, true],
            ['refresh_rate_hz', 'معدل التحديث', 'Refresh Rate', 'number', 'Hz', null, false, true],
            ['panel_type', 'نوع اللوحة', 'Panel Type', 'enum', null, ['IPS', 'VA', 'TN', 'OLED'], false, true],
            ['response_time_ms', 'زمن الاستجابة', 'Response Time', 'number', 'ms', null, false, false],
        ],
    ];

    public function run(): void
    {
        // Collect every unique attribute key and per-category pivot data.
        $defs = [];
        foreach (self::DICTIONARY as $catSlug => $rows) {
            $category = MainCategory::where('slug', $catSlug)->first();
            if (! $category) {
                continue;
            }
            foreach ($rows as $order => [$key, $labelAr, $labelEn, $type, $unit, $options, $required, $filterable]) {
                if (! isset($defs[$key])) {
                    $defs[$key] = [
                        'key' => $key,
                        'label_ar' => $labelAr,
                        'label_en' => $labelEn,
                        'data_type' => $type,
                        'unit' => $unit,
                        'options' => $options,
                        'pivots' => [],
                    ];
                }
                $defs[$key]['pivots'][$category->id] = [
                    'is_required' => $required,
                    'is_filterable' => $filterable,
                    'sort_order' => $order + 1,
                ];
            }
        }

        foreach ($defs as $def) {
            $attr = Attribute::updateOrCreate(
                ['key' => $def['key']],
                [
                    'label_ar' => $def['label_ar'],
                    'label_en' => $def['label_en'],
                    'data_type' => $def['data_type'],
                    'unit' => $def['unit'],
                    'options' => $def['options'],
                ]
            );
            // Keep pivot data for categories defined in the dictionary, preserving any extra pivots added later.
            $existing = $attr->mainCategories()->get()->mapWithKeys(fn ($c) => [$c->id => [
                'is_required' => (bool) $c->pivot->is_required,
                'is_filterable' => (bool) $c->pivot->is_filterable,
                'sort_order' => (int) $c->pivot->sort_order,
            ]])->all();
            // array_replace keeps category-id keys; array_merge would renumber them.
            $merged = array_replace($existing, $def['pivots']);
            $attr->mainCategories()->sync($merged);
        }
    }
}
