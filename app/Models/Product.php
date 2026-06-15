<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'upload_id', 'shopify_product_id', 'handle', 'title', 'body_html', 
        'vendor', 'product_type', 'tags', 'sku', 'price', 'compare_price', 
        'inventory_qty', 'weight', 'weight_unit', 'image_src', 'collection_id'
    ];

    /**
     * Get the master upload tracking file metadata record that introduced this item.
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class, 'upload_id');
    }

    /**
     * Get all execution historical audit logs tracked against this product row.
     */
    public function importLogs(): HasMany
    {
        return $this->hasMany(ImportLog::class, 'product_id');
    }
}
