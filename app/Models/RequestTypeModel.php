<?php

declare(strict_types=1);

namespace App\Models;

final class RequestTypeModel extends BaseIctModel
{
    protected $table = 'request_types';
    protected $useSoftDeletes = true;
    protected $allowedFields = ['label', 'form_fields'];

    public function choices(): array
    {
        return $this->catalog()['requestChoices'];
    }

    public function customTabs(): array
    {
        $tabs = [];
        foreach ($this->select('id, label')->where('form_key', null)->orderBy('id')->findAll() as $type) {
            $tabs['custom-' . $type['id']] = $type['label'];
        }

        return $tabs;
    }

    public function catalog(): array
    {
        $choices = [];
        $fields = [];
        foreach ($this->orderBy('id')->findAll() as $type) {
            $key = $type['form_key'] ?? 'custom-' . $type['id'];
            $choices[$key] = $type['label'];
            if ($type['form_key'] === null && ! empty($type['form_fields'])) {
                $fields[$key] = json_decode($type['form_fields'], true, 8, JSON_THROW_ON_ERROR);
            }
        }
        $choices['track'] = 'Request tracking';

        return ['requestChoices' => $choices, 'requestFields' => $fields];
    }

    public function customLabel(string $key): ?string
    {
        return $this->customType($key)['label'] ?? null;
    }

    public function customType(string $key): ?array
    {
        if (! preg_match('/^custom-([1-9][0-9]{0,9})$/D', $key, $matches)) {
            return null;
        }

        return $this->where('form_key', null)->find($matches[1]);
    }
}
