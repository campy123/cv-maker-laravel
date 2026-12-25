<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use InvalidArgumentException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_USER = 'user';

    public const ACCOUNT_STATUS_ACTIVE = 'active';
    public const ACCOUNT_STATUS_PENDING_DELETION = 'pending_deletion';
    public const ACCOUNT_STATUS_DELETED = 'deleted';
    public const ACCOUNT_STATUS_ANONYMIZED = 'anonymized';

    protected $attributes = [
        'role' => self::ROLE_USER,
        'account_status' => self::ACCOUNT_STATUS_ACTIVE,
    ];

    public function resumes(): HasMany
    {
     return $this->hasMany(Resume::class);
    }
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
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
            'deletion_requested_at' => 'immutable_datetime',
            'scheduled_deletion_at' => 'immutable_datetime',
            'deletion_completed_at' => 'immutable_datetime',
            'password' => 'hashed',
        ];
    }

    public function isActive(): bool
    {
        return $this->account_status === self::ACCOUNT_STATUS_ACTIVE;
    }

    public function isPendingDeletion(): bool
    {
        return $this->account_status === self::ACCOUNT_STATUS_PENDING_DELETION;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    public function setRoleAttribute(mixed $value): void
    {
        if (! in_array($value, [self::ROLE_ADMIN, self::ROLE_USER], true)) {
            throw new InvalidArgumentException('The user role must be admin or user.');
        }

        $this->attributes['role'] = $value;
    }

    /**
    * Get all payments made by the user.
    */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
