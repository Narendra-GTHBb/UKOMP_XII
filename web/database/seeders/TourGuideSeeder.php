<?php

namespace Database\Seeders;

use App\Models\TourGuide;
use App\Models\TripPackage;
use Illuminate\Database\Seeder;

class TourGuideSeeder extends Seeder
{
    public function run(): void
    {
        $guides = [
            [
                'name' => 'Bambang Sudarmono',
                'phone' => '081234567891',
                'specialist_area' => 'Bromo, Semeru & Malang',
                'status' => 'tersedia',
                'license_number' => 'HPI-JTM-2024-089',
                'notes' => 'Lisensi HPI Jawa Timur, spesialisasi rute pendakian & fotografi sunrise.',
            ],
            [
                'name' => 'Wayan Sukadana',
                'phone' => '082198765432',
                'specialist_area' => 'Lombok, Rinjani & Gili',
                'status' => 'tersedia',
                'license_number' => 'HPI-NTB-2023-142',
                'notes' => 'Pemandu lokal bersertifikasi Search and Rescue (SAR) Gunung Rinjani.',
            ],
            [
                'name' => 'Faisal Rahman',
                'phone' => '085711223344',
                'specialist_area' => 'Karimunjawa & Jepara',
                'status' => 'bertugas',
                'license_number' => 'HPI-JTG-2025-031',
                'notes' => 'Instruktur snorkeling dan penangkaran hiu Karimunjawa.',
            ],
            [
                'name' => 'Kurniawan Pratama',
                'phone' => '081344556677',
                'specialist_area' => 'Labuan Bajo & Pulau Komodo',
                'status' => 'tersedia',
                'license_number' => 'HPI-NTT-2024-512',
                'notes' => 'Master of Ceremonies & Tour Leader kapal Phinisi Liveaboard.',
            ],
            [
                'name' => 'Hendra Setiawan',
                'phone' => '087899887766',
                'specialist_area' => 'Dieng & Gunung Prau',
                'status' => 'cuti_nonaktif',
                'license_number' => 'HPI-JTG-2022-108',
                'notes' => 'Sedang mengambil masa cuti pemulihan medis (tidak menerima penugasan).',
            ],
        ];

        foreach ($guides as $guideData) {
            $guide = TourGuide::firstOrCreate(
                ['phone' => $guideData['phone']],
                $guideData
            );

            // Hubungkan dengan trip yang ada jika lokasinya cocok
            if (str_contains($guide->specialist_area, 'Bromo')) {
                TripPackage::where('title', 'like', '%Bromo%')
                    ->whereNull('tour_guide_id')
                    ->update([
                        'tour_guide_id' => $guide->id,
                        'pic_name' => $guide->name,
                        'pic_phone' => $guide->phone,
                    ]);
            } elseif (str_contains($guide->specialist_area, 'Rinjani') || str_contains($guide->specialist_area, 'Lombok')) {
                TripPackage::where('title', 'like', '%Rinjani%')
                    ->whereNull('tour_guide_id')
                    ->update([
                        'tour_guide_id' => $guide->id,
                        'pic_name' => $guide->name,
                        'pic_phone' => $guide->phone,
                    ]);
            } elseif (str_contains($guide->specialist_area, 'Karimunjawa')) {
                TripPackage::where('title', 'like', '%Karimunjawa%')
                    ->whereNull('tour_guide_id')
                    ->update([
                        'tour_guide_id' => $guide->id,
                        'pic_name' => $guide->name,
                        'pic_phone' => $guide->phone,
                    ]);
            }
        }
    }
}
