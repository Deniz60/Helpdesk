<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    protected static function booted(): void
    {
        static::creating(function (Category $category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    // -------------------------------------------------------------------------
    // İlişkiler
    // -------------------------------------------------------------------------

    /**
     * Kategoriye ait ticket'lar (1-N).
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
