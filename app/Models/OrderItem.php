<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'menu_item_id', 'menu_item_size_id', 'name', 'size_label', 'unit_price_ngn', 'qty', 'line_total_ngn'];
}
