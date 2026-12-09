<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class StoreSetting extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'settings';

    protected $fillable = [
        'key',
        'name',
        'tagline',
        'email',
        'phone',
        'timezone',
        'address',
        'hours',
        'mapsUrl',
        'qrisImageUrl',
        'instagram',
        'youtube',
        'x',
        'paymentMethods',
        'shippingCouriers',
    ];

    protected $casts = [
        'paymentMethods' => 'array',
        'shippingCouriers' => 'array',
    ];
}
