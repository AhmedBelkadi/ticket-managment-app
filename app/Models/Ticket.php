<?php

namespace App\Models;

use App\Support\SlaCalculator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'assigned_to',
        'category_id',
        'title',
        'description',
        'status',
        'priority',
        'due_date',
        'is_breached',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'due_date' => 'datetime',
        'is_breached' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedSupport()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function replies()
    {
        return $this->hasMany(TicketReply::class);
    }

    public function publicReplies()
    {
        return $this->hasMany(TicketReply::class)->where('is_internal', false);
    }

    public function refreshSlaBreach(): void
    {
        $breached = SlaCalculator::isBreached($this->due_date, $this->status);
        if ($this->is_breached !== $breached) {
            $this->forceFill(['is_breached' => $breached])->saveQuietly();
        }
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            'low' => 'Low',
            'medium' => 'Medium',
            'high' => 'High',
            'urgent' => 'Urgent',
            default => ucfirst((string) $this->priority),
        };
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            'low' => 'bg-secondary',
            'medium' => 'bg-info',
            'high' => 'bg-warning text-dark',
            'urgent' => 'bg-danger',
            default => 'bg-secondary',
        };
    }
}
