<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemAddon extends Model
{
    protected $table = 'order_item_addons';

    protected $fillable = [
        'order_item_id',
        'addon_id',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    /**
     * Get the order item that owns the addon.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Get the addon that owns the order item addon.
     */
    public function addon(): BelongsTo
    {
        return $this->belongsTo(Addon::class);
    }
}
