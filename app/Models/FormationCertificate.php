<?php

namespace App\Models;

use Database\Factories\FormationCertificateFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property-read Formation $formation */
class FormationCertificate extends Model
{
    /** @use HasFactory<FormationCertificateFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'formation_registration_id',
        'formation_id',
        'user_id',
        'certificate_number',
        'issued_at',
        'published_at',
        'revoked_at',
        'qr_payload',
        'badge_payload',
        'skills',
        'criteria',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'published_at' => 'datetime',
            'revoked_at' => 'datetime',
            'badge_payload' => 'array',
            'skills' => 'array',
            'criteria' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(FormationRegistration::class, 'formation_registration_id');
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        $registration = $this->registration;

        return $this->published_at !== null
            && $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture())
            && $registration?->status === FormationRegistration::STATUS_APPROVED
            && $registration->hasEligiblePayment();
    }
}
