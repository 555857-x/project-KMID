<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Persyaratan extends Model
{
    use HasFactory;

    public const STATUS_PUBLISHED = 'Dipublikasikan';

    public const STATUS_DRAFT = 'Draf';

    protected $fillable = [
        'division',
        'summary',
        'details',
        'status',
    ];

    /**
     * Filter hanya persyaratan yang dipublikasikan.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }
}
