<?php

namespace App\Services;

use App\Models\StoreSetting;

class StoreSettings
{
    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return StoreSetting::query()
            ->get(['key', 'value'])
            ->mapWithKeys(fn (StoreSetting $setting): array => [$setting->key => $setting->value])
            ->all();
    }

    /**
     * @param  array<string, string>  $values
     */
    public function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $setting = StoreSetting::query()->firstOrNew(['key' => $key]);
            $setting->value = $value;
            $setting->save();
        }
    }
}
