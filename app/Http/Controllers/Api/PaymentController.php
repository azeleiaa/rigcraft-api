<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;

/**
 * Midtrans Snap payment (Sandbox default, production via env).
 * Server key TIDAK PERNAH keluar ke frontend — hanya snap token.
 */
class PaymentController extends Controller
{
    private function configure(): ?string
    {
        $serverKey = trim((string) config('services.midtrans.server_key'));
        if (empty($serverKey)) {
            return 'MIDTRANS_SERVER_KEY belum diisi di environment server.';
        }
        MidtransConfig::$serverKey = $serverKey;
        MidtransConfig::$isProduction = (bool) config('services.midtrans.is_production', false);
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;

        return null;
    }

    /**
     * Buat Snap token untuk order milik user (harus login).
     * Order dibuat dulu via POST /orders (status Menunggu Pembayaran),
     * lalu frontend panggil endpoint ini untuk membuka popup Snap.
     */
    public function snapToken(Request $request, $id)
    {
        if ($err = $this->configure()) {
            return response()->json(['success' => false, 'message' => $err], 500);
        }

        $userId = (string) auth('api')->id();
        $order = Order::where('_id', $id)->where('userId', $userId)->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }
        if ($order->status === 'Dibatalkan') {
            return response()->json(['success' => false, 'message' => 'Pesanan sudah dibatalkan.'], 422);
        }
        if (!empty($order->paymentStatus) && $order->paymentStatus === 'paid') {
            return response()->json(['success' => false, 'message' => 'Pesanan ini sudah dibayar.'], 422);
        }

        // Selalu buat token + order_id baru agar user bisa ganti metode bayar.
        // (order_id lama yang masih pending tidak bisa dipakai ulang oleh Midtrans.)
        // Webhook mencocokkan via prefix orderNumber, jadi order tetap ketemu.

        // Midtrans: order_id hanya boleh alfanumerik + - _ ~ .
        // orderNumber kita (#RG-...) mengandung '#', jadi sanitasi dulu.
        // SELALU baru (timestamp) agar tidak "has already been taken".
        $midtransOrderId = 'RG-'.preg_replace('/[^A-Za-z0-9\-_~.]/', '', (string) $order->orderNumber).'-'.time();
        $itemDetails = [];
        foreach ($order->items ?? [] as $item) {
            $itemDetails[] = [
                'id' => substr((string) ($item['productId'] ?? 'item'), 0, 50),
                'price' => (int) ($item['priceAtPurchase'] ?? 0),
                'quantity' => (int) ($item['quantity'] ?? 1),
                'name' => substr((string) ($item['name'] ?? 'Produk'), 0, 50),
            ];
        }
        // Ongkir sebagai item Midtrans agar rincian popup = total yang dibayar
        if ((int) ($order->shippingCost ?? 0) > 0) {
            $itemDetails[] = [
                'id' => 'ongkir',
                'price' => (int) $order->shippingCost,
                'quantity' => 1,
                'name' => substr('Ongkir '.($order->shippingDetails['courier'] ?? ''), 0, 50),
            ];
        }

        $params = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => (int) $order->totalAmount,
            ],
            'customer_details' => [
                'first_name' => substr((string) ($order->customerName ?? 'Pelanggan'), 0, 50),
                'email' => (string) ($order->customerEmail ?? ''),
            ],
            'item_details' => $itemDetails,
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat sesi pembayaran: '.$e->getMessage(),
            ], 502);
        }

        $order->snapToken = $snapToken;
        $order->midtransOrderId = $midtransOrderId;
        $order->paymentStatus = 'pending';
        if ($order->status === 'Diproses') {
            // Order baru dari checkout langsung berstatus Diproses; turunkan
            // ke Menunggu Pembayaran sampai webhook bilang lunas.
            $order->status = 'Menunggu Pembayaran';
        }
        $order->save();

        return response()->json([
            'success' => true,
            'data' => [
                'snapToken' => $snapToken,
                'orderNumber' => $order->orderNumber,
                'totalAmount' => (int) $order->totalAmount,
                'isProduction' => (bool) config('services.midtrans.is_production', false),
            ],
        ]);
    }

    /**
     * Webhook Midtrans (TANPA auth — diverifikasi via signature_key).
     * Daftarkan URL ini di dashboard Midtrans:
     * https://<railway>/api/v1/midtrans/notification
     */
    public function notification(Request $request)
    {
        $serverKey = trim((string) config('services.midtrans.server_key'));
        if (empty($serverKey)) {
            return response()->json(['success' => false, 'message' => 'Server key belum dikonfigurasi.'], 500);
        }

        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signature = (string) $request->input('signature_key', '');
        $txStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = (string) $request->input('fraud_status', 'accept');

        if ($orderId === '' || $signature === '') {
            return response()->json(['success' => false, 'message' => 'Payload tidak lengkap.'], 400);
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
        if (!hash_equals($expected, $signature)) {
            \Illuminate\Support\Facades\Log::warning('Midtrans webhook: signature mismatch.', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
                'server_key_prefix' => substr($serverKey, 0, 14),
                'server_key_len' => strlen($serverKey),
            ]);

            return response()->json(['success' => false, 'message' => 'Signature tidak valid.'], 403);
        }

        $order = Order::where('midtransOrderId', $orderId)->first();
        if (!$order) {
            // order_id = RG-<orderNumber-tanpa-#>-<timestamp>:
            // cocokkan via prefix orderNumber (tanpa # dan tanpa timestamp).
            $orders = Order::orderBy('created_at', 'desc')->limit(50)->get();
            foreach ($orders as $candidate) {
                $prefix = 'RG-'.preg_replace('/[^A-Za-z0-9\-_~.]/', '', (string) $candidate->orderNumber);
                if (str_starts_with($orderId, $prefix)) {
                    $order = $candidate;
                    break;
                }
            }
        }
        // Fallback terakhir: order_id lama = orderNumber mentah
        $order ??= Order::where('orderNumber', $orderId)->first();

        if (!$order) {
            \Illuminate\Support\Facades\Log::warning('Midtrans webhook: order tidak ketemu.', ['order_id' => $orderId]);

            return response()->json(['success' => false, 'message' => 'Order tidak ditemukan.'], 404);
        }

        if ($txStatus === 'capture' || $txStatus === 'settlement') {
            if ($fraudStatus === 'accept') {
                $order->paymentStatus = 'paid';
                if (in_array($order->status, ['Menunggu Pembayaran', 'Diproses'], true)) {
                    $order->status = 'Diproses';
                }
                $order->save();
            }
        } elseif ($txStatus === 'pending') {
            $order->paymentStatus = 'pending';
            $order->save();
        } elseif (in_array($txStatus, ['deny', 'cancel', 'failure'], true)) {
            $order->paymentStatus = 'failed';
            $order->save();
        } elseif ($txStatus === 'expire') {
            $order->paymentStatus = 'expired';
            $order->status = 'Dibatalkan';
            $order->save();
            foreach ($order->items ?? [] as $item) {
                if (!isset($item['productId'])) {
                    continue;
                }
                $product = \App\Models\Product::find($item['productId']);
                if ($product && isset($product->stock)) {
                    $product->stock = (int) $product->stock + (int) ($item['quantity'] ?? 1);
                    $product->save();
                }
            }
        }

        return response()->json(['success' => true]);
    }
}
