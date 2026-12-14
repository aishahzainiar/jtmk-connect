<?php

namespace App\Actions\Staff;

use App\Enums\AuditEvent;
use App\Enums\Expertise;
use App\Models\Staff;
use App\Models\StaffPhoto;
use App\Support\Audit;
use App\Support\SquarePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateStaff
{
    use ResolvesUnit;

    /**
     * @param  array<string, mixed>  $details  Validated by UpdateStaffRequest.
     */
    public function handle(Staff $staff, array $details): void
    {
        DB::transaction(function () use ($staff, $details): void {
            $before = $this->snapshot($staff);
            $staff->update($this->withUnit(Arr::except($details, ['photo', 'remove_photo', 'expertise'])));

            // Without this field, the areas stay as they are.
            if (isset($details['expertise'])) {
                $staff->setExpertise(array_values(array_filter($details['expertise'])));
            }

            $after = $this->snapshot($staff->load('unit'));

            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            $photo = $this->changePhoto($staff, $details);

            if ($changed !== [] || $photo !== null) {
                Audit::record(AuditEvent::StaffUpdated, $staff, Arr::only($before, $changed), [...Arr::only($after, $changed), ...($photo === null ? [] : ['photo' => $photo])]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $details
     * @return string|null What happened, for the audit log.
     */
    private function changePhoto(Staff $staff, array $details): ?string
    {
        $file = $details['photo'] ?? null;

        if ($file instanceof UploadedFile) {
            $photo = StaffPhoto::query()->updateOrCreate(['staff_id' => $staff->id], ['data' => base64_encode(SquarePhoto::from($file))]);

            return $photo->wasRecentlyCreated ? 'added' : 'replaced';
        }

        $removed = ($details['remove_photo'] ?? false) && StaffPhoto::query()->whereKey($staff->id)->delete() > 0;

        return $removed ? 'removed' : null;
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(Staff $staff): array
    {
        return [
            'staff_no' => $staff->staff_no,
            'full_name' => $staff->full_name,
            'designation' => $staff->designation,
            'position' => $staff->position,
            'unit' => $staff->unit->name,
            'email' => $staff->email,
            'official_email' => $staff->official_email,
            'phone' => $staff->phone,
            'date_of_birth' => $staff->date_of_birth?->toDateString(),
            'expertise' => $staff->expertise()->pluck('area')->map(fn (Expertise $area): string => $area->value)->sort()->implode(',') ?: null,
        ];
    }
}
