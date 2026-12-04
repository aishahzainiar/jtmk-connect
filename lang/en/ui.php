<?php

return [
    'tagline' => 'One Department. One Platform. Connected Information.',
    'nav' => [
        'main' => 'Main', 'communication' => 'Communication', 'administration' => 'Administration',
        'dashboard' => 'Dashboard', 'staff' => 'Staff Directory', 'attendance' => 'Attendance & Movement',
        'announcements' => 'Smart Announcement', 'notices' => 'Notice Board', 'information' => 'Information Hub',
        'calendar' => 'Department Calendar', 'reports' => 'Reports & Analytics', 'users' => 'User Management', 'system' => 'System Settings',
        'install' => 'Install App', 'profile' => 'Profile & security', 'logout' => 'Log out', 'language' => 'Language',
        'short' => ['dashboard' => 'Home', 'attendance' => 'Attendance', 'announcements' => 'Announce', 'notices' => 'Notices', 'information' => 'Info', 'more' => 'More'],
        'menu' => 'Menu', 'menu_description' => 'Links to every module.',
        'toggle' => 'Open or close the menu', 'skip' => 'Skip to content', 'account' => 'Account menu',
    ],
    'roles' => ['super-admin' => 'Super Admin', 'admin' => 'Admin', 'staff' => 'Staff'],
    'connection' => [
        'online' => 'Online', 'offline' => 'Offline',
        'banner' => 'No internet connection. Changes cannot be saved until you are back online.',
        'blocked' => 'No internet connection. Please try again when you are back online.',
    ],
    'common' => [
        'loading' => 'Loading', 'show_table' => 'View as a table',
        'search' => 'Search', 'all' => 'All', 'date' => 'Date', 'month' => 'Month', 'category' => 'Category', 'status' => 'Status', 'name' => 'Name',
        'none' => 'None', 'yes' => 'Yes', 'no' => 'No', 'previous' => 'Previous', 'next' => 'Next', 'reset' => 'Reset filters',
        'range' => ':from–:to of :total', 'view_all' => 'View all', 'days' => ':count days', 'whole_day' => 'Whole day',
        'empty' => 'No records found', 'empty_hint' => 'Try a different search or filter.', 'until' => 'Until :date',
    ],
    'attendance' => [
        'leave' => 'Leave', 'search' => 'Search name or staff ID', 'staff' => 'Staff', 'period' => 'Dates', 'time' => 'Time / duration', 'details' => 'Details', 'position' => 'Position',
        'status' => ['confirmed' => 'Confirmed', 'pending' => 'Pending verification', 'cancelled' => 'Cancelled'],
        'empty' => 'No leave or movement records for this selection',
    ],
    'dashboard' => [
        'cards' => ['total' => 'Total staff', 'present' => 'Present at office', 'leave' => 'On leave', 'movement' => 'Official movement', 'pending' => 'Pending verification'],
        'expected' => 'Expected present', 'non_working' => 'Non-working day', 'non_working_hint' => 'This date is a weekend or public holiday, so attendance is not counted.',
        'pending_alert' => ':count staff have records that are not yet verified. They are not counted as present.', 'review' => 'Review',
        'movements' => 'Staff movement', 'movements_empty' => 'No confirmed leave or movement on this date',
        'trend' => 'Staff away from the office each day', 'trend_empty' => 'No working days to show for this month',
        'notices' => 'Latest notices', 'events' => 'Upcoming events', 'documents' => 'Recent documents', 'nothing' => 'Nothing to show right now',
        'series' => ['present' => 'Present', 'leave' => 'Leave', 'movement' => 'Movement', 'pending' => 'Pending'],
    ],
    'staff' => [
        'search' => 'Search name or staff ID', 'number' => 'Staff ID', 'designation' => 'Designation', 'position' => 'Position', 'unit' => 'Unit', 'email' => 'Official email', 'phone' => 'Office phone', 'account' => 'Account',
        'employment' => 'Employment', 'account_status' => ['none' => 'No account', 'active' => 'Active', 'inactive' => 'Deactivated'],
        'employment_status' => ['active' => 'Active', 'study_leave' => 'Study leave', 'transferred' => 'Transferred', 'retired' => 'Retired'],
    ],
    'info' => ['search' => 'Search information, documents or contacts', 'articles' => 'Information', 'documents' => 'Documents & forms', 'contacts' => 'Important contacts', 'important' => 'Important', 'pinned' => 'Pinned', 'updated' => 'Updated', 'type' => 'Type', 'title' => 'Title', 'extension' => 'Ext.', 'visibility' => 'Access'],
    'visibility' => ['all_staff' => 'All staff', 'admin_only' => 'Admin only', 'super_admin_only' => 'Super Admin only'],
    'notices' => [
        'search' => 'Search notices', 'status' => ['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'],
        'priority' => ['high' => 'High', 'normal' => 'Normal', 'low' => 'Low'],
        'category' => ['department' => 'Department', 'meeting' => 'Meeting', 'activity' => 'Activity', 'reminder' => 'Reminder', 'instruction' => 'Official instruction', 'programme' => 'Programme', 'update' => 'Update'],
    ],
    'calendar' => [
        'previous' => 'Previous month', 'next' => 'Next month', 'today' => 'Today', 'more' => '+:count more', 'count' => ':count entries', 'nothing' => 'No events or movement on this date',
        'type' => ['public_holiday' => 'Public holiday', 'meeting' => 'Meeting', 'programme' => 'Programme', 'deadline' => 'Deadline', 'academic' => 'Academic', 'important_date' => 'Important date'],
    ],
    'announcements' => [
        'history' => 'Announcement history', 'templates' => 'Templates', 'title' => 'Title', 'author' => 'Prepared by', 'type_label' => 'Type', 'default' => 'Default',
        'status' => ['draft' => 'Draft', 'prepared' => 'Prepared', 'handed_off' => 'Handed off', 'confirmed' => 'Confirmed sent'],
        'type' => ['daily_attendance' => 'Daily attendance', 'meeting' => 'Meeting', 'programme' => 'Programme', 'important' => 'Important', 'reminder' => 'Reminder', 'general' => 'General information', 'instruction' => 'Official instruction', 'custom' => 'Custom'],
    ],
    'reports' => ['working_days' => 'Working days', 'by_category' => 'Leave and movement by category', 'trend' => 'Leave and movement, six months', 'note' => 'One staff day means one person on one working day. Days still to come are not counted.', 'person_days' => 'Staff days'],
    'users' => ['user' => 'User', 'role' => 'Role', 'staff' => 'Linked staff', 'last_login' => 'Last login', 'never' => 'Never', 'two_factor' => '2FA', 'active' => 'Active', 'inactive' => 'Deactivated', 'on' => 'On', 'off' => 'Off'],
    'system' => [
        'general' => 'General', 'categories' => 'Attendance categories', 'department_name' => 'Department name', 'announcement_footer' => 'Announcement footer', 'medical' => 'Medical leave for normal staff', 'medical_generic' => 'Shown as "Leave", merged with all other leave', 'medical_hidden' => 'Hidden',
        'merge' => 'Merge all leave in WhatsApp', 'working_days' => 'Working days', 'code' => 'Code', 'kind_label' => 'Kind', 'sensitive' => 'Sensitive', 'exclusive' => 'Exclusive', 'whatsapp' => 'WhatsApp',
        'kind' => ['present' => 'Present', 'leave' => 'Leave', 'movement' => 'Movement'],
    ],
    'install' => [
        'title' => 'Install JTMK CONNECT', 'description' => 'Add the app to your home screen so it is easy to open.', 'button' => 'Install now', 'installed' => 'The app is already installed on this device.',
        'iphone' => 'iPhone and iPad', 'iphone_1' => 'Open this site in Safari.', 'iphone_2' => 'Tap the Share button.', 'iphone_3' => 'Choose Add to Home Screen.', 'iphone_4' => 'Tap Add.',
        'android' => 'Android', 'android_1' => 'Open this site in Chrome.', 'android_2' => 'Tap the three-dot menu.', 'android_3' => 'Choose Install app or Add to Home screen.', 'android_4' => 'Confirm the installation.',
        'privacy' => 'The app does not store staff information on your phone. An internet connection is required.',
    ],
    'errors' => [
        'home' => 'Back to the home page', '403' => 'You do not have permission to open this page.', '404' => 'Page not found.', '419' => 'Your session has expired. Please try again.',
        '429' => 'Too many attempts. Please wait a moment.', '500' => 'Something went wrong. Please try again.', '503' => 'The system is under maintenance. Please try again shortly.',
    ],
    'profile' => ['saved' => 'Profile updated.'],
];
