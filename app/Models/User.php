<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ConfirmEmailChangeIndonesian;
use App\Notifications\ResetPasswordIndonesian;
use App\Notifications\VerifyEmailIndonesian;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, MustVerifyEmail, Notifiable, SoftDeletes;

    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            if (! filled($user->role)) {
                return;
            }

            if (! ($user->wasRecentlyCreated || $user->wasChanged('role'))) {
                return;
            }

            if (! Role::where('name', $user->role)->exists()) {
                return;
            }

            $user->syncRoles([$user->role]);
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'school_id',
        'username',
        'name',
        'email',
        'pending_email',
        'email_verified_at',
        'phone',
        'notes',
        'avatar_path',
        'password',
        'status',
        'role',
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
            'password' => 'hashed',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ProcurementRequestHistory::class);
    }

    public function negotiations(): HasMany
    {
        return $this->hasMany(ProcurementNegotiation::class);
    }

    public function verifiedRequests(): HasMany
    {
        return $this->hasMany(ProcurementRequest::class, 'verified_by');
    }

    public function reviewedRequests(): HasMany
    {
        return $this->hasMany(ProcurementRequest::class, 'reviewed_by');
    }

    public function verificationFiles(): HasMany
    {
        return $this->hasMany(ProcurementVerificationFile::class, 'uploaded_by');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSchool(): bool
    {
        return $this->role === 'school';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canLogin(): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if (! $this->isSchool()) {
            return true;
        }

        return $this->school !== null && $this->school->isActive();
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function activate(): void
    {
        $this->update(['status' => 'active']);
    }

    public function deactivate(): void
    {
        $this->update(['status' => 'suspended']);
    }

    public function terminateSessions(): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $this->getKey())
                ->delete();
        }
    }

    public function resetPassword(string $newPassword): void
    {
        $this->update(['password' => $newPassword]);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailIndonesian);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordIndonesian($token));
    }

    public function hasPendingEmail(): bool
    {
        return filled($this->pending_email);
    }

    public function requestEmailChange(string $newEmail): void
    {
        $this->update([
            'pending_email' => $newEmail,
        ]);

        $this->notify(new ConfirmEmailChangeIndonesian);
    }

    public function confirmPendingEmail(): void
    {
        DB::transaction(function () {
            $this->email = $this->pending_email;
            $this->pending_email = null;
            $this->email_verified_at = null;

            $this->save();

            $this->sendEmailVerificationNotification();
        });
    }

    public function cancelPendingEmail(): void
    {
        $this->update([
            'pending_email' => null,
        ]);
    }

    public function resetEmailBySuperadmin(): void
    {
        $emailsToClean = array_filter([(string) $this->email, (string) $this->pending_email]);

        static::whereKey($this->id)->update([
            'email' => null,
            'email_verified_at' => null,
            'pending_email' => null,
        ]);

        $this->refresh();

        if (! empty($emailsToClean)) {
            DB::table('password_reset_tokens')
                ->whereIn('email', $emailsToClean)
                ->delete();
        }
    }

    public function canManageSchools(): bool
    {
        return $this->isSuperAdmin();
    }

    public function canManageSubsidiaries(): bool
    {
        return $this->isSuperAdmin();
    }

    public function canProcessProcurement(): bool
    {
        return $this->isAdmin() || $this->isSuperAdmin();
    }

    public function hasTransactionalHistory(): bool
    {
        return $this->histories()->exists()
            || $this->negotiations()->exists()
            || $this->verifiedRequests()->exists()
            || $this->verificationFiles()->exists();
    }

    public function canDecideNegotiation(ProcurementRequest $request): bool
    {
        return $this->isSchool() && $this->school_id === $request->school_id;
    }

    public function canVerifyReceipt(ProcurementRequest $request): bool
    {
        return $this->isSchool() && $this->school_id === $request->school_id;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeSuperAdmin(Builder $query): Builder
    {
        return $query->where('role', 'superadmin');
    }

    public function scopeAdmin(Builder $query): Builder
    {
        return $query->where('role', 'admin');
    }

    public function scopeSchool(Builder $query): Builder
    {
        return $query->where('role', 'school');
    }
}
