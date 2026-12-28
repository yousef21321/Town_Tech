<?php

namespace App\Services;

use App\Models\Build;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Single source of truth for PC part compatibility rules.
 * Every method returns a list of:
 *   ['slot' => string, 'code' => string, 'severity' => 'hard'|'soft', 'message_ar' => string, 'message_en' => string]
 */
class CompatibilityService
{
    /**
     * @param array<string, array{product: Product, quantity: int}> $slots
     */
    public function evaluateProducts(array $slots, ?string $buildPlatform = null): array
    {
        $norm = [];
        foreach ($slots as $slot => $entry) {
            if ($entry instanceof Product) {
                $norm[$slot] = ['product' => $entry, 'quantity' => 1];
            } elseif ($entry && isset($entry['product']) && $entry['product'] instanceof Product) {
                $norm[$slot] = ['product' => $entry['product'], 'quantity' => max(1, (int) ($entry['quantity'] ?? 1))];
            }
        }

        $issues = [];
        $cpu = $norm['cpu'] ?? null;
        $mb = $norm['motherboard'] ?? null;
        $ram = $norm['ram'] ?? null;
        $gpu = $norm['gpu'] ?? null;
        $storage = $norm['storage'] ?? null;
        $psu = $norm['psu'] ?? null;
        $case = $norm['case'] ?? null;
        $cooler = $norm['cooler'] ?? null;
        $monitor = $norm['monitor'] ?? null;

        // ---------- HARD RULES ----------

        // 0. Platform lock (build platform vs CPU/motherboard)
        if (in_array($buildPlatform, ['amd','intel'], true)) {
            foreach (['cpu' => 'المعالج', 'motherboard' => 'المذربورد'] as $slot => $slotName) {
                $entry = $slots[$slot] ?? ($norm[$slot] ?? null);
                if (! $entry || ! isset($entry['product'])) continue;
                $p = $entry['product'];
                $pPlatform = $p->platform ?: 'shared';
                if ($pPlatform === 'shared') {
                    $socket = $this->str($p, 'socket');
                    $derived = \App\Models\Product::platformForSocket($socket);
                    if ($derived) $pPlatform = $derived;
                }
                if ($pPlatform !== $buildPlatform) {
                    $buildName = $buildPlatform === 'amd' ? 'Ryzen (AMD)' : 'Intel';
                    $partName = $pPlatform === 'intel' ? 'Intel' : ($pPlatform === 'amd' ? 'Ryzen (AMD)' : 'منصة مختلفة');
                    $issues[] = $this->issue($slot, 'platform.mismatch', 'hard',
                        "التجميعة دي {$buildName}، مينفعش تحط عليها {$slotName} {$partName}. غيّر {$slotName} أو ابدأ تجميعة {$partName}.",
                        "This {$buildName} build cannot use a {$partName} {$slot}. Change the part or start a {$partName} build.");
                }
                $socket = $this->str($p, 'socket');
                $socketPlatform = \App\Models\Product::platformForSocket($socket);
                if ($socket !== '' && $socketPlatform && $socketPlatform !== $buildPlatform) {
                    $buildName = $buildPlatform === 'amd' ? 'Ryzen (AMD)' : 'Intel';
                    $issues[] = $this->issue($slot, 'platform.socket_mismatch', 'hard',
                        "سوكت {$slotName} ({$socket}) مش تابع لمنصة {$buildName}.",
                        "{$slotName} socket ({$socket}) does not belong to {$buildName} platform.");
                }
            }
        } elseif ($buildPlatform === null || $buildPlatform === '') {
            // no build platform provided; still detect cross-platform CPU/MB pair
            $cpuP = $cpu ? ($cpu['product']->platform ?: \App\Models\Product::platformForSocket($this->str($cpu['product'], 'socket'))) : null;
            $mbP = $mb ? ($mb['product']->platform ?: \App\Models\Product::platformForSocket($this->str($mb['product'], 'socket'))) : null;
            if ($cpuP && $mbP && $cpuP !== 'shared' && $mbP !== 'shared' && $cpuP !== $mbP) {
                $cpuName = $cpuP === 'amd' ? 'AMD (Ryzen)' : 'Intel';
                $mbName = $mbP === 'amd' ? 'AMD (Ryzen)' : 'Intel';
                $issues[] = $this->issue('motherboard', 'platform.mismatch', 'hard',
                    "المعالج {$cpuName} والمذربورد {$mbName} من منصتين مختلفين.",
                    "CPU platform {$cpuName} and motherboard platform {$mbName} do not match.");
            }
        }

        // 1. CPU socket == motherboard socket
        if ($cpu && $mb) {
            $cpuSocket = $this->str($cpu['product'], 'socket');
            $mbSocket = $this->str($mb['product'], 'socket');
            if ($cpuSocket !== '' && $mbSocket !== '' && strcasecmp($cpuSocket, $mbSocket) !== 0) {
                $issues[] = $this->issue('motherboard', 'cpu_motherboard_socket', 'hard',
                    "المعالج {$cpuSocket} والمذربورد {$mbSocket} مش متوافقين",
                    "CPU socket {$cpuSocket} does not match motherboard socket {$mbSocket}");
            }
        }

        // 2. RAM type == motherboard RAM type
        if ($ram && $mb) {
            $ramType = $this->str($ram['product'], 'ram_type');
            $mbRamType = $this->str($mb['product'], 'ram_type');
            if ($ramType !== '' && $mbRamType !== '' && strcasecmp($ramType, $mbRamType) !== 0) {
                $issues[] = $this->issue('ram', 'ram_type_mismatch', 'hard',
                    "الرام {$ramType} والمذربورد بيدعم {$mbRamType}",
                    "RAM type {$ramType} does not match motherboard memory type {$mbRamType}");
            }
        }

        // 3. Total RAM sticks <= motherboard RAM slots
        if ($ram && $mb) {
            $sticksPerKit = (int) ($this->num($ram['product'], 'sticks') ?? 1);
            $sticksPerKit = max(1, $sticksPerKit);
            $totalSticks = $sticksPerKit * $ram['quantity'];
            $slotsCount = (int) ($this->num($mb['product'], 'ram_slots') ?? 0);
            if ($slotsCount > 0 && $totalSticks > $slotsCount) {
                $issues[] = $this->issue('ram', 'ram_slots_exceeded', 'hard',
                    "عدد الرامات ({$totalSticks}) أكبر من عدد الفتحات في المذربورد ({$slotsCount})",
                    "Total RAM sticks ({$totalSticks}) exceed the motherboard slots ({$slotsCount})");
            }
        }

        // 4. Motherboard form factor supported by case
        if ($mb && $case) {
            $ff = $this->str($mb['product'], 'form_factor');
            $supportedRaw = $this->str($case['product'], 'supported_mb_form_factors');
            if ($ff !== '' && $supportedRaw !== '') {
                $supported = array_values(array_filter(array_map(
                    fn ($v) => $this->normFormFactor($v),
                    preg_split('/[,،\/|]+/u', $supportedRaw) ?: []
                )));
                if ($supported && ! in_array($this->normFormFactor($ff), $supported, true)) {
                    $issues[] = $this->issue('case', 'mb_case_form_factor', 'hard',
                        "المذربورد {$ff} مش بتركب في الكيس ({$supportedRaw})",
                        "Motherboard form factor {$ff} is not supported by the case ({$supportedRaw})");
                }
            }
        }

        // 5. GPU length <= case max GPU length
        if ($gpu && $case) {
            $gpuLen = $this->num($gpu['product'], 'gpu_length_mm');
            $maxLen = $this->num($case['product'], 'max_gpu_length_mm');
            if ($gpuLen !== null && $maxLen !== null && $maxLen > 0 && $gpuLen > $maxLen) {
                $issues[] = $this->issue('gpu', 'gpu_case_length', 'hard',
                    "كارت الشاشة ({$this->fmt($gpuLen)} مم) أطول من المسموح في الكيس ({$this->fmt($maxLen)} مم)",
                    "GPU length ({$this->fmt($gpuLen)} mm) exceeds the case limit ({$this->fmt($maxLen)} mm)");
            }
        }

        // 6. Air cooler height <= case max cooler height
        if ($cooler && $case) {
            $coolerType = strtolower($this->str($cooler['product'], 'cooler_type'));
            $isAir = $coolerType === '' || (! str_contains($coolerType, 'aio') && ! str_contains($coolerType, 'liquid'));
            if ($isAir) {
                $height = $this->num($cooler['product'], 'cooler_height_mm');
                $maxHeight = $this->num($case['product'], 'max_cooler_height_mm');
                if ($height !== null && $maxHeight !== null && $maxHeight > 0 && $height > $maxHeight) {
                    $issues[] = $this->issue('cooler', 'cooler_case_height', 'hard',
                        "ارتفاع المبرد ({$this->fmt($height)} مم) أكبر من المسموح في الكيس ({$this->fmt($maxHeight)} مم)",
                        "Cooler height ({$this->fmt($height)} mm) exceeds the case limit ({$this->fmt($maxHeight)} mm)");
                }
            }
        }

        // 7. Storage interface supported by motherboard
        if ($storage && $mb) {
            $iface = strtolower($this->str($storage['product'], 'storage_interface'));
            $qty = $storage['quantity'];
            if ($iface !== '') {
                $isSata = str_contains($iface, 'sata');
                $isM2 = str_contains($iface, 'nvme') || str_contains($iface, 'm.2') || str_contains($iface, 'm2') || str_contains($iface, 'pcie');
                if ($isSata) {
                    $ports = (int) ($this->num($mb['product'], 'sata_ports') ?? 0);
                    if ($ports < $qty) {
                        $issues[] = $this->issue('storage', 'storage_motherboard_interface', 'hard',
                            "المذربورد مفيهاش عدد منافذ SATA كافي للتخزين المختار ({$ports} منفذ)",
                            "Motherboard does not have enough SATA ports for the selected storage ({$ports} available)");
                    }
                }
                if ($isM2) {
                    $slotsCount = (int) ($this->num($mb['product'], 'm2_slots') ?? 0);
                    if ($slotsCount < $qty) {
                        $issues[] = $this->issue('storage', 'storage_motherboard_interface', 'hard',
                            "المذربورد مفيهاش منفذ M.2 كافي للتخزين المختار ({$slotsCount} منفذ)",
                            "Motherboard does not have enough M.2 slots for the selected storage ({$slotsCount} available)");
                    }
                }
                if (preg_match('/gen\s*([0-9]+)/i', $iface, $sm) && preg_match('/([0-9]+(?:\.[0-9]+)?)/', $this->str($mb['product'], 'pcie_version'), $mm)) {
                    if ((float) $sm[1] > (float) $mm[1]) {
                        $issues[] = $this->issue('storage', 'storage_pcie_generation', 'hard',
                            "التخزين بيحتاج PCIe Gen{$sm[1]} والمذربورد بتدعم PCIe {$mm[1]}",
                            "Storage needs PCIe Gen{$sm[1]} while the motherboard supports PCIe {$mm[1]}");
                    }
                }
            }
        }

        // ---------- SOFT RULES ----------

        // 1. PSU wattage below recommended
        if ($psu && ($gpu || $cpu)) {
            $psuW = $this->num($psu['product'], 'wattage');
            if ($psuW !== null) {
                $gpuRec = $gpu ? ($this->num($gpu['product'], 'recommended_psu_watts') ?? 0) : 0;
                $gpuTdp = $gpu ? ($this->num($gpu['product'], 'tdp_watts') ?? 0) : 0;
                $cpuTdp = $cpu ? ($this->num($cpu['product'], 'tdp_watts') ?? 0) : 0;
                $computed = ($gpuTdp + $cpuTdp + 150) * 1.25;
                $raw = max($gpuRec, $computed);
                $recommended = (int) (ceil($raw / 50) * 50);
                if ($recommended > 0 && $psuW < $recommended) {
                    $issues[] = $this->issue('psu', 'psu_wattage_low', 'soft',
                        "الباور {$this->fmt($psuW)} وات أقل من الموصى به ({$recommended} وات)",
                        "The {$this->fmt($psuW)}W PSU is below the recommended {$recommended}W");
                }
            }
        }

        // 2. RAM speed above motherboard maximum
        if ($ram && $mb) {
            $ramSpeed = $this->num($ram['product'], 'speed_mhz');
            $mbMax = $this->num($mb['product'], 'max_ram_speed_mhz');
            if ($ramSpeed !== null && $mbMax !== null && $mbMax > 0 && $ramSpeed > $mbMax) {
                $issues[] = $this->issue('ram', 'ram_speed_board_limit', 'soft',
                    "الرام بسرعة {$this->fmt($ramSpeed)} ميجاهرتز أسرع من دعم المذربورد ({$this->fmt($mbMax)} ميجاهرتز) — هتشتغل بسرعة أقل",
                    "RAM speed {$this->fmt($ramSpeed)} MHz is higher than the motherboard limit ({$this->fmt($mbMax)} MHz) — it will run slower");
            }
        }

        // 3. CPU supported RAM type
        if ($cpu && $ram) {
            $supportedRaw = $this->str($cpu['product'], 'supported_ram_type');
            $ramType = $this->str($ram['product'], 'ram_type');
            if ($supportedRaw !== '' && $ramType !== '') {
                $supported = array_values(array_filter(array_map('trim', preg_split('/[,،\/|]+/u', $supportedRaw) ?: [])));
                $matches = false;
                foreach ($supported as $s) {
                    if (strcasecmp($s, $ramType) === 0) {
                        $matches = true;
                        break;
                    }
                }
                if ($supported && ! $matches) {
                    $issues[] = $this->issue('ram', 'cpu_ram_type', 'soft',
                        "المعالج بيدعم {$supportedRaw} والرام {$ramType}",
                        "CPU memory controller supports {$supportedRaw} but the RAM is {$ramType}");
                }
            }
        }

        // 4. Monitor resolution / refresh rate with GPU
        if ($monitor && $gpu) {
            $refresh = $this->num($monitor['product'], 'refresh_rate_hz');
            $gpuMaxRefresh = $this->num($gpu['product'], 'max_refresh_rate_hz');
            if ($refresh !== null && $gpuMaxRefresh !== null && $gpuMaxRefresh > 0 && $refresh > $gpuMaxRefresh) {
                $issues[] = $this->issue('monitor', 'monitor_gpu_refresh', 'soft',
                    "الشاشة {$this->fmt($refresh)}Hz أعلى من أقصى معدل يدعمه كارت الشاشة ({$this->fmt($gpuMaxRefresh)}Hz)",
                    "Monitor {$this->fmt($refresh)}Hz exceeds what the GPU supports ({$this->fmt($gpuMaxRefresh)}Hz)");
            }
            $res = $this->resolutionPixels($this->str($monitor['product'], 'resolution'));
            $gpuRes = $this->resolutionPixels($this->str($gpu['product'], 'max_resolution'));
            if ($res !== null && $gpuRes !== null && $res > $gpuRes) {
                $issues[] = $this->issue('monitor', 'monitor_gpu_resolution', 'soft',
                    'دقة الشاشة أعلى من أقصى دقة يدعمها كارت الشاشة',
                    'Monitor resolution exceeds the maximum resolution supported by the GPU');
            }
        }

        return $issues;
    }

    /**
     * @param array<string, array{product: Product, quantity: int}> $slots
     */
    public function hasHardConflicts(array $issues): bool
    {
        foreach ($issues as $issue) {
            if (($issue['severity'] ?? '') === 'hard') {
                return true;
            }
        }
        return false;
    }

    public function hardIssues(array $issues): array
    {
        return array_values(array_filter($issues, fn ($i) => ($i['severity'] ?? '') === 'hard'));
    }

    public function softIssues(array $issues): array
    {
        return array_values(array_filter($issues, fn ($i) => ($i['severity'] ?? '') === 'soft'));
    }

    public function evaluateBuild(Build $build): array
    {
        $items = $build->relationLoaded('items') ? $build->items : $build->items()->with('product.attributeValues.attribute')->get();
        $slots = [];
        foreach ($items as $item) {
            if (! $item->product) {
                continue;
            }
            $slots[$item->slot] = ['product' => $item->product, 'quantity' => max(1, (int) $item->quantity)];
        }
        return $this->evaluateProducts($slots, $build->platform);
    }

    /**
     * Evaluate a selection of product ids: ['cpu' => 5, 'ram' => ['product_id' => 7, 'quantity' => 2]].
     */
    public function evaluateSelection(array $selection): array
    {
        $ids = [];
        $quantities = [];
        foreach ($selection as $slot => $value) {
            if (is_array($value)) {
                $id = (int) ($value['product_id'] ?? $value['id'] ?? 0);
                $quantities[$slot] = max(1, (int) ($value['quantity'] ?? 1));
            } else {
                $id = (int) $value;
                $quantities[$slot] = 1;
            }
            if ($id > 0) {
                $ids[$slot] = $id;
            }
        }
        if (! $ids) {
            return [];
        }
        $products = Product::with('attributeValues.attribute')->whereIn('id', array_values($ids))->get()->keyBy('id');
        $slots = [];
        foreach ($ids as $slot => $id) {
            if (isset($products[$id])) {
                $slots[$slot] = ['product' => $products[$id], 'quantity' => $quantities[$slot]];
            }
        }
        return $this->evaluateProducts($slots);
    }

    /**
     * Does this candidate product fit (no hard conflict with) the current selection?
     */
    public function candidateFitsSlot(Product $candidate, string $slot, Collection $selectedProducts): bool
    {
        $slots = [];
        foreach ($selectedProducts as $s => $entry) {
            $slots[$s] = $entry;
        }
        $selectedQty = isset($slots[$slot]['quantity']) ? (int) $slots[$slot]['quantity'] : 1;
        $slots[$slot] = ['product' => $candidate, 'quantity' => $slot === 'ram' || $slot === 'storage' ? max(1, $selectedQty) : 1];
        $issues = $this->evaluateProducts($slots);
        return ! $this->hasHardConflicts($issues);
    }

    private function issue(string $slot, string $code, string $severity, string $ar, string $en): array
    {
        return [
            'slot' => $slot,
            'code' => $code,
            'severity' => $severity,
            'message_ar' => $ar,
            'message_en' => $en,
        ];
    }

    private function str(Product $product, string $key): string
    {
        $value = $product->attributeMap()[$key] ?? '';
        return trim((string) $value);
    }

    private function num(Product $product, string $key): ?float
    {
        $value = $product->attributeMap()[$key] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        return is_numeric($value) ? (float) $value : null;
    }

    private function fmt(float|int $number): string
    {
        return rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');
    }

    private function normFormFactor(string $value): string
    {
        $v = strtolower(trim($value));
        $v = str_replace(['micro-atx', 'micro atx', 'microatx', 'matx'], 'matx', $v);
        $v = str_replace(['mini-itx', 'mini itx', 'minitx'], 'itx', $v);
        $v = str_replace(['extended atx', 'eatx'], 'e-atx', $v);
        return $v;
    }

    private function resolutionPixels(string $value): ?int
    {
        $v = strtolower(trim($value));
        if ($v === '') {
            return null;
        }
        if (preg_match('/([0-9]{3,5})\s*[x×]\s*([0-9]{3,5})/', $v, $m)) {
            return ((int) $m[1]) * ((int) $m[2]);
        }
        if (str_contains($v, '4k') || str_contains($v, 'uhd')) {
            return 3840 * 2160;
        }
        if (str_contains($v, '1440p') || str_contains($v, '2k') || str_contains($v, 'qhd')) {
            return 2560 * 1440;
        }
        if (str_contains($v, '1080p') || str_contains($v, 'fhd')) {
            return 1920 * 1080;
        }
        if (str_contains($v, '720p') || str_contains($v, 'hd')) {
            return 1280 * 720;
        }
        return null;
    }
}
