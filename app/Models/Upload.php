<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Upload extends Model
{
    protected $fillable = ['file_name', 'total_records', 'success_count', 'failed_count', 'status'];

    /**
     * Get all product import status rows created by this upload file.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'upload_id');
    }

    /**
     * Get all granular error logs associated with this upload session.
     */
    public function importLogs(): HasMany
    {
        return $this->hasMany(ImportLog::class, 'upload_id');
    }
}
?>