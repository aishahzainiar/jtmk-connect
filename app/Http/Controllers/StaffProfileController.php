<?php

namespace App\Http\Controllers;

use App\Actions\Staff\UpdateStaff;
use App\Enums\AuditEvent;
use App\Enums\Expertise;
use App\Http\Requests\Staff\StaffProfileRequest;
use App\Models\Staff;
use App\Models\StaffProfile;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** The page of one person. People fill in their own, and administrators can help. */
class StaffProfileController extends Controller
{
    public function show(Request $request, Staff $staff): Response
    {
        $profile = $staff->profile ?? new StaffProfile;
        $canUpdate = $request->user()?->can('updateProfile', $staff) ?? false;

        return Inertia::render('staff/profile', [
            // The date of birth is left out on purpose: other staff see the day and month only, in the calendar.
            'person' => [
                'id' => $staff->id,
                'name' => $staff->full_name,
                'designation' => $staff->designation,
                'position' => $staff->position,
                'unit' => $staff->unit->name,
                'email' => $staff->email,
                'official_email' => $staff->official_email,
                'phone' => $staff->phone,
                'photo' => $staff->photoUrl(),
                'areas' => $staff->expertise->pluck('area'),
            ],
            'profile' => [...$profile->only(StaffProfile::LISTS), 'education' => $profile->education ?? []],
            // What the form offers, or null for people who cannot change this profile.
            'options' => $canUpdate ? ['levels' => StaffProfile::LEVELS, 'tracks' => Expertise::tracks()] : null,
        ]);
    }

    public function update(StaffProfileRequest $request, Staff $staff, UpdateStaff $updateStaff): RedirectResponse
    {
        DB::transaction(function () use ($request, $staff, $updateStaff): void {
            // The rest of the staff record stays with administrators.
            $updateStaff->handle($staff, ['unit_id' => $staff->unit_id, ...Arr::only($request->validated(), ['photo', 'remove_photo', 'expertise'])]);

            $before = $this->snapshot($staff->profile);
            $after = $this->snapshot($staff->profile()->updateOrCreate([], $request->profile()));
            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::StaffProfileUpdated, $staff, Arr::only($before, $changed), Arr::only($after, $changed));
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.staff_profile.updated', ['name' => $staff->full_name])]);

        return to_route('staff.profile', $staff);
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(?StaffProfile $profile): array
    {
        $values = [];
        foreach (StaffProfile::LISTS as $field) {
            $values["profile_{$field}"] = $profile?->getAttribute($field);
        }

        $education = array_map(
            fn (array $item): string => implode(', ', array_filter([__("ui.staff_profile.level.{$item['level']}"), $item['field'], $item['institution'], (string) $item['year']])),
            $profile->education ?? [],
        );

        return [...$values, 'profile_education' => implode('; ', $education) ?: null];
    }
}
