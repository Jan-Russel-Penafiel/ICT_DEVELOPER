<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SettingModel;

final class SettingsService
{
    public function __construct(private readonly SettingModel $settings = new SettingModel()) {}

    public function settings(): array { $settings=[]; foreach ($this->settings->findAll() as $row) $settings[$row['key']] = $row['value']; return $settings; }
    public function saveSettings(array $data): void { foreach (['replacement_fee','release_offset_months','email_domain'] as $key) $this->settings->save(['key'=>$key,'value'=>trim((string) $data[$key]),'updated_at'=>date('Y-m-d H:i:s')]); }
}
