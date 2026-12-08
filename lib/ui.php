<?php

require_once __DIR__ . '/http.php';

function icon_paths(): array
{
    static $paths = null;
    if ($paths !== null) {
        return $paths;
    }
    $paths = [
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2z"/>',
        'whatsapp' => '<path d="M20.5 3.5A11.8 11.8 0 0 0 12 0C5.4 0 .1 5.4.1 12c0 2.1.6 4.2 1.6 6L0 24l6.2-1.6a11.9 11.9 0 0 0 5.8 1.5h.1c6.6 0 12-5.4 12-12 0-3.2-1.3-6.2-3.6-8.4zM12 21.8h-.1a9.9 9.9 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4a9.9 9.9 0 0 1-1.5-5.2c0-5.5 4.5-10 10-10 2.7 0 5.2 1 7.1 2.9a9.9 9.9 0 0 1 2.9 7.1c0 5.5-4.5 9.8-10.1 9.8z"/><path d="M17.6 14.4c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.1-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.3-.5-2.5-1.6-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6.1-.1.3-.4.5-.6.2-.2.2-.3.3-.5.1-.2 0-.4 0-.6-.1-.2-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.8-.7 2-1.5.2-.8.2-1.5.2-1.6-.1-.2-.3-.3-.6-.4z"/>',
        'mail' => '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm8 7.7L4.4 6.2A1 1 0 0 0 4 6.6v.2l8 5.6 8-5.6v-.2a1 1 0 0 0-.4-.4L12 11.7z"/>',
        'mapPin' => '<path d="M12 0a8 8 0 0 0-8 8c0 5.6 8 16 8 16s8-10.4 8-16a8 8 0 0 0-8-8zm0 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/>',
        'calendar' => '<path d="M7 0v2H5a2 2 0 0 0-2 2v2h18V4a2 2 0 0 0-2-2h-2V0h-2v2H9V0H7zm13 8H4v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>',
        'clock' => '<path d="M12 0a12 12 0 1 0 0 24 12 12 0 0 0 0-24zm0 22a10 10 0 1 1 0-20 10 10 0 0 1 0 20zm1-15h-2v7l5 3 1-1.7-4-2.3V7z"/>',
        'stethoscope' => '<path d="M6 0v6a6 6 0 0 0 12 0V0h-2v6a4 4 0 0 1-8 0V0H6zm5 12v3a5 5 0 0 0 10 0v-2h-2v2a3 3 0 0 1-6 0v-3h-2z"/><circle cx="19" cy="12" r="3"/>',
        'sparkles' => '<path d="M12 0l2.2 6.8L21 9l-6.8 2.2L12 18l-2.2-6.8L3 9l6.8-2.2L12 0zM19 15l1 3 3 1-3 1-1 3-1-3-3-1 3-1 1-3zM5 14l.8 2.2L8 17l-2.2.8L5 20l-.8-2.2L2 17l2.2-.8L5 14z"/>',
        'heart' => '<path d="M12 21s-9-5.7-9-12a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 6.3-9 12-9 12z"/>',
        'heartPulse' => '<path d="M12 21s-9-5.7-9-12a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 6.3-9 12-9 12z"/><path d="M3.5 10h4l1.5-3 2 6 2-4 1.5 1h5" fill="none" stroke="currentColor" stroke-width="1.8"/>',
        'activity' => '<path d="M2 12h4l3-8 4 16 3-8h6v2h-4.5l-2 4-4-16-3 8H2v-2z"/>',
        'microscope' => '<path d="M9 2h2v2h2v4h-2v2l4 4v3h4v2h-8v-2h2v-3l-4-4V4H9V2zM5 18h12v2H5v-2zm3-6h4v2H8v-2z"/>',
        'pill' => '<path d="M8.5 2A6.5 6.5 0 0 0 3.7 12.8l7.1 7.1a6.5 6.5 0 0 0 9.2-9.2l-7.1-7.1A6.5 6.5 0 0 0 8.5 2zm-2.1 3.6a4.5 4.5 0 0 1 6.4 0l6.6 6.6a4.5 4.5 0 0 1-6.4 6.4l-6.6-6.6a4.5 4.5 0 0 1 0-6.4z"/>',
        'arrowRight' => '<path d="M13 5l7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.2l-4.6-4.6L13 5z"/>',
        'check' => '<path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/>',
        'shield' => '<path d="M12 0L3 3v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V3l-9-3zm0 2.2l7 2.3V9c0 4.5-2.9 8.8-7 10-4.1-1.2-7-5.5-7-10V4.5l7-2.3zm-1 12.8l-4-4 1.4-1.4 2.6 2.6 6.6-6.6L19 6.8l-8 8.2z"/>',
        'user' => '<path d="M12 0a6 6 0 0 0 0 12 6 6 0 0 0 0-12zm0 14c-4.4 0-8 2.7-8 6v4h16v-4c0-3.3-3.6-6-8-6z"/>',
        'menu' => '<path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/>',
        'globe' => '<path d="M12 0a12 12 0 1 0 0 24 12 12 0 0 0 0-24zm0 2a10 10 0 0 1 6.2 2.2c-1.1.8-2.4 1.4-3.8 1.7A15 15 0 0 0 12 2zm0 20a10 10 0 0 1-6.2-2.2c1.1-.8 2.4-1.4 3.8-1.7a15 15 0 0 0 2.4 3.9zM9.8 4.2a17 17 0 0 0-2.3 5.8H5.1a8 8 0 0 1 4.7-5.8zM9.8 19.8a8 8 0 0 1-4.7-5.8h2.4a17 17 0 0 0 2.3 5.8zM12 9c-1.6 0-3 .3-4.2.8a19 19 0 0 1 1.4-4.6A13 13 0 0 1 12 4c.9 0 1.8.1 2.6.3a17 17 0 0 0-1.4 4.7A13 13 0 0 0 12 9zm-4.2 3c0-.4 0-.7.1-1 1.2-.4 2.5-.6 4.1-.6s2.9.2 4.1.6c0 .3.1.6.1 1s0 .7-.1 1c-1.2.4-2.5.6-4.1.6s-2.9-.2-4.1-.6c0-.3-.1-.6-.1-1zm4.2 5c-.9 0-1.8-.1-2.6-.3a17 17 0 0 0 1.4-4.7c.4 0 .8.1 1.2.1s.8 0 1.2-.1a19 19 0 0 1-1.4 4.6c.4.2.8.3 1.2.4zm4.8-10.8a15 15 0 0 1 3.8-1.7 10 10 0 0 1 0 3.5h-2.4a17 17 0 0 0-1.4-1.8zm.6 3.8h4a8 8 0 0 1-.2 2h-3.7a17 17 0 0 0-.1-2zm0 4h3.8a8 8 0 0 1-4.7 5.8 15 15 0 0 0 .9-5.8z"/>',
        'facebook' => '<path d="M14 9h3V6h-3c-3.3 0-5 2-5 5v2H6v3h3v8h3v-8h3l1-3h-4v-2c0-.7.3-2 2-2z"/>',
        'tiktok' => '<path d="M16 2c.4 2.3 1.7 3.7 4 4v3c-1.5 0-2.9-.4-4-1.3v6.4a7 7 0 1 1-7-7c.4 0 .8 0 1.2.1v3.1A4 4 0 1 0 13 14V2h3z"/>',
        'star' => '<path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1L12 2z"/>',
        'plus' => '<path d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7V4z"/>',
        'edit' => '<path d="M3 17.2V21h3.8L19 8.8 15.2 5 3 17.2zM19.7 1.3a1 1 0 0 0-1.4 0l-2 2 3.8 3.8 2-2a1 1 0 0 0 0-1.4l-2.4-2.4z"/>',
        'trash' => '<path d="M6 2l1 2h10l1-2h4v2h-2v18H4V4H2V2h4zm2 4v14h2V6H8zm4 0v14h2V6h-2zm4 0v14h2V6h-2z"/>',
        'logout' => '<path d="M10 0H5a2 2 0 0 0-2 2v20a2 2 0 0 0 2 2h5v-2H5V2h5V0zm5.6 5.6L14.2 7l3.8 4H8v2h10l-3.8 4 1.4 1.4L21 12l-5.4-6.4z"/>',
        'home' => '<path d="M12 2L0 12h3v10h7v-6h4v6h7V12h3L12 2z"/>',
        'fileText' => '<path d="M6 0h8l6 6v18H6V0zm7 1.5V7h4.5L13 1.5zM9 11h8v2H9v-2zm0 4h8v2H9v-2zm0 4h5v2H9v-2z"/>',
        'image' => '<path d="M2 2h20a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm0 18h20l-6-8-4 5-3-4-7 7zm14-12a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/>',
        'settings' => '<path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm0 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm9-2l-2-.6-.7-1.7 1-1.8-2-2-1.8 1-1.7-.7L14 0h-4l-.8 2.2-1.7.7-1.8-1-2 2 1 1.8-.7 1.7L2 8v4l2.2.8.7 1.7-1 1.8 2 2 1.8-1 1.7.7L10 20h4l.8-2.2 1.7-.7 1.8 1 2-2-1-1.8.7-1.7L22 12V8z"/>',
        'list' => '<path d="M4 4h4v4H4V4zm6 1h11v2H10V5zM4 10h4v4H4v-4zm6 1h11v2H10v-2zM4 16h4v4H4v-4zm6 1h11v2H10v-2z"/>',
        'upload' => '<path d="M11 16V4l-4 4-1.4-1.4L12 0l6.4 6.6L17 8l-4-4v12h-2zM4 18h2v4h12v-4h2v6H4v-6z"/>',
        'external' => '<path d="M14 3h7v7h-2V6.4l-8.3 8.3-1.4-1.4L17.6 5H14V3zM5 5h5v2H5v12h12v-5h2v7H3V5h2z"/>',
        'clockCheck' => '<path d="M12 0a12 12 0 1 0 0 24 12 12 0 0 0 0-24zm0 22a10 10 0 1 1 0-20 10 10 0 0 1 0 20zm-1-15h2v6l4 2-1 1.7-5-2.7V7z"/>',
    ];
    $paths['heart-pulse'] = $paths['heartPulse'];
    return $paths;
}

function icon(string $name, int $size = 20, string $extraClass = ''): string
{
    $paths = icon_paths();
    $body = $paths[$name] ?? $paths['check'];
    return '<svg class="icon ' . e($extraClass) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' . $body . '</svg>';
}

function ui_img(?string $src, string $alt, string $className = '', string $fallback = '/images/doctor-placeholder.svg'): string
{
    $safeSrc = ($src === null || $src === '') ? $fallback : $src;
    return '<img src="' . e($safeSrc) . '" alt="' . e($alt) . '" class="' . e($className) . '" loading="lazy" onerror="this.onerror=null;this.src=\'' . e($fallback) . '\'">';
}

function stars(int $rating, string $locale = 'en'): string
{
    $count = max(0, min(5, $rating));
    $label = $locale === 'ur' ? $count . ' میں سے 5' : $count . ' out of 5';
    $items = '';
    for ($i = 0; $i < $count; $i++) {
        $items .= icon('star', 15);
    }
    return '<div class="stars" aria-label="' . e($label) . '">' . $items . '</div>';
}

function icon_options(string $selected): string
{
    $names = ['stethoscope', 'sparkles', 'heart', 'heartPulse', 'activity', 'microscope', 'pill', 'shield', 'clock', 'user', 'globe'];
    $html = '';
    foreach ($names as $name) {
        $isSelected = $name === $selected || ($name === 'heartPulse' && $selected === 'heart-pulse');
        $html .= '<option value="' . e($name) . '"' . ($isSelected ? ' selected' : '') . '>' . e($name) . '</option>';
    }
    return $html;
}
