<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers a failed request exactly like a successful one, so the form
 * cannot be used to find out which email addresses have accounts.
 */
class PasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse
{
    public function toResponse($request): Response
    {
        return back()->with('status', __('passwords.sent'));
    }
}
