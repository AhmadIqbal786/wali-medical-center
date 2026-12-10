<?php

require_once __DIR__ . '/../lib/config.php';
require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/i18n.php';
require_once __DIR__ . '/../lib/data.php';
require_once __DIR__ . '/../lib/ui.php';

function admin_nav(): array
{
    return [
        ['/admin', 'admin.overview', 'home'],
        ['/admin/doctors', 'admin.doctors', 'user'],
        ['/admin/staff', 'admin.staff', 'user'],
        ['/admin/schedules', 'admin.schedules', 'calendar'],
        ['/admin/services', 'admin.services', 'stethoscope'],
        ['/admin/appointments', 'admin.appointments', 'list'],
        ['/admin/testimonials', 'admin.testimonials', 'star'],
        ['/admin/content', 'admin.content', 'fileText'],
        ['/admin/media', 'admin.media', 'image'],
        ['/admin/messages', 'Messages', 'mail'],
        ['/admin/settings', 'admin.account', 'settings'],
    ];
}

function csrf_input(string $csrf): string
{
    return '<input type="hidden" name="_csrf" value="' . e($csrf) . '">';
}

function admin_input(string $name, string $label, $value = '', array $options = []): string
{
    $type = $options['type'] ?? 'text';
    $attrs = $options['attrs'] ?? '';
    if ($type === 'textarea') {
        $rows = (int) ($options['rows'] ?? 3);
        return '<label class="admin-label">' . e($label) . '<textarea name="' . $name . '" rows="' . $rows . '" ' . $attrs . '>' . e($value) . '</textarea></label>';
    }
    if ($type === 'checkbox') {
        $checked = $value ? 'checked' : '';
        return '<input type="hidden" name="' . $name . '" value="0"><label class="check-field"><input type="checkbox" name="' . $name . '" value="on" ' . $checked . '> ' . e($label) . '</label>';
    }
    if ($type === 'select') {
        $children = $options['children'] ?? '';
        return '<label class="admin-label">' . e($label) . '<select name="' . $name . '" ' . $attrs . '>' . $children . '</select></label>';
    }
    return '<label class="admin-label">' . e($label) . '<input type="' . e($type) . '" name="' . $name . '" value="' . e($value) . '" ' . $attrs . '></label>';
}

function upload_field(string $name, string $label, $value, bool $autoUpload = true): string
{
    $value = (string) ($value ?? '');
    $preview = $value !== ''
        ? '<img src="' . e($value) . '" alt="Preview">'
        : '<span>' . icon('image', 26) . '</span>';
    $uploadAttr = $autoUpload ? ' data-upload' : '';
    return '<div class="upload-field"' . $uploadAttr . '><span class="admin-label-text">' . e($label) . '</span><div class="upload-preview">' . $preview . '</div><input type="hidden" name="' . $name . '" value="' . e($value) . '" data-upload-input><input type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-upload-file><small>' . icon('upload', 13) . ' Upload JPG, PNG, WEBP or GIF up to 8 MB</small></div>';
}

function alert_box(array $query, callable $t): string
{
    if (isset($query['saved'])) {
        return '<div class="alert success">' . icon('check', 17) . ' ' . e($t('admin.saved')) . '</div>';
    }
    if (isset($query['deleted'])) {
        return '<div class="alert success">' . icon('check', 17) . ' ' . e($t('admin.deleted')) . '</div>';
    }
    if (isset($query['status'])) {
        return '<div class="alert success">' . icon('check', 17) . ' ' . e($t('admin.statusUpdate')) . '</div>';
    }
    if (isset($query['error'])) {
        return '<div class="alert error">' . e($query['error']) . '</div>';
    }
    return '';
}

function admin_layout(array $opts): string
{
    $title = $opts['title'];
    $active = $opts['active'];
    $body = $opts['body'];
    $admin = $opts['admin'];
    $csrf = $opts['csrf'];
    $query = $opts['query'] ?? [];
    $t = static fn (string $key): string => t('en', $key);
    $nav = '';
    foreach (admin_nav() as $item) {
        [$href, $label, $ico] = $item;
        $text = strpos($label, 'admin.') === 0 ? $t($label) : $label;
        $nav .= '<li><a href="' . $href . '" class="' . ($active === $href ? 'active' : '') . '">' . icon($ico, 17) . ' ' . e($text) . '</a></li>';
    }
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . e($title) . ' | Wali Medical Center Admin</title><link rel="icon" href="/images/logo.svg" type="image/svg+xml"><link rel="stylesheet" href="/styles.css?v=20261210c"></head><body class="admin-body"><div class="admin-shell"><aside class="admin-sidebar"><a class="admin-brand" href="/admin"><img src="/images/logo.svg" alt="WMC"><span><strong>Wali Medical Center</strong><small>Admin Dashboard</small></span></a><nav><ul>' . $nav . '</ul></nav><div class="sidebar-bottom"><a href="/" target="_blank" rel="noopener">' . icon('external', 16) . ' ' . e($t('admin.viewSite')) . '</a><form action="/api/auth/logout" method="post">' . csrf_input($csrf) . '<button type="submit">' . icon('logout', 16) . ' ' . e($t('admin.signOut')) . '</button></form></div></aside>
  <div class="admin-main"><header class="admin-topbar"><button class="admin-menu-toggle" type="button" data-admin-toggle aria-label="Menu">' . icon('menu', 22) . '</button><div><h1>' . e($title) . '</h1><p>' . e($t('admin.welcome')) . ', ' . e($admin['name']) . '</p></div><a class="btn btn-sm btn-outline" href="/" target="_blank" rel="noopener">' . icon('external', 15) . ' ' . e($t('admin.viewSite')) . '</a></header><main class="admin-content">' . alert_box($query, $t) . $body . '</main></div></div><script src="/admin.js?v=20261210c" defer></script></body></html>';
}

function login_page(array $opts): string
{
    $csrf = $opts['csrf'];
    $error = (string) ($opts['error'] ?? '');
    $t = static fn (string $key): string => t('en', $key);
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Admin Login | Wali Medical Center</title><link rel="icon" href="/images/logo.svg" type="image/svg+xml"><link rel="stylesheet" href="/styles.css?v=20261210c"></head><body class="login-body"><div class="login-wrap"><div class="login-brand"><img src="/images/logo.svg" alt="Wali Medical Center"><h1>' . e($t('admin.loginTitle')) . '</h1><p>' . e($t('admin.loginSubtitle')) . '</p><div class="login-features"><span>' . icon('shield', 16) . ' Secure session</span><span>' . icon('check', 16) . ' Live website updates</span><span>' . icon('globe', 16) . ' English & Urdu content</span></div></div><div class="login-card">' . ($error !== '' ? '<div class="alert error">' . e($error) . '</div>' : '') . '<form action="/api/auth/login" method="post">' . csrf_input($csrf) . '<label class="admin-label">' . e($t('admin.email')) . '<input type="email" name="email" required autocomplete="username" placeholder="admin@example.com"></label><label class="admin-label">' . e($t('admin.password')) . '<input type="password" name="password" required autocomplete="current-password" minlength="8"></label><button class="btn btn-primary full btn-lg" type="submit">' . e($t('admin.signIn')) . ' ' . icon('arrowRight', 17) . '</button></form><a class="text-link center-link" href="/">← Back to website</a></div></div></body></html>';
}

function overview_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $stats = get_stats();
    $appointments = array_slice(get_appointments(), 0, 6);
    $cards = [
        ['admin.totalDoctors', $stats['doctors'], 'user', '/admin/doctors'],
        ['admin.staff', $stats['staff'] ?? 0, 'user', '/admin/staff'],
        ['admin.totalAppointments', $stats['appointments'], 'calendar', '/admin/appointments'],
        ['admin.pending', $stats['pending'], 'clock', '/admin/appointments'],
        ['admin.confirmed', $stats['confirmed'], 'check', '/admin/appointments'],
    ];
    $statCards = '';
    foreach ($cards as $card) {
        [$label, $value, $ico, $href] = $card;
        $statCards .= '<a href="' . $href . '" class="stat-card"><span>' . icon($ico, 22) . '</span><strong>' . (int) $value . '</strong><small>' . e($t($label)) . '</small></a>';
    }
    if ($appointments) {
        $rows = '';
        foreach ($appointments as $item) {
            $rows .= '<tr><td>' . e($item['patient_name']) . '</td><td>' . e($item['doctor_name']) . '</td><td>' . e($item['date']) . ' ' . e($item['time']) . '</td><td><span class="pill pill-' . e($item['status']) . '">' . e($item['status']) . '</span></td></tr>';
        }
        $recent = '<div class="table-wrap"><table class="data-table"><thead><tr><th>' . e($t('admin.patient')) . '</th><th>' . e($t('admin.doctors')) . '</th><th>' . e($t('admin.date')) . '</th><th>' . e($t('common.status')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
    } else {
        $recent = '<p class="muted">' . e($t('admin.noRecords')) . '</p>';
    }
    $body = '<div class="stats-grid">' . $statCards . '</div>
  <div class="admin-two-col"><section class="admin-panel"><div class="admin-panel-head"><h2>' . e($t('admin.quickStart')) . '</h2></div><p class="muted">' . e($t('admin.quickStartText')) . '</p><div class="quick-links"><a href="/admin/doctors">' . icon('user', 17) . ' ' . e($t('admin.addDoctor')) . '</a><a href="/admin/schedules">' . icon('calendar', 17) . ' ' . e($t('admin.schedules')) . '</a><a href="/admin/content">' . icon('fileText', 17) . ' ' . e($t('admin.content')) . '</a><a href="/admin/media">' . icon('image', 17) . ' ' . e($t('admin.media')) . '</a></div></section>
  <section class="admin-panel"><div class="admin-panel-head"><h2>' . e($t('admin.recentAppointments')) . '</h2><a href="/admin/appointments">' . e($t('admin.manage')) . ' →</a></div>' . $recent . '</section></div>';
    return admin_layout(['title' => $t('admin.overview'), 'active' => '/admin', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function doctor_row(array $doctor, string $csrf, callable $t): string
{
    $status = (int) $doctor['is_active'] ? 'Active' : 'Inactive';
    $pill = (int) $doctor['is_active'] ? 'pill-confirmed' : 'pill-cancelled';
    $id = rawurlencode($doctor['id']);
    return '<tr><td>' . e($doctor['name']) . '</td><td>' . e($doctor['specialty']) . '</td><td><span class="pill ' . $pill . '">' . $status . '</span></td><td>' . e($doctor['display_order']) . '</td><td class="action-cell"><a class="icon-btn" href="/admin/doctors/' . $id . '/edit" title="Edit">' . icon('edit', 16) . '</a><form action="/api/admin/doctors/' . $id . '" method="post" data-confirm="' . e($t('admin.confirmDelete')) . '">' . csrf_input($csrf) . '<input type="hidden" name="_method" value="DELETE"><button class="icon-btn danger" type="submit" title="Delete">' . icon('trash', 16) . '</button></form></td></tr>';
}

function admin_doctors_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $doctors = get_doctors(false);
    if ($doctors) {
        $rows = '';
        foreach ($doctors as $doctor) {
            $rows .= doctor_row($doctor, $opts['csrf'], $t);
        }
        $content = '<div class="table-wrap"><table class="data-table"><thead><tr><th>' . e($t('common.name')) . '</th><th>' . e($t('common.specialty')) . '</th><th>' . e($t('common.status')) . '</th><th>Order</th><th>' . e($t('common.actions')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
    } else {
        $content = '<p class="muted">' . e($t('admin.noRecords')) . '</p>';
    }
    $body = '<div class="admin-panel-head"><h2>' . e($t('admin.doctors')) . '</h2><a class="btn btn-primary btn-sm" href="/admin/doctors/new">' . icon('plus', 15) . ' ' . e($t('admin.addDoctor')) . '</a></div><section class="admin-panel">' . $content . '</section>';
    return admin_layout(['title' => $t('admin.doctors'), 'active' => '/admin/doctors', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function doctor_form_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $doctor = $opts['doctor'] ?? null;
    $d = $doctor ?: [];
    $duty = static fn (string $key, $default = '') => $d[$key] ?? $default;
    $action = $doctor ? '/api/admin/doctors/' . rawurlencode($doctor['id']) : '/api/admin/doctors';
    $isActive = !$doctor || (int) $d['is_active'];
    $body = '<div class="admin-panel-head"><h2>' . e($doctor ? $t('admin.editDoctor') : $t('admin.addDoctor')) . '</h2><a class="btn btn-sm btn-outline" href="/admin/doctors">← ' . e($t('common.back')) . '</a></div>
  <form class="admin-form" action="' . $action . '" method="post">' . csrf_input($opts['csrf']) . ($doctor ? '<input type="hidden" name="_method" value="PUT">' : '') . '
  <section class="admin-panel"><h3>Basic Information</h3><div class="admin-grid two">' . admin_input('name', 'Full name (English)', $duty('name'), ['attrs' => 'required']) . admin_input('name_ur', 'Full name (Urdu)', $duty('name_ur')) . admin_input('specialty', 'Specialty (English)', $duty('specialty'), ['attrs' => 'required']) . admin_input('specialty_ur', 'Specialty (Urdu)', $duty('specialty_ur')) . admin_input('phone', 'Phone number', $duty('phone')) . admin_input('email', 'Email', $duty('email'), ['type' => 'email']) . admin_input('display_order', 'Display order', $duty('display_order', 0), ['type' => 'number', 'attrs' => 'min="0"']) . '<div class="check-group">' . admin_input('is_active', 'Active on website', $isActive, ['type' => 'checkbox']) . '</div></div></section>
  <section class="admin-panel"><h3>' . e($t('admin.profilePhoto')) . '</h3>' . upload_field('photo_url', $t('admin.profilePhoto'), $duty('photo_url')) . '</section>
  <section class="admin-panel"><h3>Professional Details</h3><div class="admin-grid two">' . admin_input('qualifications', 'Qualifications (English)', $duty('qualifications')) . admin_input('qualifications_ur', 'Qualifications (Urdu)', $duty('qualifications_ur')) . admin_input('experience', 'Experience (English)', $duty('experience')) . admin_input('experience_ur', 'Experience (Urdu)', $duty('experience_ur')) . admin_input('short_intro', 'Short introduction (English)', $duty('short_intro'), ['type' => 'textarea', 'rows' => 3]) . admin_input('short_intro_ur', 'Short introduction (Urdu)', $duty('short_intro_ur'), ['type' => 'textarea', 'rows' => 3]) . admin_input('biography', 'Detailed biography (English)', $duty('biography'), ['type' => 'textarea', 'rows' => 6]) . admin_input('biography_ur', 'Detailed biography (Urdu)', $duty('biography_ur'), ['type' => 'textarea', 'rows' => 6]) . admin_input('services', 'Services — one per line (English)', $duty('services'), ['type' => 'textarea', 'rows' => 5]) . admin_input('services_ur', 'Services — one per line (Urdu)', $duty('services_ur'), ['type' => 'textarea', 'rows' => 5]) . '</div><p class="form-note">Leave professional fields empty to display “Information coming soon”. Do not add unverified credentials.</p></section>
  <div class="form-actions"><button class="btn btn-primary" type="submit">' . e($t('common.save')) . '</button><a class="btn btn-outline" href="/admin/doctors">' . e($t('common.cancel')) . '</a></div></form>';
    return admin_layout(['title' => $doctor ? $t('admin.editDoctor') : $t('admin.addDoctor'), 'active' => '/admin/doctors', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function day_options($selected): string
{
    $html = '';
    for ($index = 0; $index < 7; $index++) {
        $html .= '<option value="' . $index . '"' . ((int) $selected === $index ? ' selected' : '') . '>' . e(day_name($index, 'en')) . '</option>';
    }
    return $html;
}

function doctor_options($selected): string
{
    $html = '';
    foreach (get_doctors(false) as $doctor) {
        $html .= '<option value="' . e($doctor['id']) . '"' . ($doctor['id'] === $selected ? ' selected' : '') . '>' . e($doctor['name']) . '</option>';
    }
    return $html;
}

function schedule_form_fields(array $item, string $csrf): string
{
    $available = !array_key_exists('is_available', $item) || (int) $item['is_available'];
    return csrf_input($csrf) . '<label class="admin-label">Doctor<select name="doctor_id" required>' . doctor_options($item['doctor_id'] ?? '') . '</select></label>' . admin_input('day_of_week', 'Day', $item['day_of_week'] ?? 0, ['type' => 'select', 'children' => day_options($item['day_of_week'] ?? 0)]) . admin_input('start_time', 'Start time', $item['start_time'] ?? '09:00', ['type' => 'time', 'attrs' => 'required']) . admin_input('end_time', 'End time', $item['end_time'] ?? '17:00', ['type' => 'time', 'attrs' => 'required']) . admin_input('shift', 'Shift label', $item['shift'] ?? '') . admin_input('is_available', 'Available for booking', $available, ['type' => 'checkbox']);
}

function schedules_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $schedules = get_all_schedules();
    if ($schedules) {
        $list = '';
        foreach ($schedules as $item) {
            $id = rawurlencode($item['id']);
            $available = (int) $item['is_available'];
            $list .= '<details class="schedule-item"><summary><strong>' . e($item['doctor_name']) . '</strong><span>' . e(day_name((int) $item['day_of_week'])) . ' · ' . e(time_label($item['start_time'])) . ' – ' . e(time_label($item['end_time'])) . '</span><span class="pill ' . ($available ? 'pill-confirmed' : 'pill-cancelled') . '">' . ($available ? 'Available' : 'Closed') . '</span></summary><form class="admin-form" action="/api/admin/schedules/' . $id . '" method="post">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="PUT"><div class="admin-grid six">' . admin_input('doctor_id', 'Doctor', $item['doctor_id'], ['type' => 'select', 'children' => doctor_options($item['doctor_id'])]) . admin_input('day_of_week', 'Day', $item['day_of_week'], ['type' => 'select', 'children' => day_options($item['day_of_week'])]) . admin_input('start_time', 'Start', $item['start_time'], ['type' => 'time']) . admin_input('end_time', 'End', $item['end_time'], ['type' => 'time']) . admin_input('shift', 'Shift', $item['shift'] ?? '') . admin_input('is_available', 'Available', (bool) $available, ['type' => 'checkbox']) . '</div><div class="form-actions"><button class="btn btn-sm btn-primary" type="submit">' . e($t('common.save')) . '</button><button class="btn btn-sm btn-danger" type="submit" formaction="/api/admin/schedules/' . $id . '" formmethod="post" name="_method" value="DELETE" data-confirm="' . e($t('admin.confirmDelete')) . '">' . e($t('common.delete')) . '</button></div></form></details>';
        }
        $listHtml = '<div class="schedule-list">' . $list . '</div>';
    } else {
        $listHtml = '<p class="muted">' . e($t('admin.noRecords')) . '</p>';
    }
    $body = '<div class="admin-panel-head"><h2>' . e($t('admin.schedules')) . '</h2></div><section class="admin-panel"><form class="admin-form inline-form" action="/api/admin/schedules" method="post"><h3>' . e($t('admin.addSchedule')) . '</h3><div class="admin-grid six">' . schedule_form_fields([], $opts['csrf']) . '</div><button class="btn btn-primary btn-sm" type="submit">' . icon('plus', 15) . ' ' . e($t('admin.addSchedule')) . '</button></form></section>
  <section class="admin-panel"><h3>All Schedules</h3>' . $listHtml . '</section>';
    return admin_layout(['title' => $t('admin.schedules'), 'active' => '/admin/schedules', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function admin_services_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $services = get_services(false);
    if ($services) {
        $list = '';
        foreach ($services as $service) {
            $id = rawurlencode($service['id']);
            $active = (int) $service['is_active'];
            $list .= '<details class="schedule-item"><summary><strong>' . e($service['title']) . '</strong><span>' . e($service['doctor_name'] ?: 'General') . '</span><span class="pill ' . ($active ? 'pill-confirmed' : 'pill-cancelled') . '">' . ($active ? 'Active' : 'Inactive') . '</span></summary><form class="admin-form" action="/api/admin/services/' . $id . '" method="post">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="PUT"><div class="admin-grid two">' . admin_input('title', 'Title (English)', $service['title'], ['attrs' => 'required']) . admin_input('title_ur', 'Title (Urdu)', $service['title_ur'] ?? '') . admin_input('description', 'Description (English)', $service['description'], ['type' => 'textarea', 'rows' => 3]) . admin_input('description_ur', 'Description (Urdu)', $service['description_ur'] ?? '', ['type' => 'textarea', 'rows' => 3]) . admin_input('icon', 'Icon', $service['icon'], ['type' => 'select', 'children' => icon_options($service['icon'])]) . admin_input('doctor_id', 'Linked doctor', $service['doctor_id'] ?? '', ['type' => 'select', 'children' => '<option value="">None</option>' . doctor_options($service['doctor_id'] ?? '')]) . admin_input('display_order', 'Display order', $service['display_order'], ['type' => 'number']) . admin_input('is_active', 'Active', (bool) $active, ['type' => 'checkbox']) . '</div><div class="form-actions"><button class="btn btn-sm btn-primary" type="submit">' . e($t('common.save')) . '</button><button class="btn btn-sm btn-danger" type="submit" formaction="/api/admin/services/' . $id . '" formmethod="post" name="_method" value="DELETE" data-confirm="' . e($t('admin.confirmDelete')) . '">' . e($t('common.delete')) . '</button></div></form></details>';
        }
        $listHtml = '<div class="schedule-list">' . $list . '</div>';
    } else {
        $listHtml = '<p class="muted">' . e($t('admin.noRecords')) . '</p>';
    }
    $body = '<section class="admin-panel"><form class="admin-form" action="/api/admin/services" method="post"><h3>' . e($t('admin.addService')) . '</h3>' . csrf_input($opts['csrf']) . '<div class="admin-grid two">' . admin_input('title', 'Title (English)', '', ['attrs' => 'required']) . admin_input('title_ur', 'Title (Urdu)', '') . admin_input('description', 'Description (English)', '', ['type' => 'textarea', 'rows' => 3, 'attrs' => 'required']) . admin_input('description_ur', 'Description (Urdu)', '', ['type' => 'textarea', 'rows' => 3]) . admin_input('icon', 'Icon', 'stethoscope', ['type' => 'select', 'children' => icon_options('stethoscope')]) . admin_input('doctor_id', 'Linked doctor', '', ['type' => 'select', 'children' => '<option value="">None</option>' . doctor_options('')]) . admin_input('display_order', 'Display order', 0, ['type' => 'number']) . admin_input('is_active', 'Active', true, ['type' => 'checkbox']) . '</div><button class="btn btn-primary btn-sm" type="submit">' . icon('plus', 15) . ' ' . e($t('admin.addService')) . '</button></form></section>
  <section class="admin-panel"><h3>All Services</h3>' . $listHtml . '</section>';
    return admin_layout(['title' => $t('admin.services'), 'active' => '/admin/services', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function appointments_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $appointments = get_appointments();
    $rows = '';
    foreach ($appointments as $item) {
        $id = rawurlencode($item['id']);
        $status = $item['status'];
        $statusOptions = '';
        foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $option) {
            $statusOptions .= '<option' . ($status === $option ? ' selected' : '') . '>' . $option . '</option>';
        }
        $rows .= '<tr><td><strong>' . e($item['patient_name']) . '</strong><br><small>' . e($item['phone']) . '</small></td><td>' . e($item['doctor_name']) . '</td><td>' . e($item['date']) . '<br><small>' . e(time_label($item['time'])) . '</small></td><td>' . e($item['age']) . ' · ' . e($item['gender']) . '</td><td><span class="muted small">' . e($item['reason']) . '</span></td><td><span class="pill pill-' . e($status) . '">' . e($status) . '</span></td><td><form class="status-form" action="/api/admin/appointments/' . $id . '" method="post">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="PUT"><select name="status">' . $statusOptions . '</select><button class="btn btn-xs btn-primary" type="submit">Save</button></form><form action="/api/admin/appointments/' . $id . '" method="post" data-confirm="Delete this appointment?">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="DELETE"><button class="icon-btn danger" type="submit">' . icon('trash', 15) . '</button></form></td></tr>';
    }
    if ($appointments) {
        $table = '<div class="table-wrap"><table class="data-table"><thead><tr><th>' . e($t('admin.patient')) . '</th><th>' . e($t('admin.doctors')) . '</th><th>' . e($t('admin.date')) . '</th><th>Age / Gender</th><th>' . e($t('admin.reason')) . '</th><th>' . e($t('common.status')) . '</th><th>' . e($t('common.actions')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
    } else {
        $table = '<p class="muted">' . e($t('admin.noRecords')) . '</p>';
    }
    $body = '<section class="admin-panel"><div class="admin-panel-head"><h2>' . e($t('admin.appointments')) . '</h2><span class="muted">' . count($appointments) . ' records</span></div>' . $table . '<p class="form-note">Appointment requests are private and never displayed on public pages.</p></section>';
    return admin_layout(['title' => $t('admin.appointments'), 'active' => '/admin/appointments', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function testimonial_fields(array $item = []): string
{
    $active = !array_key_exists('is_active', $item) || (int) $item['is_active'];
    return '<div class="admin-grid two">' . admin_input('patient_name', 'Patient name (English)', $item['patient_name'] ?? '', ['attrs' => 'required']) . admin_input('patient_name_ur', 'Patient name (Urdu)', $item['patient_name_ur'] ?? '') . admin_input('message', 'Testimonial (English)', $item['message'] ?? '', ['type' => 'textarea', 'rows' => 3, 'attrs' => 'required']) . admin_input('message_ur', 'Testimonial (Urdu)', $item['message_ur'] ?? '', ['type' => 'textarea', 'rows' => 3]) . admin_input('rating', 'Rating', $item['rating'] ?? 5, ['type' => 'number', 'attrs' => 'min="1" max="5"']) . admin_input('display_order', 'Display order', $item['display_order'] ?? 0, ['type' => 'number']) . admin_input('is_active', 'Active', $active, ['type' => 'checkbox']) . '</div>';
}

function testimonials_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $testimonials = get_testimonials(false);
    if ($testimonials) {
        $list = '';
        foreach ($testimonials as $item) {
            $id = rawurlencode($item['id']);
            $active = (int) $item['is_active'];
            $list .= '<details class="schedule-item"><summary><strong>' . e($item['patient_name']) . '</strong><span>' . str_repeat('★', (int) $item['rating']) . '</span><span class="pill ' . ($active ? 'pill-confirmed' : 'pill-cancelled') . '">' . ($active ? 'Active' : 'Inactive') . '</span></summary><form class="admin-form" action="/api/admin/testimonials/' . $id . '" method="post">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="PUT">' . testimonial_fields($item) . '<div class="form-actions"><button class="btn btn-sm btn-primary" type="submit">' . e($t('common.save')) . '</button><button class="btn btn-sm btn-danger" type="submit" formaction="/api/admin/testimonials/' . $id . '" formmethod="post" name="_method" value="DELETE" data-confirm="' . e($t('admin.confirmDelete')) . '">' . e($t('common.delete')) . '</button></div></form></details>';
        }
        $listHtml = '<div class="schedule-list">' . $list . '</div>';
    } else {
        $listHtml = '<p class="muted">' . e($t('admin.noRecords')) . '</p>';
    }
    $body = '<section class="admin-panel"><form class="admin-form" action="/api/admin/testimonials" method="post"><h3>' . e($t('admin.addTestimonial')) . '</h3>' . csrf_input($opts['csrf']) . testimonial_fields() . '<button class="btn btn-primary btn-sm" type="submit">' . icon('plus', 15) . ' ' . e($t('admin.addTestimonial')) . '</button></form></section>
  <section class="admin-panel"><h3>All Testimonials</h3>' . $listHtml . '</section>';
    return admin_layout(['title' => $t('admin.testimonials'), 'active' => '/admin/testimonials', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}


function staff_department_options(string $selected = ""): string
{
    $html = "";
    foreach (staff_departments() as $value => $label) {
        $sel = $value === $selected ? " selected" : "";
        $html .= "<option value=\"" . e($value) . "\"" . $sel . ">" . e($label) . "</option>";
    }
    return $html;
}

function staff_fields(array $item = []): string
{
    $active = !array_key_exists("is_active", $item) || (int) $item["is_active"];
    $dept = (string) ($item["department"] ?? "other");
    return '<div class="admin-grid two">'
        . admin_input('name', 'Full name (English)', $item['name'] ?? '', ['attrs' => 'required'])
        . admin_input('name_ur', 'Full name (Urdu)', $item['name_ur'] ?? '')
        . admin_input('role', 'Role / Designation (English)', $item['role'] ?? '', ['attrs' => 'required', 'help' => 'e.g. Pharmacist, Lab Technician, Head Nurse'])
        . admin_input('role_ur', 'Role / Designation (Urdu)', $item['role_ur'] ?? '')
        . admin_input('department', 'Department', $dept, ['type' => 'select', 'children' => staff_department_options($dept)])
        . admin_input('phone', 'Phone', $item['phone'] ?? '')
        . admin_input('display_order', 'Display order', $item['display_order'] ?? 0, ['type' => 'number'])
        . admin_input('is_active', 'Active on website', $active, ['type' => 'checkbox'])
        . '</div><div class="admin-grid two">'
        . admin_input('bio', 'Short bio (English)', $item['bio'] ?? '', ['type' => 'textarea', 'rows' => 3])
        . admin_input('bio_ur', 'Short bio (Urdu)', $item['bio_ur'] ?? '', ['type' => 'textarea', 'rows' => 3])
        . '</div><div class="admin-grid full">'
        . upload_field('photo_url', 'Photo', $item['photo_url'] ?? '')
        . '</div>';
}

function admin_staff_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $staff = get_staff(false);
    if ($staff) {
        $list = '';
        foreach ($staff as $item) {
            $id = rawurlencode($item['id']);
            $active = (int) $item['is_active'];
            $deptLabel = staff_departments()[$item['department']] ?? ucfirst($item['department']);
            $list .= '<details class="schedule-item"><summary><strong>' . e($item['name']) . '</strong><span>' . e($item['role']) . ' � ' . e($deptLabel) . '</span><span class="pill ' . ($active ? 'pill-confirmed' : 'pill-cancelled') . '">' . ($active ? 'Active' : 'Inactive') . '</span></summary><form class="admin-form" action="/api/admin/staff/' . $id . '" method="post">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="PUT">' . staff_fields($item) . '<div class="form-actions"><button class="btn btn-sm btn-primary" type="submit">' . e($t('common.save')) . '</button><button class="btn btn-sm btn-danger" type="submit" formaction="/api/admin/staff/' . $id . '" formmethod="post" name="_method" value="DELETE" data-confirm="' . e($t('admin.confirmDelete')) . '">' . e($t('common.delete')) . '</button></div></form></details>';
        }
        $listHtml = '<div class="schedule-list">' . $list . '</div>';
    } else {
        $listHtml = '<p class="muted">' . e($t('admin.noRecords')) . '</p>';
    }
    $body = '<section class="admin-panel"><form class="admin-form" action="/api/admin/staff" method="post"><h3>' . e($t('admin.addStaff')) . '</h3>' . csrf_input($opts['csrf']) . staff_fields() . '<button class="btn btn-primary btn-sm" type="submit">' . icon('plus', 15) . ' ' . e($t('admin.addStaff')) . '</button></form></section>
  <section class="admin-panel"><h3>' . e($t('admin.staff')) . '</h3>' . $listHtml . '</section>';
    return admin_layout(['title' => $t('admin.staff'), 'active' => '/admin/staff', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function content_groups(): array
{
    return [
        ['general', 'admin.generalContent', [['hospitalName', 'Hospital name'], ['siteTagline', 'Tagline'], ['logoUrl', 'Website logo', 'image'], ['openingHours', 'Opening hours', 'textarea'], ['emergencyPhone', 'Emergency phone'], ['phone', 'Phone number'], ['whatsapp', 'WhatsApp number'], ['email', 'Gmail address', 'email'], ['facebook', 'Facebook page URL', 'url'], ['tiktok', 'TikTok account URL', 'url'], ['address', 'Address'], ['mapsUrl', 'Google Maps link', 'url'], ['mapEmbedUrl', 'Google Maps embed URL', 'url']]],
        ['home', 'admin.homeContent', [['heroTitle', 'Hero title'], ['heroDescription', 'Hero description', 'textarea'], ['heroImage', 'Hero image', 'image'], ['welcomeTitle', 'Welcome title'], ['welcomeText', 'Welcome text', 'textarea'], ['statPatients', 'Patient stat'], ['statDoctors', 'Doctor stat'], ['statServices', 'Service stat'], ['statYears', 'Experience label'], ['whyUs', 'Why patients choose us — one per line', 'textarea']]],
        ['about', 'admin.aboutContent', [['aboutIntro', 'Introduction', 'textarea'], ['mission', 'Mission', 'textarea'], ['vision', 'Vision', 'textarea'], ['values', 'Values — one per line', 'textarea'], ['facilities', 'Facilities — one per line', 'textarea'], ['qualityMessage', 'Quality message', 'textarea'], ['aboutImage', 'About image', 'image']]],
        ['lab', 'admin.labContent', [['labIntro', 'Laboratory introduction', 'textarea'], ['labImage', 'Laboratory image', 'image'], ['labServices', 'Lab services — one per line', 'textarea'], ['labTests', 'Lab tests — one per line', 'textarea'], ['labTimings', 'Lab timings', 'textarea'], ['labTechnician', 'Lab technician name']]],
        ['pharmacy', 'admin.pharmacyContent', [['pharmacyIntro', 'Pharmacy introduction', 'textarea'], ['pharmacyImage', 'Pharmacy image', 'image'], ['pharmacyServices', 'Pharmacy services — one per line', 'textarea'], ['pharmacyHours', 'Pharmacy hours', 'textarea'], ['pharmacist', 'Pharmacist name']]],
        ['footer', 'admin.contactContent', [['footerText', 'Footer text', 'textarea'], ['footerNote', 'Footer note', 'textarea'], ['appointmentNote', 'Appointment page note', 'textarea']]],
        ['seo', 'admin.seoContent', [['seoTitle', 'SEO title'], ['seoDescription', 'SEO description', 'textarea']]],
    ];
}

function content_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $rows = [];
    foreach (all_settings() as $row) {
        $rows[$row['key']] = $row;
    }
    $jump = '<div class="content-jump">';
    foreach (content_groups() as $group) {
        $jump .= '<a href="#group-' . $group[0] . '">' . e($t($group[1])) . '</a>';
    }
    $jump .= '</div>';

    $groups = '';
    foreach (content_groups() as $group) {
        [$id, $label, $fields] = $group;
        $formFields = '';
        foreach ($fields as $field) {
            $key = $field[0];
            $fieldLabel = $field[1];
            $type = $field[2] ?? 'text';
            $row = $rows[$key] ?? ['value' => '', 'value_ur' => ''];
            if ($type === 'image') {
                $formFields .= '<div class="admin-grid full">' . upload_field($key, $fieldLabel, $row['value']) . '</div>';
                continue;
            }
            if ($key === 'logoUrl') {
                continue;
            }
            $formFields .= '<div class="admin-grid two">' . admin_input($key, $fieldLabel . ' — English', $row['value'], ['type' => $type, 'rows' => 3]) . admin_input($key . '_ur', $fieldLabel . ' — Urdu', $row['value_ur'] ?? '', ['type' => $type, 'rows' => 3]) . '</div>';
        }
        $groups .= '<section class="admin-panel" id="group-' . $id . '"><form class="admin-form" action="/api/admin/settings" method="post">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="PUT"><input type="hidden" name="group" value="' . $id . '"><div class="admin-panel-head"><h2>' . e($t($label)) . '</h2><button class="btn btn-sm btn-primary" type="submit">' . e($t('admin.saveAll')) . '</button></div>' . $formFields . '<div class="form-actions"><button class="btn btn-primary" type="submit">' . e($t('common.save')) . '</button></div></form></section>';
    }
    return admin_layout(['title' => $t('admin.content'), 'active' => '/admin/content', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $jump . $groups]);
}

function media_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $media = get_media();
    if ($media) {
        $grid = '';
        foreach ($media as $item) {
            $id = rawurlencode($item['id']);
            $grid .= '<div class="media-item"><img src="' . e($item['url']) . '" alt="' . e($item['name']) . '"><div><strong>' . e($item['name']) . '</strong><small>' . (int) ceil(((int) $item['size']) / 1024) . ' KB</small></div><div class="media-actions"><button type="button" class="btn btn-xs btn-outline" data-copy="' . e($item['url']) . '">Copy URL</button><form action="/api/admin/media/' . $id . '" method="post" data-confirm="' . e($t('admin.confirmDelete')) . '">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="DELETE"><button class="icon-btn danger" type="submit">' . icon('trash', 15) . '</button></form></div></div>';
        }
        $gridHtml = '<div class="media-grid">' . $grid . '</div>';
    } else {
        $gridHtml = '<p class="muted">' . e($t('admin.noImage')) . '</p>';
    }
    $body = '<section class="admin-panel"><h3>Upload Image</h3><form class="admin-form inline-form" data-media-upload>' . csrf_input($opts['csrf']) . upload_field('file', 'Choose image', '', false) . '<button class="btn btn-primary btn-sm" type="submit">' . icon('upload', 15) . ' ' . e($t('admin.uploadImage')) . '</button></form><div id="uploadResult" class="form-message"></div></section>
  <section class="admin-panel"><div class="admin-panel-head"><h2>' . e($t('admin.media')) . '</h2><span class="muted">' . count($media) . ' files</span></div>' . $gridHtml . '</section>';
    return admin_layout(['title' => $t('admin.media'), 'active' => '/admin/media', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function messages_page(array $opts): string
{
    $messages = get_messages();
    $unread = 0;
    foreach ($messages as $item) {
        if (!(int) $item['is_read']) {
            $unread++;
        }
    }
    if ($messages) {
        $list = '';
        foreach ($messages as $item) {
            $id = rawurlencode($item['id']);
            $isRead = (int) $item['is_read'];
            $date = date('n/j/Y, g:i A', strtotime($item['created_at']));
            $email = $item['email'] ? ' · ' . e($item['email']) : '';
            $readForm = $isRead ? '' : '<form action="/api/admin/messages/' . $id . '" method="post">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="PUT"><input type="hidden" name="is_read" value="1"><button class="btn btn-xs btn-outline" type="submit">Mark read</button></form>';
            $list .= '<article class="message-card"><div><strong>' . e($item['name']) . '</strong><span>' . e($item['phone']) . $email . '</span><small>' . e($date) . '</small></div><p>' . e($item['message']) . '</p><div class="message-actions"><span class="pill ' . ($isRead ? 'pill-confirmed' : 'pill-pending') . '">' . ($isRead ? 'Read' : 'Unread') . '</span>' . $readForm . '<form action="/api/admin/messages/' . $id . '" method="post" data-confirm="Delete this message?">' . csrf_input($opts['csrf']) . '<input type="hidden" name="_method" value="DELETE"><button class="icon-btn danger" type="submit">' . icon('trash', 15) . '</button></form></div></article>';
        }
        $listHtml = '<div class="message-list">' . $list . '</div>';
    } else {
        $listHtml = '<p class="muted">No messages yet.</p>';
    }
    $body = '<section class="admin-panel"><div class="admin-panel-head"><h2>Contact Messages</h2><span class="muted">' . count($messages) . ' messages · ' . $unread . ' unread</span></div>' . $listHtml . '</section>';
    return admin_layout(['title' => 'Contact Messages', 'active' => '/admin/messages', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}

function settings_page(array $opts): string
{
    $t = static fn (string $key): string => t('en', $key);
    $siteUrl = config()['siteUrl'];
    $body = '<div class="admin-two-col"><section class="admin-panel"><h3>Admin Account</h3><div class="account-info"><div><span>Name</span><strong>' . e($opts['admin']['name']) . '</strong></div><div><span>Email</span><strong>' . e($opts['admin']['email']) . '</strong></div></div></section>
  <section class="admin-panel"><h3>' . e($t('admin.passwordChange')) . '</h3><form class="admin-form" action="/api/auth/password" method="post">' . csrf_input($opts['csrf']) . admin_input('currentPassword', $t('admin.currentPassword'), '', ['type' => 'password', 'attrs' => 'required']) . admin_input('newPassword', $t('admin.newPassword'), '', ['type' => 'password', 'attrs' => 'required minlength="10"']) . admin_input('confirmPassword', $t('admin.confirmPassword'), '', ['type' => 'password', 'attrs' => 'required']) . '<button class="btn btn-primary" type="submit">' . e($t('common.save')) . '</button></form></section></div>
  <section class="admin-panel"><h3>Deployment</h3><p class="muted">Server URL: <code>' . e($siteUrl) . '</code></p><p class="form-note">For production, set SITE_URL, ADMIN_EMAIL and ADMIN_PASSWORD in your .env file and run the app behind HTTPS. All content edits save directly to the database.</p></section>';
    return admin_layout(['title' => $t('admin.account'), 'active' => '/admin/settings', 'admin' => $opts['admin'], 'csrf' => $opts['csrf'], 'query' => $opts['query'], 'body' => $body]);
}
