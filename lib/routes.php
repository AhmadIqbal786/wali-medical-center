<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/i18n.php';

class HttpError extends RuntimeException
{
    public int $status;

    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function route_locale(): string
{
    $requested = str_val($_GET['lang'] ?? '');
    if ($requested === 'en' || $requested === 'ur') {
        return $requested;
    }
    return cookie_value('wmc_locale') === 'ur' ? 'ur' : 'en';
}

function route_tr(string $key): string
{
    return t(route_locale(), $key);
}

function current_path(): string
{
    return (string) ($_SERVER['REQUEST_URI'] ?? '/');
}

function safe_url($value): string
{
    $result = str_val($value);
    if ($result === '' || strpos($result, '\\') !== false || strpbrk($result, "\r\n\0") !== false) {
        return '';
    }
    if ($result[0] === '/' && strpos($result, '//') !== 0) {
        return $result;
    }
    $parsed = parse_url($result);
    if ($parsed !== false && isset($parsed['scheme']) && in_array(strtolower($parsed['scheme']), ['http', 'https', 'mailto', 'tel'], true)) {
        return $result;
    }
    if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(\/|$)/i', $result)) {
        return 'https://' . $result;
    }
    return '';
}

function redirect_back(array $body, string $defaultPath = '/'): void
{
    redirect_to(safe_path($body['_redirect'] ?? '', $defaultPath), 303);
}

function assert_state(array $body): void
{
    if (!origin_allowed()) {
        throw new HttpError(403, 'Invalid request origin');
    }
    if (!verify_csrf($body)) {
        throw new HttpError(403, 'Invalid security token');
    }
}

function render_not_found(string $csrf): void
{
    require_once dirname(__DIR__) . '/templates/public.php';
    html_response(404, not_found_page(['locale' => route_locale(), 'csrf' => $csrf, 'path' => current_path()]));
}

function sitemap(): void
{
    $config = config();
    $staticPaths = ['/', '/about', '/doctors', '/doctor-timings', '/services', '/laboratory', '/pharmacy', '/staff', '/appointment', '/contact'];
    $urls = $staticPaths;
    foreach (get_doctors(true) as $doctor) {
        $urls[] = '/doctors/' . $doctor['slug'];
    }
    $items = '';
    foreach ($urls as $item) {
        $loc = e($config['siteUrl'] . $item);
        $en = e($config['siteUrl'] . $item . '?lang=en');
        $ur = e($config['siteUrl'] . $item . '?lang=ur');
        $priority = $item === '/' ? '1.0' : '0.7';
        $items .= '<url><loc>' . $loc . '</loc><xhtml:link rel="alternate" hreflang="en" href="' . $en . '"/><xhtml:link rel="alternate" hreflang="ur" href="' . $ur . '"/><changefreq>weekly</changefreq><priority>' . $priority . '</priority></url>';
    }
    send_response(200, '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . $items . '</urlset>', 'application/xml; charset=utf-8');
}

function robots(): void
{
    send_response(200, "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api\nSitemap: " . config()['siteUrl'] . "/sitemap.xml\n", 'text/plain; charset=utf-8');
}

function require_admin_page(): array
{
    $admin = current_admin();
    if (!$admin) {
        redirect_to('/admin/login');
    }
    return $admin;
}

function require_admin_api(): array
{
    $admin = current_admin();
    if (!$admin) {
        throw new HttpError(401, 'Please sign in');
    }
    return $admin;
}

function doctor_input(array $body, ?array $existing = null): array
{
    return [
        'name' => str_val($body['name'] ?? ''),
        'nameUr' => nullable_str($body['name_ur'] ?? null),
        'specialty' => str_val($body['specialty'] ?? ''),
        'specialtyUr' => nullable_str($body['specialty_ur'] ?? null),
        'qualifications' => nullable_str($body['qualifications'] ?? null),
        'qualificationsUr' => nullable_str($body['qualifications_ur'] ?? null),
        'experience' => nullable_str($body['experience'] ?? null),
        'experienceUr' => nullable_str($body['experience_ur'] ?? null),
        'shortIntro' => nullable_str($body['short_intro'] ?? null),
        'shortIntroUr' => nullable_str($body['short_intro_ur'] ?? null),
        'biography' => nullable_str($body['biography'] ?? null),
        'biographyUr' => nullable_str($body['biography_ur'] ?? null),
        'services' => nullable_str($body['services'] ?? null),
        'servicesUr' => nullable_str($body['services_ur'] ?? null),
        'phone' => nullable_str($body['phone'] ?? null),
        'email' => nullable_str($body['email'] ?? null),
        'photoUrl' => safe_url($body['photo_url'] ?? ''),
        'displayOrder' => (int) str_val($body['display_order'] ?? '0'),
        'isActive' => !array_key_exists('is_active', $body) ? ($existing ? (int) $existing['is_active'] : 1) : (bool_val($body['is_active']) ? 1 : 0),
    ];
}

function create_doctor(array $body): string
{
    $values = doctor_input($body);
    if ($values['name'] === '' || $values['specialty'] === '') {
        throw new HttpError(400, 'Name and specialty are required');
    }
    $id = uuid();
    $slug = unique_slug($values['name'] !== '' ? $values['name'] : 'doctor');
    $timestamp = now();
    $statement = db()->prepare('INSERT INTO doctors (id, slug, name, name_ur, specialty, specialty_ur, qualifications, qualifications_ur, experience, experience_ur, short_intro, short_intro_ur, biography, biography_ur, services, services_ur, phone, email, photo_url, display_order, is_active, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $statement->execute([
        $id, $slug, $values['name'], $values['nameUr'], $values['specialty'], $values['specialtyUr'],
        $values['qualifications'], $values['qualificationsUr'], $values['experience'], $values['experienceUr'],
        $values['shortIntro'], $values['shortIntroUr'], $values['biography'], $values['biographyUr'],
        $values['services'], $values['servicesUr'], $values['phone'], $values['email'], $values['photoUrl'],
        $values['displayOrder'], $values['isActive'], $timestamp, $timestamp,
    ]);
    return $id;
}

function update_doctor(string $id, array $body): void
{
    $existing = get_doctor_by_id($id);
    if (!$existing) {
        throw new HttpError(404, 'Doctor not found');
    }
    $values = doctor_input($body, $existing);
    if ($values['name'] === '' || $values['specialty'] === '') {
        throw new HttpError(400, 'Name and specialty are required');
    }
    $statement = db()->prepare('UPDATE doctors SET name=?, name_ur=?, specialty=?, specialty_ur=?, qualifications=?, qualifications_ur=?, experience=?, experience_ur=?, short_intro=?, short_intro_ur=?, biography=?, biography_ur=?, services=?, services_ur=?, phone=?, email=?, photo_url=?, display_order=?, is_active=?, updated_at=? WHERE id=?');
    $statement->execute([
        $values['name'], $values['nameUr'], $values['specialty'], $values['specialtyUr'],
        $values['qualifications'], $values['qualificationsUr'], $values['experience'], $values['experienceUr'],
        $values['shortIntro'], $values['shortIntroUr'], $values['biography'], $values['biographyUr'],
        $values['services'], $values['servicesUr'], $values['phone'], $values['email'], $values['photoUrl'],
        $values['displayOrder'], $values['isActive'], now(), $id,
    ]);
}

function validate_schedule(array $body, ?array $existing = null): array
{
    $doctorId = str_val($body['doctor_id'] ?? '');
    if (!get_doctor_by_id($doctorId)) {
        throw new HttpError(400, 'Select a valid doctor');
    }
    $day = (int) str_val($body['day_of_week'] ?? '');
    if ($day < 0 || $day > 6) {
        throw new HttpError(400, 'Select a valid day');
    }
    $start = str_val($body['start_time'] ?? '');
    $end = str_val($body['end_time'] ?? '');
    $startMinutes = parse_time($start);
    $endMinutes = parse_time($end);
    if ($startMinutes === null || $endMinutes === null || $endMinutes <= $startMinutes) {
        throw new HttpError(400, 'End time must be after start time');
    }
    $statement = db()->prepare('SELECT id FROM schedules WHERE doctor_id=? AND day_of_week=? AND start_time=? AND id != ?');
    $statement->execute([$doctorId, $day, $start, $existing ? $existing['id'] : '']);
    if ($statement->fetch()) {
        throw new HttpError(400, 'A schedule already exists for this day and start time');
    }
    return [
        'doctorId' => $doctorId,
        'day' => $day,
        'start' => $start,
        'end' => $end,
        'shift' => nullable_str($body['shift'] ?? null),
        'available' => bool_val($body['is_available'] ?? false) ? 1 : 0,
    ];
}

function service_input(array $body): array
{
    $title = str_val($body['title'] ?? '');
    $description = str_val($body['description'] ?? '');
    if ($title === '' || $description === '') {
        throw new HttpError(400, 'Title and description are required');
    }
    $doctorId = nullable_str($body['doctor_id'] ?? null);
    if ($doctorId !== null && !get_doctor_by_id($doctorId)) {
        throw new HttpError(400, 'Linked doctor not found');
    }
    $icon = str_val($body['icon'] ?? 'stethoscope');
    return [
        'title' => $title,
        'titleUr' => nullable_str($body['title_ur'] ?? null),
        'description' => $description,
        'descriptionUr' => nullable_str($body['description_ur'] ?? null),
        'icon' => $icon !== '' ? $icon : 'stethoscope',
        'doctorId' => $doctorId,
        'displayOrder' => (int) str_val($body['display_order'] ?? '0'),
        'isActive' => bool_val($body['is_active'] ?? false) ? 1 : 0,
    ];
}

function testimonial_input(array $body): array
{
    $patientName = str_val($body['patient_name'] ?? '');
    $message = str_val($body['message'] ?? '');
    if ($patientName === '' || $message === '') {
        throw new HttpError(400, 'Name and testimonial are required');
    }
    $rating = (int) str_val($body['rating'] ?? '5');
    if ($rating < 1 || $rating > 5) {
        $rating = 5;
    }
    return [
        'patientName' => $patientName,
        'patientNameUr' => nullable_str($body['patient_name_ur'] ?? null),
        'message' => $message,
        'messageUr' => nullable_str($body['message_ur'] ?? null),
        'rating' => $rating,
        'displayOrder' => (int) str_val($body['display_order'] ?? '0'),
        'isActive' => bool_val($body['is_active'] ?? false) ? 1 : 0,
    ];
}

function staff_input(array $body): array
{
    $name = str_val($body['name'] ?? '');
    $role = str_val($body['role'] ?? '');
    $department = str_val($body['department'] ?? 'other');
    $allowed = array_keys(staff_departments());
    if ($name === '' || $role === '') {
        throw new HttpError(400, 'Name and role are required');
    }
    if (!in_array($department, $allowed, true)) {
        $department = 'other';
    }
    return [
        'name' => $name,
        'nameUr' => nullable_str($body['name_ur'] ?? null),
        'role' => $role,
        'roleUr' => nullable_str($body['role_ur'] ?? null),
        'department' => $department,
        'bio' => nullable_str($body['bio'] ?? null),
        'bioUr' => nullable_str($body['bio_ur'] ?? null),
        'photoUrl' => safe_url($body['photo_url'] ?? ''),
        'phone' => nullable_str($body['phone'] ?? null),
        'displayOrder' => (int) str_val($body['display_order'] ?? '0'),
        'isActive' => bool_val($body['is_active'] ?? false) ? 1 : 0,
    ];
}

function detect_image(string $buffer): ?array
{
    $length = strlen($buffer);
    if ($length > 3 && ord($buffer[0]) === 0xff && ord($buffer[1]) === 0xd8 && ord($buffer[2]) === 0xff) {
        return ['mime' => 'image/jpeg', 'ext' => 'jpg'];
    }
    if ($length > 8 && ord($buffer[0]) === 0x89 && ord($buffer[1]) === 0x50 && ord($buffer[2]) === 0x4e && ord($buffer[3]) === 0x47) {
        return ['mime' => 'image/png', 'ext' => 'png'];
    }
    if ($length > 6 && substr($buffer, 0, 3) === 'GIF') {
        return ['mime' => 'image/gif', 'ext' => 'gif'];
    }
    if ($length > 12 && substr($buffer, 0, 4) === 'RIFF' && substr($buffer, 8, 4) === 'WEBP') {
        return ['mime' => 'image/webp', 'ext' => 'webp'];
    }
    return null;
}

function upload_image(array $body): string
{
    $buffer = null;
    $originalName = 'image';
    if (!empty($_FILES['image']) && is_array($_FILES['image'])) {
        // Preferred path: real multipart file upload from the admin UI.
        $file = $_FILES['image'];
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new HttpError(400, ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE)
                ? 'Picture bohat bari hai — chhoti picture choose karein.'
                : 'Picture server tak nahi pohanchi — dobara try karein.');
        }
        $buffer = @file_get_contents((string) ($file['tmp_name'] ?? ''));
        $originalName = str_val($file['name'] ?? 'image');
        if ($buffer === false || $buffer === '') {
            throw new HttpError(400, 'Picture server tak nahi pohanchi — dobara try karein.');
        }
    } else {
        // Fallback path: base64 data URL inside a JSON body.
        $dataUrl = str_val($body['dataUrl'] ?? '');
        if ($dataUrl === '' && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new HttpError(400, 'Picture server tak mukammal nahi pohanchi (size limit ho sakti hai) — chhoti picture try karein.');
        }
        if (!preg_match('/^data:(image\/(?:jpeg|jpg|png|webp|gif));base64,([A-Za-z0-9+\/=]+)$/', $dataUrl, $match)) {
            throw new HttpError(400, 'Invalid image data');
        }
        $buffer = base64_decode($match[2], true);
        $originalName = str_val($body['fileName'] ?? 'image');
        if ($buffer === false || $buffer === '') {
            throw new HttpError(400, 'Invalid image data');
        }
    }
    $maxBytes = (int) config()['maxUploadBytes'];
    if (strlen($buffer) > $maxBytes) {
        throw new HttpError(400, 'Image must be smaller than 8 MB');
    }
    $detected = detect_image($buffer);
    if ($detected === null) {
        throw new HttpError(400, 'Only JPG, PNG, WEBP or GIF images are allowed');
    }
    $uploadDir = config()['uploadDir'];
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new HttpError(500, 'Upload directory is not writable');
    }
    $original = preg_replace('/[^a-zA-Z0-9._-]/', '-', basename($originalName));
    $original = substr($original === '' ? 'image' : $original, 0, 80);
    $name = time() . '-' . bin2hex(random_bytes(6)) . '.' . $detected['ext'];
    $target = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $name;
    if (file_put_contents($target, $buffer) === false) {
        throw new HttpError(500, 'Could not save image');
    }
    $url = '/uploads/' . $name;
    $statement = db()->prepare('INSERT INTO media (id, name, url, mime, size, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $statement->execute([uuid(), $original !== '' ? $original : $name, $url, $detected['mime'], strlen($buffer), now()]);
    return $url;
}

function delete_media(string $id): void
{
    $statement = db()->prepare('SELECT * FROM media WHERE id = ? LIMIT 1');
    $statement->execute([$id]);
    $item = $statement->fetch();
    if (!$item) {
        throw new HttpError(404, 'Image not found');
    }
    $setting = db()->prepare('SELECT `key` FROM settings WHERE `value` = ? OR value_ur = ? LIMIT 1');
    $setting->execute([$item['url'], $item['url']]);
    $doctor = db()->prepare('SELECT id FROM doctors WHERE photo_url = ? LIMIT 1');
    $doctor->execute([$item['url']]);
    $staff = db()->prepare('SELECT id FROM staff WHERE photo_url = ? LIMIT 1');
    $staff->execute([$item['url']]);
    if ($setting->fetch() || $doctor->fetch() || $staff->fetch()) {
        throw new HttpError(400, 'This image is still in use and cannot be deleted');
    }
    $publicDir = realpath(config()['publicDir']);
    $uploadDir = realpath(config()['uploadDir']);
    $filePath = realpath(config()['publicDir'] . $item['url']);
    if ($publicDir !== false && $uploadDir !== false && $filePath !== false && strpos($filePath, $uploadDir . DIRECTORY_SEPARATOR) === 0) {
        @unlink($filePath);
    }
    $delete = db()->prepare('DELETE FROM media WHERE id = ?');
    $delete->execute([$id]);
}

function book_appointment(array $values): void
{
    $db = db();
    $db->beginTransaction();
    try {
        $lock = $db->prepare('SELECT id FROM doctors WHERE id = ? LIMIT 1 FOR UPDATE');
        $lock->execute([$values['doctorId']]);
        if (!$lock->fetch()) {
            throw new HttpError(400, route_tr('error.doctor'));
        }
        if (!in_array($values['time'], available_slots($values['doctorId'], $values['date']), true)) {
            throw new HttpError(409, route_tr('error.slot'));
        }
        $statement = $db->prepare("INSERT INTO appointments (id, patient_name, phone, age, gender, doctor_id, date, time, reason, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)");
        $statement->execute([
            uuid(), $values['patientName'], $values['phone'], $values['age'], $values['gender'],
            $values['doctorId'], $values['date'], $values['time'], $values['reason'], now(), now(),
        ]);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function handle_api(string $pathname, array $body, string $method): void
{
    if ($pathname === '/api/locale' && $method === 'POST') {
        assert_state($body);
        $value = str_val($body['locale'] ?? '') === 'ur' ? 'ur' : 'en';
        set_cookie('wmc_locale', $value, ['maxAge' => 60 * 60 * 24 * 365, 'secure' => false]);
        redirect_back($body, '/');
    }

    if ($pathname === '/api/availability' && $method === 'GET') {
        $doctorId = str_val($_GET['doctorId'] ?? '');
        $date = str_val($_GET['date'] ?? '');
        $slots = [];
        foreach (available_slots($doctorId, $date) as $value) {
            $slots[] = ['value' => $value, 'label' => time_label($value, route_locale())];
        }
        json_response(200, ['ok' => true, 'slots' => $slots]);
    }

    if ($pathname === '/api/appointments' && $method === 'POST') {
        assert_state($body);
        $patientName = str_val($body['patientName'] ?? '');
        $phone = str_val($body['phone'] ?? '');
        $age = (int) str_val($body['age'] ?? '');
        $gender = str_val($body['gender'] ?? '');
        $doctorId = str_val($body['doctorId'] ?? '');
        $date = str_val($body['date'] ?? '');
        $time = str_val($body['time'] ?? '');
        $reason = str_val($body['reason'] ?? '');
        if ($patientName === '' || $phone === '' || $reason === '' || !in_array($gender, ['male', 'female', 'other'], true)) {
            throw new HttpError(400, route_tr('error.required'));
        }
        if ($age < 1 || $age > 120) {
            throw new HttpError(400, route_tr('error.age'));
        }
        if (!get_doctor_by_id($doctorId)) {
            throw new HttpError(400, route_tr('error.doctor'));
        }
        if (!is_valid_date($date)) {
            throw new HttpError(400, route_tr('error.date'));
        }
        if ($date < local_date_string()) {
            throw new HttpError(400, route_tr('error.pastDate'));
        }
        book_appointment([
            'patientName' => $patientName, 'phone' => $phone, 'age' => $age, 'gender' => $gender,
            'doctorId' => $doctorId, 'date' => $date, 'time' => $time, 'reason' => $reason,
        ]);
        respond($body, '/appointment?success=1', ['message' => route_tr('appointment.success')]);
    }

    if ($pathname === '/api/contact' && $method === 'POST') {
        assert_state($body);
        $name = str_val($body['name'] ?? '');
        $phone = str_val($body['phone'] ?? '');
        $email = str_val($body['email'] ?? '');
        $message = str_val($body['message'] ?? '');
        if ($name === '' || $phone === '' || $message === '') {
            throw new HttpError(400, route_tr('error.contactRequired'));
        }
        $statement = db()->prepare('INSERT INTO contact_messages (id, name, phone, email, message, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)');
        $statement->execute([uuid(), $name, $phone, $email, $message, now()]);
        respond($body, '/contact?success=1', ['message' => route_tr('contact.success')]);
    }

    if ($pathname === '/api/auth/login' && $method === 'POST') {
        assert_state($body);
        $key = login_key();
        if (!login_allowed($key)) {
            throw new HttpError(429, 'Too many login attempts. Please try again in 15 minutes');
        }
        $admin = login_admin(str_val($body['email'] ?? ''), str_val($body['password'] ?? ''));
        if (!$admin) {
            login_failed($key);
            throw new HttpError(401, 'Invalid email or password');
        }
        login_succeeded($key);
        create_session($admin['id']);
        respond($body, '/admin', ['message' => 'Signed in']);
    }

    if ($pathname === '/api/auth/logout' && $method === 'POST') {
        assert_state($body);
        destroy_session();
        respond($body, '/admin/login', ['message' => 'Signed out']);
    }

    if ($pathname === '/api/auth/password' && $method === 'POST') {
        assert_state($body);
        $admin = require_admin_api();
        $statement = db()->prepare('SELECT password_hash FROM admin_users WHERE id = ? LIMIT 1');
        $statement->execute([$admin['id']]);
        $current = $statement->fetch();
        if (!$current || !verify_password(str_val($body['currentPassword'] ?? ''), $current['password_hash'])) {
            throw new HttpError(400, 'Current password is incorrect');
        }
        $next = str_val($body['newPassword'] ?? '');
        if (strlen($next) < 10) {
            throw new HttpError(400, 'New password must be at least 10 characters');
        }
        if ($next !== str_val($body['confirmPassword'] ?? '')) {
            throw new HttpError(400, 'New passwords do not match');
        }
        $update = db()->prepare('UPDATE admin_users SET password_hash=?, updated_at=? WHERE id=?');
        $update->execute([hash_password($next), now(), $admin['id']]);
        respond($body, '/admin/settings?saved=1', ['message' => 'Password updated']);
    }

    if (strpos($pathname, '/api/admin/') === 0) {
        assert_state($body);
        require_admin_api();

        if ($pathname === '/api/admin/upload' && $method === 'POST') {
            $url = upload_image($body);
            json_response(200, ['ok' => true, 'url' => $url]);
        }

        if ($pathname === '/api/admin/doctors' && $method === 'POST') {
            create_doctor($body);
            respond($body, '/admin/doctors?saved=1', ['message' => 'Doctor added']);
        }

        if (preg_match('#^/api/admin/doctors/([^/]+)$#', $pathname, $match)) {
            $id = rawurldecode($match[1]);
            if ($method === 'PUT') {
                update_doctor($id, $body);
                respond($body, '/admin/doctors?saved=1', ['message' => 'Doctor updated']);
            }
            if ($method === 'DELETE') {
                $appointments = db()->prepare('SELECT COUNT(*) FROM appointments WHERE doctor_id = ?');
                $appointments->execute([$id]);
                $count = (int) $appointments->fetchColumn();
                if ($count > 0) {
                    throw new HttpError(400, 'Reassign or delete ' . $count . ' appointment(s) before deleting this doctor');
                }
                $delete = db()->prepare('DELETE FROM doctors WHERE id = ?');
                $delete->execute([$id]);
                respond($body, '/admin/doctors?deleted=1', ['message' => 'Doctor deleted']);
            }
        }

        if ($pathname === '/api/admin/schedules' && $method === 'POST') {
            $values = validate_schedule($body);
            $statement = db()->prepare('INSERT INTO schedules (id, doctor_id, day_of_week, start_time, end_time, shift, is_available, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([uuid(), $values['doctorId'], $values['day'], $values['start'], $values['end'], $values['shift'], $values['available'], now(), now()]);
            respond($body, '/admin/schedules?saved=1', ['message' => 'Schedule added']);
        }
        if (preg_match('#^/api/admin/schedules/([^/]+)$#', $pathname, $match)) {
            $id = rawurldecode($match[1]);
            if ($method === 'PUT') {
                $statement = db()->prepare('SELECT * FROM schedules WHERE id = ? LIMIT 1');
                $statement->execute([$id]);
                $existing = $statement->fetch();
                if (!$existing) {
                    throw new HttpError(404, 'Schedule not found');
                }
                $values = validate_schedule($body, $existing);
                $update = db()->prepare('UPDATE schedules SET doctor_id=?, day_of_week=?, start_time=?, end_time=?, shift=?, is_available=?, updated_at=? WHERE id=?');
                $update->execute([$values['doctorId'], $values['day'], $values['start'], $values['end'], $values['shift'], $values['available'], now(), $id]);
                respond($body, '/admin/schedules?saved=1', ['message' => 'Schedule updated']);
            }
            if ($method === 'DELETE') {
                $delete = db()->prepare('DELETE FROM schedules WHERE id = ?');
                $delete->execute([$id]);
                respond($body, '/admin/schedules?deleted=1', ['message' => 'Schedule deleted']);
            }
        }

        if ($pathname === '/api/admin/services' && $method === 'POST') {
            $values = service_input($body);
            $statement = db()->prepare('INSERT INTO services (id, title, title_ur, description, description_ur, icon, doctor_id, display_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([uuid(), $values['title'], $values['titleUr'], $values['description'], $values['descriptionUr'], $values['icon'], $values['doctorId'], $values['displayOrder'], $values['isActive'], now(), now()]);
            respond($body, '/admin/services?saved=1', ['message' => 'Service added']);
        }
        if (preg_match('#^/api/admin/services/([^/]+)$#', $pathname, $match)) {
            $id = rawurldecode($match[1]);
            if ($method === 'PUT') {
                $values = service_input($body);
                $update = db()->prepare('UPDATE services SET title=?, title_ur=?, description=?, description_ur=?, icon=?, doctor_id=?, display_order=?, is_active=?, updated_at=? WHERE id=?');
                $update->execute([$values['title'], $values['titleUr'], $values['description'], $values['descriptionUr'], $values['icon'], $values['doctorId'], $values['displayOrder'], $values['isActive'], now(), $id]);
                respond($body, '/admin/services?saved=1', ['message' => 'Service updated']);
            }
            if ($method === 'DELETE') {
                $delete = db()->prepare('DELETE FROM services WHERE id = ?');
                $delete->execute([$id]);
                respond($body, '/admin/services?deleted=1', ['message' => 'Service deleted']);
            }
        }

        if (preg_match('#^/api/admin/appointments/([^/]+)$#', $pathname, $match)) {
            $id = rawurldecode($match[1]);
            if ($method === 'PUT') {
                $status = str_val($body['status'] ?? '');
                if (!in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
                    throw new HttpError(400, 'Invalid status');
                }
                $update = db()->prepare('UPDATE appointments SET status=?, updated_at=? WHERE id=?');
                $update->execute([$status, now(), $id]);
                respond($body, '/admin/appointments?status=1', ['message' => 'Status updated']);
            }
            if ($method === 'DELETE') {
                $delete = db()->prepare('DELETE FROM appointments WHERE id = ?');
                $delete->execute([$id]);
                respond($body, '/admin/appointments?deleted=1', ['message' => 'Appointment deleted']);
            }
        }

        if (preg_match('#^/api/admin/messages/([^/]+)$#', $pathname, $match)) {
            $id = rawurldecode($match[1]);
            if ($method === 'PUT') {
                $update = db()->prepare('UPDATE contact_messages SET is_read=? WHERE id=?');
                $update->execute([bool_val($body['is_read'] ?? false) ? 1 : 0, $id]);
                if ($update->rowCount() === 0) {
                    throw new HttpError(404, 'Message not found');
                }
                respond($body, '/admin/messages?saved=1', ['message' => 'Message updated']);
            }
            if ($method === 'DELETE') {
                $delete = db()->prepare('DELETE FROM contact_messages WHERE id=?');
                $delete->execute([$id]);
                if ($delete->rowCount() === 0) {
                    throw new HttpError(404, 'Message not found');
                }
                respond($body, '/admin/messages?deleted=1', ['message' => 'Message deleted']);
            }
        }

        if ($pathname === '/api/admin/testimonials' && $method === 'POST') {
            $values = testimonial_input($body);
            $statement = db()->prepare('INSERT INTO testimonials (id, patient_name, patient_name_ur, message, message_ur, rating, is_active, display_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([uuid(), $values['patientName'], $values['patientNameUr'], $values['message'], $values['messageUr'], $values['rating'], $values['isActive'], $values['displayOrder'], now(), now()]);
            respond($body, '/admin/testimonials?saved=1', ['message' => 'Testimonial added']);
        }
        if (preg_match('#^/api/admin/testimonials/([^/]+)$#', $pathname, $match)) {
            $id = rawurldecode($match[1]);
            if ($method === 'PUT') {
                $values = testimonial_input($body);
                $update = db()->prepare('UPDATE testimonials SET patient_name=?, patient_name_ur=?, message=?, message_ur=?, rating=?, is_active=?, display_order=?, updated_at=? WHERE id=?');
                $update->execute([$values['patientName'], $values['patientNameUr'], $values['message'], $values['messageUr'], $values['rating'], $values['isActive'], $values['displayOrder'], now(), $id]);
                respond($body, '/admin/testimonials?saved=1', ['message' => 'Testimonial updated']);
            }
            if ($method === 'DELETE') {
                $delete = db()->prepare('DELETE FROM testimonials WHERE id = ?');
                $delete->execute([$id]);
                respond($body, '/admin/testimonials?deleted=1', ['message' => 'Testimonial deleted']);
            }
        }

        if ($pathname === '/api/admin/staff' && $method === 'POST') {
            $values = staff_input($body);
            $statement = db()->prepare('INSERT INTO staff (id, name, name_ur, role, role_ur, department, bio, bio_ur, photo_url, phone, display_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([uuid(), $values['name'], $values['nameUr'], $values['role'], $values['roleUr'], $values['department'], $values['bio'], $values['bioUr'], $values['photoUrl'], $values['phone'], $values['displayOrder'], $values['isActive'], now(), now()]);
            respond($body, '/admin/staff?saved=1', ['message' => 'Staff member added']);
        }
        if (preg_match('#^/api/admin/staff/([^/]+)$#', $pathname, $match)) {
            $id = rawurldecode($match[1]);
            if ($method === 'PUT') {
                $values = staff_input($body);
                $update = db()->prepare('UPDATE staff SET name=?, name_ur=?, role=?, role_ur=?, department=?, bio=?, bio_ur=?, photo_url=?, phone=?, display_order=?, is_active=?, updated_at=? WHERE id=?');
                $update->execute([$values['name'], $values['nameUr'], $values['role'], $values['roleUr'], $values['department'], $values['bio'], $values['bioUr'], $values['photoUrl'], $values['phone'], $values['displayOrder'], $values['isActive'], now(), $id]);
                respond($body, '/admin/staff?saved=1', ['message' => 'Staff member updated']);
            }
            if ($method === 'DELETE') {
                $delete = db()->prepare('DELETE FROM staff WHERE id = ?');
                $delete->execute([$id]);
                respond($body, '/admin/staff?deleted=1', ['message' => 'Staff member deleted']);
            }
        }

        if ($pathname === '/api/admin/settings' && $method === 'PUT') {
            $keys = [];
            foreach (db()->query('SELECT `key` FROM settings')->fetchAll() as $row) {
                $key = $row['key'];
                if (array_key_exists($key, $body) || array_key_exists($key . '_ur', $body)) {
                    $keys[] = $key;
                }
            }
            $urlKeys = ['logoUrl', 'heroImage', 'aboutImage', 'labImage', 'pharmacyImage', 'mapsUrl', 'mapEmbedUrl', 'facebook', 'tiktok'];
            $statement = db()->prepare('UPDATE settings SET `value`=?, value_ur=?, updated_at=? WHERE `key`=?');
            foreach ($keys as $key) {
                $rawValue = str_val($body[$key] ?? '');
                $value = in_array($key, $urlKeys, true) ? safe_url($rawValue) : $rawValue;
                $valueUr = array_key_exists($key . '_ur', $body) ? nullable_str($body[$key . '_ur']) : null;
                $statement->execute([$value, $valueUr, now(), $key]);
            }
            respond($body, '/admin/content?saved=1', ['message' => 'Content saved']);
        }

        if (preg_match('#^/api/admin/media/([^/]+)$#', $pathname, $match) && $method === 'DELETE') {
            delete_media(rawurldecode($match[1]));
            respond($body, '/admin/media?deleted=1', ['message' => 'Image deleted']);
        }

        throw new HttpError(404, 'API endpoint not found');
    }

    throw new HttpError(404, 'API endpoint not found');
}

function handle_admin_page(string $pathname, string $csrf, array $query): void
{
    $admin = require_admin_page();
    require_once dirname(__DIR__) . '/templates/admin.php';

    if ($pathname === '/admin') {
        html_response(200, overview_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/doctors') {
        html_response(200, admin_doctors_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/doctors/new') {
        html_response(200, doctor_form_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if (preg_match('#^/admin/doctors/([^/]+)/edit$#', $pathname, $match)) {
        $doctor = get_doctor_by_id(rawurldecode($match[1]));
        if (!$doctor) {
            redirect_to('/admin/doctors?error=Doctor+not+found');
        }
        html_response(200, doctor_form_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query, 'doctor' => $doctor]));
    }
    if ($pathname === '/admin/schedules') {
        html_response(200, schedules_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/services') {
        html_response(200, admin_services_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/appointments') {
        html_response(200, appointments_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/testimonials') {
        html_response(200, testimonials_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/staff') {
        html_response(200, admin_staff_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/content') {
        html_response(200, content_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/media') {
        html_response(200, media_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/messages') {
        html_response(200, messages_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }
    if ($pathname === '/admin/settings') {
        html_response(200, settings_page(['admin' => $admin, 'csrf' => $csrf, 'query' => $query]));
    }

    html_response(404, overview_page(['admin' => $admin, 'csrf' => $csrf, 'query' => ['error' => 'Page not found']]));
}

function handle_public_page(string $pathname, string $csrf, array $query): void
{
    $locale = route_locale();
    $base = ['locale' => $locale, 'csrf' => $csrf, 'path' => current_path()];
    $doctors = get_doctors(true);
    $services = get_services(true);
    require_once dirname(__DIR__) . '/templates/public.php';

    if ($pathname === '/') {
        html_response(200, home_page(array_merge($base, ['doctors' => $doctors, 'services' => $services, 'testimonials' => get_testimonials(true)])));
    }
    if ($pathname === '/about') {
        html_response(200, about_page($base));
    }
    if ($pathname === '/doctors') {
        html_response(200, doctors_page(array_merge($base, ['doctors' => $doctors])));
    }
    if ($pathname === '/doctor-timings') {
        html_response(200, timings_page(array_merge($base, ['doctors' => $doctors])));
    }
    if ($pathname === '/services') {
        html_response(200, services_page(array_merge($base, ['services' => $services])));
    }
    if ($pathname === '/laboratory') {
        html_response(200, lab_page($base));
    }
    if ($pathname === '/pharmacy') {
        html_response(200, pharmacy_page($base));
    }
    if ($pathname === '/staff') {
        html_response(200, staff_page($base));
    }
    if ($pathname === '/appointment') {
        html_response(200, appointment_page(array_merge($base, [
            'doctors' => $doctors,
            'selectedDoctor' => str_val($query['doctor'] ?? ''),
            'success' => str_val($query['success'] ?? '') === '1',
            'error' => str_val($query['error'] ?? ''),
        ])));
    }
    if ($pathname === '/contact') {
        html_response(200, contact_page(array_merge($base, [
            'success' => str_val($query['success'] ?? '') === '1',
            'error' => str_val($query['error'] ?? ''),
        ])));
    }
    if (preg_match('#^/doctors/([^/]+)$#', $pathname, $match)) {
        $doctor = get_doctor_by_slug(rawurldecode($match[1]));
        if (!$doctor || !(int) $doctor['is_active']) {
            render_not_found($csrf);
        }
        $otherDoctors = array_values(array_filter($doctors, static fn (array $item): bool => $item['id'] !== $doctor['id']));
        html_response(200, doctor_profile_page(array_merge($base, [
            'doctor' => $doctor,
            'schedules' => get_schedules($doctor['id']),
            'otherDoctors' => $otherDoctors,
        ])));
    }

    render_not_found($csrf);
}

function handle_request(): void
{
    date_default_timezone_set(config()['timezone']);
    db_bootstrap();

    $pathname = request_path();
    $query = $_GET;
    $requestedLocale = str_val($query['lang'] ?? '');
    if ($requestedLocale === 'en' || $requestedLocale === 'ur') {
        set_cookie('wmc_locale', $requestedLocale, ['maxAge' => 60 * 60 * 24 * 365, 'secure' => false]);
    }
    $csrf = csrf_token();
    clean_sessions();

    if ($pathname === '/sitemap.xml') {
        sitemap();
    }
    if ($pathname === '/robots.txt') {
        robots();
    }
    if ($pathname === '/api/health') {
        json_response(200, ['ok' => true, 'service' => 'Wali Medical Center']);
    }

    $body = request_body();
    $method = effective_method($body);

    if ($method !== 'GET' && !origin_allowed()) {
        throw new HttpError(403, 'Invalid request origin');
    }

    if (strpos($pathname, '/api/') === 0) {
        handle_api($pathname, $body, $method);
    }

    if ($pathname === '/admin/login') {
        if ($method !== 'GET') {
            throw new HttpError(405, 'Method not allowed');
        }
        if (current_admin()) {
            redirect_to('/admin');
        }
        require_once dirname(__DIR__) . '/templates/admin.php';
        html_response(200, login_page(['csrf' => $csrf, 'error' => str_val($query['error'] ?? '')]));
    }
    if ($pathname === '/admin' || strpos($pathname, '/admin/') === 0) {
        if ($method !== 'GET') {
            throw new HttpError(405, 'Method not allowed');
        }
        handle_admin_page($pathname, $csrf, $query);
    }

    if ($method !== 'GET') {
        throw new HttpError(405, 'Method not allowed');
    }
    handle_public_page($pathname, $csrf, $query);
}
