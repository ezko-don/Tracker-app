<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'subject',
        'body',
        'state',
        'priority',
        'ticket_type',
        'category',
        'customer_id',
        'agent_id',
        'revision_count',
        'first_response_at',
        'resolved_at',
        'closed_at',
    ];

    protected $casts = [
        'first_response_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($ticket) {
            if (empty($ticket->uuid)) {
                $ticket->uuid = (string) Str::uuid();
            }
        });
    }

    // Relationships
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(TicketRevision::class);
    }

    public function threads(): HasMany
    {
        return $this->hasMany(TicketThread::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function mediaRequest(): HasOne
    {
        return $this->hasOne(MediaRequest::class);
    }

    public function designRequest(): HasOne
    {
        return $this->hasOne(DesignRequest::class);
    }

    // Business Logic Methods
    public function canBeRevised(): bool
    {
        return $this->revision_count < 3 && 
               in_array($this->state, ['OPEN', 'WAITING_CUSTOMER']);
    }

    public function incrementRevisionCount(): void
    {
        $this->increment('revision_count');
    }

    public function getTicketNumber(): string
    {
        return '#TID-' . $this->id;
    }

    public function changeState(string $newState): void
    {
        $oldState = $this->state;
        $this->state = $newState;
        
        // Set timestamps based on state changes
        switch ($newState) {
            case 'IN_PROGRESS':
                if (is_null($this->first_response_at)) {
                    $this->first_response_at = now();
                }
                break;
            case 'RESOLVED':
                $this->resolved_at = now();
                break;
            case 'CLOSED':
                $this->closed_at = now();
                break;
        }
        
        $this->save();
        
        // Dispatch events for state changes
        event(new \App\Events\TicketStateChanged($this, $oldState, $newState));
    }

    public function isOverdue(): bool
    {
        if ($this->state === 'CLOSED') {
            return false;
        }
        
        $slaHours = $this->getSlaHours();
        return $this->created_at->addHours($slaHours)->isPast();
    }

    private function getSlaHours(): int
    {
        // Rush priority for design requests gets 1 hour SLA
        if ($this->ticket_type === 'DESIGN' && 
            $this->designRequest && 
            $this->designRequest->priority_override === 'RUSH') {
            return 1;
        }
        
        // Default SLA is 4 hours
        return 4;
    }

    // Scopes
    public function scopeByState($query, string $state)
    {
        return $query->where('state', $state);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('ticket_type', $type);
    }

    public function scopeAssignedTo($query, int $agentId)
    {
        return $query->where('agent_id', $agentId);
    }

    public function scopeOverdue($query)
    {
        return $query->where('state', '!=', 'CLOSED')
                    ->where('created_at', '<', now()->subHours(4));
    }
}
