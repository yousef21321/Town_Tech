<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('builds') || ! Schema::hasColumn('builds', 'name_en')) return;

        DB::table('builds')->where('slug', 'town-tech-gaming-rtx-4060')->update([
            'name_en' => 'TOWN TECH Gaming Build — RTX 4060',
            'description_en' => 'A ready-to-use gaming build with an AMD Ryzen 5 7600, MSI B650M DDR5 motherboard, Corsair Vengeance 16GB DDR5-6000 memory, Gigabyte RTX 4060 EAGLE OC 8GB, Kingston NV2 1TB NVMe storage, Cooler Master 650W Bronze power supply, MSI MAG Forge M100A case, DeepCool AK400 cooler and Samsung Odyssey G4 25-inch 240Hz monitor. The build is assembled and tested before delivery.',
            'platform' => 'amd',
        ]);
        DB::table('builds')->where('slug', 'town-tech-office-core-i5')->update([
            'name_en' => 'TOWN TECH Office Build — Core i5',
            'description_en' => 'A quiet everyday build for work, study and multitasking with an Intel Core i5-13400F, ASUS Prime B760M-K D4 motherboard, Kingston FURY Beast 16GB DDR4 memory, Kingston NV2 1TB NVMe storage, Cooler Master MWE 650 Bronze power supply, MSI MAG Forge M100A case and DeepCool AK400 cooler. It can be upgraded with a dedicated graphics card later.',
            'platform' => 'intel',
        ]);
    }

    public function down(): void {}
};
