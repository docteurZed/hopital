<?php

namespace Database\Seeders;

use App\Models\AccountingAccount;
use Illuminate\Database\Seeder;

class AccountingSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['411', 'Créances patients et assureurs', 'asset'],
            ['512', 'Caisse espèces', 'asset'],
            ['514', 'Mobile money', 'asset'],
            ['521', 'Banque', 'asset'],
            ['706', 'Prestations de soins', 'revenue'],
        ] as [$code, $name, $type]) {
            AccountingAccount::query()->updateOrCreate(['code' => $code], ['name' => $name, 'type' => $type, 'is_active' => true]);
        }
    }
}