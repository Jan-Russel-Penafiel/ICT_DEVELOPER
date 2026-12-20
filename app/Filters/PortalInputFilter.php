<?php

declare(strict_types=1);

namespace App\Filters;

use App\Validation\PortalRules;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Reject malformed values before request data is cast, logged or flashed to the session. */
final class PortalInputFilter implements FilterInterface
{
    private const STRUCTURED = ['answers', 'fields', 'history', 'request_ids'];
    private const MULTILINE = ['service_description', 'assessment', 'reason', 'assignment_notes', 'routing_notes', 'question', 'query'];
    private const FLAGS = [
        'service_type_network', 'service_type_hardware', 'service_type_software',
        'service_type_it_assistance', 'service_type_others', 'is_priority',
    ];
    private const IDS = [
        'student_id', 'registration_link_id', 'campus_id', 'supervisor_user_id', 'user_id',
        'request_id', 'assigned_to_user_id', 'task_assignment_id', 'route_to_user_id',
    ];

    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if (! $request instanceof IncomingRequest) {
            return null;
        }

        $query = $request->getGet();
        // Activity logs already ignore individual malformed filters and clamp pagination.
        if ($request->is('get') && preg_match('~^(staff|client)/activity-logs(?:/export)?$~D', trim($request->getPath(), '/'))) {
            helper('activity_log');
            $filters = activity_log_filters($query);
            $message = isset($filters['date_from'], $filters['date_to']) && $filters['date_from'] > $filters['date_to']
                ? 'The end date must be on or after the start date.' : null;
        } else {
            $message = $this->checkFields($query, true) ?? $this->checkQuery($query);
        }

        if ($message === null && $request->is('post')) {
            try {
                $data = $request->is('json') ? $request->getJSON(true) : $request->getPost();
                $message = is_array($data) ? $this->checkFields($data, false) : 'Invalid request data.';
            } catch (HTTPException) {
                $message = 'Invalid JSON request.';
            }
        }
        if ($message === null) {
            return null;
        }

        if ($request->isAJAX() || $request->is('json')) {
            return service('response')->setStatusCode(422)->setJSON(['success' => false, 'message' => $message]);
        }
        if ($request->is('post')) {
            return redirect()->back()->with('error', $message);
        }

        return service('response')->setStatusCode(400)->setContentType('text/plain')->setBody($message);
    }

    private function checkFields(array $fields, bool $query): ?string
    {
        foreach ($fields as $key => $value) {
            // Catalog answers, conversation history and bulk lists have their own nested validators.
            if (! $query && in_array($key, self::STRUCTURED, true) && is_array($value)) {
                continue;
            }
            $numeric = $query || in_array($key, self::IDS, true) || in_array($key, self::FLAGS, true) || $key === 'days';
            if (! is_string($value) && ! ($numeric && is_int($value))) {
                return 'Invalid field format. Check the form and try again.';
            }
            $value = (string) $value;
            if (! mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)
                || (! in_array($key, self::MULTILINE, true) && preg_match('/[\r\n\t]/', $value))) {
                return 'Remove unsupported characters or line breaks and try again.';
            }
            if ($value !== '' && preg_match('/^[\p{Z}\s\p{Cf}]+$/uD', $value)) {
                return 'Enter a value instead of only spaces.';
            }
            if (in_array($key, self::IDS, true) && $value !== '' && ! PortalRules::validId($value)) {
                return 'Choose a valid record from the list.';
            }
            if ($key === 'ref' && (strlen(trim($value)) > 32 || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)+$/iD', trim($value)))) {
                return 'Enter a reference number of up to 32 characters, including the hyphens.';
            }
            if ($key === 'remember' && ! in_array($value, ['0', '1'], true)) {
                return 'Choose a valid sign-in option.';
            }
        }

        return null;
    }

    private function checkQuery(array $query): ?string
    {
        foreach (['page', 'limit'] as $field) {
            if (isset($query[$field]) && ! PortalRules::validId($query[$field])) {
                return 'Enter a positive page number or limit.';
            }
        }
        $month = (string) ($query['month'] ?? '');
        $year = (string) ($query['year'] ?? '');
        if (($month !== '' && ! preg_match('/^(?:0?[1-9]|1[0-2])$/D', $month))
            || ($year !== '' && ! preg_match('/^[1-9]\d{3}$/D', $year))) {
            return 'Choose a valid month and year.';
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
    }
}
