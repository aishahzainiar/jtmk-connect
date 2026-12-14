<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\AttendanceCategory;
use App\Models\Staff;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(Settings $settings): Response
    {
        return Inertia::render('system/index', [
            'settings' => Arr::only($settings->all(), array_keys(Settings::DEFAULTS)),
            'staff' => Staff::query()->active()->orderBy('full_name')->get()->map(fn (Staff $staff): array => ['id' => $staff->id, 'name' => $staff->full_name]),
            'categories' => AttendanceCategory::query()->orderBy('sort_order')
                ->get(['name', 'code', 'kind', 'colour', 'is_sensitive', 'is_exclusive', 'include_in_whatsapp', 'is_active']),
        ]);
    }

    public function update(UpdateSettingsRequest $request, Settings $settings): RedirectResponse
    {
        $old = $settings->all();
        $changed = array_filter($request->settings(), fn (mixed $value, string $key): bool => $value !== ($old[$key] ?? null), ARRAY_FILTER_USE_BOTH);

        if ($changed !== []) {
            DB::transaction(function () use ($changed, $old, $settings, $request): void {
                foreach ($changed as $key => $value) {
                    $settings->set($key, $value, $request->user()?->id);
                }

                Audit::record(AuditEvent::SettingsUpdated, old: $this->readable(Arr::only($old, array_keys($changed))), new: $this->readable($changed));
            });

            // Another request may have cached the old values before the transaction ended.
            $settings->flush();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.system.saved')]);

        return to_route('system.index');
    }

    /**
     * The log shows the name of the head of department instead of a number.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function readable(array $values): array
    {
        if (array_key_exists('head_staff_id', $values)) {
            $values['head_staff_id'] = Staff::withTrashed()->whereKey($values['head_staff_id'])->value('full_name');
        }

        return $values;
    }
}
