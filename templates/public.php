<?php

require_once __DIR__ . '/../lib/config.php';
require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/i18n.php';
require_once __DIR__ . '/../lib/data.php';
require_once __DIR__ . '/../lib/ui.php';

function nav_items(): array
{
    return [
        ['/', 'nav.home'],
        ['/about', 'nav.about'],
        ['/doctors', 'nav.doctors'],
        ['/doctor-timings', 'nav.timings'],
        ['/services', 'nav.services'],
        ['/laboratory', 'nav.lab'],
        ['/pharmacy', 'nav.pharmacy'],
        ['/staff', 'admin.staff'],
        ['/appointment', 'nav.appointment'],
        ['/contact', 'nav.contact'],
    ];
}

function digits(string $value): string
{
    return preg_replace('/[^\d+]/', '', $value);
}

function switch_path(string $value): string
{
    $parts = parse_url($value !== '' ? $value : '/');
    $path = $parts['path'] ?? '/';
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    unset($query['lang']);
    $qs = http_build_query($query);
    return $path . ($qs !== '' ? '?' . $qs : '');
}

function link_or_fallback(string $value, string $fallback = '#'): string
{
    $text = trim($value);
    if ($text === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $text) || $text[0] === '/' || strpos($text, 'mailto:') === 0 || strpos($text, 'tel:') === 0) {
        return $text;
    }
    return 'https://' . $text;
}

function first_phone_number(string $value): string
{
    if (preg_match('/\+?\d[\d\s\-()]{8,}\d/', $value, $m)) {
        return preg_replace('/[^\d+]/', '', $m[0]);
    }
    return digits($value);
}

function phone_href(string $value): string
{
    $number = first_phone_number($value);
    return $number !== '' ? 'tel:' . $number : '/contact';
}

function whatsapp_number(string $value): string
{
    $text = trim($value);
    if ($text === '') {
        return '';
    }
    if (preg_match('#wa\.me/(\d+)#i', $text, $match) || preg_match('/[?&]phone=(\d+)/i', $text, $match)) {
        $number = $match[1];
    } else {
        $number = preg_replace('/\D+/', '', first_phone_number($text));
    }
    if (strpos($number, '00') === 0) {
        $number = substr($number, 2);
    }
    if (strpos($number, '0') === 0) {
        $number = '92' . substr($number, 1);
    } elseif (strlen($number) === 10 && $number[0] === '3') {
        $number = '92' . $number;
    }
    $length = strlen($number);
    return ($length >= 10 && $length <= 15) ? $number : '';
}

function whatsapp_href(string $value, string $message = ''): string
{
    $number = whatsapp_number($value);
    if ($number === '') {
        return '';
    }
    return 'https://wa.me/' . $number . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

function hospital_whatsapp_href(string $locale, string $message = ''): string
{
    $whatsapp = s('whatsapp', $locale);
    return whatsapp_href($whatsapp !== '' ? $whatsapp : s('phone', $locale), $message);
}

function whatsapp_float(string $locale, callable $t): string
{
    $href = hospital_whatsapp_href($locale, $t('contact.whatsappFloatMessage'));
    if ($href === '') {
        return '';
    }
    return '<a class="whatsapp-float" href="' . e($href) . '" target="_blank" rel="noopener" aria-label="' . e($t('contact.whatsappFloat')) . '">' . icon('whatsapp', 27) . '<span>' . e($t('contact.whatsappFloat')) . '</span></a>';
}

function is_placeholder(string $value, string $locale): bool
{
    $normalized = trim($value);
    return $normalized === '' || $normalized === 'Information coming soon' || $normalized === t($locale, 'common.comingSoon');
}

function page_hero(string $title, string $subtitle, string $locale): string
{
    return '<section class="page-hero"><div class="container"><div class="breadcrumb"><a href="/">' . t($locale, 'nav.home') . '</a><span>/</span><span>' . e($title) . '</span></div><h1>' . e($title) . '</h1><p>' . e($subtitle) . '</p></div></section>';
}

function section_head(string $eyebrow, string $title, string $subtitle, bool $center = false): string
{
    return '<div class="section-head' . ($center ? ' center' : '') . '"><span class="eyebrow">' . e($eyebrow) . '</span><h2>' . e($title) . '</h2>' . ($subtitle !== '' ? '<p>' . e($subtitle) . '</p>' : '') . '</div>';
}

function doctor_card(array $doctor, string $locale, callable $t): string
{
    $name = localize($doctor, $locale, 'name', 'name_ur') ?: $doctor['name'];
    $specialty = localize($doctor, $locale, 'specialty', 'specialty_ur') ?: $doctor['specialty'];
    $intro = localize($doctor, $locale, 'short_intro', 'short_intro_ur');
    $slug = rawurlencode($doctor['slug']);
    return '<article class="doctor-card">
    <div class="doctor-photo">' . ui_img($doctor['photo_url'] ?? null, $name, 'doctor-photo-img') . '<span class="doctor-badge">' . e($specialty) . '</span></div>
    <div class="doctor-card-body">
      <h3><a href="/doctors/' . $slug . '">' . e($name) . '</a></h3>
      <p class="doctor-specialty">' . e($specialty) . '</p>
      ' . (is_placeholder($intro, $locale) ? '' : '<p class="muted small">' . e($intro) . '</p>') . '
      <div class="doctor-card-actions"><a class="btn btn-primary btn-sm" href="/doctors/' . $slug . '">' . $t('common.viewProfile') . '</a><a class="btn btn-ghost btn-sm" href="/appointment?doctor=' . $slug . '">' . $t('common.book') . '</a></div>
    </div>
  </article>';
}

function service_card(array $service, string $locale, callable $t, bool $compact = false): string
{
    $title = localize($service, $locale, 'title', 'title_ur');
    $description = localize($service, $locale, 'description', 'description_ur');
    $doctorName = !empty($service['doctor_name']) ? (localize($service, $locale, 'doctor_name', 'doctor_name_ur') ?: $service['doctor_name']) : '';
    return '<article class="service-card' . ($compact ? ' compact' : '') . '">
    <div class="service-icon">' . icon($service['icon'] ?: 'stethoscope', 26) . '</div>
    <h3>' . e($title) . '</h3>
    ' . (is_placeholder($description, $locale) ? '' : '<p class="muted">' . e($description) . '</p>') . '
    ' . ($doctorName !== '' ? '<div class="service-doctor">' . icon('user', 15) . ' ' . e($t('services.linkedDoctor')) . ': <strong>' . e($doctorName) . '</strong></div>' : '') . '
  </article>';
}

function info_list(array $items, string $className = ''): string
{
    $html = '';
    foreach ($items as $item) {
        $html .= '<li>' . icon('check', 16) . '<span>' . e($item) . '</span></li>';
    }
    return '<ul class="check-list ' . e($className) . '">' . $html . '</ul>';
}

function map_block(string $locale, callable $t): string
{
    $embed = s('mapEmbedUrl', $locale);
    $address = s('address', $locale);
    $maps = s('mapsUrl', $locale);
    if ($embed !== '') {
        $mapContent = '<iframe class="map-frame" src="' . e($embed) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . e($t('contact.mapTitle')) . '"></iframe>';
    } else {
        $mapContent = '<a class="map-placeholder" href="' . e(link_or_fallback($maps !== '' ? $maps : '#')) . '" target="_blank" rel="noopener"><div class="map-pin-large">' . icon('mapPin', 48) . '</div><strong>' . e(s('hospitalName', $locale)) . '</strong><p>' . e($address) . '</p><span class="text-link">' . $t('common.directions') . '</span></a>';
    }
    $button = $maps !== '' ? '<a class="btn btn-primary" href="' . e(link_or_fallback($maps)) . '" target="_blank" rel="noopener">' . icon('mapPin', 16) . ' ' . $t('common.directions') . '</a>' : '';
    return '<div class="map-block">' . $mapContent . $button . '</div>';
}

function contact_strip(string $locale, callable $t): string
{
    $phone = s('phone', $locale);
    $whatsapp = s('whatsapp', $locale);
    return '<section class="contact-strip"><div class="container contact-strip-inner"><div><span class="eyebrow light">' . e(s('siteTagline', $locale)) . '</span><h2>' . e($t('home.appointmentCtaTitle')) . '</h2><p>' . e($t('home.appointmentCtaText')) . '</p></div><div class="contact-strip-actions"><a class="btn btn-white" href="/appointment">' . icon('calendar', 18) . ' ' . $t('common.book') . '</a>' . ($whatsapp !== '' ? '<a class="btn btn-outline-light" href="' . e(whatsapp_href($whatsapp)) . '" target="_blank" rel="noopener">' . icon('whatsapp', 18) . ' ' . $t('contact.whatsapp') . '</a>' : '') . ($phone !== '' ? '<a class="btn btn-outline-light" href="' . e(phone_href($phone)) . '">' . icon('phone', 18) . ' ' . $t('common.call') . '</a>' : '') . '</div></div></section>';
}

function site_footer(string $locale, callable $t, string $csrf, string $path): string
{
    $phone = s('phone', $locale);
    $whatsapp = s('whatsapp', $locale);
    $email = s('email', $locale);
    $facebook = s('facebook', $locale);
    $tiktok = s('tiktok', $locale);
    $maps = s('mapsUrl', $locale);
    $quickLinks = '';
    foreach (array_slice(nav_items(), 0, 8) as $item) {
        $quickLinks .= '<li><a href="' . $item[0] . '">' . e($t($item[1])) . '</a></li>';
    }
    $social = '';
    if ($facebook !== '') {
        $social .= '<a href="' . e(link_or_fallback($facebook)) . '" target="_blank" rel="noopener" aria-label="Facebook">' . icon('facebook', 18) . '</a>';
    }
    if ($tiktok !== '') {
        $social .= '<a href="' . e(link_or_fallback($tiktok)) . '" target="_blank" rel="noopener" aria-label="TikTok">' . icon('tiktok', 18) . '</a>';
    }
    if ($whatsapp !== '') {
        $social .= '<a href="' . e(whatsapp_href($whatsapp)) . '" target="_blank" rel="noopener" aria-label="WhatsApp">' . icon('whatsapp', 18) . '</a>';
    }
    // No social links configured yet: render nothing rather than a placeholder.
    return '<footer class="site-footer"><div class="container footer-grid">
    <div class="footer-about"><a href="/" class="footer-logo"><img src="' . e(s('logoUrl', $locale) ?: '/images/logo.svg') . '" alt="Wali Medical Center"></a><p>' . e(s('footerText', $locale)) . '</p><div class="footer-badges"><span>' . icon('shield', 15) . ' ' . e($t('footer.privacy')) . '</span></div></div>
    <div><h4>' . e($t('footer.quickLinks')) . '</h4><ul class="footer-links">' . $quickLinks . '</ul></div>
    <div><h4>' . e($t('footer.contact')) . '</h4><ul class="footer-contact">
      <li>' . icon('mapPin', 16) . '<span>' . e(s('address', $locale)) . '</span></li>
      <li>' . icon('phone', 16) . '<a href="' . e(phone_href($phone)) . '">' . e($phone !== '' ? $phone : $t('contact.noPhone')) . '</a></li>
      ' . ($whatsapp !== '' ? '<li>' . icon('whatsapp', 16) . '<a href="' . e(whatsapp_href($whatsapp)) . '" target="_blank" rel="noopener">' . e($whatsapp) . '</a></li>' : '') . '
      ' . ($email !== '' ? '<li>' . icon('mail', 16) . '<a href="mailto:' . e($email) . '">' . e($email) . '</a></li>' : '') . '
      ' . ($maps !== '' ? '<li>' . icon('external', 16) . '<a href="' . e(link_or_fallback($maps)) . '" target="_blank" rel="noopener">' . e($t('common.directions')) . '</a></li>' : '') . '
    </ul></div>
    <div>' . ($social !== '' ? '<h4>' . e($t('footer.follow')) . '</h4><div class="social-links">' . $social . '</div>' : '') . '<form class="footer-lang" action="/api/locale" method="post"><input type="hidden" name="_csrf" value="' . e($csrf) . '"><input type="hidden" name="_redirect" value="' . e(switch_path($path)) . '"><button type="submit" name="locale" value="en" class="' . ($locale === 'en' ? 'active' : '') . '">English</button><button type="submit" name="locale" value="ur" class="' . ($locale === 'ur' ? 'active' : '') . '">اردو</button></form></div>
  </div><div class="container footer-bottom"><span>© ' . date('Y') . ' ' . e(s('hospitalName', $locale)) . '. ' . e($t('footer.rights')) . '</span><span>' . e(s('footerNote', $locale)) . '</span></div></footer>';
}

function site_header(string $locale, callable $t, string $csrf, string $path): string
{
    $phone = s('phone', $locale);
    $activePath = explode('?', $path)[0];
    $links = '';
    foreach (nav_items() as $item) {
        [$href, $key] = $item;
        if ($href === '/appointment') { continue; } // gold Book button carries this
        $active = ($activePath === $href || ($href === '/doctors' && strpos($activePath, '/doctors/') === 0)) ? 'active' : '';
        $links .= '<li><a href="' . $href . '" class="' . $active . '">' . e($t($key)) . '</a></li>';
    }
    $hours = lines(s('openingHours', $locale))[0] ?? '';
    $emergency = s('emergencyPhone', $locale);
    return '<div class="topbar"><div class="container topbar-inner"><div class="topbar-left"><span>' . icon('clock', 14) . ' ' . e($hours) . '</span>' . ($emergency !== '' ? '<span class="topbar-emergency">' . icon('phone', 14) . ' ' . e($t('home.emergency')) . ': ' . e($emergency) . '</span>' : '') . '</div><form class="lang-switch" action="/api/locale" method="post"><input type="hidden" name="_csrf" value="' . e($csrf) . '"><input type="hidden" name="_redirect" value="' . e(switch_path($path)) . '"><button type="submit" name="locale" value="en" class="' . ($locale === 'en' ? 'active' : '') . '">EN</button><button type="submit" name="locale" value="ur" class="' . ($locale === 'ur' ? 'active' : '') . '">اردو</button></form></div></div>
  <header class="site-header"><div class="container header-inner"><a class="brand" href="/"><img src="' . e(s('logoUrl', $locale) ?: '/images/logo.svg') . '" alt="' . e(s('hospitalName', $locale)) . '"><span><strong>' . e(s('hospitalName', $locale)) . '</strong><small>' . e(s('siteTagline', $locale)) . '</small></span></a>
  <nav class="main-nav" id="mainNav"><ul>' . $links . '</ul><div class="mobile-nav-actions"><a class="btn btn-primary" href="/appointment">' . e($t('common.book')) . '</a><a class="btn btn-outline" href="' . e(phone_href($phone)) . '">' . e($t('common.call')) . '</a></div></nav>
  <div class="header-actions"><a class="btn btn-primary header-book" href="/appointment">' . icon('calendar', 17) . ' ' . e($t('common.book')) . '</a><button class="menu-toggle" type="button" aria-label="' . e($t('common.menu')) . '" aria-expanded="false" data-menu-toggle>' . icon('menu', 24) . '</button></div></div></header>';
}

function mobile_action_bar(string $locale, callable $t): string
{
    $phone = s('phone', $locale);
    $wa = hospital_whatsapp_href($locale, $t('contact.whatsappFloatMessage'));
    $items = '<a href="/appointment">' . icon('calendar', 21) . '<span>' . e($t('common.book')) . '</span></a>';
    if ($phone !== '') {
        $items .= '<a href="' . e(phone_href($phone)) . '">' . icon('phone', 21) . '<span>' . e($t('common.call')) . '</span></a>';
    }
    if ($wa !== '') {
        $items .= '<a href="' . e($wa) . '" target="_blank" rel="noopener">' . icon('whatsapp', 21) . '<span>' . e($t('contact.whatsapp')) . '</span></a>';
    }
    $items .= '<a href="/doctors">' . icon('stethoscope', 21) . '<span>' . e($t('nav.doctors')) . '</span></a>';
    return '<nav class="mobile-action-bar" aria-label="Quick actions">' . $items . '</nav>';
}

function public_layout(array $opts): string
{
    $locale = $opts['locale'];
    $path = $opts['path'];
    $csrf = $opts['csrf'];
    $title = $opts['title'];
    $description = $opts['description'];
    $body = $opts['body'];
    $jsonLd = $opts['jsonLd'] ?? null;
    $config = config();
    $t = static fn (string $key): string => t($locale, $key);

    $canonicalPath = explode('?', $path)[0];
    $query = [];
    $parsedQuery = parse_url($path, PHP_URL_QUERY);
    if ($parsedQuery) {
        parse_str($parsedQuery, $query);
    }
    $explicitLocale = $query['lang'] ?? null;
    $canonical = $config['siteUrl'] . $canonicalPath . (in_array($explicitLocale, ['en', 'ur'], true) ? '?lang=' . $explicitLocale : '');

    $orgLd = [
        '@context' => 'https://schema.org',
        '@type' => 'MedicalBusiness',
        'name' => s('hospitalName', 'en'),
        'description' => s('seoDescription', 'en'),
        'url' => $config['siteUrl'],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => s('address', 'en'), 'addressCountry' => 'PK'],
        'image' => $config['siteUrl'] . (s('heroImage', 'en') ?: '/images/hero-care.jpg'),
    ];
    $phone = s('phone', 'en');
    if ($phone !== '') {
        $orgLd['telephone'] = $phone;
    }
    $scripts = '';
    foreach ([$orgLd, $jsonLd] as $item) {
        if ($item) {
            $scripts .= '<script type="application/ld+json">' . str_replace('<', '\u003c', tjson($item)) . '</script>';
        }
    }

    $heroImage = $config['siteUrl'] . (s('heroImage', 'en') ?: '/images/hero-care.jpg');
    $mobileBar = mobile_action_bar($locale, $t);
    return '<!doctype html><html lang="' . e($locale) . '" dir="' . ($locale === 'ur' ? 'rtl' : 'ltr') . '"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>' . e($title) . '</title><meta name="description" content="' . e($description) . '">
  <link rel="canonical" href="' . e($canonical) . '"><link rel="alternate" hreflang="en" href="' . e($config['siteUrl'] . $canonicalPath . '?lang=en') . '"><link rel="alternate" hreflang="ur" href="' . e($config['siteUrl'] . $canonicalPath . '?lang=ur') . '"><link rel="alternate" hreflang="x-default" href="' . e($config['siteUrl'] . $canonicalPath) . '"><meta property="og:type" content="website"><meta property="og:locale" content="' . ($locale === 'ur' ? 'ur_PK' : 'en_US') . '"><meta property="og:locale:alternate" content="' . ($locale === 'ur' ? 'en_US' : 'ur_PK') . '"><meta property="og:title" content="' . e($title) . '"><meta property="og:description" content="' . e($description) . '"><meta property="og:url" content="' . e($canonical) . '"><meta property="og:image" content="' . e($heroImage) . '">
  <meta name="theme-color" content="#052e2b"><meta name="robots" content="index,follow"><meta property="og:site_name" content="' . e(s('hospitalName', $locale)) . '"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="' . e($title) . '"><meta name="twitter:description" content="' . e($description) . '"><meta name="twitter:image" content="' . e($heroImage) . '"><link rel="icon" href="/images/logo.svg" type="image/svg+xml"><link rel="stylesheet" href="/styles.css?v=20261219a">' . $scripts . '</head>
  <body class="' . ($locale === 'ur' ? 'urdu' : '') . '">' . site_header($locale, $t, $csrf, $path) . '<main>' . $body . '</main>' . contact_strip($locale, $t) . site_footer($locale, $t, $csrf, $path) . $mobileBar . whatsapp_float($locale, $t) . '<script src="/app.js?v=20261214" defer></script></body></html>';
}

function home_page(array $opts): string
{
    $locale = $opts['locale'];
    $csrf = $opts['csrf'];
    $path = $opts['path'];
    $doctors = $opts['doctors'];
    $services = $opts['services'];
    $testimonials = $opts['testimonials'];
    $t = static fn (string $key): string => t($locale, $key);
    $phone = s('phone', $locale);
    $why = lines(s('whyUs', $locale));
    $specialties = [];
    foreach ($services as $service) {
        if (!in_array($service['id'], ['service-lab', 'service-pharmacy'], true)) {
            $specialties[] = $service;
        }
    }
    $specialties = array_slice($specialties, 0, 5);

    $statLabels = ['statPatients' => 'Patients', 'statDoctors' => 'Specialists', 'statServices' => 'Services'];
    $statUrdu = ['Patients' => 'مریض', 'Specialists' => 'ماہرین', 'Services' => 'خدمات'];
    $statsHtml = '';
    foreach ($statLabels as $key => $label) {
        $statsHtml .= '<div><strong>' . e(s($key, $locale)) . '</strong><span>' . e($locale === 'ur' ? $statUrdu[$label] : $label) . '</span></div>';
    }

    $heroHours = lines(s('openingHours', $locale))[0] ?? '';
    $heroPoints = info_list(array_slice(lines(s('whyUs', $locale)), 0, 3), 'hero-points-list');
    $heroBody = '<section class="hero"><div class="hero-bg">' . ui_img(s('heroImage', $locale), 'Medical care team', 'hero-img', '/images/about-care.jpg') . '</div><div class="container hero-grid"><div class="hero-content animate"><span class="hero-badge">' . icon('shield', 16) . ' ' . e($t('home.heroBadge')) . '</span><h1>' . e(s('heroTitle', $locale)) . '</h1><p>' . e(s('heroDescription', $locale)) . '</p><div class="hero-actions"><a class="btn btn-primary btn-lg" href="/appointment">' . icon('calendar', 19) . ' ' . e($t('common.book')) . '</a><a class="btn btn-white btn-lg" href="' . e(phone_href($phone)) . '">' . icon('phone', 19) . ' ' . e($t('common.call')) . '</a></div><div class="hero-points">' . $heroPoints . '</div></div><div class="hero-visual"><div class="hero-float-card"><span class="float-icon">' . icon('heartPulse', 24) . '</span><div><strong>' . e(s('statPatients', $locale)) . '</strong><small>' . e($t('home.trustedCare')) . '</small></div></div><div class="hero-float-card bottom">' . icon('clockCheck', 22) . '<div><strong>' . e($heroHours) . '</strong><small>' . e($t('common.hours')) . '</small></div></div></div></div></section>';

    $tiles = [
        ['/appointment', 'calendar', $t('common.book')],
        ['/doctors', 'stethoscope', $t('nav.doctors')],
        ['/laboratory', 'microscope', $t('nav.lab')],
        ['/pharmacy', 'pill', $t('nav.pharmacy')],
    ];
    $tileHtml = '';
    foreach ($tiles as $tile) {
        $tileHtml .= '<a class="quick-tile" href="' . $tile[0] . '"><span class="quick-tile-icon">' . icon($tile[1], 24) . '</span><strong>' . e($tile[2]) . '</strong></a>';
    }
    $quickBody = '<section class="quick-actions"><div class="container"><div class="quick-grid">' . $tileHtml . '</div></div></section>';

    $welcomeBody = '<section class="section"><div class="container split"><div class="split-image">' . ui_img(s('aboutImage', $locale), 'Wali Medical Center care', 'rounded-image', '/images/about-care.jpg') . '<div class="image-badge"><strong>' . e(s('statDoctors', $locale)) . '</strong><span>' . e($t('nav.doctors')) . '</span></div></div><div class="split-content"><span class="eyebrow">' . e($t('home.welcomeLabel')) . '</span><h2>' . e(s('welcomeTitle', $locale)) . '</h2><p>' . e(s('welcomeText', $locale)) . '</p>' . info_list(array_slice($why, 0, 5)) . '<div class="stats-row">' . $statsHtml . '</div><p class="muted small">' . e(s('statYears', $locale)) . '</p></div></div></section>';

    $cards = '';
    foreach (array_slice($doctors, 0, 6) as $doctor) {
        $cards .= doctor_card($doctor, $locale, $t);
    }
    $doctorBody = '<section class="section section-tint"><div class="container">' . section_head($t('nav.doctors'), $t('home.doctorsTitle'), $t('home.doctorsSubtitle'), true) . '<div class="doctor-grid">' . $cards . '</div><div class="center-action"><a class="btn btn-outline" href="/doctors">' . e($t('common.allDoctors')) . ' ' . icon('arrowRight', 16) . '</a></div></div></section>';

    $specialtyCards = '';
    foreach ($specialties as $service) {
        $specialtyCards .= service_card($service, $locale, $t, true);
    }
    $specialtyBody = '<section class="section"><div class="container">' . section_head($t('nav.services'), $t('home.specialtiesTitle'), $t('home.specialtiesSubtitle'), true) . '<div class="service-grid">' . $specialtyCards . '</div></div></section>';


    $labBody = '<section class="section section-tint"><div class="container split reverse"><div class="split-content"><span class="eyebrow">' . e($t('nav.lab')) . '</span><h2>' . e($t('home.labTitle')) . '</h2><p>' . e(s('labIntro', $locale)) . '</p>' . info_list(array_slice(lines(s('labServices', $locale)), 0, 5)) . '<div class="staff-line">' . icon('user', 18) . '<span>' . e($t('home.labTechnician')) . ': <strong>' . e(s('labTechnician', $locale)) . '</strong></span></div><a class="btn btn-primary" href="/laboratory">' . e($t('common.learnMore')) . '</a></div><div class="split-image">' . ui_img(s('labImage', $locale), 'Laboratory services', 'rounded-image', '/images/lab-care.jpg') . '</div></div></section>';

    $pharmacyBody = '<section class="section"><div class="container split"><div class="split-image">' . ui_img(s('pharmacyImage', $locale), 'Pharmacy services', 'rounded-image', '/images/pharmacy-care.jpg') . '</div><div class="split-content"><span class="eyebrow">' . e($t('nav.pharmacy')) . '</span><h2>' . e($t('home.pharmacyTitle')) . '</h2><p>' . e(s('pharmacyIntro', $locale)) . '</p>' . info_list(array_slice(lines(s('pharmacyServices', $locale)), 0, 5)) . '<div class="staff-line">' . icon('user', 18) . '<span>' . e($t('home.pharmacist')) . ': <strong>' . e(s('pharmacist', $locale)) . '</strong></span></div><a class="btn btn-primary" href="/pharmacy">' . e($t('common.learnMore')) . '</a></div></div></section>';

    $testimonials = array_values(array_filter($testimonials, static function ($item) {
        $name = strtolower(trim((string) ($item['patient_name'] ?? '')));
        $msg = strtolower((string) ($item['message'] ?? ''));
        return $name !== 'sample testimonial' && strpos($msg, 'admin dashboard') === false && strpos($msg, 'testimonials manager') === false;
    }));
    $testimonialBody = '';
    if ($testimonials) {
        $items = '';
        foreach (array_slice($testimonials, 0, 6) as $item) {
            $items .= '<article class="testimonial-card">' . stars((int) $item['rating'], $locale) . '<p>“' . e(localize($item, $locale, 'message', 'message_ur')) . '”</p><div class="testimonial-author"><span>' . icon('user', 16) . '</span><strong>' . e(localize($item, $locale, 'patient_name', 'patient_name_ur')) . '</strong></div></article>';
        }
        $testimonialBody = '<section class="section"><div class="container">' . section_head($t('home.testimonialsTitle'), $t('home.testimonialsTitle'), $t('home.testimonialsSubtitle'), true) . '<div class="testimonial-grid">' . $items . '</div></div></section>';
    }

    $phoneCard = $phone !== '' ? '<div class="location-card">' . icon('phone', 22) . '<div><strong>' . e($t('common.phone')) . '</strong><p><a href="' . e(phone_href($phone)) . '">' . e($phone) . '</a></p></div></div>' : '';
    $locationBody = '<section class="section section-tint"><div class="container">' . section_head($t('home.locationTitle'), $t('home.locationTitle'), $t('home.locationSubtitle'), true) . '<div class="location-grid"><div class="location-info"><div class="location-card">' . icon('mapPin', 22) . '<div><strong>' . e(s('hospitalName', $locale)) . '</strong><p>' . e(s('address', $locale)) . '</p></div></div><div class="location-card">' . icon('clock', 22) . '<div><strong>' . e($t('common.hours')) . '</strong><p>' . str_replace("\n", '<br>', e(s('openingHours', $locale))) . '</p></div></div>' . $phoneCard . '</div>' . map_block($locale, $t) . '</div></div></section>';

    $title = s('seoTitle', $locale) ?: (s('hospitalName', $locale) . ' | ' . s('siteTagline', $locale));
    return public_layout([
        'locale' => $locale,
        'csrf' => $csrf,
        'path' => $path,
        'title' => $title,
        'description' => s('seoDescription', $locale),
        'body' => $heroBody . $quickBody . $welcomeBody . $doctorBody . $specialtyBody . $labBody . $pharmacyBody . $testimonialBody . $locationBody,
    ]);
}

function about_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $targets = [
        ['about.mission', 'mission', 'target'],
        ['about.vision', 'vision', 'globe'],
        ['about.quality', 'qualityMessage', 'shield'],
    ];
    $cards = '';
    foreach ($targets as $item) {
        [$label, $key, $ico] = $item;
        $cards .= '<article class="mission-card"><div class="service-icon">' . icon($ico, 24) . '</div><h3>' . e($t($label)) . '</h3><p>' . e(s($key, $locale)) . '</p></article>';
    }
    $body = page_hero($t('about.title'), $t('about.subtitle'), $locale) . '<section class="section"><div class="container split"><div class="split-image">' . ui_img(s('aboutImage', $locale), 'About Wali Medical Center', 'rounded-image', '/images/about-care.jpg') . '</div><div class="split-content"><span class="eyebrow">' . e($t('about.intro')) . '</span><h2>' . e(s('hospitalName', $locale)) . '</h2><p>' . e(s('aboutIntro', $locale)) . '</p><p>' . e(s('qualityMessage', $locale)) . '</p></div></div></section>
  <section class="section section-tint"><div class="container three-grid">' . $cards . '</div></section>
  <section class="section"><div class="container two-grid"><div class="panel"><h2>' . e($t('about.values')) . '</h2>' . info_list(lines(s('values', $locale))) . '</div><div class="panel"><h2>' . e($t('about.facilities')) . '</h2>' . info_list(lines(s('facilities', $locale))) . '</div></div></section>';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('about.title') . ' | ' . s('hospitalName', $locale),
        'description' => s('aboutIntro', $locale),
        'body' => $body,
    ]);
}

function doctors_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $cards = '';
    foreach ($opts['doctors'] as $doctor) {
        $cards .= doctor_card($doctor, $locale, $t);
    }
    $body = page_hero($t('doctors.title'), $t('doctors.subtitle'), $locale) . '<section class="section"><div class="container"><div class="doctor-grid">' . $cards . '</div></div></section>';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('doctors.title') . ' | ' . s('hospitalName', $locale),
        'description' => $t('doctors.subtitle'),
        'body' => $body,
    ]);
}

function doctor_profile_page(array $opts): string
{
    $locale = $opts['locale'];
    $doctor = $opts['doctor'];
    $schedules = $opts['schedules'];
    $otherDoctors = $opts['otherDoctors'];
    $t = static fn (string $key): string => t($locale, $key);
    $name = localize($doctor, $locale, 'name', 'name_ur') ?: $doctor['name'];
    $specialty = localize($doctor, $locale, 'specialty', 'specialty_ur') ?: $doctor['specialty'];
    $bio = localize($doctor, $locale, 'biography', 'biography_ur');
    $qualifications = localize($doctor, $locale, 'qualifications', 'qualifications_ur');
    $experience = localize($doctor, $locale, 'experience', 'experience_ur');
    $servicesText = localize($doctor, $locale, 'services', 'services_ur');

    $rows = '';
    foreach ($schedules as $item) {
        $rows .= '<tr><td>' . e(day_name((int) $item['day_of_week'], $locale)) . '</td><td>' . e(time_label($item['start_time'], $locale)) . ' – ' . e(time_label($item['end_time'], $locale)) . '</td><td>' . e($item['shift'] ?: '-') . '</td><td><span class="pill ' . ((int) $item['is_available'] ? 'pill-green' : 'pill-gray') . '">' . e((int) $item['is_available'] ? $t('common.available') : $t('common.unavailable')) . '</span></td></tr>';
    }
    $contactPhone = $doctor['phone'] ?: s('phone', $locale);
    $callButton = $doctor['phone']
        ? '<a class="btn btn-outline full" href="' . e(phone_href($doctor['phone'])) . '">' . icon('phone', 17) . ' ' . e($t('doctors.call')) . '</a>'
        : '<a class="btn btn-outline full" href="/contact">' . icon('phone', 17) . ' ' . e($t('doctors.call')) . '</a>';
    $serviceSection = is_placeholder($servicesText, $locale) ? '' : info_list(lines($servicesText));
    $scheduleSection = $rows !== ''
        ? '<div class="table-wrap"><table class="data-table"><thead><tr><th>' . e($t('timings.day')) . '</th><th>' . e($t('common.hours')) . '</th><th>' . e($t('timings.shift')) . '</th><th>' . e($t('common.status')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'
        : '<p class="muted">' . e(schedule_summary($doctor['id'], $locale)) . '</p>';

    $body = page_hero($name, $specialty, $locale) . '<section class="section"><div class="container profile-grid"><div class="profile-side"><div class="profile-photo">' . ui_img($doctor['photo_url'] ?? null, $name, 'profile-photo-img') . '</div><div class="profile-contact"><a class="btn btn-primary full" href="/appointment?doctor=' . rawurlencode($doctor['slug']) . '">' . icon('calendar', 17) . ' ' . e($t('common.book')) . '</a>' . $callButton . '</div><div class="profile-facts"><div><span>' . e($t('doctors.contact')) . '</span><strong>' . e($contactPhone) . '</strong></div>' . (is_placeholder($qualifications, $locale) ? '' : '<div><span>' . e($t('doctors.qualifications')) . '</span><strong>' . e($qualifications) . '</strong></div>') . (is_placeholder($experience, $locale) ? '' : '<div><span>' . e($t('doctors.experience')) . '</span><strong>' . e($experience) . '</strong></div>') . '</div></div>
  <div class="profile-main">' . (is_placeholder($bio, $locale) ? '' : '<div class="panel"><h2>' . e($t('doctors.bio')) . '</h2><p>' . e($bio) . '</p></div>') . ($serviceSection !== '' ? '<div class="panel"><h2>' . e($t('doctors.services')) . '</h2>' . $serviceSection . '</div>' : '') . '<div class="panel"><h2>' . e($t('doctors.schedule')) . '</h2>' . $scheduleSection . '</div></div></div></section>';

    if ($otherDoctors) {
        $otherCards = '';
        foreach (array_slice($otherDoctors, 0, 3) as $item) {
            $otherCards .= doctor_card($item, $locale, $t);
        }
        $body .= '<section class="section section-tint"><div class="container">' . section_head($t('nav.doctors'), $t('home.doctorsTitle'), '', true) . '<div class="doctor-grid">' . $otherCards . '</div></div></section>';
    }

    $config = config();
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Physician',
        'name' => $doctor['name'],
        'medicalSpecialty' => $doctor['specialty'],
        'url' => $config['siteUrl'] . '/doctors/' . $doctor['slug'],
    ];
    if ($doctor['photo_url']) {
        $jsonLd['image'] = $config['siteUrl'] . $doctor['photo_url'];
    }
    $description = ($name . ' – ' . $specialty . '. ' . ($bio !== '' ? $bio : s('seoDescription', $locale)));
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $name . ' | ' . s('hospitalName', $locale),
        'description' => function_exists('mb_substr') ? mb_substr($description, 0, 160) : substr($description, 0, 160),
        'body' => $body,
        'jsonLd' => $jsonLd,
    ]);
}

function timings_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $cards = '';
    foreach ($opts['doctors'] as $doctor) {
        $schedules = get_schedules($doctor['id']);
        $rows = '';
        foreach ($schedules as $item) {
            $rows .= '<tr><td>' . e(day_name((int) $item['day_of_week'], $locale)) . '</td><td>' . e(time_label($item['start_time'], $locale)) . ' – ' . e(time_label($item['end_time'], $locale)) . '</td><td>' . e($item['shift'] ?: '-') . '</td><td><span class="pill ' . ((int) $item['is_available'] ? 'pill-green' : 'pill-gray') . '">' . e((int) $item['is_available'] ? $t('timings.available') : $t('timings.closed')) . '</span></td></tr>';
        }
        $table = $rows !== ''
            ? '<div class="table-wrap"><table class="data-table"><thead><tr><th>' . e($t('timings.day')) . '</th><th>' . e($t('common.hours')) . '</th><th>' . e($t('timings.shift')) . '</th><th>' . e($t('timings.availability')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'
            : '<p class="muted">' . e(schedule_summary($doctor['id'], $locale)) . '</p>';
        $cards .= '<article class="timing-card"><div class="timing-head"><div><h3>' . e(localize($doctor, $locale, 'name', 'name_ur') ?: $doctor['name']) . '</h3><p>' . e(localize($doctor, $locale, 'specialty', 'specialty_ur') ?: $doctor['specialty']) . '</p></div><a class="btn btn-sm btn-primary" href="/appointment?doctor=' . rawurlencode($doctor['slug']) . '">' . e($t('common.book')) . '</a></div>' . $table . '</article>';
    }
    $body = page_hero($t('timings.title'), $t('timings.subtitle'), $locale) . '<section class="section"><div class="container"><div class="doctor-timings">' . $cards . '</div><p class="note-box">' . icon('shield', 18) . ' ' . e($t('timings.note')) . '</p></div></section>';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('timings.title') . ' | ' . s('hospitalName', $locale),
        'description' => $t('timings.subtitle'),
        'body' => $body,
    ]);
}

function services_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $cards = '';
    foreach ($opts['services'] as $service) {
        $cards .= service_card($service, $locale, $t);
    }
    $body = page_hero($t('services.title'), $t('services.subtitle'), $locale) . '<section class="section"><div class="container"><div class="service-grid">' . $cards . '</div></div></section>';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('services.title') . ' | ' . s('hospitalName', $locale),
        'description' => $t('services.subtitle'),
        'body' => $body,
    ]);
}

function lab_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $body = page_hero($t('lab.title'), $t('lab.subtitle'), $locale) . '<section class="section"><div class="container split"><div class="split-image">' . ui_img(s('labImage', $locale), 'Laboratory', 'rounded-image', '/images/lab-care.jpg') . '</div><div class="split-content"><h2>' . e(s('labIntro', $locale)) . '</h2><div class="staff-card">' . icon('user', 22) . '<div><span>' . e($t('lab.technician')) . '</span><strong>' . e(s('labTechnician', $locale)) . '</strong></div></div><div class="hours-card">' . icon('clock', 20) . '<div><strong>' . e($t('lab.timings')) . '</strong><p>' . str_replace("\n", '<br>', e(s('labTimings', $locale))) . '</p></div></div></div></div></section>
  <section class="section section-tint"><div class="container two-grid"><div class="panel"><h2>' . e($t('lab.tests')) . '</h2>' . info_list(lines(s('labTests', $locale))) . '</div><div class="panel"><h2>' . e($t('lab.services')) . '</h2>' . info_list(lines(s('labServices', $locale))) . '</div></div></section>';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('lab.title') . ' | ' . s('hospitalName', $locale),
        'description' => s('labIntro', $locale),
        'body' => $body,
    ]);
}

function pharmacy_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $body = page_hero($t('pharmacy.title'), $t('pharmacy.subtitle'), $locale) . '<section class="section"><div class="container split reverse"><div class="split-content"><h2>' . e(s('pharmacyIntro', $locale)) . '</h2><div class="staff-card">' . icon('user', 22) . '<div><span>' . e($t('pharmacy.pharmacist')) . '</span><strong>' . e(s('pharmacist', $locale)) . '</strong></div></div><div class="hours-card">' . icon('clock', 20) . '<div><strong>' . e($t('pharmacy.hours')) . '</strong><p>' . str_replace("\n", '<br>', e(s('pharmacyHours', $locale))) . '</p></div></div></div><div class="split-image">' . ui_img(s('pharmacyImage', $locale), 'Pharmacy', 'rounded-image', '/images/pharmacy-care.jpg') . '</div></div></section>
  <section class="section section-tint"><div class="container"><div class="panel"><h2>' . e($t('pharmacy.services')) . '</h2>' . info_list(lines(s('pharmacyServices', $locale))) . '</div></div></section>';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('pharmacy.title') . ' | ' . s('hospitalName', $locale),
        'description' => s('pharmacyIntro', $locale),
        'body' => $body,
    ]);
}

function appointment_form(string $locale, array $doctors, string $csrf, string $selectedDoctor = ''): string
{
    $t = static fn (string $key): string => t($locale, $key);
    $minDate = local_date_string();
    $options = '';
    foreach ($doctors as $doctor) {
        $options .= '<option value="' . e($doctor['id']) . '"' . ($doctor['slug'] === $selectedDoctor ? ' selected' : '') . '>' . e(localize($doctor, $locale, 'name', 'name_ur') ?: $doctor['name']) . ' — ' . e(localize($doctor, $locale, 'specialty', 'specialty_ur') ?: $doctor['specialty']) . '</option>';
    }
    $whatsappUrl = hospital_whatsapp_href($locale);
    return '<form id="appointmentForm" class="appointment-form" action="/api/appointments" method="post" data-whatsapp-url="' . e($whatsappUrl) . '" data-whatsapp-message="' . e($t('appointment.whatsappMessage')) . '" data-confirm-whatsapp="' . e($t('appointment.confirmWhatsapp')) . '" data-request-received="' . e($t('appointment.requestReceived')) . '" data-sending="' . e($t('appointment.sending')) . '" data-required-field="' . e($t('appointment.requiredField')) . '" data-invalid-phone="' . e($t('appointment.invalidPhone')) . '" data-invalid-age="' . e($t('appointment.invalidAge')) . '" data-past-date="' . e($t('appointment.pastDate')) . '" data-select-time="' . e($t('appointment.selectTime')) . '">
    <input type="hidden" name="_csrf" value="' . e($csrf) . '">
    <div class="form-row"><label>' . e($t('appointment.name')) . '<input type="text" name="patientName" required maxlength="100" autocomplete="name"></label><label>' . e($t('appointment.phone')) . '<input type="tel" name="phone" required maxlength="30" autocomplete="tel" inputmode="tel" pattern="[0-9+()\\s-]{6,30}"></label></div>
    <div class="form-row three"><label>' . e($t('appointment.age')) . '<input type="number" name="age" required min="1" max="120" inputmode="numeric"></label><label>' . e($t('appointment.gender')) . '<select name="gender" required><option value="">' . e($t('appointment.choose')) . '</option><option value="male">' . e($t('appointment.male')) . '</option><option value="female">' . e($t('appointment.female')) . '</option><option value="other">' . e($t('appointment.other')) . '</option></select></label><label>' . e($t('appointment.doctor')) . '<select name="doctorId" id="doctorSelect" required><option value="">' . e($t('appointment.choose')) . '</option>' . $options . '</select></label></div>
    <div class="form-row"><label>' . e($t('appointment.date')) . '<input type="date" name="date" id="appointmentDate" min="' . $minDate . '" required></label><label>' . e($t('appointment.time')) . '<select name="time" id="appointmentTime" required disabled data-placeholder="' . e($t('appointment.selectDoctorDate')) . '" data-loading="' . e($t('appointment.loading')) . '" data-no-slots="' . e($t('appointment.noSlots')) . '" data-error="' . e($t('appointment.loadError')) . '" data-choose="' . e($t('appointment.choose')) . '"><option value="">' . e($t('appointment.selectDoctorDate')) . '</option></select></label></div>
    <label>' . e($t('appointment.reason')) . '<textarea name="reason" rows="4" required maxlength="1000"></textarea></label>
    <div id="appointmentResult" class="form-message" aria-live="polite"></div>
    <button class="btn btn-primary btn-lg full" type="submit">' . icon('calendar', 18) . ' ' . e($t('common.submit')) . '</button>
    <p class="form-note">' . icon('shield', 15) . ' ' . e($t('appointment.privacy')) . '</p>
  </form>';
}

function appointment_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $success = !empty($opts['success']);
    $error = (string) ($opts['error'] ?? '');
    $alert = '';
    if ($success) {
        $whatsappHref = hospital_whatsapp_href($locale, $t('appointment.whatsappMessage'));
        $alert .= '<div class="alert success appointment-success-alert">' . icon('check', 18) . '<span>' . e($t('appointment.success')) . '</span>' . ($whatsappHref !== '' ? '<a class="btn btn-sm btn-whatsapp" href="' . e($whatsappHref) . '" target="_blank" rel="noopener">' . icon('whatsapp', 16) . ' ' . e($t('appointment.confirmWhatsapp')) . '</a>' : '') . '</div>';
    }
    if ($error !== '') {
        $alert .= '<div class="alert error">' . e($error) . '</div>';
    }
    $phone = s('phone', $locale);
    $body = page_hero($t('appointment.title'), $t('appointment.subtitle'), $locale) . '<section class="section"><div class="container appointment-layout"><div class="panel form-panel">' . $alert . '<h2>' . e($t('appointment.title')) . '</h2><p class="muted">' . e(s('appointmentNote', $locale)) . '</p>' . appointment_form($locale, $opts['doctors'], $opts['csrf'], (string) ($opts['selectedDoctor'] ?? '')) . '</div>
  <aside class="appointment-side"><div class="side-card">' . icon('shield', 22) . '<h3>' . e($t('home.trustedCare')) . '</h3><p>' . e(s('welcomeText', $locale)) . '</p></div><div class="side-card">' . icon('clock', 22) . '<h3>' . e($t('common.hours')) . '</h3><p>' . str_replace("\n", '<br>', e(s('openingHours', $locale))) . '</p></div><div class="side-card">' . icon('phone', 22) . '<h3>' . e($t('appointment.help')) . '</h3><p><a href="' . e(phone_href($phone)) . '">' . e($phone !== '' ? $phone : $t('contact.noPhone')) . '</a></p></div></aside></div></section>';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('appointment.title') . ' | ' . s('hospitalName', $locale),
        'description' => $t('appointment.subtitle'),
        'body' => $body,
    ]);
}

function contact_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $phone = s('phone', $locale);
    $whatsapp = s('whatsapp', $locale);
    $email = s('email', $locale);
    $success = !empty($opts['success']);
    $error = (string) ($opts['error'] ?? '');
    $mapsLink = s('mapsUrl', $locale);
    $mapLinkHtml = $mapsLink !== '' ? '<a class="text-link" href="' . e(link_or_fallback($mapsLink)) . '" target="_blank" rel="noopener">' . e($t('common.directions')) . ' ' . icon('arrowRight', 14) . '</a>' : '';
    $successMessage = $locale === 'ur' ? 'آپ کا پیغام موصول ہو گیا ہے۔' : 'Your message has been received.';
    $alert = '';
    if ($success) {
        $alert .= '<div class="alert success">' . icon('check', 18) . ' ' . e($successMessage) . '</div>';
    }
    if ($error !== '') {
        $alert .= '<div class="alert error">' . e($error) . '</div>';
    }
    $body = page_hero($t('contact.title'), $t('contact.subtitle'), $locale) . '<section class="section"><div class="container two-grid"><div class="contact-details">
    <div class="contact-card">' . icon('mapPin', 22) . '<div><strong>' . e($t('common.address')) . '</strong><p>' . e(s('address', $locale)) . '</p>' . $mapLinkHtml . '</div></div>
    <div class="contact-card">' . icon('phone', 22) . '<div><strong>' . e($t('common.phone')) . '</strong><p><a href="' . e(phone_href($phone)) . '">' . e($phone !== '' ? $phone : $t('contact.noPhone')) . '</a></p></div></div>
    ' . ($whatsapp !== '' ? '<div class="contact-card">' . icon('whatsapp', 22) . '<div><strong>' . e($t('contact.whatsapp')) . '</strong><p><a href="' . e(whatsapp_href($whatsapp)) . '" target="_blank" rel="noopener">' . e($whatsapp) . '</a></p></div></div>' : '') . '
    ' . ($email !== '' ? '<div class="contact-card">' . icon('mail', 22) . '<div><strong>' . e($t('common.email')) . '</strong><p><a href="mailto:' . e($email) . '">' . e($email) . '</a></p></div></div>' : '') . '
    <div class="contact-card">' . icon('clock', 22) . '<div><strong>' . e($t('common.hours')) . '</strong><p>' . str_replace("\n", '<br>', e(s('openingHours', $locale))) . '</p></div></div>
    </div><div class="panel"><h2>' . e($t('contact.formTitle')) . '</h2>' . $alert . '<form class="contact-form" action="/api/contact" method="post"><input type="hidden" name="_csrf" value="' . e($opts['csrf']) . '"><div class="form-row"><label>' . e($t('appointment.name')) . '<input type="text" name="name" required maxlength="100"></label><label>' . e($t('common.phone')) . '<input type="tel" name="phone" required maxlength="30"></label></div><label>' . e($t('common.email')) . '<input type="email" name="email" maxlength="150"></label><label>' . e($t('appointment.reason')) . '<textarea name="message" rows="5" required maxlength="2000"></textarea></label><button class="btn btn-primary full" type="submit">' . icon('mail', 17) . ' ' . e($t('common.sendMessage')) . '</button></form></div></div></section>
  <section class="section section-tint"><div class="container">' . section_head($t('contact.mapTitle'), $t('contact.mapTitle'), '', true) . map_block($locale, $t) . '</div></section>';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('contact.title') . ' | ' . s('hospitalName', $locale),
        'description' => $t('contact.subtitle'),
        'body' => $body,
    ]);
}

function staff_card(array $member, string $locale, callable $t): string
{
    $name = localize($member, $locale, 'name', 'name_ur') ?: $member['name'];
    $role = localize($member, $locale, 'role', 'role_ur') ?: $member['role'];
    $bio = localize($member, $locale, 'bio', 'bio_ur');
    $dept = $member['department'] ?? 'other';
    $deptLabel = $t('public.dept.' . $dept);
    $photo = $member['photo_url'] ?? '';
    $phone = $member['phone'] ?? '';
    return '<article class="doctor-card staff-card"><div class="doctor-photo">' . ui_img($photo !== '' ? $photo : null, $name, 'doctor-photo-img') . '<span class="doctor-badge">' . e($deptLabel) . '</span></div><div class="doctor-card-body"><h3>' . e($name) . '</h3><p class="doctor-specialty">' . e($role) . '</p>' . (!is_placeholder($bio, $locale) ? '<p class="muted small">' . e($bio) . '</p>' : '') . ($phone !== '' ? '<p class="muted small">' . icon('phone', 14) . ' ' . e($phone) . '</p>' : '') . '</div></article>';
}

function staff_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $all = get_staff(true);
    $sections = '';
    foreach (staff_departments() as $dept => $label) {
        $members = array_values(array_filter($all, static fn ($m) => ($m['department'] ?? 'other') === $dept));
        if (!$members) { continue; }
        $cards = '';
        foreach ($members as $m) { $cards .= staff_card($m, $locale, $t); }
        $sections .= '<section class="section"><div class="container">' . section_head($t('admin.staff'), $t('public.dept.' . $dept), '', false) . '<div class="cards-grid three">' . $cards . '</div></div></section>';
    }
    if ($sections === '') {
        $sections = '<section class="section"><div class="container"><p class="muted">' . e($t('common.comingSoon')) . '</p></div></section>';
    }
    $body = page_hero($t('public.staffTitle'), $t('public.staffSubtitle'), $locale) . $sections;
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => $t('public.staffTitle') . ' | ' . s('hospitalName', $locale),
        'description' => $t('public.staffSubtitle'),
        'body' => $body,
    ]);
}

function not_found_page(array $opts): string
{
    $locale = $opts['locale'];
    $t = static fn (string $key): string => t($locale, $key);
    $message = $locale === 'ur' ? 'یہ صفحہ دستیاب نہیں ہے۔' : 'This page could not be found.';
    return public_layout([
        'locale' => $locale,
        'csrf' => $opts['csrf'],
        'path' => $opts['path'],
        'title' => '404 | ' . s('hospitalName', $locale),
        'description' => 'Page not found',
        'body' => '<section class="section center-empty"><div class="container"><h1>404</h1><p>' . e($message) . '</p><a class="btn btn-primary" href="/">' . e($t('nav.home')) . '</a></div></section>',
    ]);
}
