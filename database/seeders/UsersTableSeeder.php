<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsersTableSeeder extends Seeder
{
    /**
     * İlk yönetici: .env ADMIN_EMAIL / ADMIN_PASSWORD. Şifre verilmezse rastgele üretilir ve konsola yazılır.
     * Kullanıcı zaten varsa dokunulmaz (panelden değiştirilen şifre ezilmez).
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@reiskenet.com.tr');
        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $password = (string) env('ADMIN_PASSWORD', '');
        $generated = $password === '';
        if ($generated) {
            $password = Str::password(16, symbols: false);
        }

        User::query()->insert([
            'user_name' => 'Yönetici',
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'owner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->command?->info("Yönetici: {$email}".($generated ? " · şifre: {$password} (ilk girişte değiştirin)" : ''));
    }
}
