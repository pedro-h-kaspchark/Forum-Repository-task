<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Forum extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'start_at',
        'status',
        'user_id',
        'comments_count',
        'last_activity_at',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    protected $appends = ['status_label'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id');
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->start_at && $this->start_at->isFuture()) {
            return 'agendado';
        }

        return $this->status;
    }
}
