<?php
// ?day=YYYY-MM-DD&measure=whole|arrival|<phase id>|q<question id>&cols[]=<column key>&sep=semicolon|comma
// &format=csv|txt&answers=text|codes

require __DIR__ . '/../src/bootstrap.php';

$day = requested_day();
$measure = requested_measure();
$separator = ($_GET['sep'] ?? '') === 'comma' ? ',' : ';';
$keys = array_filter((array) ($_GET['cols'] ?? []), 'is_string');
$format = ($_GET['format'] ?? '') === 'txt' ? 'txt' : 'csv';
$codes = ($_GET['answers'] ?? '') === 'codes';

// e.g. data-collector-cakanie-v-rade-2026-11-12.csv
$parts = array_filter(['data-collector', slug(measure_label($measure)), $day]);
send_export(implode('-', $parts), export_csv_rows($day, $measure, $keys, $codes), $separator, $format);
