<?php
declare(strict_types=1);

/** A JSON answer: no layout, nothing before or after it. */
function respondJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload, JSON_THROW_ON_ERROR);
}

/**
 * A CSV download. fputcsv() keeps a value with a comma or a quote as one field.
 *
 * @param string[]            $header
 * @param array<int,string[]> $rows
 */
function respondCsv(string $filename, array $header, array $rows): void
{
    http_response_code(200);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fputcsv($out, $header, ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($out, $row, ',', '"', '');
    }
    fclose($out);
}
