<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['branch_id', 'menu_item_id', 'changed_by', 'old_price_ngn', 'new_price_ngn'];
}
