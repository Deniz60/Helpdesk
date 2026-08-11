<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ---------------------------------------------------------------
        // Test Kullanıcıları
        // ---------------------------------------------------------------
        User::firstOrCreate(['email' => 'admin@helpdesk.test'], [
            'name'     => 'Admin User',
            'password' => Hash::make('password'),
            'role'     => UserRole::Admin,
        ]);

        User::firstOrCreate(['email' => 'agent@helpdesk.test'], [
            'name'     => 'Agent User',
            'password' => Hash::make('password'),
            'role'     => UserRole::Agent,
        ]);

        User::firstOrCreate(['email' => 'customer@helpdesk.test'], [
            'name'     => 'Customer User',
            'password' => Hash::make('password'),
            'role'     => UserRole::Customer,
        ]);

        // ---------------------------------------------------------------
        // Kategoriler
        // ---------------------------------------------------------------
        $categories = [
            ['name' => 'Teknik Destek',  'slug' => 'teknik-destek',  'description' => 'Yazılım ve donanım sorunları'],
            ['name' => 'Faturalama',     'slug' => 'faturalama',     'description' => 'Ödeme ve fatura sorunları'],
            ['name' => 'Hesap Yönetimi', 'slug' => 'hesap-yonetimi', 'description' => 'Hesap erişimi ve ayarları'],
            ['name' => 'Genel Bilgi',    'slug' => 'genel-bilgi',    'description' => 'Genel sorular ve bilgi talebi'],
            ['name' => 'Diğer',          'slug' => 'diger',          'description' => 'Diğer konular'],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
