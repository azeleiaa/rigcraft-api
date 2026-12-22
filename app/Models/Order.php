<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Order extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'orders';

    protected $fillable = [
        'orderNumber',
        'userId',
        'customerName',
        'customerEmail',
        'totalAmount',
        'shippingCost', // ongkir resmi yang ikut dibayar
        'status', // 'Menunggu Pembayaran', 'Menunggu Verifikasi Pembayaran', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'
        'shippingDetails', // { courier, address }
        'items', // [ { productId, name, priceAtPurchase, quantity, selectedSpecs } ]
        'voucherId',
        'voucherDiscount',
        'assemblyService', // true bila user memilih PC dirakit teknisi
        'assemblyFee', // biaya jasa rakit + instalasi OS (Rp)
        'paymentMethod', // 'QR Statis' | 'Midtrans Snap' (nonaktif)
        'paymentProof', // base64 data-URL bukti transfer (maks ~2MB) — null bila belum ada
        'snapToken', // Midtrans Snap token — NONAKTIF (QR statis), dipertahankan untuk dihidupkan lagi
        'midtransOrderId', // NONAKTIF, dipertahankan untuk dihidupkan lagi
        'paymentStatus', // 'pending' | 'paid' | 'expired' | 'failed' — NONAKTIF, dipertahankan
    ];

    protected $casts = [
        'totalAmount' => 'integer',
        'shippingCost' => 'integer',
        'shippingDetails' => 'array',
        'items' => 'array',
        'voucherDiscount' => 'integer',
        'assemblyService' => 'boolean',
        'assemblyFee' => 'integer',
    ];
}

