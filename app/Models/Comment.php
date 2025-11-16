<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'forum_id',
        'user_id',
        'content',
        'parent_id',
        'hidden',
        'hidden_by',
        'hidden_reason',
        'hidden_at',
    ];

    protected $casts = [
        'hidden' => 'boolean',
        'hidden_at' => 'datetime',
    ];

    protected $appends = ['votes_count'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function forum(): BelongsTo
    {
        return $this->belongsTo(Forum::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'message_forum_id');
    }

    public function getVotesCountAttribute()
    {
        return $this->votes()->where('type', 'good')->count()
             - $this->votes()->where('type', 'bad')->count();
    }
}
