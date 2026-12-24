<?php

declare(strict_types=1);

namespace App\Validation;

final class PortalRules
{
    public const REQUESTER = ['account_email' => 'required|max_length[254]|valid_email|requesterEmail'];

    public const STUDENT = [
        'student_no' => 'required|max_length[50]|studentNumber',
        'first_name' => 'required|max_length[80]|personName',
        'last_name' => 'required|max_length[80]|personName',
        'middle_name' => 'permit_empty|max_length[80]|personName',
        'program_strand' => 'required|max_length[120]',
        'year_level' => 'required|max_length[30]',
        'section' => 'required|max_length[50]',
        'contact_no' => 'required|max_length[30]|phoneNumber',
        'email' => 'permit_empty|valid_email|max_length[160]',
    ];

    public const RESET = [
        'student_no' => 'required|max_length[50]|studentNumber',
        'requester_name' => 'required|max_length[160]|personName',
        'contact' => 'required|max_length[160]|emailOrPhone',
    ];

    public const LINK = [
        'google_form_url' => 'permit_empty|max_length[512]',
        'google_form_id' => 'permit_empty|max_length[512]',
        'campus_id' => 'required|is_natural_no_zero',
        'school_year' => 'required|max_length[20]|schoolYear',
        'opens_at' => 'required|valid_date[Y-m-d\TH:i]',
        'closes_at' => 'required|valid_date[Y-m-d\TH:i]',
        'release_date' => 'required|valid_date[Y-m-d]',
    ];

    private const SERVICE = [
        'office' => 'required|max_length[160]',
        'client_name' => 'required|max_length[160]|personName',
        'contact_number' => 'required|max_length[30]|phoneNumber',
        'service_description' => 'required|max_length[2000]',
        'is_priority' => 'permit_empty|in_list[0,1]',
        'schedule' => 'permit_empty|max_length[255]',
    ];

    public const EMAIL_REQUEST = self::SERVICE + [
        'institutional_email' => 'required|valid_email|max_length[190]',
    ];

    public const REPAIR = self::SERVICE + [
        'service_type_network' => 'permit_empty|in_list[1]',
        'service_type_hardware' => 'permit_empty|in_list[1]',
        'service_type_software' => 'permit_empty|in_list[1]',
        'service_type_it_assistance' => 'permit_empty|in_list[1]',
        'service_type_others' => 'permit_empty|in_list[1]',
        'service_type_others_specify' => 'permit_empty|max_length[255]',
    ];

    public static function validId(mixed $value): bool
    {
        return (is_int($value) || is_string($value)) && ctype_digit((string) $value)
            && (int) $value > 0 && (int) $value <= 4294967295;
    }

    public function requesterEmail(mixed $value, ?string &$error = null): bool
    {
        $error = 'Use your SKSU institutional email address ending in @sksu.edu.ph.';

        return is_string($value) && str_ends_with(strtolower($value), '@sksu.edu.ph');
    }

    public function personName(mixed $value, ?string &$error = null): bool
    {
        $error = 'Enter a name using letters, spaces, apostrophes, periods or hyphens.';

        return is_string($value) && preg_match("/^(?=.*\p{L})[\p{L}\p{M}\p{Zs}.'’ʼ‐‑-]+$/uD", $value) === 1;
    }

    public function studentNumber(mixed $value, ?string &$error = null): bool
    {
        $error = 'Enter a student number using letters, digits, periods, spaces, slashes, underscores or hyphens.';

        return is_string($value) && preg_match('~^(?=.*[0-9])[a-zA-Z0-9][a-zA-Z0-9 ./_-]*$~D', trim($value)) === 1;
    }

    public function phoneNumber(mixed $value, ?string &$error = null): bool
    {
        $error = 'Enter a phone number with 3 to 15 digits, including the area or country code if applicable.';
        if (! is_string($value) || strlen($value) > 30) {
            return false;
        }
        $digits = preg_replace('/\D/', '', $value);

        return strlen($digits) >= 3 && strlen($digits) <= 15
            && preg_match('/^\+?(?:\([0-9]+\)|[0-9])(?:[ .-]?(?:\([0-9]+\)|[0-9]))*$/D', trim($value)) === 1;
    }

    public function emailOrPhone(mixed $value, ?string &$error = null): bool
    {
        $error = 'Enter a valid contact email address or phone number.';

        return is_string($value) && (filter_var(trim($value), FILTER_VALIDATE_EMAIL) !== false || $this->phoneNumber($value));
    }

    public function schoolYear(mixed $value, ?string &$error = null): bool
    {
        $error = 'Enter a school year such as 2026 or 2026-2027.';

        return is_string($value) && preg_match('/^([1-9]\d{3})(?: *[-–\/] *([1-9]\d{3}))?$/uD', trim($value), $years) === 1
            && (int) $years[1] < 9999 && (! isset($years[2]) || (int) $years[2] === (int) $years[1] + 1);
    }

    public function moneyAmount(mixed $value, ?string &$error = null): bool
    {
        $error = 'Enter an amount from 0 to 99,999,999.99 with up to two decimal places.';

        return (is_string($value) || is_int($value)) && preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', (string) $value) === 1;
    }

    public function emailDomain(mixed $value, ?string &$error = null): bool
    {
        $error = 'Enter an email domain such as sksu.edu.ph, without @ or a URL.';

        return is_string($value) && str_contains($value, '.') && ! str_ends_with($value, '.')
            && filter_var('user@' . $value, FILTER_VALIDATE_EMAIL) !== false
            && filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
