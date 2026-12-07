<?php

function clean($value)
{
    return trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
}

function isRequired($value)
{
    return isset($value) && trim($value) !== '';
}

function isPositiveNumber($value)
{
    return is_numeric($value) && $value >= 0;
}

function isValidYear($year)
{
    $currentYear = date('Y') + 1;

    return is_numeric($year)
        && $year >= 1990
        && $year <= $currentYear;
}

function isValidImmatriculation($immatriculation)
{
    return strlen(trim($immatriculation)) >= 5;
}

function isValidPlaces($places)
{
    return is_numeric($places)
        && $places >= 2
        && $places <= 9;
}

function isValidImage($file)
{
    if (!isset($file) || $file['error'] != 0) {
        return false;
    }

    $allowed = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!in_array($file['type'], $allowed)) {
        return false;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return false;
    }

    return true;
}