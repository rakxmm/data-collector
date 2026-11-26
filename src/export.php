<?php

// Columns the export offers for a measure filter, [key => header], in export order.
// Arrivals only: number, arrival time and seconds since the previous arrival that day.
// Otherwise: number, phase durations in seconds (two decimals), total time (whole visits only)
// and answers to the questions. A question filter: number and the answer to that question.
function export_columns(string $measure): array
{
    $seconds = _t('Export.SECONDS', '(s)');

    if ($measure === 'arrival') {
        return [
            'number' => _t('Export.NUMBER', 'Č.'),
            'arrival' => _t('Export.ARRIVAL', 'Príchod'),
            'gap' => _t('Export.GAP', 'Medzičas') . " $seconds",
        ];
    }

    $columns = ['number' => _t('Export.NUMBER', 'Č.')];
    foreach (phases_for_measure($measure) as $phase) {
        $columns['phase-' . $phase['id']] = $phase['name'] . " $seconds";
    }
    if (in_array($measure, ['', 'whole'], true)) {
        $columns['total'] = _t('Export.TOTAL', 'Celkom') . " $seconds";
    }
    foreach (get_steps_for_export('question') as $question) {
        // Filtering by a question offers only that question.
        if (str_starts_with($measure, 'q') && $measure !== 'q' . $question['id']) {
            continue;
        }
        $columns['question-' . $question['id']] = $question['name'];
    }
    return $columns;
}

// [column key => value] for one customer, see export_columns().
// $codes: answers as numbers (see answer_code()) instead of their text.
function export_values(array $customer, array $questions, bool $codes = false): array
{
    $values = [
        'number' => $customer['id'],
        'arrival' => format_time($customer['arrived_at']),
        'total' => decimal_seconds(total_duration($customer)),
    ];
    foreach (get_timeline($customer, get_marks($customer['id'])) as $stepId => $phase) {
        $values["phase-$stepId"] = decimal_seconds($phase['duration']);
    }
    $answers = get_answers($customer['id']);
    foreach ($questions as $question) {
        $answer = $answers[$question['id']] ?? null;
        $values['question-' . $question['id']] = $codes ? answer_code($question, $answer) : answer_label($question, $answer);
    }
    return $values;
}

// One row per customer, filtered like the records table. $keys picks columns, [] = all.
// A single column is exported as a plain list of values: no header and no empty rows.
// Durations are seconds with two decimals and a decimal point.
function export_csv_rows(string $day, string $measure, array $keys = [], bool $codes = false): array
{
    $available = export_columns($measure);
    $columns = array_intersect_key($available, array_flip($keys)) ?: $available;
    $onlyValues = count($columns) === 1;
    $questions = get_steps_for_export('question');

    $rows = $onlyValues ? [] : [array_values($columns)];
    $lastArrival = []; // [day => arrival time], the first arrival of a day has no gap

    foreach (get_all_customers($day, $measure) as $customer) {
        // Arrival-only records have no phases, they have their own export.
        if ($customer['arrival_only'] && $measure !== 'arrival') {
            continue;
        }

        $values = export_values($customer, $questions, $codes);
        $arrivalDay = day_of($customer['arrived_at']);
        $values['gap'] = isset($lastArrival[$arrivalDay])
            ? decimal_seconds($customer['arrived_at'] - $lastArrival[$arrivalDay])
            : '';
        $lastArrival[$arrivalDay] = $customer['arrived_at'];

        $row = array_map(fn($key) => $values[$key] ?? '', array_keys($columns));
        if ($onlyValues && $row[0] === '') {
            continue;
        }
        $rows[] = $row;
    }

    return $rows;
}

// $format 'csv' or 'txt': the same rows, a .txt file is plain text without the BOM Excel needs.
function send_export(string $name, array $rows, string $separator, string $format): never
{
    $isText = $format === 'txt';
    header('Content-Type: ' . ($isText ? 'text/plain' : 'text/csv') . '; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '.' . ($isText ? 'txt' : 'csv') . '"');

    $output = fopen('php://output', 'w');
    if (!$isText) {
        fwrite($output, "\u{FEFF}"); // BOM, so Excel shows diacritics correctly
    }
    foreach ($rows as $row) {
        fputcsv($output, $row, $separator, '"', '');
    }
    fclose($output);
    exit;
}
