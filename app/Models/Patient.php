<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Patient extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'dob' => 'date',
        'manual_last_visit_date' => 'date',
        'legacy_visits_count' => 'integer',
        'age_years' => 'integer',
        'age_months' => 'integer',
        'age_days' => 'integer',
    ];

    protected $appends = ['patient_identifier', 'patient_number', 'photo_url'];

    public function numberingProfile(): BelongsTo
    {
        return $this->belongsTo(PatientNumberingProfile::class, 'patient_numbering_profile_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function latestVisit(): HasOne
    {
        return $this->hasOne(Visit::class)->latestOfMany('visit_date');
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(PatientVital::class)->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PatientAttachment::class)->latest();
    }

    public function queueTokens(): HasMany
    {
        return $this->hasMany(PatientQueueToken::class);
    }

    public function todayQueueToken(): HasOne
    {
        return $this->hasOne(PatientQueueToken::class)
            ->whereDate('token_date', now()->toDateString())
            ->whereIn('status', ['waiting', 'calling', 'in_consultation'])
            ->latest('id');
    }

    public function getEffectiveLastVisitDateAttribute(): ?string
    {
        $rawDigitalDate = $this->visits_max_visit_date
            ?? ($this->relationLoaded('latestVisit') ? $this->latestVisit?->visit_date : null)
            ?? $this->visits()->max('visit_date');

        $digitalDate = null;
        if ($rawDigitalDate instanceof \DateTimeInterface) {
            $digitalDate = $rawDigitalDate->format('Y-m-d');
        } elseif (is_string($rawDigitalDate) && trim($rawDigitalDate) !== '') {
            $digitalDate = substr(trim($rawDigitalDate), 0, 10);
        }

        if ($digitalDate && $this->manual_last_visit_date) {
            $manualDate = $this->manual_last_visit_date->toDateString();

            return $digitalDate > $manualDate ? (string) $digitalDate : $manualDate;
        }

        if ($digitalDate) {
            return (string) $digitalDate;
        }

        return $this->manual_last_visit_date?->toDateString();
    }

    public function getEffectiveVisitsCountAttribute(): int
    {
        $digitalCount = $this->visits_count ?? $this->visits()->count();
        $legacyCount = (int) ($this->legacy_visits_count ?? 0);

        return $digitalCount + $legacyCount;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (empty($this->photo_path)) {
            return null;
        }

        if (! $this->exists || ! $this->getKey()) {
            return Storage::disk('public')->url($this->photo_path);
        }

        $version = array_key_exists('updated_at', $this->attributes) && $this->updated_at
            ? $this->updated_at->timestamp
            : 1;

        return route('admin.patients.photo', [
            'patient' => $this->getKey(),
            'v' => $version,
        ], false);
    }

    /**
     * Scope a query to search patients by name, guardian, phone, or identifiers.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term): void {
            $q->where('name', 'like', '%'.$term.'%')
                ->orWhere('guardian_name', 'like', '%'.$term.'%')
                ->orWhere('phone', 'like', '%'.$term.'%')
                ->orWhere('patient_no', 'like', '%'.$term.'%')
                ->orWhere('patient_series', 'like', '%'.$term.'%')
                ->orWhere('patient_code', 'like', '%'.$term.'%')
                ->orWhere('old_or_other_id', 'like', '%'.$term.'%');
        });
    }

    /**
     * Generate the next sequential Old/Other ID using the configured or default prefix and padding.
     */
    public static function generateNextOldOrOtherId(?string $prefix = null, ?int $padding = null): string
    {
        $config = ClinicSetting::currentOldOrOtherIdConfig();
        $prefix = $prefix ?? $config['prefix'];
        $padding = $padding ?? $config['number_padding'];

        $existing = static::withTrashed()
            ->whereNotNull('old_or_other_id')
            ->where('old_or_other_id', 'like', $prefix.'%')
            ->pluck('old_or_other_id');

        $max = 0;
        foreach ($existing as $val) {
            $suffix = substr((string) $val, strlen($prefix));
            if (is_numeric($suffix)) {
                $num = (int) $suffix;
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        $next = $max + 1;
        $numberPart = $padding > 0 ? str_pad((string) $next, $padding, '0', STR_PAD_LEFT) : (string) $next;

        return $prefix.$numberPart;
    }

    public function getPatientIdentifierAttribute(): string
    {
        if ($this->patient_code) {
            return $this->patient_code;
        }

        if ($this->patient_no || $this->patient_series) {
            return (string) $this->patient_no.(string) $this->patient_series;
        }

        return 'P-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getPatientNumberAttribute(): string
    {
        return $this->patient_identifier;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([])
            ->setDescriptionForEvent(fn (string $eventName): string => $this->privacySafeActivityDescription($eventName));
    }

    private function privacySafeActivityDescription(string $eventName): string
    {
        $changedFields = array_values(array_diff(array_keys($this->getDirty()), ['created_at', 'updated_at']));
        $fieldSummary = $changedFields === [] ? '' : ' fields: '.implode(', ', $changedFields);

        return 'patient.'.$eventName.$fieldSummary;
    }

    public function getAgeSummaryAttribute(): string
    {
        $parts = [];
        if (! is_null($this->age_years) && $this->age_years > 0) {
            $parts[] = "{$this->age_years} Y";
        }
        if (! is_null($this->age_months) && $this->age_months > 0) {
            $parts[] = "{$this->age_months} M";
        }
        if ((is_null($this->age_years) || $this->age_years == 0) && ! is_null($this->age_days) && $this->age_days > 0) {
            $parts[] = "{$this->age_days} D";
        }

        if (empty($parts)) {
            return ! is_null($this->age_years) && $this->age_years == 0 ? '0 Y' : 'N/A';
        }

        return implode(' ', $parts);
    }
}
