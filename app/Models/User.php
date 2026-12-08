<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'avatar_id', 'bio', 'position', 'socials', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'socials' => 'array',
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isEditorialStaff(): bool
    {
        return $this->role->isEditorialStaff();
    }

    public function isContributor(): bool
    {
        return $this->role === UserRole::Contributor;
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    /**
     * Why this account may not use the dashboard, or null when it may.
     */
    public function dashboardAccessDenial(): ?string
    {
        return match (true) {
            ! $this->is_active => 'Akun Anda telah dinonaktifkan. Hubungi admin.',
            ! $this->hasVerifiedEmail() => 'Email Anda belum diverifikasi. Cek kotak masuk Anda atau kirim ulang tautan verifikasi.',
            ! $this->isApproved() => 'Akun Anda sedang menunggu persetujuan admin.',
            default => null,
        };
    }

    /**
     * Applicants who verified their email and wait for an admin.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function awaitingApproval(Builder $query): void
    {
        $query->whereNull('approved_at')->whereNotNull('email_verified_at');
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function unverifiedApplicants(Builder $query): void
    {
        $query->whereNull('approved_at')->whereNull('email_verified_at');
    }

    /**
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_id');
    }

    /**
     * @return HasMany<Media, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    /**
     * @return HasMany<EditorialMember, $this>
     */
    public function editorialMemberships(): HasMany
    {
        return $this->hasMany(EditorialMember::class);
    }
}
