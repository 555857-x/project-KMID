<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrestasiLidm extends Model
{
    use HasFactory;

    public const STATUS_PUBLISHED = 'Dipublikasikan';

    public const STATUS_DRAFT = 'Draf';

    protected $fillable = [
        'title',
        'description',
        'medal',
        'year',
        'division',
        'team_name',
        'team_members',
        'supervisor',
        'status',
        'publication_target',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
        ];
    }

    /**
     * Filter hanya prestasi yang dipublikasikan.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }
}
