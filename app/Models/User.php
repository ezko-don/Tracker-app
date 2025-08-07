<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relationships
    public function customerTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'customer_id');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'agent_id');
    }

    // Role-based methods
    public function isCustomer(): bool
    {
        return $this->role === 'CUSTOMER';
    }

    public function isAgent(): bool
    {
        return $this->role === 'AGENT';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function canManageTickets(): bool
    {
        return in_array($this->role, ['AGENT', 'ADMIN']);
    }

    public function canViewAllTickets(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function canAssignTickets(): bool
    {
        return $this->role === 'ADMIN';
    }

    // Scopes
    public function scopeAgents($query)
    {
        return $query->where('role', 'AGENT');
    }

    public function scopeCustomers($query)
    {
        return $query->where('role', 'CUSTOMER');
    }

    public function scopeAdmins($query)
    {
        return $query->where('role', 'ADMIN');
    }
}
