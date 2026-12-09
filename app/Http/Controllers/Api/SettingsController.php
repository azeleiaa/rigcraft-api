<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

/**
 * Profil toko publik (alamat, kontak, jam buka, QRIS, metode bayar, kurir).
 * Dipakai storefront & halaman Pengaturan admin agar tidak hanya
 * tersimpan di localStorage browser admin.
 */
class SettingsController extends Controller
{
    private const DEFAULTS = [
        'name' => 'RigCraft',
        'tagline' => 'Premium gaming rigs dan hardware komputer yang dirakit di Jakarta, Indonesia. Built by gamers for ultimate gamers.',
        'email' => 'support@rigcraft.co.id',
        'phone' => '+62 812-3456-7890',
        'timezone' => 'WIB',
        'address' => 'RigCraft HQ, Ruko Mangga Dua Mall No. 42, Mangga Dua Selatan, Kecamatan Sawah Besar, Jakarta Pusat, DKI Jakarta 10730',
        'hours' => "Senin – Sabtu: 10:00 – 20:00 WIB\nMinggu & tanggal merah: Libur",
        'mapsUrl' => 'https://maps.google.com/?q=Mangga+Dua+Mall+Jakarta',
        'qrisImageUrl' => '',
        'instagram' => 'https://instagram.com',
        'youtube' => 'https://youtube.com',
        'x' => 'https://x.com',
        'paymentMethods' => ['BCA', 'Mandiri', 'QRIS', 'Kredivo', 'GoPay', 'ShopeePay'],
        'shippingCouriers' => ['JNE', 'SiCepat', 'GoSend', 'J&T'],
    ];

    public function show()
    {
        return response()->json([
            'success' => true,
            'data' => $this->settingsData(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:120',
            'tagline' => 'sometimes|nullable|string|max:500',
            'email' => 'sometimes|email|max:255',
            'phone' => 'sometimes|string|max:50',
            'timezone' => 'sometimes|string|in:WIB,WITA,WIT',
            'address' => 'sometimes|string|max:600',
            'hours' => 'sometimes|nullable|string|max:600',
            'mapsUrl' => 'sometimes|nullable|string|max:1000',
            'qrisImageUrl' => 'sometimes|nullable|string|max:2000',
            'instagram' => 'sometimes|nullable|string|max:500',
            'youtube' => 'sometimes|nullable|string|max:500',
            'x' => 'sometimes|nullable|string|max:500',
            'paymentMethods' => 'sometimes|array|max:20',
            'paymentMethods.*' => 'string|max:50',
            'shippingCouriers' => 'sometimes|array|max:20',
            'shippingCouriers.*' => 'string|max:50',
        ]);

        $setting = StoreSetting::where('key', 'store')->first() ?? new StoreSetting(['key' => 'store']);

        foreach ($validated as $key => $value) {
            $setting->{$key} = $value;
        }

        $setting->save();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan toko berhasil disimpan.',
            'data' => $this->settingsData(),
        ]);
    }

    private function settingsData(): array
    {
        $setting = StoreSetting::where('key', 'store')->first();
        $stored = $setting ? $setting->toArray() : [];
        $data = self::DEFAULTS;

        foreach (array_keys(self::DEFAULTS) as $key) {
            if (array_key_exists($key, $stored) && $stored[$key] !== null) {
                $data[$key] = $stored[$key];
            }
        }

        return $data;
    }
}
