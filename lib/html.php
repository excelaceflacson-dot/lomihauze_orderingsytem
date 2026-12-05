<?php
declare(strict_types=1);
defined('LOMI_ROOT') || exit; // only runs when opened through index.php

/*
 * html.php – small helpers for printing pages safely.
 * e() must wrap every value that came from the database or from a visitor,
 * so typed text like <script> is shown as text instead of running (protection against XSS).
 */

function e($text): string
{
    return htmlspecialchars((string) ($text ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 605 -> "₱605.00" */
function peso($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

/** "2026-11-03" -> "Nov 3, 2026" (or another date() format). Empty dates become "". */
function day(?string $date, string $format = 'M j, Y'): string
{
    return $date ? date($format, strtotime($date)) : '';
}

/** Link to a page: link_to('order', ['id' => 5]) -> "index.php?p=order&id=5" */
function link_to(string $page, array $query = []): string
{
    return 'index.php?' . http_build_query(['p' => $page] + $query);
}

/** Send the browser to another page and stop. */
function go(string $page, array $query = []): void
{
    header('Location: ' . link_to($page, $query));
    exit;
}

/** After a form is saved: reload the same page with GET, so refreshing does not send the form again. */
function go_back(): void
{
    header('Location: index.php?' . ($_SERVER['QUERY_STRING'] ?? ''));
    exit;
}

/** Remember a message for the next page ('ok' or 'bad'). */
function note(string $type, string $message): void
{
    $_SESSION['note'] = ['type' => $type, 'message' => $message];
}

function take_note(): ?array
{
    $note = $_SESSION['note'] ?? null;
    unset($_SESSION['note']);
    return $note;
}

/** Link to a file in static/ with its change time, so browsers load the new version after an update. */
function asset(string $path): string
{
    $file = LOMI_ROOT . '/static/' . $path;
    return 'static/' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** A rubber-stamp label for a status, e.g. stamp('Delivered'). The word is always shown, not only a color. */
function stamp(?string $status): string
{
    if ($status === null || $status === '') {
        return '';
    }
    $class = strtolower(preg_replace('/[^A-Za-z]/', '', $status));
    return '<span class="stamp stamp-' . e($class) . '">' . e($status) . '</span>';
}

/** "1 order" / "3 orders" */
function count_of(int $number, string $word, string $plural = ''): string
{
    return $number . ' ' . ($number === 1 ? $word : ($plural ?: $word . 's'));
}

// ---------------------------------------------------------------------------
// Form fields for the order-pad pop-ups. Each prints a label, the box,
// an optional hint and the error message for that field.
// ---------------------------------------------------------------------------

/**
 * @param array $opt type, required, max, min, step, placeholder, hint, wide, list (datalist id)
 */
function box(string $name, string $label, $value, ?string $error, array $opt = []): void
{
    $type = $opt['type'] ?? 'text';
    $attrs = ' type="' . e($type) . '" name="' . e($name) . '" id="f-' . e($name) . '" value="' . e($value) . '"';
    foreach (['max' => 'maxlength', 'min' => 'min', 'step' => 'step', 'placeholder' => 'placeholder', 'list' => 'list',
              'inputmode' => 'inputmode', 'autocomplete' => 'autocomplete'] as $key => $attr) {
        if (isset($opt[$key])) {
            $attrs .= ' ' . $attr . '="' . e($opt[$key]) . '"';
        }
    }
    if (!empty($opt['required'])) {
        $attrs .= ' required';
    }
    field_wrap($name, $label, '<input' . $attrs . '>', $error, $opt);
}

/**
 * A dropdown. $choices is [value => text] or [value => ['text' => ..., 'data' => [...]]]
 * or ['Group name' => [value => text, ...]] when $opt['groups'] is true.
 */
function dropdown(string $name, string $label, array $choices, $value, ?string $error, array $opt = []): void
{
    $html = '<select name="' . e($name) . '" id="f-' . e($name) . '"' . (!empty($opt['required']) ? ' required' : '') . '>';
    $html .= '<option value="">' . e($opt['empty'] ?? 'Choose…') . '</option>';
    $printOptions = function (array $list) use ($value): string {
        $out = '';
        foreach ($list as $key => $item) {
            $text = is_array($item) ? $item['text'] : $item;
            $data = '';
            foreach ((is_array($item) ? $item['data'] ?? [] : []) as $dataName => $dataValue) {
                $data .= ' data-' . e($dataName) . '="' . e($dataValue) . '"';
            }
            $selected = ((string) $key === (string) $value) ? ' selected' : '';
            $out .= '<option value="' . e($key) . '"' . $data . $selected . '>' . e($text) . '</option>';
        }
        return $out;
    };
    if (!empty($opt['groups'])) {
        foreach ($choices as $group => $list) {
            $html .= '<optgroup label="' . e($group) . '">' . $printOptions($list) . '</optgroup>';
        }
    } else {
        $html .= $printOptions($choices);
    }
    $html .= '</select>';
    field_wrap($name, $label, $html, $error, $opt);
}

/** Same values as text: ['Cash', 'GCash'] -> ['Cash' => 'Cash', 'GCash' => 'GCash'] */
function same(array $values): array
{
    return array_combine($values, $values);
}

function field_wrap(string $name, string $label, string $control, ?string $error, array $opt): void
{
    $star = !empty($opt['required']) ? ' <span class="need" aria-hidden="true">*</span>' : '';
    echo '<div class="line-field' . (!empty($opt['wide']) ? ' wide' : '') . ($error ? ' has-oops' : '') . '">';
    echo '<label for="f-' . e($name) . '">' . e($label) . $star . '</label>' . $control;
    if (!empty($opt['hint'])) {
        echo '<small class="hint" data-hint-for="' . e($name) . '">' . e($opt['hint']) . '</small>';
    }
    echo '<p class="oops" data-oops-for="' . e($name) . '">' . e($error ?? '') . '</p>';
    echo '</div>';
}
