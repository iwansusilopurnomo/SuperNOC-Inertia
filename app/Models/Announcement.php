<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

class Announcement extends Model
{
    public const TYPES = ['update', 'feature', 'maintenance', 'info'];

    protected $table = 'system_announcements';

    protected $fillable = [
        'title',
        'version',
        'type',
        'content',
        'is_active',
        'show_as_popup',
        'published_at',
        'expires_at',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_as_popup' => 'boolean',
        'published_at' => 'date',
        'expires_at' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'system_announcement_reads', 'announcement_id', 'user_id')
            ->withPivot('read_at');
    }

    public function scopeVisiblePopup(Builder $query): Builder
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        return $query
            ->where('is_active', true)
            ->where('show_as_popup', true)
            ->where(function (Builder $q) use ($today) {
                $q->whereNull('published_at')
                    ->orWhereDate('published_at', '<=', $today);
            })
            ->where(function (Builder $q) use ($today) {
                $q->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', $today);
            });
    }

    public function scopeUnreadBy(Builder $query, int $userId): Builder
    {
        return $query->whereDoesntHave('readers', function (Builder $q) use ($userId) {
            $q->where('users.id', $userId);
        });
    }
}
