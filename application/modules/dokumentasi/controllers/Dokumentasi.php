<?php
class Dokumentasi extends Controller
{
    public function index()
    {
        // Mock data documentation posts dengan berbagai jenis media
        $posts = $this->getMockDocumentationPosts();
        $categories = $this->getCategories();

        $data = [
            'title' => 'Dokumentasi Transparan - BMT Bina Ummah',
            'posts' => $posts,
            'categories' => $categories,
            'totalPosts' => count($posts)
        ];

        $this->loadView('dokumentasi', $data, 'dokumentasi');
    }

    private function getMockDocumentationPosts()
    {
        return [
            [
                'id' => 1,
                'title' => 'Bantuan Pendidikan Anak Yatim Piatu',
                'description' => 'Alhamdulillah, program bantuan pendidikan untuk 25 anak yatim piatu telah terlaksana dengan baik. Mereka mendapat bantuan uang sekolah, seragam, tas, dan alat tulis untuk satu tahun ajaran.',
                'category' => 'pendidikan',
                'category_name' => 'Pendidikan',
                'date' => '2025-07-15',
                'location' => 'Desa Sukamaju, Bogor',
                'program_budget' => 50000000,
                'beneficiaries' => 25,
                'media_type' => 'multiple_photos', // single_photo, multiple_photos, video_with_photos
                'photos' => [
                    'https://images.unsplash.com/photo-1497486751825-1233686d5d80?w=500',
                    'https://images.unsplash.com/photo-1509062522246-3755977927d7?w=500',
                    'https://images.unsplash.com/photo-1544717297-fa95b6ee9643?w=500',
                    'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=500'
                ],
                'video' => null,
                'tags' => ['#pendidikan', '#anakYatim', '#beasiswa', '#bogor']
            ],
            [
                'id' => 2,
                'title' => 'Bantuan Korban Banjir Sukabumi',
                'description' => 'Tim relawan BMT Bina Ummah telah mendistribusikan bantuan kepada 150 kepala keluarga korban banjir di Sukabumi. Bantuan berupa sembako, pakaian layak pakai, dan obat-obatan.',
                'category' => 'bencana',
                'category_name' => 'Bencana Alam',
                'date' => '2025-07-10',
                'location' => 'Sukabumi, Jawa Barat',
                'program_budget' => 75000000,
                'beneficiaries' => 150,
                'media_type' => 'video_with_photos',
                'photos' => [
                    'https://images.unsplash.com/photo-1547036967-23d11aacaee0?w=500',
                    'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=500',
                    'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=500'
                ],
                'video' => 'https://sample-videos.com/zip/10/mp4/SampleVideo_1280x720_1mb.mp4',
                'tags' => ['#bantuanbencana', '#banjir', '#sukabumi', '#relawan']
            ],
            [
                'id' => 3,
                'title' => 'Pembangunan Sumur Air Bersih',
                'description' => 'Pembangunan 3 sumur bor untuk masyarakat desa terpencil telah selesai. Kini 200 keluarga memiliki akses air bersih yang layak untuk kebutuhan sehari-hari.',
                'category' => 'air-bersih',
                'category_name' => 'Air Bersih',
                'date' => '2025-07-05',
                'location' => 'Desa Cibalong, Tasikmalaya',
                'program_budget' => 120000000,
                'beneficiaries' => 200,
                'media_type' => 'multiple_photos',
                'photos' => [
                    'https://images.unsplash.com/photo-1582408921715-18e7806365c1?w=500',
                    'https://images.unsplash.com/photo-1541840031508-326b77c9a17e?w=500',
                    'https://images.unsplash.com/photo-1516253593875-bd7ba052fbc5?w=500'
                ],
                'video' => null,
                'tags' => ['#airbersih', '#sumurbor', '#tasikmalaya', '#infrastruktur']
            ],
            [
                'id' => 4,
                'title' => 'Program Kesehatan Lansia',
                'description' => 'Pemeriksaan kesehatan gratis dan pembagian obat-obatan untuk 80 lansia di Panti Jompo Al-Hidayah. Program rutin setiap bulan untuk menjaga kesehatan para lansia.',
                'category' => 'kesehatan',
                'category_name' => 'Kesehatan',
                'date' => '2025-06-28',
                'location' => 'Panti Jompo Al-Hidayah, Jakarta',
                'program_budget' => 25000000,
                'beneficiaries' => 80,
                'media_type' => 'single_photo',
                'photos' => [
                    'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=500'
                ],
                'video' => null,
                'tags' => ['#kesehatan', '#lansia', '#pemeriksaan', '#jakarta']
            ],
            [
                'id' => 5,
                'title' => 'Bantuan Modal Usaha Mikro',
                'description' => 'Pemberian bantuan modal usaha kepada 30 ibu-ibu PKK untuk mengembangkan usaha kecil mereka. Bantuan berupa uang tunai dan pelatihan kewirausahaan.',
                'category' => 'ekonomi',
                'category_name' => 'Ekonomi',
                'date' => '2025-06-20',
                'location' => 'Kelurahan Cibaduyut, Bandung',
                'program_budget' => 60000000,
                'beneficiaries' => 30,
                'media_type' => 'multiple_photos',
                'photos' => [
                    'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?w=500',
                    'https://images.unsplash.com/photo-1573164713714-d95e436ab8d6?w=500',
                    'https://images.unsplash.com/photo-1542744094-3a31f272c490?w=500'
                ],
                'video' => null,
                'tags' => ['#ekonomi', '#usahamikro', '#pkk', '#bandung']
            ],
            [
                'id' => 6,
                'title' => 'Santunan Anak Yatim Bulanan',
                'description' => 'Program rutin santunan bulanan untuk 120 anak yatim di wilayah Jabodetabek. Setiap anak mendapat bantuan uang saku dan sembako untuk keluarga.',
                'category' => 'sosial',
                'category_name' => 'Sosial',
                'date' => '2025-06-15',
                'location' => 'Berbagai lokasi Jabodetabek',
                'program_budget' => 84000000,
                'beneficiaries' => 120,
                'media_type' => 'video_with_photos',
                'photos' => [
                    'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?w=500',
                    'https://images.unsplash.com/photo-1586769852836-bc069f19e1b6?w=500'
                ],
                'video' => 'https://sample-videos.com/zip/10/mp4/SampleVideo_1280x720_2mb.mp4',
                'tags' => ['#santunan', '#anakYatim', '#sosial', '#jabodetabek']
            ]
        ];
    }

    private function getCategories()
    {
        return [
            'semua' => 'Semua Program',
            'pendidikan' => 'Pendidikan',
            'bencana' => 'Bencana Alam',
            'air-bersih' => 'Air Bersih',
            'kesehatan' => 'Kesehatan',
            'ekonomi' => 'Ekonomi',
            'sosial' => 'Sosial'
        ];
    }
}
