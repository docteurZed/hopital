<?php

namespace App\Services\Admin;

use App\Models\Setting;
use Illuminate\Support\Collection;

class SettingService
{
    public function getAll(): Collection
    {
        return Setting::all();
    }

    public function update(array $data, Setting $setting): Setting
    {
        $setting->update($data);

        return $setting->fresh();
    }
}
