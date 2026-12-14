<?php

namespace App\Http\Requests;

use App\Support\DocumentFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** The browser of the head of department puts the signature in the file and sends it back. The route checks who it is. */
class SignAttendanceReportRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // A screen that was left open is not enough to sign.
            'password' => ['required', 'string', 'current_password'],
            // Of the file that was on the screen.
            'fingerprint' => ['required', 'string', 'size:64'],
            // The signature adds a little to the largest file that can be uploaded.
            'file' => ['required', 'file', 'mimetypes:application/pdf', 'max:'.(DocumentFiles::MAX_KILOBYTES + 2048)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['password' => Str::lower(__('account.password')), 'file' => Str::lower(__('ui.info.file'))];
    }
}
