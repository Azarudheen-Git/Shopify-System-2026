<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    // Point explicitly to your custom table name layout override
    protected $table = 'import_logs';

    protected $fillable = ['upload_id', 'product_id', 'sku', 'status', 'message'];

    /**
     * Get the parent upload record processing this log event.
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class, 'upload_id');
    }

    /**
     * Get the specific product target being tracked by this log message block.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
