<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RegistrationLinkModel;
use App\Validation\PortalRules;
use DomainException;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use RuntimeException;

final class GoogleIdSheet
{
    public const MAX_EDITS = 500;
    public const MAX_PRINT_ROWS = 100;
    private const NON_NUMERIC = ['student_no', 'contact_no', 'contact_no_2', 'birthday', 'released_at', 'qr', 'status'];
    public const EDITABLE = [
        'first_name', 'middle_name', 'last_name', 'program_strand', 'year_level', 'section', 'contact_no', 'email',
    ];

    public function __construct(private readonly ClientInterface $http = new Client()) {}

    public function source(int $linkId, string $sheet, string $tab, ?int $campusId): array
    {
        $link = $this->window($linkId, $campusId);
        $sheet = trim($sheet);
        $tab = trim($tab);
        if (preg_match('~\Ahttps://docs\.google\.com/spreadsheets/(?:u/\d+/)?d/([a-zA-Z0-9_-]+)/?(?:edit|view|preview)?(?:[?#]\S*)?\z~D', $sheet, $parts)) {
            $sheet = $parts[1];
        }
        if ($sheet !== '' && ! GoogleFormLink::validId($sheet)) {
            throw new DomainException('Enter a Google Sheets URL or spreadsheet ID.');
        }
        if ($sheet === '' && ! GoogleFormLink::validId((string) $link['google_form_id'])) {
            throw new DomainException('Paste a spreadsheet link or configure the Google Form editor ID for this registration window.');
        }
        if (mb_strlen($tab) > 100 || preg_match('/[\x00-\x1f\x7f]/', $tab)) {
            throw new DomainException('Enter a worksheet name of up to 100 characters.');
        }

        return compact('linkId', 'sheet', 'tab');
    }

    public function preview(array $source, ?int $campusId, string $token, ?array &$tabs = null, ?array $printTarget = null): array
    {
        $link = $this->window($source['linkId'], $campusId);
        $id = $source['sheet'];
        if ($id === '') {
            $formId = (string) $link['google_form_id'];
            if (! GoogleFormLink::validId($formId)) {
                throw new DomainException('Check the Google Form editor ID for this registration window.');
            }
            $form = $this->get("https://forms.googleapis.com/v1/forms/{$formId}", ['fields' => 'linkedSheetId'], $token);
            $id = $form['linkedSheetId'] ?? '';
        }
        if (! is_string($id) || ! GoogleFormLink::validId($id)) {
            throw new DomainException('Link a response spreadsheet in Google Forms or enter a spreadsheet URL.');
        }

        $url = "https://sheets.googleapis.com/v4/spreadsheets/{$id}";
        $metadata = $this->get($url, ['fields' => 'properties(title),sheets(properties(sheetId,title,index,hidden,sheetType,gridProperties(columnCount)))'], $token);
        $title = is_string($metadata['properties']['title'] ?? null) ? $metadata['properties']['title'] : '';
        $tabs = $this->visibleTabs($metadata);
        if ($printTarget) {
            $source['tab'] = IdPrintStatus::printTab($printTarget, $link, $id, $tabs)
                ?? throw new DomainException('The printed ID is not in this spreadsheet.');
        }
        $tab = $source['tab'] === '' ? reset($tabs) : $source['tab'];
        $sheetId = array_search($tab, $tabs, true);
        if ($sheetId === false) {
            throw new DomainException('Worksheet not found. Choose one of the available worksheet tabs.');
        }
        $range = $this->tabPrefix($tab) . 'A1:Z';
        $result = $this->get($url . '/values/' . rawurlencode($range),
            ['valueRenderOption' => 'FORMATTED_VALUE', 'majorDimension' => 'ROWS'], $token);
        $values = $result['values'] ?? [];
        if (! is_array($values) || ! array_is_list($values) || ! $values) {
            throw new DomainException('The worksheet is empty or unreadable. Check the tab name and headings.');
        }
        foreach ($values as $cells) {
            if (! is_array($cells) || ! array_is_list($cells) || count($cells) > 26) {
                throw new RuntimeException('Invalid worksheet row.');
            }
            foreach ($cells as $cell) {
                if (! is_scalar($cell)) {
                    throw new RuntimeException('Invalid worksheet value.');
                }
            }
        }
        $rows = (new CompletedIdWorkbook())->fromGoogleValues($values, $columns);
        $selection = (new CompletedIdImport())->campusRows($rows, (int) $link['campus_id']);
        foreach (IdPrintStatus::invalidStudentNumberRows($selection['rows']) as $line => $_) {
            $selection['rows'][$line]['wrong_input'] = true;
        }
        $worksheetKeys = IdPrintStatus::worksheetKeys($link, $id, $sheetId);
        $nextColumn = max(array_map('count', $values));
        $properties = array_column(array_column($metadata['sheets'], 'properties'), null, 'sheetId');
        $columnCount = $properties[$sheetId]['gridProperties']['columnCount'] ?? 26;
        if (isset($columns['status'])) {
            IdPrintStatus::annotate($selection['rows'], $worksheetKeys);
        }
        $fingerprint = hash('sha256', serialize([
            $id, $source, $sheetId, $tab, $columns, $link['campus_id'], $link['school_year'], $link['release_date'], $selection,
        ]));

        // The first highlight can add STATUS while the grid stays open.
        $scopeColumns = array_diff_key($columns, ['status' => true]);
        $scope = hash('sha256', serialize([$source, $id, $sheetId, $tab, $scopeColumns, $link['campus_id'], $link['school_year'], $link['release_date']]));

        return $selection + compact('fingerprint', 'scope', 'link', 'tab', 'sheetId', 'columns', 'id', 'title',
            'worksheetKeys', 'nextColumn', 'columnCount');
    }

    private function visibleTabs(array $metadata): array
    {
        $ordered = [];
        foreach ($metadata['sheets'] ?? [] as $sheet) {
            $properties = $sheet['properties'] ?? [];
            if (! empty($properties['hidden']) || ($properties['sheetType'] ?? 'GRID') !== 'GRID') {
                continue;
            }
            if (! is_int($properties['sheetId'] ?? null) || ! is_int($properties['index'] ?? null)
                || ! is_string($properties['title'] ?? null) || $properties['title'] === '') {
                throw new RuntimeException('Invalid worksheet metadata.');
            }
            $ordered[$properties['index']] = $properties;
        }
        if (! $ordered) {
            throw new DomainException('This spreadsheet has no visible worksheets.');
        }
        ksort($ordered);

        return array_column($ordered, 'title', 'sheetId');
    }

    private function tabPrefix(string $tab): string
    {
        return "'" . str_replace("'", "''", $tab) . "'!";
    }

    public function editCell(
        array $source, ?int $campusId, string $token, string $expected, int $line, string $field, string $value
    ): void {
        $this->editCells($source, $campusId, $token, $expected, [compact('line', 'field', 'value')]);
    }

    public function editCells(array $source, ?int $campusId, string $token, string $expected, array $changes): void
    {
        $edits = $this->validatedEdits($changes);
        $current = $this->preview($source, $campusId, $token);
        if (! hash_equals($expected, $current['fingerprint'])) {
            throw new DomainException('The worksheet changed. Refresh and review the rows before editing.');
        }
        foreach ($edits as $line => $fields) {
            if (! isset($current['rows'][$line]) || array_diff_key($fields, $current['columns'] + ['status' => true])) {
                throw new DomainException("Row {$line} or a selected field is unavailable. Refresh the worksheet.");
            }
        }

        $statuses = IdPrintStatus::changes($changes, $current['rows']);
        $requests = [];
        if (! isset($current['columns']['status']) && ($statuses || array_column($edits, 'status'))) {
            $requests = $this->addStatusColumn($current, $token);
        }
        foreach ($statuses as $line => $status) {
            $color = array_search($status, IdPrintStatus::COLORS, true);
            [$fill, $fillMask] = IdSheetFormat::patch(['backgroundColor' => $color]);
            // Keep the other toolbar styles when generating the status label and fill.
            [$payload, $mask] = $edits[$line]['status'] ?? [$fill, []];
            $payload['userEnteredFormat']->backgroundColorStyle = $fill['userEnteredFormat']->backgroundColorStyle;
            $payload['userEnteredValue'] = $status === 'clear'
                ? null
                : ['stringValue' => IdPrintStatus::LABELS[$status]];
            $edits[$line]['status'] = [$payload, array_unique([...$mask, ...$fillMask, 'userEnteredValue'])];
        }
        foreach ($this->gridRows($current, array_keys($edits), 'userEnteredValue', $token) as $line => $cells) {
            $current['rows'][$line]['status'] ??= '';
            $this->verifyRow($current, $line, $cells, $edits[$line]);
            foreach ($edits[$line] as $field => [$payload, $mask]) {
                if (isset($payload['userEnteredValue']) && $field !== 'status') {
                    $current['rows'][$line][$field] = $payload['userEnteredValue']['stringValue'];
                }
                $requests[] = ['updateCells' => [
                    'start' => ['sheetId' => $current['sheetId'], 'rowIndex' => $line - 1,
                        'columnIndex' => $current['columns'][$field]],
                    'rows' => [['values' => [$payload]]],
                    'fields' => implode(',', $mask),
                ]];
            }
        }

        $url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $current['id'];
        $write = fn () => $this->writeBatch($url, $token, $current['id'], $requests);
        if ($statuses) {
            IdPrintStatus::save($current, $statuses, (int) auth()->id(), $write);
        } else {
            $write();
        }
    }

    private function addStatusColumn(array &$current, string $token): array
    {
        $index = $current['nextColumn'];
        if ($index >= 26) {
            throw new DomainException('Add a STATUS heading within columns A through Z and refresh the worksheet.');
        }
        $requests = [];
        if ($index >= $current['columnCount']) {
            $requests[] = ['appendDimension' => ['sheetId' => $current['sheetId'], 'dimension' => 'COLUMNS', 'length' => 1]];
        } else {
            // A formula returning an empty string can be invisible in the formatted roster.
            $letter = chr(65 + $index);
            $range = $this->tabPrefix($current['tab']) . "{$letter}:{$letter}";
            $check = $this->get('https://sheets.googleapis.com/v4/spreadsheets/' . $current['id'] . '/values/'
                . rawurlencode($range), ['valueRenderOption' => 'FORMULA'], $token);
            if (! isset($check['range']) || ! empty($check['values'])) {
                throw new DomainException('No empty status column was confirmed. Add a STATUS heading and refresh.');
            }
        }
        $current['columns']['status'] = $index;
        $requests[] = ['updateCells' => [
            'start' => ['sheetId' => $current['sheetId'], 'rowIndex' => 0, 'columnIndex' => $index],
            'rows' => [['values' => [['userEnteredValue' => ['stringValue' => 'STATUS']]]]],
            'fields' => 'userEnteredValue',
        ]];

        return $requests;
    }

    public function visibleFormats(array $current, array $lines, string $token): array
    {
        $lines = array_keys(array_intersect_key($current['rows'], array_flip($lines)));
        $formats = [];
        foreach ($this->gridRows($current, $lines, IdSheetFormat::READ_FIELDS, $token) as $line => $cells) {
            foreach (['campus', 'student_no'] as $key) {
                if (trim((string) ($cells[$current['columns'][$key]]['formattedValue'] ?? '')) !== $current['rows'][$line][$key]) {
                    continue 2;
                }
            }
            foreach ($current['columns'] as $field => $column) {
                $format = IdSheetFormat::read($cells[$column]['effectiveFormat'] ?? []);
                // The formatted roster may show a rounded percentage or currency amount.
                $numeric = $cells[$column]['effectiveValue']['numberValue'] ?? null;
                if (isset($format['number']) && (is_int($numeric) || is_float($numeric))
                    && ! in_array($field, self::NON_NUMERIC, true)) {
                    $format['rawNumber'] = (string) $numeric;
                    $format['formattedNumber'] = $current['rows'][$line][$field];
                }
                if ($format) {
                    $formats[$line][$field] = $format;
                }
            }
        }

        return $formats;
    }

    private function gridRows(array $current, array $lines, string $fields, string $token): \Generator
    {
        $url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $current['id'];
        $prefix = $this->tabPrefix($current['tab']);
        // Bound both the encoded URL and the response size for sparse, filtered rows.
        $chunkSize = max(1, min(100, intdiv(6000, strlen(rawurlencode($prefix)) + 32)));
        foreach (array_chunk($lines, $chunkSize) as $chunk) {
            $ranges = array_map(static fn ($line) => "{$prefix}A{$line}:Z{$line}", $chunk);
            $grid = $this->get($url, \GuzzleHttp\Psr7\Query::build([
                'ranges' => $ranges,
                'fields' => "sheets(properties(sheetId),data(startRow,rowData(values(formattedValue,{$fields}))))",
            ]), $token);
            $sheet = $grid['sheets'][0] ?? [];
            if (($sheet['properties']['sheetId'] ?? null) !== $current['sheetId'] || ! is_array($sheet['data'] ?? null)) {
                throw new DomainException('Could not verify the worksheet. Refresh and retry.');
            }
            $data = array_column($sheet['data'], null, 'startRow');
            foreach ($chunk as $line) {
                $block = $data[$line - 1] ?? [];
                $cells = $block['rowData'][0]['values'] ?? null;
                if (($block['startRow'] ?? null) !== $line - 1 || ! is_array($cells) || ! array_is_list($cells)) {
                    throw new DomainException("Could not verify row {$line}. Refresh and retry.");
                }
                yield $line => $cells;
            }
        }
    }

    private function validatedEdits(array $changes): array
    {
        // A full page of legend fills can exceed the normal edit limit. Bound it to the A-Z grid.
        $largeFill = count($changes) > self::MAX_EDITS;
        if (! array_is_list($changes) || ! $changes || count($changes) > self::MAX_PRINT_ROWS * 26) {
            throw new DomainException('Save between 1 and ' . self::MAX_EDITS . ' changes at a time.');
        }
        $edits = [];
        $validator = service('validation');
        foreach ($changes as $change) {
            $line = $change['line'] ?? null;
            $field = $change['field'] ?? null;
            $value = $change['value'] ?? null;
            if (! is_int($line) || $line < 2 || $line > CompletedIdWorkbook::MAX_ROWS + 1
                || ! is_string($field) || isset($edits[$line][$field]) || ! is_array($change)
                || (array_key_exists('format', $change) && ! is_array($change['format']))) {
                throw new DomainException('Choose distinct, editable student details.');
            }
            $format = $change['format'] ?? [];
            if (array_key_exists('number', $format) && in_array($field, self::NON_NUMERIC, true)) {
                throw new DomainException('Number formatting is unavailable for IDs, phone numbers, dates and status.');
            }
            [$payload, $mask] = $format ? IdSheetFormat::patch($format) : [[], []];
            if ($largeFill && (array_key_exists('value', $change) || count($mask) !== 1
                || ! isset(IdPrintStatus::COLORS[strtolower($change['format']['backgroundColor'] ?? '')])
                || (! isset($edits[$line]) && count($edits) >= self::MAX_PRINT_ROWS))) {
                throw new DomainException('Save up to 500 edited cells or 100 rows of print colors at once.');
            }
            if (array_key_exists('value', $change)) {
                if (! in_array($field, self::EDITABLE, true) || ! is_string($value)) {
                    throw new DomainException('Choose an editable student detail.');
                }
                $validator->reset()->setRules([$field => PortalRules::STUDENT[$field]]);
                if (! mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x1f\x7f]/', $value)
                    || ! $validator->run([$field => trim($value)])) {
                    $label = str_replace('_', ' ', $field);
                    throw new DomainException("Check the format and length of {$label} on row {$line}.");
                }
                $payload['userEnteredValue'] = ['stringValue' => trim($value)];
                $mask[] = 'userEnteredValue';
            }
            if (! $mask) {
                throw new DomainException('Choose a value or format to change.');
            }
            $edits[$line][$field] = [$payload, $mask];
        }

        return $edits;
    }

    private function verifyRow(array $current, int $line, array $cells, array $fields): void
    {
        $record = $current['rows'][$line];
        foreach (['campus', 'student_no'] as $key) {
            $identity = trim((string) ($cells[$current['columns'][$key]]['formattedValue'] ?? ''));
            if ($identity === '' || $identity !== $record[$key]) {
                throw new DomainException("The student or campus changed on row {$line}. Refresh and retry.");
            }
        }
        $workbook = new CompletedIdWorkbook();
        foreach (array_keys($fields) as $field) {
            $column = $current['columns'][$field];
            $cell = $cells[$column] ?? [];
            $address = chr(65 + $column) . $line;
            if ($workbook->normalizedValue($cell['formattedValue'] ?? '', $field) !== $record[$field]) {
                throw new DomainException("Cell {$address} changed. Refresh the worksheet and retry.");
            }
            if (isset($fields[$field][0]['userEnteredValue']) && (isset($cell['userEnteredValue']['formulaValue'])
                || (! isset($cell['userEnteredValue']) && isset($cell['formattedValue'])))) {
                throw new DomainException("Cell {$address} is calculated. Revert that change before saving.");
            }
        }
    }

    private function writeBatch(string $url, string $token, string $id, array $requests): void
    {
        $response = $this->http->request('POST', $url . ':batchUpdate', [
            'headers' => ['Authorization' => 'Bearer ' . $token],
            'json' => ['requests' => $requests],
            'timeout' => 12, 'connect_timeout' => 3, 'allow_redirects' => false, 'http_errors' => false,
        ]);
        if ($response->getStatusCode() === 401) {
            (new GoogleIdAccess())->clearAccessToken();
            throw new DomainException('Google access expired. Refresh the worksheet before trying again.', 401);
        }
        if ($response->getStatusCode() === 403) {
            throw new DomainException('Google denied the change. Check Editor access and protected ranges.');
        }
        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException('Unconfirmed Google Sheets update.');
        }
        $result = json_decode((string) $response->getBody(), true, 12, JSON_THROW_ON_ERROR);
        if (($result['spreadsheetId'] ?? null) !== $id || ! is_array($result['replies'] ?? null)
            || count($result['replies']) !== count($requests)) {
            throw new RuntimeException('Invalid Google Sheets update response.');
        }
    }

    private function window(int $linkId, ?int $campusId): array
    {
        $link = (new RegistrationLinkModel())->find($linkId);
        if (! $link || ($campusId !== null && (int) $link['campus_id'] !== $campusId)) {
            throw new DomainException('Choose an available registration window for your campus.');
        }

        return $link;
    }

    private function get(string $url, array|string $query, string $token): array
    {
        for ($attempt = 0; $attempt < 2; ++$attempt) {
            if ($attempt > 0) {
                usleep(250000);
            }
            try {
                $response = $this->http->request('GET', $url, [
                    'headers' => ['Authorization' => 'Bearer ' . $token],
                    'query' => $query, 'timeout' => 6, 'connect_timeout' => 3,
                    'allow_redirects' => false, 'http_errors' => false,
                    'progress' => static function ($total, $downloaded): void {
                        if (max($total, $downloaded) > 6 * 1024 * 1024) {
                            throw new DomainException('Use a smaller sheet with up to 2,500 rows and 6 MB of data.');
                        }
                    },
                ]);
            } catch (ConnectException) {
                continue;
            }
            $status = $response->getStatusCode();
            if ($status === 200) {
                $data = json_decode((string) $response->getBody(), true, 20, JSON_THROW_ON_ERROR);
                if (! is_array($data)) {
                    throw new RuntimeException('Invalid Google response.');
                }

                return $data;
            }
            if ($status === 401) {
                (new GoogleIdAccess())->clearAccessToken();
                throw new DomainException('Google access expired. Refresh the worksheet to try again.', 401);
            }
            if (! in_array($status, [500, 502, 503, 504], true) || $response->hasHeader('Retry-After')) {
                break;
            }
        }

        throw new DomainException('Could not read Google data. Check the APIs, account sharing, spreadsheet link and tab name, then retry.');
    }
}
