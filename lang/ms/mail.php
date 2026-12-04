<?php

return [
    'greeting' => 'Salam sejahtera,',
    'invitation' => [
        'subject' => 'Jemputan ke :app',
        'intro' => ':name menjemput anda menggunakan :app sebagai :role. Tekan butang di bawah untuk menetapkan kata laluan anda.',
        'action' => 'Terima jemputan',
        'expiry' => 'Pautan ini hanya boleh digunakan sekali dan tamat tempoh dalam :hours jam.',
        'ignore' => 'Jika anda tidak menjangka jemputan ini, abaikan e-mel ini.',
    ],
    'reset' => [
        'subject' => 'Set semula kata laluan :app',
        'intro' => 'Kami menerima permintaan untuk menetapkan semula kata laluan akaun anda.',
        'action' => 'Set semula kata laluan',
        'expiry' => 'Pautan ini tamat tempoh dalam :minutes minit.',
        'ignore' => 'Jika anda tidak membuat permintaan ini, abaikan e-mel ini. Kata laluan anda tidak berubah.',
    ],
];
