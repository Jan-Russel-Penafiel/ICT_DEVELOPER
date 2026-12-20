<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class TrafficReport extends BaseCommand
{
    protected $group = 'Operations';
    protected $name = 'traffic:report';
    protected $description = 'Read ICT Nginx JSON metrics from standard input.';

    public function run(array $params): int
    {
        $counts = [];
        $requests = $errors = $limited = $invalid = 0;
        $first = INF;
        $last = 0;
        while (($line = fgets(STDIN, 1024)) !== false) {
            $row = json_decode($line, true, 4);
            if (! is_numeric($row['time'] ?? null) || ! is_numeric($row['seconds'] ?? null)
                || ! is_int($row['status'] ?? null) || $row['status'] < 100 || $row['status'] > 599
                || $row['time'] <= 0 || $row['time'] > 1e11 || $row['seconds'] < 0 || $row['seconds'] > 86400) {
                $invalid++;
                continue;
            }

            // Keep a bounded histogram with one overflow bucket for requests over two minutes.
            $ms = min(120001, (int) round($row['seconds'] * 1000));
            $counts[$ms] = ($counts[$ms] ?? 0) + 1;
            $first = min($first, (float) $row['time']);
            $last = max($last, (float) $row['time']);
            $requests++;
            $errors += (int) ($row['status'] >= 500);
            $limited += (int) ($row['status'] === 429);
        }

        if ($requests === 0) {
            CLI::error('No valid ICT metrics found.');

            return EXIT_ERROR;
        }

        ksort($counts, SORT_NUMERIC);
        $rank = (int) ceil($requests * 0.99);
        foreach ($counts as $ms => $count) {
            $rank -= $count;
            if ($rank <= 0) {
                break;
            }
        }

        CLI::write(json_encode([
            'requests' => $requests,
            'invalid_lines' => $invalid,
            'http_5xx' => $errors,
            'http_429' => $limited,
            'non_5xx_percent' => round(100 * ($requests - $errors) / $requests, 5),
            'requests_per_second' => round($requests / max(1, $last - $first), 3),
            'p99_ms' => $ms > 120000 ? '>120000' : $ms,
        ], JSON_THROW_ON_ERROR));

        return $invalid === 0 ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
