<?php
namespace Database\Seeders;
use App\Models\Laundry;
use Illuminate\Database\Seeder;

class LaundrySeeder extends Seeder {
    public function run(): void {
        // Koordinat perkiraan di Surabaya. Ganti dengan lokasi laundry sebenarnya
        // (Google Maps: klik kanan di lokasi, lalu klik angka koordinat untuk menyalin).
        $data = [
            ['Bersih Kilat Laundry', 'Jl. Tunjungan No. 10, Surabaya',      '081200000001', -7.2634, 112.7378, 7000],
            ['Wangi Segar Laundry',  'Jl. Basuki Rahmat No. 25, Surabaya',  '081200000002', -7.2655, 112.7420, 6500],
            ['Cuci Cepat Laundry',   'Jl. Pemuda No. 5, Surabaya',          '081200000003', -7.2640, 112.7470, 8000],
        ];
        foreach ($data as [$n, $a, $p, $lat, $lng, $price]) {
            Laundry::create(['name' => $n, 'address' => $a, 'phone' => $p, 'latitude' => $lat, 'longitude' => $lng, 'price_per_kg' => $price]);
        }
    }
}