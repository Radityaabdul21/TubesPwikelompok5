<?php

namespace Database\Seeders;

use App\Models\BrainMaterial;
use Illuminate\Database\Seeder;

class BrainMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $materials = [
            ['name' => 'Lobus Frontal', 'category' => 'Korteks', 'card_set' => '6 & 12', 'description' => 'Mengatur pengambilan keputusan, perencanaan, gerak sadar, dan ekspresi bahasa.'],
            ['name' => 'Lobus Parietal', 'category' => 'Korteks', 'card_set' => '6 & 12', 'description' => 'Memproses sentuhan, suhu, tekanan, dan orientasi ruang.'],
            ['name' => 'Lobus Temporal', 'category' => 'Korteks', 'card_set' => '6 & 12', 'description' => 'Berperan dalam pendengaran, memori jangka panjang, dan pemahaman bahasa.'],
            ['name' => 'Lobus Oksipital', 'category' => 'Korteks', 'card_set' => '6 & 12', 'description' => 'Pusat utama pemrosesan informasi visual dari mata.'],
            ['name' => 'Cerebellum', 'category' => 'Otak Belakang', 'card_set' => '6 & 12', 'description' => 'Menjaga keseimbangan tubuh, postur, dan koordinasi gerakan halus.'],
            ['name' => 'Brainstem', 'category' => 'Batang Otak', 'card_set' => '6 & 12', 'description' => 'Mengatur fungsi vital otomatis seperti napas, detak jantung, dan tekanan darah.'],
            ['name' => 'Hipokampus', 'category' => 'Limbik', 'card_set' => '12', 'description' => 'Membantu pembentukan dan penyimpanan memori baru.'],
            ['name' => 'Amigdala', 'category' => 'Limbik', 'card_set' => '12', 'description' => 'Mengolah emosi, terutama rasa takut dan respons terhadap ancaman.'],
            ['name' => 'Talamus', 'category' => 'Otak Tengah', 'card_set' => '12', 'description' => 'Stasiun pengatur sinyal sensorik sebelum diteruskan ke korteks otak.'],
            ['name' => 'Hipotalamus', 'category' => 'Otak Tengah', 'card_set' => '12', 'description' => 'Menjaga keseimbangan tubuh seperti suhu, rasa lapar, dan siklus tidur.'],
            ['name' => 'Korpus Kalosum', 'category' => 'Penghubung', 'card_set' => '12', 'description' => 'Menghubungkan sinyal antara belahan otak kiri dan kanan.'],
            ['name' => 'Pons', 'category' => 'Batang Otak', 'card_set' => '12', 'description' => 'Menghubungkan otak besar dengan cerebellum serta membantu kontrol napas dan tidur.'],
        ];

        foreach ($materials as $material) {
            BrainMaterial::updateOrCreate(
                ['name' => $material['name']],
                $material,
            );
        }
    }
}
