<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Sinkronisasi products dari CSV distributor TANPA truncate.
 *
 * Kunci pencocokan: specs.distributorCode (kode distributor unik per produk).
 * - Code baru -> insert.
 * - Code ada + data beda (nama/harga/brand/category/specs) -> update.
 * - Code di DB tapi tidak ada di CSV -> hapus (opsional via --prune).
 *
 * Jauh lebih cepat dari DistributorSeeder untuk update rutin (hanya yang
 * berubah yang ditulis). Untuk import pertama / reset total tetap pakai
 * DistributorSeeder (truncate + batch insert).
 *
 *   php artisan db:seed --class="Database\Seeders\DistributorSyncSeeder"
 *   php artisan db:seed --class="Database\Seeders\DistributorSyncSeeder" -- --prune
 */
class DistributorSyncSeeder extends Seeder
{
    public function run(): void
    {
        $prune = in_array('--prune', $_SERVER['argv'] ?? [], true)
            || in_array('--prune', (array) ($_GET ?? []), true);

        $child = new DistributorSeeder();
        $child->setCommand($this->command);

        $read = new \ReflectionMethod($child, 'readCsv');
        $read->setAccessible(true);
        $build = new \ReflectionMethod($child, 'buildProduct');
        $build->setAccessible(true);

        $files = [
            'cpu_intel.csv' => ['category' => 'CPU', 'vendor' => 'Intel'],
            'cpu_amd.csv' => ['category' => 'CPU', 'vendor' => 'AMD'],
            'mobo_intel.csv' => ['category' => 'Motherboard', 'vendor' => 'Intel'],
            'mobo_amd.csv' => ['category' => 'Motherboard', 'vendor' => 'AMD'],
            'ram.csv' => ['category' => 'RAM', 'vendor' => null],
            'ssd.csv' => ['category' => 'SSD', 'vendor' => null],
            'gpu.csv' => ['category' => 'GPU', 'vendor' => null],
            'psu.csv' => ['category' => 'PSU', 'vendor' => null],
            'casing.csv' => ['category' => 'Casing', 'vendor' => null],
            'cooling.csv' => ['category' => 'Cooling', 'vendor' => null],
        ];

        // Petakan CSV -> produk (key = distributorCode)
        $desired = [];
        $skipped = 0;
        foreach ($files as $file => $meta) {
            $path = DistributorSeeder::DATA_DIR.'/'.$file;
            if (!file_exists($path)) {
                continue;
            }
            foreach ($read->invoke($child, $path) as $row) {
                $product = $build->invoke($child, $row, $meta['category'], $meta['vendor']);
                if ($product === null) {
                    $skipped++;
                    continue;
                }
                $desired[(string) $product['specs']['distributorCode']] = $product;
            }
        }

        // Muat existing sekaligus (satu query), key = distributorCode
        $existing = [];
        foreach (Product::cursor() as $p) {
            $specs = is_array($p->specs) ? $p->specs : [];
            if (isset($specs['distributorCode']) && $specs['distributorCode'] !== '') {
                $existing[(string) $specs['distributorCode']] = $p;
            }
        }

        $now = now();
        $toInsert = [];
        $updated = 0;
        foreach ($desired as $code => $product) {
            if (!isset($existing[$code])) {
                $toInsert[] = array_merge($product, ['created_at' => $now, 'updated_at' => $now]);
                continue;
            }
            $current = $existing[$code];
            $cur = [
                'name' => $current->name, 'type' => $current->type, 'category' => $current->category,
                'brand' => $current->brand, 'price' => (int) $current->price, 'stock' => (int) $current->stock,
                'status' => $current->status, 'image_url' => $current->image_url,
                'specs' => is_array($current->specs) ? $current->specs : [],
            ];
            $next = [
                'name' => $product['name'], 'type' => $product['type'], 'category' => $product['category'],
                'brand' => $product['brand'], 'price' => $product['price'], 'stock' => (int) ($cur['stock'] ?? 25),
                'status' => $cur['status'] ?? 'Aktif', 'image_url' => $product['image_url'],
                // Pertahankan stok & status lokal (tidak dioverwrite CSV)
                'specs' => $product['specs'],
            ];
            unset($existing[$code]);
            if ($cur != $next) {
                $current->update(array_merge($next, ['updated_at' => $now]));
                $updated++;
            }
        }
        // Insert batch 100
        $inserted = 0;
        foreach (array_chunk($toInsert, 100) as $chunk) {
            Product::insert($chunk);
            $inserted += count($chunk);
        }

        // Prune: hapus produk distributor yang sudah tidak ada di CSV
        $deleted = 0;
        if ($prune) {
            foreach ($existing as $stale) {
                // Hanya hapus produk distributor (punya distributorCode); data manual aman
                $stale->delete();
                $deleted++;
            }
        }

        $this->command?->info("DistributorSyncSeeder: {$inserted} baru, {$updated} diubah, {$deleted} dihapus".($prune ? ' (prune aktif).' : ' (tanpa prune; tambah -- --prune untuk hapus yang hilang).'));
        if ($skipped > 0) {
            $this->command?->warn("{$skipped} baris CSV dilewati (specs wajib tak terparse).");
        }
    }
}
