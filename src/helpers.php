<?php

// Values from src/config.php, e.g. config('version').
function config(string $key): string
{
    static $config = null;
    $config ??= require __DIR__ . '/config.php';
    return $config[$key];
}

function e(mixed $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES);
}

// Unix timestamp in seconds, with fractions.
function now(): float
{
    return microtime(true);
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function current_observer(): string
{
    return $_COOKIE['observer'] ?? '';
}

function only_mine(): bool
{
    return ($_COOKIE['only_mine'] ?? '') === '1';
}

// Only arrivals are counted on this device, without phases.
function arrival_only(): bool
{
    return ($_COOKIE['single_phase'] ?? '') === 'arrival';
}

// The phase chosen for measuring alone on this device, null = the whole visit.
function single_phase(): ?array
{
    $id = (int) ($_COOKIE['single_phase'] ?? 0);
    foreach (get_phases() as $phase) {
        if ($phase['id'] === $id) {
            return $phase;
        }
    }
    return null;
}

// ?day=YYYY-MM-DD from the URL, '' means all days.
function requested_day(): string
{
    $day = $_GET['day'] ?? '';
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) ? $day : '';
}

// ?measure= from the URL, see measure_of(). '' means everything.
function requested_measure(): string
{
    $measure = $_GET['measure'] ?? '';
    return preg_match('/^(whole|arrival|\d+|q\d+)$/', $measure) ? $measure : '';
}

// "Čakanie v rade" -> "cakanie-v-rade", safe for file names.
function slug(string $text): string
{
    $text = strtr(mb_strtolower($text), [
        'á' => 'a', 'ä' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ĺ' => 'l', 'ľ' => 'l',
        'ň' => 'n', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ŕ' => 'r', 'ř' => 'r', 'š' => 's', 'ť' => 't', 'ú' => 'u',
        'ů' => 'u', 'ü' => 'u', 'ý' => 'y', 'ž' => 'z',
    ]);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $text), '-');
}

// 125 -> "02:05", 3725 -> "1:02:05"
function format_duration(?float $seconds): string
{
    if ($seconds === null) {
        return '–';
    }

    $total = max(0, (int) floor($seconds));
    $hours = intdiv($total, 3600);
    $minutes = intdiv($total % 3600, 60);
    $secs = $total % 60;

    if ($hours > 0) {
        return sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
    }
    return sprintf('%02d:%02d', $minutes, $secs);
}

// 125.4567 -> "125.46"
function decimal_seconds(?float $seconds): string
{
    return $seconds === null ? '' : number_format($seconds, 2, '.', '');
}

function format_time(float $timestamp): string
{
    return date('H:i:s', (int) $timestamp);
}

function format_datetime(?float $timestamp): string
{
    return $timestamp === null ? '' : date('Y-m-d H:i:s', (int) $timestamp);
}

function format_day(string $day): string
{
    return date(_t('Format.DAY', 'j. n. Y'), strtotime($day));
}

function day_of(float $timestamp): string
{
    return date('Y-m-d', (int) $timestamp);
}

// "áno" / "nie", or the chosen option for a question with choices.
function answer_label(array $question, ?int $value): string
{
    if ($value === null) {
        return '';
    }

    $options = question_options($question);
    if ($options) {
        return $options[$value - 1] ?? '';
    }

    return $value === 1 ? _t('Common.YES_LOWER', 'áno') : _t('Common.NO_LOWER', 'nie');
}

// The answer as its position among the choices, counted from 0: yes = 0, no = 1, or 0, 1, 2… for choices.
function answer_code(array $question, ?int $value): string
{
    if ($value === null) {
        return '';
    }
    return (string) (question_options($question) ? $value - 1 : 1 - $value);
}

function average(array $values): ?float
{
    return $values ? array_sum($values) / count($values) : null;
}

function median(array $values): ?float
{
    if (!$values) {
        return null;
    }

    sort($values);
    $middle = intdiv(count($values), 2);

    if (count($values) % 2 === 1) {
        return $values[$middle];
    }
    return ($values[$middle - 1] + $values[$middle]) / 2;
}

// Hidden inputs that every form on a customer card sends to customer.php.
function customer_fields(string $action, int $customerId): string
{
    return '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="id" value="' . $customerId . '">';
}
