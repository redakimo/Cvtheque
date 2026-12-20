<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'first_name', 'last_name', 'email', 'password',
        'role', 'status', 'phone', 'avatar', 'locale', 'dark_mode',
        'google_id', 'linkedin_id', 'oauth_provider', 'oauth_token',
        'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_enabled',
        'login_attempts', 'locked_until', 'last_login_at', 'last_login_ip',
        'gdpr_consent', 'gdpr_consent_at', 'gdpr_deletion_requested_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret',
        'two_factor_recovery_codes', 'oauth_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'gdpr_consent_at' => 'datetime',
            'gdpr_deletion_requested_at' => 'datetime',
            'password' => 'hashed',
            'dark_mode' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'gdpr_consent' => 'boolean',
            'two_factor_recovery_codes' => 'array',
        ];
    }

    // ─── Relations ───────────────────────────────────────────────────────────
    public function candidate(): HasOne
    {
        return $this->hasOne(Candidate::class);
    }

    public function recruiter(): HasOne
    {
        return $this->hasOne(Recruiter::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function conversations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot(['last_read_at', 'is_muted'])
            ->withTimestamps();
    }

    public function gdprRequests(): HasMany
    {
        return $this->hasMany(GdprRequest::class);
    }

    // ─── Accessors ───────────────────────────────────────────────────────────
    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? '')) ?: $this->name;
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return \App\Support\PrivateFile::url($this->avatar);
        }

        $name = urlencode($this->full_name ?: $this->name);
        return "https://ui-avatars.com/api/?name={$name}&background=random";
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────
    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isRecruiter(): bool
    {
        return $this->role === 'recruiter';
    }

    public function isCandidate(): bool
    {
        return $this->role === 'candidate';
    }

    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    public function incrementLoginAttempts(): void
    {
        $this->increment('login_attempts');
        if ($this->login_attempts >= config('auth.max_attempts', 5)) {
            $this->locked_until = now()->addMinutes(config('auth.decay_minutes', 15));
            $this->save();
        }
    }

    public function resetLoginAttempts(): void
    {
        $this->update(['login_attempts' => 0, 'locked_until' => null]);
    }
}
