<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Visit extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'visit_date' => 'date',
        'follow_up_date' => 'date',
        'age_at_visit' => 'integer',
        'age_months' => 'integer',
        'age_days' => 'integer',
        'finalized_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'prescriber_snapshot' => 'array',
        'prescription_authorizer_snapshot' => 'array',
        'patient_snapshot' => 'array',
        'physical_generals' => 'array',
    ];

    protected $appends = ['age_summary', 'share_url'];

    protected static function booted(): void
    {
        static::creating(function (Visit $visit): void {
            if (empty($visit->share_token)) {
                $visit->share_token = bin2hex(random_bytes(16));
            }
        });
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

        return 'visit.'.$eventName.$fieldSummary;
    }

    public function getAgeSummaryAttribute(): string
    {
        $parts = [];
        if (! is_null($this->age_at_visit) && $this->age_at_visit > 0) {
            $parts[] = "{$this->age_at_visit} Y";
        }
        if (! is_null($this->age_months) && $this->age_months > 0) {
            $parts[] = "{$this->age_months} M";
        }
        if ((is_null($this->age_at_visit) || $this->age_at_visit == 0) && ! is_null($this->age_days) && $this->age_days > 0) {
            $parts[] = "{$this->age_days} D";
        }

        if (empty($parts)) {
            if (! is_null($this->age_at_visit) && $this->age_at_visit == 0) {
                return '0 Y';
            }

            return $this->patient?->age_summary ?? 'N/A';
        }

        return implode(' ', $parts);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(VisitAmendment::class)->latest();
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function symptoms()
    {
        return $this->belongsToMany(Symptom::class, 'visit_symptom')->withPivot('note');
    }

    public function prescriptionItems()
    {
        return $this->hasMany(PrescriptionItem::class)->orderBy('sort_order');
    }

    public function labInvestigations(): HasMany
    {
        return $this->hasMany(VisitLabInvestigation::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PatientAttachment::class)->latest();
    }

    public function vital(): HasOne
    {
        return $this->hasOne(PatientVital::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function adviceItems()
    {
        return $this->belongsToMany(AdviceItem::class, 'visit_advice');
    }

    public function foodRestrictions()
    {
        return $this->belongsToMany(FoodRestriction::class, 'visit_food_restriction');
    }

    public function ensureShareToken(): string
    {
        if (empty($this->share_token)) {
            $this->share_token = bin2hex(random_bytes(16));
            if ($this->exists) {
                try {
                    $this->saveQuietly();
                } catch (\Throwable) {
                    // Safe write protection during read/serialization operations
                }
            }
        }

        return $this->share_token;
    }

    public const THERMAL_STATE_LABELS = [
        'chilly' => 'Chilly (শীতকাতর)',
        'hot' => 'Hot (উষ্ণকাতর)',
        'ambithermal' => 'Ambithermal (উভয়কাতর)',
        'chilly_open_air' => 'Chilly + Craves Open Air',
        'hot_head_cold_feet' => 'Hot Head, Cold Extremities',
        'variable_normal' => 'Balanced / Variable (স্বাভাবিক/পরিবর্তনশীল)',
    ];

    public function getShareUrlAttribute(): string
    {
        return ! empty($this->share_token) ? url('/rx/'.$this->share_token) : '';
    }

    /**
     * @return list<string>
     */
    public static function allowedThermalStates(): array
    {
        return array_keys(self::THERMAL_STATE_LABELS);
    }

    public static function formatThermalStateLabel(?string $state): string
    {
        if ($state === null || trim($state) === '') {
            return '';
        }

        return self::THERMAL_STATE_LABELS[$state] ?? ucwords(str_replace('_', ' ', $state));
    }

    /**
     * Validate a physical general field that may be stored as either a multi-select array or legacy string.
     */
    public static function stringOrTagArrayRule(string $attributeLabel = 'field'): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($attributeLabel): void {
            if ($value === null || $value === '' || $value === []) {
                return;
            }

            if (is_string($value)) {
                if (mb_strlen($value) > 2000) {
                    $fail("The {$attributeLabel} may not exceed 2000 characters.");
                }

                return;
            }

            if (is_array($value)) {
                if (count($value) > 50) {
                    $fail("The {$attributeLabel} may not exceed 50 selected items.");

                    return;
                }

                foreach ($value as $item) {
                    if (! is_string($item) || mb_strlen($item) > 200) {
                        $fail("Each selected option in {$attributeLabel} must be text of at most 200 characters.");

                        return;
                    }
                }

                return;
            }

            $fail("The {$attributeLabel} must be text or a list of selected options.");
        };
    }

    /**
     * Format a multi-select array or legacy string physical-general value into readable text.
     */
    public static function formatPhysicalGeneralText(mixed $value): string
    {
        if (is_array($value)) {
            $items = array_values(array_filter(
                array_map(static fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '', $value),
                static fn (string $v): bool => $v !== ''
            ));

            return implode(', ', $items);
        }

        if (is_string($value)) {
            return trim($value);
        }

        return '';
    }

    /**
     * Normalize multiline chief-complaint text and strip dangling empty prompt headers.
     */
    public static function formatChiefComplaintText(?string $value, bool $preserveNonEmptyFallback = false): string
    {
        if (! is_string($value)) {
            return '';
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", trim($value));
        if ($normalized === '') {
            return '';
        }

        $cleaned = preg_replace('/(?:\n+|\A)\s*\[(?:Chief Complaints|বর্তমান প্রধান লক্ষণ)[^\]]*\]:\s*\z/u', '', $normalized);
        $cleaned = trim((string) ($cleaned ?? $normalized));
        $cleaned = preg_replace("/\n{3,}/", "\n\n", $cleaned) ?? $cleaned;

        if ($cleaned === '' && $preserveNonEmptyFallback) {
            return $normalized;
        }

        return $cleaned;
    }
}
