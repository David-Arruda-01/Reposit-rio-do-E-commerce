<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('admin.emails', []) as $email) {
            User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->update(['is_admin' => true]);
        }
    }
}
