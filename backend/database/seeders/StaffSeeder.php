<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder {
    public function run(): void {
        User::forceCreate(['name' => 'Pegawai', 'email' => 'pegawai@laundry.test', 'password' => 'password', 'role' => 'pegawai']);
        User::forceCreate(['name' => 'Kurir Budi', 'email' => 'kurir@laundry.test', 'password' => 'password', 'role' => 'kurir']);
    }
}
