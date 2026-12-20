<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RequestTypeModel;
use DomainException;
use InvalidArgumentException;

final class ServiceRequestForm
{
    private function __construct(
        public readonly array $data,
        public readonly ?int $typeId = null,
        public readonly array $answers = [],
    ) {}

    public static function categoryError(array $data): ?string
    {
        if (! empty($data['service_type_others'])) {
            return trim((string) ($data['service_type_others_specify'] ?? '')) === ''
                ? 'Specify the other type of service.' : null;
        }

        foreach (['network', 'hardware', 'software', 'it_assistance'] as $category) {
            if (! empty($data['service_type_' . $category])) {
                return null;
            }
        }

        return 'Please select at least one type of service.';
    }

    public static function fromInput(array $data): self
    {
        $key = $data['form_type'] ?? 'repair';
        unset($data['request_type_id'], $data['custom_answers']);
        if ($key === 'repair') {
            if (empty($data['service_type_others'])) {
                unset($data['service_type_others_specify']);
            }
            return new self($data);
        }

        $type = is_string($key) ? (new RequestTypeModel())->customType($key) : null;
        if ($type === null) {
            throw new InvalidArgumentException('This request type is unavailable. Select another request.');
        }

        $fields = json_decode($type['form_fields'] ?? '[]', true, 8, JSON_THROW_ON_ERROR);
        if (($data['field_version'] ?? '') !== RequestFields::version($fields)) {
            throw new DomainException('The questions for this request changed. Review the updated form and submit again.');
        }
        $answers = RequestFields::answers($fields, $data['answers'][$key] ?? []);
        foreach (['network', 'hardware', 'software', 'it_assistance'] as $category) {
            unset($data['service_type_' . $category]);
        }
        $data['service_type_others'] = '1';
        $data['service_type_others_specify'] = $type['label'];

        return new self($data, (int) $type['id'], $answers);
    }
}
