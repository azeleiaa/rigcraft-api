<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * PrebuiltSeeder — katalog PC rakitan RigCraft.
 *
 * Additive & idempotent: tidak pernah truncate produk distributor.
 * `_id` sengaja memakai slug stabil (bukan ObjectId acak) agar:
 *  - link kartu di Home (`/prebuilt-pc/titan-x-gaming`) tetap valid,
 *  - re-run seeder hanya memperbarui dokumen yang sama (tidak duplikat),
 *  - review/order lama yang menyimpan productId tidak putus.
 *
 * Jalankan setelah DistributorSeeder / DistributorSyncSeeder:
 *   php artisan db:seed --class="Database\Seeders\PrebuiltSeeder"
 */
class PrebuiltSeeder extends Seeder
{
    public function run(): void
    {
        $added = 0;
        $updated = 0;

        foreach ($this->products() as $data) {
            $slug = $data['_id'];
            unset($data['_id']);

            $product = Product::where('_id', $slug)->first();

            if ($product) {
                $product->fill($data);
                $product->save();
                $updated++;
                continue;
            }

            $product = new Product();
            $product->_id = $slug;
            $product->fill($data);
            $product->save();
            $added++;
        }

        $this->command?->info("PrebuiltSeeder: {$added} ditambahkan, {$updated} diperbarui (tanpa truncate).");
    }

    private function products(): array
    {
        return [
            [
                '_id' => 'titan-x-gaming',
                'name' => 'RigCraft Titan X Gaming',
                'type' => 'prebuilt_pc',
                'category' => 'Gaming PC',
                'brand' => 'RigCraft',
                'price' => 35000000,
                'stock' => 12,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1741392076269-471898558663?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'AMD Ryzen 9 7950X3D (16 Core / 32 Thread, up to 5.7GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 4070 Ti Super 16GB GDDR6X',
                    'motherboard' => 'ASUS ROG Strix X670E-E Gaming WiFi',
                    'ram' => '32GB DDR5 6000MHz CL30 (2x16GB)',
                    'storage' => '2TB NVMe PCIe Gen4 SSD',
                    'psu' => 'Corsair RM850x 850W 80+ Gold Fully Modular',
                    'casing' => 'NZXT H7 Flow RGB Mid Tower',
                    'cooling' => 'NZXT Kraken X63 280mm AIO Liquid Cooler',
                    'os' => 'Windows 11 Pro (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'AM5',
                    'ramType' => 'DDR5',
                    'powerWattage' => 850,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '4K Ultra + DLSS Frame Gen', 'avgFps' => 85],
                    ['gameName' => 'Fortnite', 'setting' => '1080p Epic', 'avgFps' => 240],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 400],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 64GB DDR5 6000MHz (2x32GB)', 'additionalPrice' => 1800000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah Samsung 990 Pro 2TB NVMe', 'additionalPrice' => 2949000],
                    ['title' => 'Upgrade GPU', 'description' => 'Ke RTX 4080 Super 16GB', 'additionalPrice' => 5500000],
                ],
            ],
            [
                '_id' => 'storm-pro',
                'name' => 'RigCraft Storm Pro',
                'type' => 'prebuilt_pc',
                'category' => 'Gaming PC',
                'brand' => 'RigCraft',
                'price' => 24999000,
                'stock' => 8,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1779452525206-b3bb841dd4e6?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1779452525206-b3bb841dd4e6?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1696710257827-75e2e5954059?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'AMD Ryzen 7 7800X3D (8 Core / 16 Thread, up to 5.0GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 4070 12GB GDDR6X',
                    'motherboard' => 'MSI MAG B650 Tomahawk WiFi',
                    'ram' => '32GB DDR5 6000MHz (2x16GB)',
                    'storage' => '1TB NVMe PCIe Gen4 SSD',
                    'psu' => '750W 80+ Gold Fully Modular',
                    'casing' => 'NZXT H5 Flow Mid Tower',
                    'cooling' => '240mm AIO Liquid Cooler',
                    'os' => 'Windows 11 Home (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'AM5',
                    'ramType' => 'DDR5',
                    'powerWattage' => 750,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '1440p Ultra', 'avgFps' => 95],
                    ['gameName' => 'Fortnite', 'setting' => '1080p Epic', 'avgFps' => 210],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 380],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 64GB DDR5 6000MHz', 'additionalPrice' => 1800000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah 1TB NVMe Gen4', 'additionalPrice' => 1400000],
                    ['title' => 'Upgrade GPU', 'description' => 'Ke RTX 4070 Ti Super 16GB', 'additionalPrice' => 4000000],
                ],
            ],
            [
                '_id' => 'vertex-workstation',
                'name' => 'RigCraft Vertex Workstation',
                'type' => 'prebuilt_pc',
                'category' => 'Workstation',
                'brand' => 'RigCraft',
                'price' => 29500000,
                'stock' => 6,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1696710257827-75e2e5954059?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1696710257827-75e2e5954059?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1741392076269-471898558663?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'AMD Ryzen 9 7900 (12 Core / 24 Thread, up to 5.4GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 4080 16GB GDDR6X',
                    'motherboard' => 'ASUS ProArt B650-Creator WiFi',
                    'ram' => '64GB DDR5 5600MHz (2x32GB)',
                    'storage' => '2TB NVMe PCIe Gen4 SSD',
                    'psu' => '850W 80+ Gold Fully Modular',
                    'casing' => 'Fractal Design Pop Silent',
                    'cooling' => '360mm AIO Liquid Cooler',
                    'os' => 'Windows 11 Pro (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'AM5',
                    'ramType' => 'DDR5',
                    'powerWattage' => 850,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '4K Ultra', 'avgFps' => 72],
                    ['gameName' => 'Starfield', 'setting' => '1440p Ultra', 'avgFps' => 68],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 340],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 128GB DDR5 5600MHz', 'additionalPrice' => 3200000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah 4TB NVMe Gen4', 'additionalPrice' => 2500000],
                ],
            ],
            [
                '_id' => 'nova-office',
                'name' => 'RigCraft Nova Office',
                'type' => 'prebuilt_pc',
                'category' => 'Office PC',
                'brand' => 'RigCraft',
                'price' => 8999000,
                'stock' => 15,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1593640495253-23196b27a87f?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'Intel Core i5-13400 (10 Core / 16 Thread, up to 4.6GHz)',
                    'gpu' => 'Intel UHD Graphics 730 (Integrated)',
                    'motherboard' => 'ASUS Prime B760M-A WiFi (LGA1700)',
                    'ram' => '16GB DDR4 3200MHz (2x8GB)',
                    'storage' => '512GB NVMe PCIe Gen3 SSD',
                    'psu' => '500W 80+ Bronze',
                    'casing' => 'mATX Office Case',
                    'cooling' => 'Intel Stock Cooler',
                    'os' => 'Windows 11 Home (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'LGA1700',
                    'ramType' => 'DDR4',
                    'powerWattage' => 500,
                ],
                'gameBenchmarks' => [],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 32GB DDR4 3200MHz', 'additionalPrice' => 850000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah 1TB NVMe Gen3', 'additionalPrice' => 650000],
                ],
            ],
            [
                '_id' => 'phantom-stream',
                'name' => 'RigCraft Phantom Stream',
                'type' => 'prebuilt_pc',
                'category' => 'Creator PC',
                'brand' => 'RigCraft',
                'price' => 31500000,
                'stock' => 5,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1775410633801-5d7997f795c6?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1775410633801-5d7997f795c6?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1783783197323-31f5291db6f7?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'AMD Ryzen 7 7800X3D (8 Core / 16 Thread, up to 5.0GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 4070 Ti 12GB GDDR6X',
                    'motherboard' => 'MSI MAG B650 Tomahawk WiFi',
                    'ram' => '32GB DDR5 6000MHz (2x16GB)',
                    'storage' => '2TB NVMe PCIe Gen4 SSD',
                    'psu' => '850W 80+ Gold Fully Modular',
                    'casing' => 'Lian Li O11 Air Mini',
                    'cooling' => '280mm AIO Liquid Cooler',
                    'os' => 'Windows 11 Pro (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'AM5',
                    'ramType' => 'DDR5',
                    'powerWattage' => 850,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '1440p Ultra', 'avgFps' => 82],
                    ['gameName' => 'Fortnite', 'setting' => '1080p Epic', 'avgFps' => 220],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 390],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 64GB DDR5 6000MHz', 'additionalPrice' => 1800000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah 4TB NVMe Gen4', 'additionalPrice' => 2500000],
                ],
            ],
            [
                '_id' => 'bolt-mini',
                'name' => 'RigCraft Bolt Mini',
                'type' => 'prebuilt_pc',
                'category' => 'Gaming PC',
                'brand' => 'RigCraft',
                'price' => 14999000,
                'stock' => 10,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1593640495253-23196b27a87f?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1593640495253-23196b27a87f?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'Intel Core i7-13700 (16 Core / 24 Thread, up to 5.2GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 4060 8GB GDDR6',
                    'motherboard' => 'MSI MAG B760M Mortar WiFi (LGA1700)',
                    'ram' => '16GB DDR5 5600MHz (2x8GB)',
                    'storage' => '1TB NVMe PCIe Gen4 SSD',
                    'psu' => '650W 80+ Bronze',
                    'casing' => 'Mini Tower mATX',
                    'cooling' => 'Dual-fan Air Cooler',
                    'os' => 'Windows 11 Home (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'LGA1700',
                    'ramType' => 'DDR5',
                    'powerWattage' => 650,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '1080p High', 'avgFps' => 55],
                    ['gameName' => 'Fortnite', 'setting' => '1080p Epic', 'avgFps' => 160],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 300],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 32GB DDR5 5600MHz', 'additionalPrice' => 1100000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah 1TB NVMe Gen4', 'additionalPrice' => 1400000],
                ],
            ],
            [
                '_id' => 'vanguard-lite',
                'name' => 'RigCraft Vanguard Lite',
                'type' => 'prebuilt_pc',
                'category' => 'Gaming PC',
                'brand' => 'RigCraft',
                'price' => 15999000,
                'stock' => 10,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1783783197323-31f5291db6f7?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1783783197323-31f5291db6f7?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'AMD Ryzen 5 7600 (6 Core / 12 Thread, up to 5.1GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 4060 8GB GDDR6',
                    'motherboard' => 'MSI PRO B650M-A WiFi',
                    'ram' => '16GB DDR5 5600MHz (2x8GB)',
                    'storage' => '1TB NVMe PCIe Gen4 SSD',
                    'psu' => '550W 80+ Bronze',
                    'casing' => 'mATX Mesh Airflow',
                    'cooling' => 'Air Cooler 4 Heatpipe',
                    'os' => 'Windows 11 Home (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'AM5',
                    'ramType' => 'DDR5',
                    'powerWattage' => 550,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '1080p Ultra', 'avgFps' => 58],
                    ['gameName' => 'Fortnite', 'setting' => '1080p Epic', 'avgFps' => 140],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 350],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 32GB DDR5 5600MHz', 'additionalPrice' => 1100000],
                    ['title' => 'Upgrade GPU', 'description' => 'Ke RTX 4060 Ti 8GB', 'additionalPrice' => 2800000],
                ],
            ],
            [
                '_id' => 'starter-gtx',
                'name' => 'RigCraft Starter GTX',
                'type' => 'prebuilt_pc',
                'category' => 'Gaming PC',
                'brand' => 'RigCraft',
                'price' => 9499000,
                'stock' => 18,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'Intel Core i3-12100F (4 Core / 8 Thread, up to 4.3GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 3050 6GB GDDR6',
                    'motherboard' => 'Gigabyte H610M S2H DDR4',
                    'ram' => '16GB DDR4 3200MHz (2x8GB)',
                    'storage' => '512GB NVMe PCIe Gen3 SSD',
                    'psu' => '500W 80+ Bronze',
                    'casing' => 'mATX Compact Case',
                    'cooling' => 'Intel Stock Cooler',
                    'os' => 'Windows 11 Home (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'LGA1700',
                    'ramType' => 'DDR4',
                    'powerWattage' => 500,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '1080p Medium', 'avgFps' => 45],
                    ['gameName' => 'Fortnite', 'setting' => '1080p High', 'avgFps' => 90],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 220],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 32GB DDR4 3200MHz', 'additionalPrice' => 750000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah 1TB NVMe Gen3', 'additionalPrice' => 550000],
                ],
            ],
            [
                '_id' => 'apex-rtx4080',
                'name' => 'RigCraft Apex RTX 4080',
                'type' => 'prebuilt_pc',
                'category' => 'Gaming PC',
                'brand' => 'RigCraft',
                'price' => 43999000,
                'stock' => 4,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1779452525206-b3bb841dd4e6?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1779452525206-b3bb841dd4e6?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1741392076269-471898558663?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1783783197323-31f5291db6f7?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'Intel Core i9-14900K (24 Core / 32 Thread, up to 6.0GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 4080 Super 16GB GDDR6X',
                    'motherboard' => 'ASUS TUF Gaming Z790-Plus WiFi',
                    'ram' => '32GB DDR5 6400MHz CL32 (2x16GB)',
                    'storage' => '2TB NVMe PCIe Gen4 SSD',
                    'psu' => '1000W 80+ Gold Fully Modular',
                    'casing' => 'Lian Li O11 Dynamic EVO',
                    'cooling' => '360mm AIO Liquid Cooler',
                    'os' => 'Windows 11 Pro (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'LGA1700',
                    'ramType' => 'DDR5',
                    'powerWattage' => 1000,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '4K Ultra + DLSS', 'avgFps' => 95],
                    ['gameName' => 'Fortnite', 'setting' => '1440p Epic', 'avgFps' => 280],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 400],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 64GB DDR5 6400MHz', 'additionalPrice' => 2200000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah 4TB NVMe Gen4', 'additionalPrice' => 2500000],
                ],
            ],
            [
                '_id' => 'forge-creator',
                'name' => 'RigCraft Forge Creator',
                'type' => 'prebuilt_pc',
                'category' => 'Creator PC',
                'brand' => 'RigCraft',
                'price' => 19999000,
                'stock' => 7,
                'status' => 'Aktif',
                'image_url' => 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?auto=format&fit=crop&w=1400&q=90',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1741392076269-471898558663?auto=format&fit=crop&w=1400&q=90',
                    'https://images.unsplash.com/photo-1779452525206-b3bb841dd4e6?auto=format&fit=crop&w=1400&q=90',
                ],
                'specs' => [
                    'processor' => 'Intel Core i7-14700F (20 Core / 28 Thread, up to 5.4GHz)',
                    'gpu' => 'NVIDIA GeForce RTX 4060 Ti 16GB GDDR6',
                    'motherboard' => 'MSI MAG B760 Tomahawk WiFi',
                    'ram' => '32GB DDR5 5600MHz (2x16GB)',
                    'storage' => '2TB NVMe PCIe Gen4 SSD',
                    'psu' => '750W 80+ Gold Fully Modular',
                    'casing' => 'Fractal Design Pop Air',
                    'cooling' => '240mm AIO Liquid Cooler',
                    'os' => 'Windows 11 Pro (Pre-installed)',
                    'warranty' => '2 tahun garansi resmi sparepart & jasa rakit',
                    'socket' => 'LGA1700',
                    'ramType' => 'DDR5',
                    'powerWattage' => 750,
                ],
                'gameBenchmarks' => [
                    ['gameName' => 'Cyberpunk 2077', 'setting' => '1440p Ultra', 'avgFps' => 75],
                    ['gameName' => 'Fortnite', 'setting' => '1080p Epic', 'avgFps' => 200],
                    ['gameName' => 'Valorant', 'setting' => '1080p High', 'avgFps' => 360],
                ],
                'upgradeOptions' => [
                    ['title' => 'Upgrade RAM', 'description' => 'Ke 64GB DDR5 5600MHz', 'additionalPrice' => 1800000],
                    ['title' => 'Upgrade Storage', 'description' => 'Tambah 4TB NVMe Gen4', 'additionalPrice' => 2500000],
                    ['title' => 'Upgrade GPU', 'description' => 'Ke RTX 4070 Ti Super 16GB', 'additionalPrice' => 6500000],
                ],
            ],
        ];
    }
}
