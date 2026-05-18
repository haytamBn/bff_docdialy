<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Vaccination
 * @package App\Central
 * @OA\Schema(
 *     schema="VaccinationRequest",
 *     type="object",
 *     title="Vaccination Request",
 *     required={"name","threshold", "margin", "age_days", "age_months", "age_years"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="threshold", type="integer"),
 *         @OA\Property(property="margin", type="integer"),
 *         @OA\Property(property="age_days", type="integer"),
 *         @OA\Property(property="age_months", type="integer"),
 *         @OA\Property(property="age_years", type="integer"),
 *     }
 * )
 */
class Vaccination extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'manufacturer',
        'description',
        'threshold',
        'margin',
        'age_days',
        'age_months',
        'age_years',
        'gender',
        'is_active',
        'is_system',
        'user_id',
        'vaccination_parent_id',
        'family_name',
        'parent_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo('App\User');

    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(__CLASS__, 'parent_id');
    }

    public function toArrayWithDoctor(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name ?? null,
            'manufacturer' => $this->manufacturer ?? null,
            'description' => $this->description ?? null,
            'threshold' => $this->threshold ?? null,
            'margin' => $this->margin ?? null,
            'age_days' => $this->age_days ?? null,
            'age_months' => $this->age_months ?? null,
            'age_years' => $this->age_years ?? null,
            'post_dose_interval' => $this->postDoseInterval(),
            'is_active' => $this->is_active ?? true,
            'is_system' => $this->is_system ?? false,
            'family_name' => $this->family_name ?? null,
            'doctor' => $this->user
                ? $this->user->only(['id', 'first_name', 'last_name', 'gender'])
                : null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }

    public function postDoseInterval(): ?array
    {
        if (!$this->parent) {
            return null;
        }

        $child = [
            'y' => $this->age_years ?? 0,
            'm' => $this->age_months ?? 0,
            'd' => $this->age_days ?? 0,
        ];

        $parent = [
            'y' => $this->parent->age_years ?? 0,
            'm' => $this->parent->age_months ?? 0,
            'd' => $this->parent->age_days ?? 0,
        ];

        if (
            $child['y'] < $parent['y'] ||
            ($child['y'] === $parent['y'] && $child['m'] < $parent['m']) ||
            ($child['y'] === $parent['y'] && $child['m'] === $parent['m'] && $child['d'] < $parent['d'])
        ) {
            return null;
        }

        $years = $child['y'] - $parent['y'];
        $months = $child['m'] - $parent['m'];
        $days = $child['d'] - $parent['d'];

        if ($days < 0) {
            $days += 30;
            $months--;
        }

        if ($months < 0) {
            $months += 12;
            $years--;
        }

        return [
            'years' => $years,
            'months' => $months,
            'days' => $days,
        ];
    }

    public function toArrayWithPatientVaccination($patient, $status = null): array
    {
        $patient_vaccination = $this->patientVaccination()
            ->where('patient_id', $patient->id)
            ->first();

        $age_days = $patient_vaccination->age_days ?? ($this->age_days ?? 0);
        $age_months = $patient_vaccination->age_months ?? ($this->age_months ?? 0);
        $age_years = $patient_vaccination->age_years ?? ($this->age_years ?? 0);

        if ($patient->birth_date) {
            $expected_date = Carbon::parse($patient->birth_date)
                ->addYears($age_years)
                ->addMonths($age_months)
                ->addDays($age_days);
        } else {
            $expected_date = null;
        }

        if ($patient_vaccination && $patient_vaccination->expected_date) {
            $reminder_date = Carbon::createFromTimestamp($patient_vaccination->expected_date);
        } else {
            $reminder_date = null;
        }

        if ($status === null) {
            $threshold = $patient_vaccination->threshold ?? ($this->threshold ?? 0);
            $margin = $patient_vaccination->margin ?? ($this->margin ?? 0);

            $status = 'not_required';

            $status_date = $reminder_date instanceof Carbon
                ? $reminder_date
                : $expected_date;

            if (
                (!$patient_vaccination || ($patient_vaccination && $patient_vaccination->status === 'pending'))
                && $status_date instanceof Carbon
            ) {
                $now = now();
                $upcoming = $status_date->copy()->subDays($threshold);
                $late = $status_date->copy()->addDays($margin);

                if ($now->between($upcoming, $late)) {
                    $status = 'upcoming';
                } elseif ($now->gt($late)) {
                    $status = 'late';
                }
            } elseif ($patient_vaccination && $patient_vaccination->status !== 'pending') {
                $status = $patient_vaccination->status;
            }
        }
        return [
            'id' => $this->id,
            'is_created' => (bool) $patient_vaccination,
            'status' => $status,
            'comment' => $patient_vaccination->comment ?? null,
            'injection_date' => $patient_vaccination->injection_date ?? null,
            'lot_number' => $patient_vaccination->lot_number ?? null,
            'name' => $patient_vaccination->name ?? ($this->name ?? null),
            'manufacturer' => $patient_vaccination->manufacturer ?? ($this->manufacturer ?? null),
            'description' => $patient_vaccination->description ?? ($this->description ?? null),
            'threshold' => $patient_vaccination->threshold ?? ($this->threshold ?? null),
            'margin' => $patient_vaccination->margin ?? ($this->margin ?? null),
            'expected_date' => $expected_date ? $expected_date->getTimestamp() : null,
            'reminder_date' => $reminder_date ? $reminder_date->getTimestamp() : null,
            'age_days' => $age_days,
            'age_months' => $age_months,
            'age_years' => $age_years,
            'family_name' => $this->family_name ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }

    public function patientVaccination(): HasOne
    {
        return $this->hasOne(PatientVaccination::class);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name ?? null,
            'manufacturer' => $this->manufacturer ?? null,
            'description' => $this->description ?? null,
            'threshold' => $this->threshold ?? null,
            'margin' => $this->margin ?? null,
            'age_days' => $this->age_days ?? null,
            'age_months' => $this->age_months ?? null,
            'age_years' => $this->age_years ?? null,
            'is_active' => $this->is_active ?? true,
            'is_system' => $this->is_system ?? false,
            'post_dose_interval' => $this->postDoseInterval(),
            'family_name' => $this->family_name ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }

}
