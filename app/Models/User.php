<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_SUPERVISOR = 'supervisor';
    public const ROLE_STAFF = 'staff';
    public const ROLE_CONTROLLER = 'controller';

    public const ROLE_LABELS = [
        self::ROLE_SUPERVISOR => 'Branch Supervisor',
        self::ROLE_STAFF => 'Staff',
        self::ROLE_CONTROLLER => 'Controller',
    ];

    protected $fillable = ['name', 'username', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected $appends = ['role_label'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst($this->role);
    }

    public function routeNotificationForMail(): ?string
    {
        return $this->email;
    }

    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class)->latest()->latest('id');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function inventoryRequests()
    {
        return $this->hasMany(InventoryRequest::class, 'requested_by');
    }
}
