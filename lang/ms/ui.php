<?php

return [
    'tagline' => 'Satu Jabatan. Satu Platform. Maklumat Bersepadu.',
    'nav' => [
        'main' => 'Utama', 'communication' => 'Komunikasi', 'administration' => 'Pentadbiran',
        'dashboard' => 'Papan Pemuka', 'staff' => 'Direktori Staf', 'attendance' => 'Kehadiran & Pergerakan',
        'announcements' => 'Hebahan Pintar', 'notices' => 'Papan Notis', 'information' => 'Hab Maklumat',
        'calendar' => 'Kalendar Jabatan', 'reports' => 'Laporan & Analitik', 'users' => 'Pengurusan Pengguna', 'system' => 'Tetapan Sistem',
        'install' => 'Pasang Aplikasi', 'profile' => 'Profil & keselamatan', 'logout' => 'Log keluar', 'language' => 'Bahasa',
        'short' => ['dashboard' => 'Utama', 'attendance' => 'Kehadiran', 'announcements' => 'Hebahan', 'notices' => 'Notis', 'information' => 'Info', 'more' => 'Lagi'],
        'menu' => 'Menu', 'menu_description' => 'Pautan ke semua modul.',
        'toggle' => 'Buka atau tutup menu', 'skip' => 'Terus ke kandungan', 'account' => 'Menu akaun',
    ],
    'roles' => ['super-admin' => 'Super Admin', 'admin' => 'Admin', 'staff' => 'Staf'],
    'connection' => [
        'online' => 'Dalam talian', 'offline' => 'Luar talian',
        'banner' => 'Tiada sambungan internet. Perubahan tidak boleh disimpan sehingga sambungan pulih.',
        'blocked' => 'Tiada sambungan internet. Sila cuba semula apabila sambungan pulih.',
    ],
    'common' => [
        'loading' => 'Memuatkan', 'show_table' => 'Lihat sebagai jadual',
        'search' => 'Cari', 'all' => 'Semua', 'date' => 'Tarikh', 'month' => 'Bulan', 'category' => 'Kategori', 'status' => 'Status', 'name' => 'Nama',
        'none' => 'Tiada', 'yes' => 'Ya', 'no' => 'Tidak', 'previous' => 'Sebelumnya', 'next' => 'Seterusnya', 'reset' => 'Set semula penapis',
        'range' => ':from–:to daripada :total', 'view_all' => 'Lihat semua', 'days' => ':count hari', 'whole_day' => 'Sepanjang hari',
        'empty' => 'Tiada rekod dijumpai', 'empty_hint' => 'Cuba tukar carian atau penapis.', 'until' => 'Sehingga :date',
    ],
    'attendance' => [
        'leave' => 'Cuti', 'search' => 'Cari nama atau no. staf', 'staff' => 'Staf', 'period' => 'Tarikh', 'time' => 'Masa / tempoh', 'details' => 'Butiran', 'position' => 'Jawatan',
        'status' => ['confirmed' => 'Disahkan', 'pending' => 'Belum disahkan', 'cancelled' => 'Dibatalkan'],
        'empty' => 'Tiada rekod cuti atau pergerakan untuk pilihan ini',
    ],
    'dashboard' => [
        'cards' => ['total' => 'Jumlah staf', 'present' => 'Hadir di pejabat', 'leave' => 'Bercuti', 'movement' => 'Pergerakan rasmi', 'pending' => 'Belum disahkan'],
        'expected' => 'Dijangka hadir', 'non_working' => 'Hari tidak bekerja', 'non_working_hint' => 'Tarikh ini hujung minggu atau cuti umum, jadi kehadiran tidak dikira.',
        'pending_alert' => ':count staf mempunyai rekod yang belum disahkan. Mereka tidak dikira sebagai hadir.', 'review' => 'Semak',
        'movements' => 'Pergerakan staf', 'movements_empty' => 'Tiada cuti atau pergerakan disahkan pada tarikh ini',
        'trend' => 'Staf tidak di pejabat setiap hari', 'trend_empty' => 'Tiada hari bekerja untuk dipaparkan bagi bulan ini',
        'notices' => 'Notis terkini', 'events' => 'Acara akan datang', 'documents' => 'Dokumen terbaru', 'nothing' => 'Tiada maklumat buat masa ini',
        'series' => ['present' => 'Hadir', 'leave' => 'Cuti', 'movement' => 'Pergerakan', 'pending' => 'Belum disahkan'],
    ],
    'staff' => [
        'search' => 'Cari nama atau no. staf', 'number' => 'No. staf', 'designation' => 'Gred jawatan', 'position' => 'Jawatan', 'unit' => 'Unit', 'email' => 'E-mel rasmi', 'phone' => 'Telefon pejabat', 'account' => 'Akaun',
        'employment' => 'Perkhidmatan', 'account_status' => ['none' => 'Tiada akaun', 'active' => 'Aktif', 'inactive' => 'Dinyahaktif'],
        'employment_status' => ['active' => 'Aktif', 'study_leave' => 'Cuti belajar', 'transferred' => 'Berpindah', 'retired' => 'Bersara'],
    ],
    'info' => ['search' => 'Cari maklumat, dokumen atau hubungan', 'articles' => 'Maklumat', 'documents' => 'Dokumen & borang', 'contacts' => 'Hubungan penting', 'important' => 'Penting', 'pinned' => 'Dipin', 'updated' => 'Kemas kini', 'type' => 'Jenis', 'title' => 'Tajuk', 'extension' => 'Samb.', 'visibility' => 'Akses'],
    'visibility' => ['all_staff' => 'Semua staf', 'admin_only' => 'Admin sahaja', 'super_admin_only' => 'Super Admin sahaja'],
    'notices' => [
        'search' => 'Cari notis', 'status' => ['published' => 'Diterbitkan', 'draft' => 'Draf', 'archived' => 'Arkib'],
        'priority' => ['high' => 'Tinggi', 'normal' => 'Sederhana', 'low' => 'Rendah'],
        'category' => ['department' => 'Jabatan', 'meeting' => 'Mesyuarat', 'activity' => 'Aktiviti', 'reminder' => 'Peringatan', 'instruction' => 'Arahan rasmi', 'programme' => 'Program', 'update' => 'Kemas kini'],
    ],
    'calendar' => [
        'previous' => 'Bulan sebelumnya', 'next' => 'Bulan seterusnya', 'today' => 'Hari ini', 'more' => '+:count lagi', 'count' => ':count entri', 'nothing' => 'Tiada acara atau pergerakan pada tarikh ini',
        'type' => ['public_holiday' => 'Cuti umum', 'meeting' => 'Mesyuarat', 'programme' => 'Program', 'deadline' => 'Tarikh akhir', 'academic' => 'Akademik', 'important_date' => 'Tarikh penting'],
    ],
    'announcements' => [
        'history' => 'Sejarah hebahan', 'templates' => 'Templat', 'title' => 'Tajuk', 'author' => 'Disediakan oleh', 'type_label' => 'Jenis', 'default' => 'Lalai',
        'status' => ['draft' => 'Draf', 'prepared' => 'Disediakan', 'handed_off' => 'Diserahkan', 'confirmed' => 'Disahkan dihantar'],
        'type' => ['daily_attendance' => 'Kehadiran harian', 'meeting' => 'Mesyuarat', 'programme' => 'Program', 'important' => 'Penting', 'reminder' => 'Peringatan', 'general' => 'Maklumat am', 'instruction' => 'Arahan rasmi', 'custom' => 'Tersuai'],
    ],
    'reports' => ['working_days' => 'Hari bekerja', 'by_category' => 'Cuti dan pergerakan mengikut kategori', 'trend' => 'Cuti dan pergerakan, enam bulan', 'note' => 'Satu hari staf bermaksud seorang staf pada satu hari bekerja. Hari yang belum tiba tidak dikira.', 'person_days' => 'Hari staf'],
    'users' => ['user' => 'Pengguna', 'role' => 'Peranan', 'staff' => 'Staf berkaitan', 'last_login' => 'Log masuk terakhir', 'never' => 'Belum pernah', 'two_factor' => '2FA', 'active' => 'Aktif', 'inactive' => 'Dinyahaktif', 'on' => 'Aktif', 'off' => 'Tidak aktif'],
    'system' => [
        'general' => 'Umum', 'categories' => 'Kategori kehadiran', 'department_name' => 'Nama jabatan', 'announcement_footer' => 'Pengaki hebahan', 'medical' => 'Cuti sakit untuk staf biasa', 'medical_generic' => 'Dipaparkan sebagai "Cuti", digabung dengan semua cuti', 'medical_hidden' => 'Disembunyikan',
        'merge' => 'Gabung semua cuti dalam WhatsApp', 'working_days' => 'Hari bekerja', 'code' => 'Kod', 'kind_label' => 'Jenis', 'sensitive' => 'Sulit', 'exclusive' => 'Eksklusif', 'whatsapp' => 'WhatsApp',
        'kind' => ['present' => 'Hadir', 'leave' => 'Cuti', 'movement' => 'Pergerakan'],
    ],
    'install' => [
        'title' => 'Pasang JTMK CONNECT', 'description' => 'Tambah aplikasi ke skrin utama supaya mudah dibuka.', 'button' => 'Pasang sekarang', 'installed' => 'Aplikasi sudah dipasang pada peranti ini.',
        'iphone' => 'iPhone dan iPad', 'iphone_1' => 'Buka laman ini dalam Safari.', 'iphone_2' => 'Tekan butang Kongsi.', 'iphone_3' => 'Pilih Tambah ke Skrin Utama.', 'iphone_4' => 'Tekan Tambah.',
        'android' => 'Android', 'android_1' => 'Buka laman ini dalam Chrome.', 'android_2' => 'Tekan menu tiga titik.', 'android_3' => 'Pilih Pasang aplikasi atau Tambah ke skrin utama.', 'android_4' => 'Sahkan pemasangan.',
        'privacy' => 'Aplikasi ini tidak menyimpan maklumat staf pada telefon. Sambungan internet diperlukan.',
    ],
    'errors' => [
        'home' => 'Kembali ke halaman utama', '403' => 'Anda tidak mempunyai kebenaran untuk membuka halaman ini.', '404' => 'Halaman tidak dijumpai.', '419' => 'Sesi anda telah tamat. Sila cuba semula.',
        '429' => 'Terlalu banyak percubaan. Sila tunggu sebentar.', '500' => 'Ralat telah berlaku pada sistem. Sila cuba lagi.', '503' => 'Sistem sedang diselenggara. Sila cuba sebentar lagi.',
    ],
    'profile' => ['saved' => 'Profil dikemas kini.'],
];
