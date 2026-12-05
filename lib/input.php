<?php
declare(strict_types=1);
defined('LOMI_ROOT') || exit; // only runs when opened through index.php

/*
 * input.php – reading form values and checking their format.
 * Each function reads one field from $_POST, adds a message to $problems when
 * the value is wrong, and returns the clean value (or null for an empty optional field).
 * The database rules (does the customer exist? is the dish already in the order?) are in rules.php.
 */

/** Text from the form with extra spaces removed. */
function posted(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value)) : '';
}

function text_value(array &$problems, string $name, string $label, int $maxLength, bool $required = true): ?string
{
    $value = posted($name);
    if ($value === '') {
        if ($required) {
            $problems[$name] = $label . ' is required.';
        }
        return null;
    }
    if (mb_strlen($value) > $maxLength) {
        $problems[$name] = $label . ' can be at most ' . $maxLength . ' characters.';
    }
    return $value;
}

/** A whole number of at least $min. */
function whole_number(array &$problems, string $name, string $label, int $min = 1): ?int
{
    $value = posted($name);
    if ($value === '') {
        $problems[$name] = $label . ' is required.';
        return null;
    }
    if (!preg_match('/^\d+$/', $value)) {
        $problems[$name] = $label . ' must be a whole number.';
        return null;
    }
    if ((int) $value < $min) {
        $problems[$name] = $label . ' must be at least ' . $min . '.';
    }
    return (int) $value;
}

/** A peso amount with up to 2 decimals, more than 0. Returned as text like "120.00" for DECIMAL columns. */
function peso_amount(array &$problems, string $name, string $label, bool $required = true): ?string
{
    $value = str_replace([',', '₱', ' '], '', posted($name));
    if ($value === '') {
        if ($required) {
            $problems[$name] = $label . ' is required.';
        }
        return null;
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value)) {
        $problems[$name] = $label . ' must be an amount like 120 or 120.50.';
        return null;
    }
    if ((float) $value <= 0) {
        $problems[$name] = $label . ' must be more than ₱0.00.';
    }
    return number_format((float) $value, 2, '.', '');
}

/** A real date between the year 2000 and the end of next year. */
function date_value(array &$problems, string $name, string $label, bool $required = true): ?string
{
    $value = posted($name);
    if ($value === '') {
        if ($required) {
            $problems[$name] = $label . ' is required.';
        }
        return null;
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        $problems[$name] = $label . ' must be a real date.';
        return null;
    }
    $lastAllowed = (date('Y') + 1) . '-12-31';
    if ($value < '2000-01-01' || $value > $lastAllowed) {
        $problems[$name] = $label . ' must be between 2000 and ' . (date('Y') + 1) . '.';
    }
    return $value;
}

/** One of a fixed list, e.g. the order statuses. */
function one_of(array &$problems, string $name, string $label, array $allowed): ?string
{
    $value = posted($name);
    if ($value === '') {
        $problems[$name] = $label . ' is required.';
        return null;
    }
    if (!in_array($value, $allowed, true)) {
        $problems[$name] = 'Choose a ' . strtolower($label) . ' from the list.';
        return null;
    }
    return $value;
}

/** The ID of an existing record, e.g. a customer chosen from a dropdown. */
function record_id(array &$problems, string $name, string $label, string $table, string $key): ?int
{
    $value = posted($name);
    if ($value === '') {
        $problems[$name] = $label . ' is required.';
        return null;
    }
    // $table and $key are written in the code, never taken from the visitor.
    if (!ctype_digit($value) || value("SELECT COUNT(*) FROM `$table` WHERE `$key` = ?", [(int) $value]) == 0) {
        $problems[$name] = 'Choose a ' . strtolower($label) . ' from the list.';
        return null;
    }
    return (int) $value;
}

/** Philippine mobile number like 0917 555 0101 or +63 917 555 0101. Optional. */
function phone_value(array &$problems, string $name, string $label): ?string
{
    $value = posted($name);
    if ($value === '') {
        return null;
    }
    $digits = preg_replace('/[\s\-()]/', '', $value);
    if (!preg_match('/^(09\d{9}|\+639\d{9})$/', $digits)) {
        $problems[$name] = $label . ' must be a Philippine mobile number like 0917 555 0101.';
    }
    return $value;
}

/** A 4-digit Philippine ZIP code. */
function zip_value(array &$problems, string $name, string $label): ?string
{
    $value = posted($name);
    if ($value === '') {
        $problems[$name] = $label . ' is required.';
        return null;
    }
    if (!preg_match('/^\d{4}$/', $value)) {
        $problems[$name] = $label . ' must be 4 digits, like 4217.';
    }
    return $value;
}

/** The ID in the hidden "id" field: null when adding a new record. */
function editing_id(): ?int
{
    $id = posted('id');
    return ctype_digit($id) && (int) $id > 0 ? (int) $id : null;
}
