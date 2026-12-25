<?php

declare(strict_types=1);

namespace App\Commands;

use App\Models\TaskAssignmentModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class PerformanceExplain extends BaseCommand
{
    protected $group = 'Operations';
    protected $name = 'performance:explain';
    protected $description = 'Show MySQL query plans for representative portal reads without returning records.';

    public function run(array $params): int
    {
        $db = db_connect();
        if ($db->DBDriver !== 'MySQLi') {
            CLI::error('This report requires MySQL or MariaDB.');

            return EXIT_ERROR;
        }

        [$start, $end] = TaskAssignmentModel::assignmentPeriod((int) date('Y'), (int) date('m'));
        $queries = [
            'Assignment visibility' => $db->table('task_assignments')->select('request_id')
                ->where('request_type', 'id_request')->where('deleted_at', null)
                ->where('assigned_to_user_id', 1)->where('assignment_stage', 'staff'),
            'Monthly monitoring' => $db->table('task_assignments')
                ->where('assigned_to_user_id', 1)->where('assignment_stage', 'staff')->where('deleted_at', null)
                ->where('assigned_at >=', $start)->where('assigned_at <', $end)->orderBy('assigned_at', 'DESC'),
            'Replacement search' => $db->table('id_requests')->select('id, reference_no, status, created_at')
                ->where('type', 'replacement')->where('deleted_at', null)->orderBy('created_at', 'DESC')->limit(20),
            'Email search' => $db->table('institutional_email_requests')->select('id, request_no, status, created_at')
                ->where('deleted_at', null)->orderBy('created_at', 'DESC')->limit(20),
        ];
        foreach ($queries as $label => $query) {
            $result = $db->query('EXPLAIN ' . $query->getCompiledSelect());
            if ($result === false) {
                CLI::error('Unable to explain ' . $label);

                return EXIT_ERROR;
            }
            foreach ($result->getResultArray() as $plan) {
                CLI::write(sprintf('%s | %s | key=%s | estimated rows=%s | %s', $label, $plan['type'],
                    $plan['key'] ?? 'none', $plan['rows'] ?? '?', $plan['Extra'] ?? ''));
            }
        }

        return EXIT_SUCCESS;
    }
}
