<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['order_id', 'provider', 'reference', 'status', 'amount_kobo', 'currency', 'provider_transaction_id', 'paid_at'];

    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'paid_at' => 'datetime', 'amount_kobo' => 'integer'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
