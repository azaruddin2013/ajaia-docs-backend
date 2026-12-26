<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'azharowner@ajaia.io'],
            [
                'name' => 'Document Owner',
                'password' => Hash::make('admin'),
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'azhareditor@ajaia.io'],
            [
                'name' => 'Document Editor',
                'password' => Hash::make('admin'),
                'email_verified_at' => now(),
            ]
        );
    }
}
