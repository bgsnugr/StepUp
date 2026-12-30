<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::updateOrCreate(
            ['id_admin' => 1],
            [
                'nama_admin' => 'Administrator StepUp',
                'email' => 'admin@stepup.com',
                'password' => Hash::make('admin123'),
            ]
        );
    }
}
