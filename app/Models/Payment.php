<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'invoice_id', 'amount', 'currency', 'qr_string', 'qr_image', 'status', 'expires_at', 'paid_at'
    ];

    // Ensure date/time fields are cast to DateTime (Carbon) instances
    protected $casts = [
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];
}
