<?php

return [
    'greeting' => 'Hello,',
    'invitation' => [
        'subject' => 'Invitation to :app',
        'intro' => ':name has invited you to use :app as :role. Press the button below to set your password.',
        'action' => 'Accept invitation',
        'expiry' => 'This link works once and expires in :hours hours.',
        'ignore' => 'If you did not expect this invitation, ignore this email.',
    ],
    'reset' => [
        'subject' => 'Reset your :app password',
        'intro' => 'We received a request to reset the password of your account.',
        'action' => 'Reset password',
        'expiry' => 'This link expires in :minutes minutes.',
        'ignore' => 'If you did not make this request, ignore this email. Your password has not changed.',
    ],
];
