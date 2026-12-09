<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * DistributorSeeder — TIMPA seluruh koleksi products dari price list distributor.
 *
 * Sumber: database/seeders/data/*.csv (dihasilkan scripts/xls_to_csv.py dari
 * file .xls distributor; TIDAK dikomit karena binary 1.2MB).
 *
 * Menjalankan truncate() lalu insert ulang, jadi DB selalu == Excel terbaru.
 * Prebuilt PC RigCraft dijalankan ulang di akhir lewat PrebuiltSeeder
 * (additive, _id stabil) supaya katalog prebuilt tidak ikut terhapus.
 * JANGAN jalankan di production yang punya order aktif tanpa backup —
 * order lama menyimpan productId yang ikut terhapus.
 *
 * Specs turunan (socket / ramType / powerWattage) diparse dari nama produk
 * agar validasi Builder (FR-004) tetap jalan:
 *  - CPU: socket dari codename/generasi (LGA1700/LGA1851/AM4/AM5/...)
 *  - Motherboard: socket dari chipset + ramType dari label DDR/D4/D5
 *  - RAM: ramType dari label DDR/D4/D5
 *  - GPU: powerWattage dari pola "NNNW" bila ada, vram dari "N GB"
 *  - PSU: powerWattage dari pola "NNNW" (wajib; row tanpa watt dilewati)
 *  - Casing: formFactor dari pola E-ATX/ATX/M-ATX/MATX/ITX
 *  - Cooling: coolerType dari "AIO/LIQUID" vs "AIR/TOWER/FAN"
 */
class DistributorSeeder extends Seeder
{
    public const DATA_DIR = __DIR__.'/data';

    public function run(): void
    {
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

        Product::truncate();

        $added = 0;
        $skipped = [];
        // Batch 100: 1 query per 100 produk (bukan 980 query satu-satu)
        $batch = [];
        $flush = function () use (&$batch, &$added) {
            if (empty($batch)) {
                return;
            }
            Product::insert($batch);
            $added += count($batch);
            $batch = [];
        };
        foreach ($files as $file => $meta) {
            $path = self::DATA_DIR.'/'.$file;
            if (!file_exists($path)) {
                $this->command?->warn("Lewati {$file}: file tidak ada.");
                continue;
            }
            $rows = $this->readCsv($path);
            foreach ($rows as $row) {
                $product = $this->buildProduct($row, $meta['category'], $meta['vendor']);
                if ($product === null) {
                    $skipped[] = "[{$file}] {$row['name']}";
                    continue;
                }
                $now = now();
                $batch[] = array_merge($product, ['created_at' => $now, 'updated_at' => $now]);
                if (count($batch) >= 100) {
                    $flush();
                }
            }
        }
        $flush();

        $this->command?->info("DistributorSeeder: {$added} produk dimasukkan (truncate dulu).");
        if (!empty($skipped)) {
            $this->command?->warn(count($skipped).' baris dilewati (specs wajib tak terparse):');
            foreach (array_slice($skipped, 0, 30) as $line) {
                $this->command?->line("  - {$line}");
            }
        }

        // Truncate di atas ikut menghapus prebuilt; pasang ulang katalognya.
        $this->call(PrebuiltSeeder::class);
    }

    private function readCsv(string $path): array
    {
        $rows = [];
        if (($h = fopen($path, 'r')) === false) {
            return $rows;
        }
        $header = fgetcsv($h);
        while (($cols = fgetcsv($h)) !== false) {
            if (count($cols) < count($header)) {
                continue;
            }
            $rows[] = array_combine($header, array_slice($cols, 0, count($header)));
        }
        fclose($h);

        return $rows;
    }

    private function buildProduct(array $row, string $category, ?string $vendor): ?array
    {
        $name = $this->cleanName(trim($row['name'] ?? ''));
        $price = (int) ($row['price'] ?? 0);
        $code = trim($row['code'] ?? '');
        if ($name === '' || $price <= 0 || $code === '') {
            return null;
        }

        $brand = $this->guessBrand($name, $vendor);
        $specs = ['distributorCode' => trim($row['code'] ?? '')];
        if (trim($row['barcode'] ?? '') !== '') {
            $specs['barcode'] = trim($row['barcode']);
        }

        switch ($category) {
            case 'CPU':
                $socket = $this->parseCpuSocket($name, $vendor);
                if ($socket === null) {
                    return null;
                }
                $specs['socket'] = $socket;
                $specs['powerWattage'] = $this->parseWatt($name) ?? 125;
                break;

            case 'Motherboard':
                [$socket, $ramType] = $this->parseMobo($name, $vendor);
                if ($socket === null) {
                    return null;
                }
                $specs['socket'] = $socket;
                if ($ramType === null) {
                    return null; // ramType wajib untuk validasi RAM builder
                }
                $specs['ramType'] = $ramType;
                $specs['formFactor'] = $this->parseFormFactor($name) ?? 'ATX';
                $specs['powerWattage'] = 50;
                break;

            case 'RAM':
                $ramType = $this->parseRamType($name);
                if ($ramType === null) {
                    return null;
                }
                $specs['ramType'] = $ramType;
                if ($cap = $this->parseCapacity($name)) {
                    $specs['capacity'] = $cap;
                }
                if ($spd = $this->parseSpeed($name)) {
                    $specs['speed'] = $spd;
                }
                $specs['powerWattage'] = 15;
                break;

            case 'SSD':
                if ($cap = $this->parseCapacity($name)) {
                    $specs['capacity'] = $cap;
                }
                $specs['interface'] = str_contains(strtoupper($name), 'NVME') ? 'NVMe M.2' : 'SATA';
                $specs['powerWattage'] = 10;
                break;

            case 'GPU':
                if ($vram = $this->parseVram($name)) {
                    $specs['vram'] = $vram;
                }
                $specs['powerWattage'] = $this->parseWatt($name) ?? 220;
                break;

            case 'PSU':
                $watt = $this->parseWatt($name);
                if ($watt === null) {
                    return null; // watt wajib untuk kalkulasi daya builder
                }
                $specs['powerWattage'] = $watt;
                $up = strtoupper($name);
                $specs['certification'] = str_contains($up, 'PLATINUM') ? '80 Plus Platinum'
                    : (str_contains($up, 'GOLD') ? '80 Plus Gold'
                    : (str_contains($up, 'BRONZE') ? '80 Plus Bronze' : '80 Plus'));
                $specs['modular'] = str_contains($up, 'MODULAR') ? 'Modular' : 'Non-Modular';
                break;

            case 'Casing':
                $specs['formFactor'] = $this->parseFormFactor($name) ?? 'ATX';
                $specs['powerWattage'] = 0;
                break;

            case 'Cooling':
                $up = strtoupper($name);
                // Aksesori pasta/thermal BUKAN cooler (fan) — kecualikan dari katalog
                if (preg_match('/^\s*PASTA\b/', $up)) {
                    return null;
                }
                $specs['coolerType'] = (str_contains($up, 'AIO') || str_contains($up, 'LIQUID')) ? 'AIO Liquid' : 'Air Cooler';
                $specs['socketSupport'] = 'AM5, AM4, LGA1700, LGA1200';
                $specs['powerWattage'] = 10;
                break;
        }

        return [
            'name' => $name,
            'type' => 'sparepart',
            'category' => $category,
            'brand' => $brand,
            'price' => $price,
            'stock' => 25,
            'status' => 'Aktif',
            'image_url' => $this->placeholderImage($category),
            'specs' => $specs,
        ];
    }

    /**
     * Rapikan nama produk distributor agar layak tampil:
     * huruf depan kapital, spasi ganda, typo umum, kurung tak seimbang.
     */
    private function cleanName(string $name): string
    {
        $name = preg_replace('/\s+/', ' ', trim($name));
        // Typo yang terbukti ada di price list
        $name = str_ireplace('POWER SUPLY', 'POWER SUPPLY', $name);
        $name = str_ireplace('CREEN', 'SCREEN', $name);
        // Kurung buka ganda di awal kode dalam kurung: "DDR4 ((" -> "DDR4 ("
        $name = str_replace('((', '(', $name);
        // Tutup kurung yatim di akhir: "...ARGB)" tanpa "(..." -> buang ")"
        if (substr_count($name, '(') < substr_count($name, ')') && str_ends_with($name, ')')) {
            $name = rtrim(substr($name, 0, -1));
        }
        // Huruf pertama kapital (kasus "fan casing lampu ...")
        if ($name !== '') {
            $name = mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);
        }

        return trim($name);
    }

    private function guessBrand(string $name, ?string $vendor): string
    {
        $up = strtoupper($name);
        // Brand resmi -> caps resmi (bukan Title Case). Urutan: spesifik dulu.
        // Kata generik (PROCESSOR/MOTHERBOARD/CPU/...) SENGAJA tidak ada.
        $brands = [
            'DIGITAL ALLIANCE' => 'Digital Alliance', 'COOLER MASTER' => 'Cooler Master',
            'ID-COOLING' => 'ID-Cooling', 'LIAN LI' => 'Lian Li', 'BE QUIET' => 'be quiet!',
            'SUPER FLOWER' => 'Super Flower', 'DARKFLASH' => 'DarkFlash', 'COLORFUL' => 'Colorful',
            'GIGABYTE' => 'Gigabyte', 'THERMALTAKE' => 'Thermaltake', 'ARMAGGEDDON' => 'Armaggeddon',
            'PHANTEKS' => 'Phanteks', 'CORSAIR' => 'Corsair', 'SAMSUNG' => 'Samsung',
            'SANDISK' => 'SanDisk', 'LEXAR' => 'Lexar', 'KINGSTON' => 'Kingston',
            'ADATA' => 'ADATA', 'NOCTUA' => 'Noctua', 'SEASONIC' => 'Seasonic',
            'ANTEC' => 'Antec', 'DEEPCOOL' => 'DeepCool', 'GAMDIAS' => 'Gamdias',
            'ALCATROZ' => 'Alcatroz', 'LEADTEK' => 'Leadtek', 'VISIPRO' => 'Visipro',
            'ZOTAC' => 'ZOTAC', 'FSP' => 'FSP', 'AEROCOOL' => 'Aerocool',
            'NZXT' => 'NZXT', 'HYTE' => 'HYTE', 'ASROCK' => 'ASRock',
            'ASUS' => 'ASUS', 'MSI' => 'MSI', 'INTEL' => 'Intel',
            'RYZEN' => 'AMD Ryzen', 'AMD' => 'AMD', 'OCYPUS' => 'Ocypus',
            'TRYX' => 'TRYX', 'PLEXTOR' => 'Plextor', 'TRANSCEND' => 'Transcend',
            'PATRIOT' => 'Patriot', 'PNY' => 'PNY', 'ASGARD' => 'Asgard',
            'KAIZEN' => 'Kaizen', 'MCQUEST' => 'MCQuest', 'KAISA' => 'Kaisa',
            'V-GEN' => 'V-Gen', 'EYOTA' => 'Eyota', 'NYK' => 'NYK',
            'ROBOT' => 'Robot', 'LOGITECH' => 'Logitech', 'REXUS' => 'Rexus',
            'FANTECH' => 'Fantech', 'AJAZZ' => 'Ajazz', 'XIGMATEK' => 'Xigmatek',
            'AIGO' => 'Aigo', 'PCCOOLER' => 'PCCooler', 'JUNGLE LEOPARD' => 'Jungle Leopard',
            'HAVN' => 'HAVN', 'INFINITY' => 'Infinity', 'PARADOX' => 'Paradox',
            'GAMEMAX' => 'Gamemax', 'SIMBADDA' => 'Simbadda', 'BULDOZER' => 'Buldozer',
            'DAVEN' => 'Daven', 'CUBE GAMING' => 'Cube Gaming', 'ABKONCORE' => 'Abkoncore',
            'AORUS' => 'Aorus', 'MONTECH' => 'Montech', 'ENLIGHT' => 'Enlight',
            'FIRSTPLAYER' => 'FirstPlayer', 'OCPC' => 'OCPC', 'KLEVV' => 'KLEVV',
            'GALAX' => 'GALAX', 'PALIT' => 'Palit', 'INNO3D' => 'Inno3D',
            'MAXSUN' => 'Maxsun', 'YESTON' => 'Yeston', 'POWERCOLOR' => 'PowerColor',
            'SAPPHIRE' => 'Sapphire', 'XFX' => 'XFX', 'EVGA' => 'EVGA', 'GDA' => 'GDA',
        ];
        foreach ($brands as $key => $official) {
            if (str_contains($up, $key)) {
                return $official;
            }
        }
        // Fallback: token kapital pertama yang bukan kata generik / kode
        $stop = ['PROCESSOR', 'PROC', 'MOTHERBOARD', 'MOBO', 'CPU', 'COOLER', 'VGA', 'RAM', 'SSD', 'CASING', 'CASE', 'FAN', 'POWER', 'SUPPLY', 'SUPLY', 'MEMORY'];
        foreach (preg_split('/\s+/', trim($name)) as $token) {
            $t = strtoupper(trim($token, " \t\n\r\0\x0B.,-_/()"));
            if ($t === '' || is_numeric($t) || strlen($t) < 3) {
                continue;
            }
            if (!in_array($t, $stop, true)) {
                return ucwords(strtolower($t));
            }
        }
        if ($vendor) {
            return $vendor;
        }

        return 'Generic';
    }

    private function parseCpuSocket(string $name, ?string $vendor): ?string
    {
        $up = strtoupper($name);
        if ($vendor === 'Intel') {
            if (str_contains($up, 'ARROW LAKE') || str_contains($up, 'ULTRA')) {
                return 'LGA1851';
            }
            if (str_contains($up, 'RAPTOR LAKE') || str_contains($up, 'ALDER LAKE')) {
                return 'LGA1700';
            }
            if (str_contains($up, 'KABY LAKE')) {
                return 'LGA1151';
            }
            if (preg_match('/\b1[24689]00+[A-Z]*\b/', $up)) {
                return 'LGA1700'; // i3/i5/i7/i9 gen 12-14 tanpa codename
            }
            // Model 5-digit gen 14 tanpa codename (14500, 14400T, ...) — angka kedua '4'
            if (preg_match('/\b1[45]\d{3}[A-Z]*\b/', $up)) {
                return 'LGA1700';
            }
            if (preg_match('/\bG\d{3,4}\b/', $up)) {
                return 'LGA1700'; // Pentium/Celeron Alder Lake (G7400 dst)
            }
        } else {
            if (preg_match('/\b(3200G|3400G|4100)\b/', $up)) {
                return 'AM4'; // Zen+/Zen2 lawas tanpa angka 4-digit
            }
            if (preg_match('/\b(7\d{3}|8\d{3}|9\d{3})\w*\b/', $up)) {
                return 'AM5'; // Ryzen 7000/8000/9000
            }
            if (preg_match('/\b(3\d{3}|4\d{3}|5\d{3})\w*\b/', $up)) {
                return 'AM4'; // Athlon 3000G, Ryzen 3000/4000/5000
            }
            if (str_contains($up, 'THREADRIPPER')) {
                return 'sTRX4';
            }
        }

        return null;
    }

    private function parseMobo(string $name, ?string $vendor): array
    {
        $up = strtoupper($name);
        $socket = null;
        $chips = $vendor === 'Intel'
            // B450 = AM4, B650/B840 = AM5: kadang salah sheet di Excel distributor
            ? ['B860' => 'LGA1851', 'Z890' => 'LGA1851', 'H810' => 'LGA1851', 'B840' => 'AM5', 'B760' => 'LGA1700', 'Z790' => 'LGA1700', 'H770' => 'LGA1700', 'Z690' => 'LGA1700', 'B660' => 'LGA1700', 'H670' => 'LGA1700', 'B650' => 'AM5', 'H610' => 'LGA1700', 'H510' => 'LGA1200', 'B560' => 'LGA1200', 'Z590' => 'LGA1200', 'H410' => 'LGA1200', 'H110' => 'LGA1151', 'B250' => 'LGA1151', 'H81' => 'LGA1150', 'B85' => 'LGA1150', 'B450' => 'AM4']
            : ['X870' => 'AM5', 'B850' => 'AM5', 'B650' => 'AM5', 'A620' => 'AM5', 'X670' => 'AM5', 'B840' => 'AM5', 'B550' => 'AM4', 'A520' => 'AM4', 'B450' => 'AM4', 'X570' => 'AM4'];
        foreach ($chips as $chip => $sock) {
            if (str_contains($up, $chip)) {
                $socket = $sock;
                break;
            }
        }
        if ($socket === null && preg_match('/LGA\s?(\d{4})/', $up, $m)) {
            $socket = 'LGA'.$m[1];
        }
        if ($socket === null && preg_match('/\bAM[45]\b/', $up, $m)) {
            $socket = $m[0];
        }

        $ramType = $this->parseRamType($name);
        if ($ramType === null) {
            // Suffix umum distributor: D4/D5/DDR4/DDR5 di akhir kode
            if (preg_match('/\bD5\b/', $up)) {
                $ramType = 'DDR5';
            } elseif (preg_match('/\bD4\b/', $up)) {
                $ramType = 'DDR4';
            } elseif (preg_match('/DDR3/i', $name)) {
                $ramType = 'DDR3';
            } else {
                // Default aman per platform (chipset modern = DDR5, lama = DDR4)
                $ddr5 = ['LGA1851', 'LGA1700', 'AM5'];
                $ramType = in_array($socket, $ddr5, true) ? 'DDR5' : 'DDR4';
            }
        }

        return [$socket, $ramType];
    }

    private function parseRamType(string $name): ?string
    {
        if (preg_match('/DDR\s?([345])/i', $name, $m)) {
            return 'DDR'.$m[1];
        }
        $up = strtoupper($name);
        if (preg_match('/\bD5\b/', $up)) {
            return 'DDR5';
        }
        if (preg_match('/\bD4\b/', $up)) {
            return 'DDR4';
        }

        return null;
    }

    private function parseCapacity(string $name): ?string
    {
        if (preg_match('/(\d+)\s?GB/i', $name, $m)) {
            return $m[1].'GB';
        }
        if (preg_match('/(\d+)\s?TB/i', $name, $m)) {
            return $m[1].'TB';
        }

        return null;
    }

    private function parseSpeed(string $name): ?string
    {
        if (preg_match('/(\d{4})\s?MHZ/i', $name, $m)) {
            return $m[1].'MHz';
        }

        return null;
    }

    private function parseWatt(string $name): ?int
    {
        if (preg_match('/(\d{3,4})\s?W/i', $name, $m)) {
            return (int) $m[1];
        }
        // Kode model distributor sering = watt (PN600/PN500/P550/P650/PS650G/PS750P/VOLTRON 475/600)
        if (preg_match('/\b(?:PN|P|PS|VOLTRON GOLD|VOLTRON|GOLDS?|MWE GOLD|ELITE GOLD|ELITE NEX|V SFX GOLD|VITA GM|DAGGER PRO|VIP BD|GAMMA)\s?(\d{3,4})\b/i', $name, $m)) {
            $watt = (int) $m[1];
            if ($watt >= 200 && $watt <= 2000) {
                return $watt;
            }
        }

        return null;
    }

    private function parseVram(string $name): ?string
    {
        if (!preg_match('/(\d+)\s?GB/i', $name, $m)) {
            return null;
        }
        if (preg_match('/GDDR\s?(\d)/i', $name, $g)) {
            return $m[1].'GB GDDR'.$g[1];
        }

        return $m[1].'GB';
    }

    private function parseFormFactor(string $name): ?string
    {
        $up = strtoupper($name);
        foreach (['E-ATX', 'EATX', 'XL-ATX', 'ATX', 'M-ATX', 'MATX', 'MICRO-ATX', 'MICRO ATX', 'MDTX', 'MINI-ITX', 'ITX'] as $ff) {
            if (str_contains($up, $ff)) {
                return match ($ff) {
                    'E-ATX', 'EATX' => 'E-ATX',
                    'ATX' => 'ATX',
                    'M-ATX', 'MATX', 'MICRO-ATX', 'MICRO ATX' => 'mATX',
                    'MINI-ITX', 'ITX' => 'ITX',
                    default => $ff,
                };
            }
        }

        return null;
    }

    private function placeholderImage(string $category): string
    {
        return match ($category) {
            'CPU' => 'https://images.unsplash.com/photo-1591799264318-7e6ef8ddb7ea?auto=format&fit=crop&w=900&q=85',
            'Motherboard' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=900&q=85',
            'RAM' => 'https://images.unsplash.com/photo-1562976540-1502c2145186?auto=format&fit=crop&w=900&q=85',
            'SSD' => 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?auto=format&fit=crop&w=900&q=85',
            'GPU' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=900&q=85',
            'PSU' => 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?auto=format&fit=crop&w=900&q=85',
            'Casing' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=900&q=85',
            'Cooling' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=900&q=85',
            default => 'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?auto=format&fit=crop&w=900&q=85',
        };
    }
}
