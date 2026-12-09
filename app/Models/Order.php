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
        'shippingCost', // ongkir resmi yang ikut dibayar via Midtrans
        'status', // 'Menunggu Pembayaran', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'
        'shippingDetails', // { courier, address }
        'items', // [ { productId, name, priceAtPurchase, quantity, selectedSpecs } ]
        'voucherId',
        'voucherDiscount',
        'paymentMethod',
        'snapToken', // Midtrans Snap token (dibuat per order)
        'midtransOrderId', // order_id unik untuk Midtrans (boleh beda dgn orderNumber)
        'paymentStatus', // 'pending' | 'paid' | 'expired' | 'failed'
    ];

    protected $casts = [
        'totalAmount' => 'integer',
        'shippingCost' => 'integer',
        'shippingDetails' => 'array',
        'items' => 'array',
        'voucherDiscount' => 'integer',
    ];
}

