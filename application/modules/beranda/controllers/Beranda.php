<?php
class Beranda extends Controller {
    public function index() {
        // Data statistik yang aman dan tervalidasi
        $statistics = [
            'total_donasi' => 'Rp 2.5M+',
            'jumlah_donatur' => '1,250+',
            'program_aktif' => '15+',
            'penerima_manfaat' => '3,500+'
        ];

        // Data program donasi prioritas untuk beranda (maksimal 3)
        $priority_donations = [
            [
                'id' => 'umum',
                'title' => 'Donasi Umum',
                'description' => 'Donasi umum untuk berbagai program kebaikan dan pemberdayaan ekonomi umat yang sedang berjalan.',
                'target' => 10000000,
                'collected' => 7500000,
                'percentage' => 75,
                'color' => 'green'
            ],
            [
                'id' => 'infaq',
                'title' => 'Infaq',
                'description' => 'Infaq untuk kegiatan dakwah, pembinaan umat, dan pengembangan syariah ekonomi berkelanjutan.',
                'target' => 5000000,
                'collected' => 3000000,
                'percentage' => 60,
                'color' => 'blue'
            ],
            [
                'id' => 'palestina',
                'title' => 'Donasi Palestina',
                'description' => 'Bantuan kemanusiaan untuk saudara-saudara kita di Palestina yang sedang menghadapi kesulitan.',
                'target' => 20000000,
                'collected' => 9000000,
                'percentage' => 45,
                'color' => 'red'
            ]
        ];

        // Data dokumentasi terbaru (maksimal 4)
        $recent_documentations = [
            [
                'title' => 'Pembagian Bantuan Ekonomi',
                'description' => 'Dokumentasi pembagian bantuan ekonomi kepada UMKM di wilayah Godean, Sleman.',
                'date' => '15 Januari 2025',
                'color' => 'green'
            ],
            [
                'title' => 'Workshop Keuangan Syariah',
                'description' => 'Pelatihan literasi keuangan syariah untuk para anggota BMT dan masyarakat umum.',
                'date' => '20 Januari 2025',
                'color' => 'blue'
            ],
            [
                'title' => 'Santunan Anak Yatim',
                'description' => 'Program santunan rutin untuk anak yatim dan dhuafa di sekitar wilayah operasional BMT.',
                'date' => '25 Januari 2025',
                'color' => 'purple'
            ],
            [
                'title' => 'Program Beasiswa',
                'description' => 'Pemberian beasiswa pendidikan untuk pelajar berprestasi dari keluarga kurang mampu.',
                'date' => '30 Januari 2025',
                'color' => 'orange'
            ]
        ];

        // Pesan/doa inspiratif sekarang diload dari API /api/pesan-doa.php
        // Data real dari database donasi dengan pesan_doa yang tidak kosong
        // Frontend akan handle anonymous display: anonim=1 → "Hamba Allah"
        $inspirational_messages = [
            // Data ini akan di-override oleh JavaScript yang fetch dari API
            // API endpoint: /api/pesan-doa.php
            // Format: pesan_doa, nama_lengkap, anonim, status_donasi, program_title, dll
        ];

        // Validasi dan sanitasi data sebelum dikirim ke view
        $safe_data = [
            'statistics' => $this->sanitizeArray($statistics),
            'priority_donations' => $this->sanitizeArray($priority_donations),
            'recent_documentations' => $this->sanitizeArray($recent_documentations),
            'inspirational_messages' => $this->sanitizeArray($inspirational_messages),
            'page_title' => 'BMT Bina Ummah - Beranda'
        ];

        $this->loadView('beranda', $safe_data, 'beranda');
    }

    /**
     * Sanitasi array data untuk keamanan
     */
    private function sanitizeArray($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                if (is_array($value)) {
                    $data[$key] = $this->sanitizeArray($value);
                } elseif (is_string($value)) {
                    // Sanitasi string untuk mencegah XSS
                    $data[$key] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                } elseif (is_numeric($value)) {
                    // Validasi angka
                    $data[$key] = filter_var($value, FILTER_VALIDATE_INT) !== false ? (int)$value : 0;
                }
            }
        }
        return $data;
    }

    /**
     * Method untuk mendapatkan statistik real-time (untuk future development)
     */
    private function getStatistics() {
        // TODO: Implementasi pengambilan data dari database
        // dengan prepared statements untuk keamanan
        return [
            'total_donasi' => 'Rp 2.5M+',
            'jumlah_donatur' => '1,250+',
            'program_aktif' => '15+',
            'penerima_manfaat' => '3,500+'
        ];
    }
}
