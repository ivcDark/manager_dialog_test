<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

final class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Администратор', 'password' => 'password'],
        );

        User::query()->updateOrCreate(
            ['email' => 'maria@example.com'],
            ['name' => 'Мария Соколова', 'password' => 'password'],
        );

        User::query()->updateOrCreate(
            ['email' => 'dmitry@example.com'],
            ['name' => 'Дмитрий Орлов', 'password' => 'password'],
        );
    }
}
