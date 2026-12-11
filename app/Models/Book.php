<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Book extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'title',
        'author',
        'price',
        'category_id',
    ];

    /**
     * Cast price to a decimal with 2 places in JSON responses.
     */
    protected $casts = [
        'price' => 'decimal:2',
    ];

    /**
     * Each Book belongs to one Category.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
