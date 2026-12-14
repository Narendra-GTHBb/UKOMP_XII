<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\TripAnnouncement;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data di seeder ini adalah data demo dengan password contoh.
        // Jangan pernah menjalankannya di production.
        if (app()->isProduction()) {
            return;
        }

        // 1. Akun Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@opentrip.test'],
            [
                'name' => 'Admin OpenTrip',
                'password' => Hash::make('password123'),
                'phone' => '081234567890',
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // 2. Akun User Demo
        $user1 = User::firstOrCreate(
            ['email' => 'peserta@opentrip.test'],
            [
                'name' => 'Rina Wulandari',
                'password' => Hash::make('password123'),
                'phone' => '089876543210',
                'role' => 'user',
                'is_active' => true,
            ]
        );

        $user2 = User::firstOrCreate(
            ['email' => 'ahmad@opentrip.test'],
            [
                'name' => 'Ahmad Fauzi',
                'password' => null,
                'phone' => '081234567801',
                'role' => 'user',
                'is_active' => true,
            ]
        );

        $user3 = User::firstOrCreate(
            ['email' => 'narendraamurtiwijaya@gmail.com'],
            [
                'name' => 'Narendra Murti Wijaya',
                'password' => Hash::make('password123'),
                'phone' => '081234567899',
                'google_id' => '109283746501928374650',
                'role' => 'user',
                'is_active' => true,
            ]
        );

        // 3. Kategori Trip
        $gunung = Category::firstOrCreate(['slug' => 'gunung'], ['name' => 'Gunung']);
        $pantai = Category::firstOrCreate(['slug' => 'pantai'], ['name' => 'Pantai']);
        $budaya = Category::firstOrCreate(['slug' => 'kota-budaya'], ['name' => 'Kota & Budaya']);
        $lainnya = Category::firstOrCreate(['slug' => 'lainnya'], ['name' => 'Lainnya']);

        // 4. Trip Packages (Beragam status dan kondisi kuota)
        $tripBromo = TripPackage::updateOrCreate(
            ['slug' => 'bromo-sunrise-adventure'],
            [
                'category_id' => $gunung->id,
                'title' => 'Bromo Sunrise Adventure 2H1M',
                'destination' => 'Taman Nasional Bromo Tengger Semeru, Jawa Timur',
                'description' => 'Jelajahi keindahan sunrise Bromo dari Penanjakan 1, kawah aktif, pasir berbisik, dan bukit teletubbies dengan jeep 4x4.',
                'itinerary' => "Hari 1: Kumpul di Stasiun Malang pukul 23:00 WIB, briefing, perjalanan menuju Bromo.\nHari 2: Sunrise di Penanjakan 1, eksplor kawah Bromo, Pasir Berbisik, Savana, kembali ke Malang pukul 13:00 WIB.",
                'departure_date' => now()->addDays(7)->toDateString(),
                'departure_time' => '23:00:00',
                'return_date' => now()->addDays(8)->toDateString(),
                'return_time' => '13:00:00',
                'price' => 450000.00,
                'quota' => 15,
                'cover_image' => 'https://images.unsplash.com/photo-1588668214407-6ea9a6d8c272?auto=format&fit=crop&w=800&q=80',
                'meeting_point' => 'Stasiun Malang Kota Baru',
                'meeting_time' => '23:00:00',
                'bring_list' => 'Jaket tebal, sarung tangan, kupluk/beanie, obat-obatan pribadi, masker, pakaian ganti.',
                'pic_name' => 'Budi Santoso',
                'pic_phone' => '081233445566',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/demo-bromo-trip',
                'status' => 'dibuka',
                'is_published' => true,
                'created_by' => $admin->id,
            ]
        );

        $tripKarimun = TripPackage::updateOrCreate(
            ['slug' => 'pesona-pantai-karimunjawa'],
            [
                'category_id' => $pantai->id,
                'title' => 'Eksotisme Laut Karimunjawa 3H2M',
                'destination' => 'Kepulauan Karimunjawa, Jepara',
                'description' => 'Snorkeling di spot terumbu karang terbaik, berenang bersama hiu jinak, dan menikmati sunset di Pantai Tanjung Gelam.',
                'itinerary' => "Hari 1: Kumpul di Pelabuhan Kartini Jepara, menyeberang ke Karimunjawa, check-in homestay.\nHari 2: Snorkeling di Pulau Menjangan Kecil, makan siang ikan bakar di pantai, penangkaran hiu.\nHari 3: Sunset di bukit Love, belanja suvenir, menyeberang kembali ke Jepara.",
                'departure_date' => now()->addDays(14)->toDateString(),
                'departure_time' => '07:30:00',
                'return_date' => now()->addDays(16)->toDateString(),
                'return_time' => '16:00:00',
                'price' => 850000.00,
                'quota' => 20,
                'cover_image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
                'meeting_point' => 'Pelabuhan Kartini, Jepara',
                'meeting_time' => '07:30:00',
                'bring_list' => 'Baju renang, kacamata hitam, sunscreen, kamera waterproof, sandal gunung, dry bag.',
                'pic_name' => 'Dewi Lestari',
                'pic_phone' => '081299887766',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/demo-karimun-trip',
                'status' => 'dibuka',
                'is_published' => true,
                'created_by' => $admin->id,
            ]
        );

        $tripJogja = TripPackage::updateOrCreate(
            ['slug' => 'heritage-walk-jogja-culture'],
            [
                'category_id' => $budaya->id,
                'title' => 'Jogja Heritage & Culinary Walk',
                'destination' => 'Kota Yogyakarta',
                'description' => 'Susuri gang-gang bersejarah Kotagede, nikmati kuliner malam Malioboro, dan pelajari arsitektur Keraton Yogyakarta.',
                'itinerary' => "Hari 1: Kumpul di Stasiun Tugu, eksplor Tamansari dan Keraton, makan malam gudeg legendaris.\nHari 2: Menjelajahi sentra perak Kotagede, sunset di Candi Ijo, tour selesai.",
                'departure_date' => now()->addDays(21)->toDateString(),
                'departure_time' => '08:00:00',
                'return_date' => now()->addDays(22)->toDateString(),
                'return_time' => '18:00:00',
                'price' => 320000.00,
                'quota' => 12,
                'cover_image' => 'https://images.unsplash.com/photo-1596402184320-417e7178b2cd?auto=format&fit=crop&w=800&q=80',
                'meeting_point' => 'Pintu Keluar Stasiun Tugu Yogyakarta',
                'meeting_time' => '08:00:00',
                'bring_list' => 'Sepatu jalan yang nyaman, topi/payung, botol minum, kamera/HP dengan memori cukup.',
                'pic_name' => 'Dimas Prasetyo',
                'pic_phone' => '081377889900',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/demo-jogja-trip',
                'status' => 'dibuka',
                'is_published' => true,
                'created_by' => $admin->id,
            ]
        );

        // 5. Trip Selesai & Dibatalkan (Untuk kelengkapan demo admin)
        TripPackage::updateOrCreate(
            ['slug' => 'pendakian-gunung-prau-dieng'],
            [
                'category_id' => $gunung->id,
                'title' => 'Golden Sunrise Gunung Prau via Patakbanteng',
                'destination' => 'Dataran Tinggi Dieng, Wonosobo',
                'description' => 'Menikmati golden sunrise terbaik se-Asia Tenggara dengan view Gunung Sindoro & Sumbing.',
                'itinerary' => "Hari 1: Kumpul di Basecamp Patakbanteng Dieng, pendakian camp sunset.\nHari 2: Golden sunrise puncak Prau, turun kembali ke basecamp.",
                'departure_date' => now()->subDays(5)->toDateString(),
                'return_date' => now()->subDays(4)->toDateString(),
                'price' => 380000.00,
                'quota' => 15,
                'status' => 'selesai',
                'is_published' => true,
                'created_by' => $admin->id,
            ]
        );

        // 6. Data Pendaftaran Sampel
        TripRegistration::updateOrCreate(
            ['registration_code' => 'OT-DEMO-LUNAS01'],
            [
                'user_id' => $user1->id,
                'trip_package_id' => $tripBromo->id,
                'participant_name' => 'Rina Wulandari',
                'nik' => '3201010101900001',
                'phone' => '089876543210',
                'emergency_name' => 'Bapak Hartono',
                'emergency_phone' => '081122334455',
                'amount' => 450000.00,
                'status' => 'terdaftar',
                'paid_at' => now(),
            ]
        );

        TripRegistration::updateOrCreate(
            ['registration_code' => 'OT-DEMO-WAITING'],
            [
                'user_id' => $user2->id,
                'trip_package_id' => $tripKarimun->id,
                'participant_name' => 'Ahmad Fauzi',
                'nik' => '3201010101900002',
                'phone' => '081234567801',
                'emergency_name' => 'Ibu Siti',
                'emergency_phone' => '081299998888',
                'amount' => 850000.00,
                'status' => 'menunggu_bayar',
                'expires_at' => now()->addHours(2),
            ]
        );

        // 7. Tour Guide Lapangan (memanggil TourGuideSeeder)
        $this->call(TourGuideSeeder::class);

        // 8. Pengumuman Trip Sampel
        TripAnnouncement::firstOrCreate(
            ['trip_package_id' => $tripBromo->id, 'title' => 'Pemberitahuan Suhu Dingin di Bromo'],
            [
                'body' => 'Berdasarkan update BMKG, suhu dini hari di Penanjakan mencapai 5°C. Harap membawa jaket windproof dan sarung tangan polar.',
                'created_by' => $admin->id,
            ]
        );
    }
}
