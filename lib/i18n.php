<?php

function i18n_dictionary(): array
{
    static $dictionary = null;
    if ($dictionary === null) {
        $dictionary = require __DIR__ . '/i18n_data.php';
    }
    return $dictionary;
}

function t(string $locale, string $key): string
{
    $dictionary = i18n_dictionary();
    return $dictionary[$locale][$key] ?? $dictionary['en'][$key] ?? $key;
}
