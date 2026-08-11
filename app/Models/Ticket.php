<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'customer_id',
        'agent_id',
        'category_id',
        'subject',
        'description',
        'priority',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status'   => TicketStatus::class,
        ];
    }

    // -------------------------------------------------------------------------
    // İlişkiler
    // -------------------------------------------------------------------------

    /**
     * Ticket'ı açan müşteri.
     * İlişki: tickets.customer_id → users.id
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Ticket'a atanmış agent (nullable — henüz atanmamış olabilir).
     * İlişki: tickets.agent_id → users.id
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /**
     * Ticket'ın kategorisi.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Yorumlar (1-N, en yeni önce).
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest();
    }

    /**
     * Ekler (1-N, en yeni önce).
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->latest();
    }

    // -------------------------------------------------------------------------
    // Local Scopes
    // -------------------------------------------------------------------------

    public function scopeOfStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeOfPriority(Builder $query, string $priority): Builder
    {
        return $query->where('priority', $priority);
    }

    public function scopeOfCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Arama ve filtreleme scope'u.
     * Status, Priority, Category ve Konu/Açıklama içinde kelime arama.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($q, $priority) => $q->where('priority', $priority))
            ->when($filters['category_id'] ?? null, fn ($q, $catId) => $q->where('category_id', $catId))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('subject', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            });
    }

    /**
     * Yalnızca belirli kullanıcıya görünecek ticket'lar.
     *
     * - Admin  : tüm ticket'lar
     * - Agent  : agent_id'si kendisi olan ticket'lar (1-N, direkt kolon sorgusu)
     * - Customer: customer_id'si kendisi olan ticket'lar
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isAgent()) {
            return $query->where('agent_id', $user->id);
        }

        // Customer
        return $query->where('customer_id', $user->id);
    }
}
