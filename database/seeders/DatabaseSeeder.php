<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * テスト用ユーザーを登録する
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'ユーザー1',
                'email' => 'user1@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => 'ユーザー2',
                'email' => 'user2@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => 'ユーザー3',
                'email' => 'user3@example.com',
                'password' => 'password',
                'is_admin' => true,
            ],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrNew([
                'email' => $userData['email'],
            ]);

            $user->forceFill([
                'name' => $userData['name'],
                'password' => $userData['password'],
                'is_admin' => $userData['is_admin'],
                'email_verified_at' => now(),
            ]);

            $user->save();
        }
    }
}
