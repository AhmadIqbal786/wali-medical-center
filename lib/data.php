<?php

require_once __DIR__ . '/db.php';

const DAYS_EN = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const DAYS_UR = ['اتوار', 'پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ'];

function s(string $key, string $locale = 'en', string $fallback = ''): string
{
    return setting($key, $locale, $fallback);
}

function setting(string $key, string $locale = 'en', string $fallback = ''): string
{
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        $statement = db()->prepare('SELECT `value`, value_ur FROM settings WHERE `key` = ? LIMIT 1');
        $statement->execute([$key]);
        $cache[$key] = $statement->fetch() ?: null;
    }
    $row = $cache[$key];
    if (!$row) {
        return $fallback;
    }
    if ($locale === 'ur' && $row['value_ur'] !== null && $row['value_ur'] !== '') {
        return $row['value_ur'];
    }
    return ($row['value'] !== null && $row['value'] !== '') ? $row['value'] : $fallback;
}

function all_settings(): array
{
    return db()->query('SELECT `key`, `value`, value_ur, category, updated_at FROM settings ORDER BY category, `key`')->fetchAll();
}

function lines($value): array
{
    $parts = preg_split('/\r?\n/', (string) ($value ?? ''));
    $result = [];
    foreach ($parts as $line) {
        $line = trim($line);
        if ($line !== '') {
            $result[] = $line;
        }
    }
    return $result;
}

function localize(array $row, string $locale, string $englishKey, string $urduKey): string
{
    if ($locale === 'ur' && !empty($row[$urduKey])) {
        return $row[$urduKey];
    }
    return $row[$englishKey] ?? '';
}

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9\s-]/', '', $value);
    $value = preg_replace('/\s+/', '-', $value);
    $value = preg_replace('/-+/', '-', $value);
    return trim($value, '-');
}

function unique_slug(string $base, ?string $ignoreId = null): string
{
    $slug = slugify($base) ?: 'doctor';
    $counter = 2;
    while (true) {
        if ($ignoreId !== null) {
            $statement = db()->prepare('SELECT id FROM doctors WHERE slug = ? AND id != ? LIMIT 1');
            $statement->execute([$slug, $ignoreId]);
        } else {
            $statement = db()->prepare('SELECT id FROM doctors WHERE slug = ? LIMIT 1');
            $statement->execute([$slug]);
        }
        if (!$statement->fetch()) {
            return $slug;
        }
        $slug = (slugify($base) ?: 'doctor') . '-' . $counter++;
    }
}

function get_doctors(bool $activeOnly = true): array
{
    $where = $activeOnly ? 'WHERE is_active = 1' : '';
    return db()->query('SELECT * FROM doctors ' . $where . ' ORDER BY display_order ASC, created_at ASC')->fetchAll();
}

function get_doctor_by_id(string $id): ?array
{
    $statement = db()->prepare('SELECT * FROM doctors WHERE id = ? LIMIT 1');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function get_doctor_by_slug(string $slug): ?array
{
    $statement = db()->prepare('SELECT * FROM doctors WHERE slug = ? LIMIT 1');
    $statement->execute([$slug]);
    return $statement->fetch() ?: null;
}

function get_schedules(string $doctorId): array
{
    $statement = db()->prepare('SELECT * FROM schedules WHERE doctor_id = ? ORDER BY day_of_week ASC, start_time ASC');
    $statement->execute([$doctorId]);
    return $statement->fetchAll();
}

function get_all_schedules(): array
{
    return db()->query('SELECT s.*, d.name AS doctor_name, d.specialty AS doctor_specialty
        FROM schedules s JOIN doctors d ON d.id = s.doctor_id
        ORDER BY s.day_of_week ASC, s.start_time ASC, d.display_order ASC')->fetchAll();
}

function get_services(bool $activeOnly = true): array
{
    $where = $activeOnly ? 'WHERE s.is_active = 1' : '';
    return db()->query('SELECT s.*, d.name AS doctor_name, d.name_ur AS doctor_name_ur, d.slug AS doctor_slug
        FROM services s LEFT JOIN doctors d ON d.id = s.doctor_id
        ' . $where . ' ORDER BY s.display_order ASC, s.created_at ASC')->fetchAll();
}

function get_testimonials(bool $activeOnly = true): array
{
    $where = $activeOnly ? 'WHERE is_active = 1' : '';
    return db()->query('SELECT * FROM testimonials ' . $where . ' ORDER BY display_order ASC, created_at ASC')->fetchAll();
}

function staff_departments(): array
{
    return ['pharmacy' => 'Pharmacy', 'laboratory' => 'Laboratory', 'nursing' => 'Nursing', 'reception' => 'Reception', 'other' => 'Other'];
}

function get_staff(bool $activeOnly = true, ?string $department = null): array
{
    $where = [];
    $params = [];
    if ($activeOnly) { $where[] = 'is_active = 1'; }
    if ($department !== null && $department !== '') { $where[] = 'department = ?'; $params[] = $department; }
    $sql = 'SELECT * FROM staff';
    if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
    $sql .= ' ORDER BY display_order ASC, created_at ASC';
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function get_staff_by_id(string $id): ?array
{
    $statement = db()->prepare('SELECT * FROM staff WHERE id = ? LIMIT 1');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function get_appointments(): array
{
    return db()->query('SELECT a.*, d.name AS doctor_name, d.specialty AS doctor_specialty
        FROM appointments a JOIN doctors d ON d.id = a.doctor_id
        ORDER BY a.created_at DESC')->fetchAll();
}

function get_media(): array
{
    return db()->query('SELECT * FROM media ORDER BY created_at DESC')->fetchAll();
}

function get_messages(): array
{
    return db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
}

function get_stats(): array
{
    $one = static function (string $sql): int {
        return (int) db()->query($sql)->fetchColumn();
    };
    return [
        'doctors' => $one("SELECT COUNT(*) FROM doctors WHERE is_active = 1"),
        'appointments' => $one('SELECT COUNT(*) FROM appointments'),
        'pending' => $one("SELECT COUNT(*) FROM appointments WHERE status = 'pending'"),
        'confirmed' => $one("SELECT COUNT(*) FROM appointments WHERE status = 'confirmed'"),
        'completed' => $one("SELECT COUNT(*) FROM appointments WHERE status = 'completed'"),
        'services' => $one("SELECT COUNT(*) FROM services WHERE is_active = 1"),
        'staff' => $one("SELECT COUNT(*) FROM staff WHERE is_active = 1"),
    ];
}

function day_name(int $day, string $locale = 'en'): string
{
    $days = $locale === 'ur' ? DAYS_UR : DAYS_EN;
    return $days[$day] ?? '';
}

function parse_time($value): ?int
{
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', (string) ($value ?? ''), $match)) {
        return null;
    }
    $hours = (int) $match[1];
    $minutes = (int) $match[2];
    if ($hours > 23 || $minutes > 59) {
        return null;
    }
    return $hours * 60 + $minutes;
}

function time_label($value, string $locale = 'en'): string
{
    $minutes = is_int($value) ? $value : parse_time($value);
    if ($minutes === null) {
        return (string) ($value ?? '');
    }
    $hours24 = intdiv($minutes, 60);
    $mins = str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
    $suffix = $locale === 'ur' ? ($hours24 >= 12 ? 'شام' : 'صبح') : ($hours24 >= 12 ? 'PM' : 'AM');
    $hours12 = $hours24 % 12 ?: 12;
    return $hours12 . ':' . $mins . ' ' . $suffix;
}

function date_from_string(?string $value): ?DateTimeImmutable
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) ($value ?? ''), $match)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $match[0]);
    if ($date === false || $date->format('Y-m-d') !== $match[0]) {
        return null;
    }
    return $date;
}

function local_date_string(?DateTimeImmutable $value = null): string
{
    return ($value ?? new DateTimeImmutable('now'))->format('Y-m-d');
}

function is_valid_date(?string $value): bool
{
    return date_from_string($value) !== null;
}

function available_slots(string $doctorId, string $date): array
{
    $parsed = date_from_string($date);
    if ($parsed === null) {
        return [];
    }
    $day = (int) $parsed->format('w');
    $statement = db()->prepare('SELECT * FROM schedules WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1 ORDER BY start_time ASC');
    $statement->execute([$doctorId, $day]);
    $schedules = $statement->fetchAll();
    if (!$schedules) {
        return [];
    }

    $bookedStatement = db()->prepare("SELECT time FROM appointments WHERE doctor_id = ? AND date = ? AND status IN ('pending', 'confirmed')");
    $bookedStatement->execute([$doctorId, $date]);
    $booked = [];
    foreach ($bookedStatement->fetchAll() as $row) {
        $booked[$row['time']] = true;
    }

    $slots = [];
    $today = local_date_string();
    $current = new DateTimeImmutable('now');
    $nowMinutes = (int) $current->format('G') * 60 + (int) $current->format('i') + 30;

    foreach ($schedules as $schedule) {
        $start = parse_time($schedule['start_time']);
        $end = parse_time($schedule['end_time']);
        if ($start === null || $end === null || $end <= $start) {
            continue;
        }
        for ($minutes = $start; $minutes + 30 <= $end; $minutes += 30) {
            if ($date === $today && $minutes < $nowMinutes) {
                continue;
            }
            $value = str_pad((string) intdiv($minutes, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
            if (!isset($booked[$value])) {
                $slots[$value] = true;
            }
        }
    }
    $result = array_keys($slots);
    sort($result);
    return $result;
}

function schedule_summary(string $doctorId, string $locale = 'en'): string
{
    $schedules = array_values(array_filter(get_schedules($doctorId), static fn ($item) => (int) $item['is_available'] === 1));
    if (!$schedules) {
        return $locale === 'ur' ? 'شیڈول جلد اپ ڈیٹ ہوگا' : 'Schedule coming soon';
    }
    $parts = [];
    foreach ($schedules as $item) {
        $shift = !empty($item['shift']) ? ' (' . $item['shift'] . ')' : '';
        $parts[] = day_name((int) $item['day_of_week'], $locale) . ': ' . time_label($item['start_time'], $locale) . ' – ' . time_label($item['end_time'], $locale) . $shift;
    }
    return implode("\n", $parts);
}

function setting_map(?string $category = null): array
{
    if ($category === null) {
        $rows = all_settings();
    } else {
        $statement = db()->prepare('SELECT * FROM settings WHERE category = ? ORDER BY `key`');
        $statement->execute([$category]);
        $rows = $statement->fetchAll();
    }
    $map = [];
    foreach ($rows as $row) {
        $map[$row['key']] = $row;
    }
    return $map;
}
