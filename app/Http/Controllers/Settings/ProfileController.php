<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'status' => $request->session()->get('status'),
            'whatsapp' => [
                'enabled' => $request->user()->whatsapp_notifications,
                'phone' => $request->user()->staff?->phone,
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $old = $request->user()->only(['name', 'email', 'whatsapp_notifications']);
        $request->user()->fill($request->safe()->only(['name', 'email']));

        // The form sends 0 or 1. A request without it leaves the choice as it was.
        if ($request->has('whatsapp_notifications')) {
            $request->user()->whatsapp_notifications = $request->boolean('whatsapp_notifications');
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        $new = array_diff_assoc($request->user()->only(['name', 'email', 'whatsapp_notifications']), $old);

        if ($new !== []) {
            Audit::record(AuditEvent::ProfileUpdated, $request->user(), array_intersect_key($old, $new), $new);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.profile.saved')]);

        return to_route('profile.edit');
    }
}
