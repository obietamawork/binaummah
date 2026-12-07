<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/ProgramDonasiModel.php';

// Calculate program statistics from database with optional filters
function calculateProgramStats() {
    try {
        $model = new ProgramDonasiModel();

        // Read filters from query string (global/local from frontend)
        $status = isset($_GET['status']) ? $_GET['status'] : 'all';
        $kategori = isset($_GET['kategori']) ? $_GET['kategori'] : 'all';
        $beranda = isset($_GET['beranda']) ? $_GET['beranda'] : 'all';
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        // Date filters
        $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
        $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

        $filters = [];
        if ($status !== '' && $status !== 'all') $filters['status'] = $status;
        if ($kategori !== '' && $kategori !== 'all') $filters['kategori_id'] = is_numeric($kategori) ? (int)$kategori : $kategori;
        if ($beranda !== '' && $beranda !== 'all') $filters['tampil_beranda'] = in_array(strtolower((string)$beranda), ['1','true','ya','yes'], true) ? 1 : 0;
        if ($search !== '') $filters['search'] = $search;
        if ($startDate !== '') $filters['start_date'] = $startDate;
        if ($endDate !== '') $filters['end_date'] = $endDate;

        // Fetch filtered dataset (no pagination cap for stats)
        $result = $model->getAllPrograms($filters, 1, 10000);
        $allPrograms = is_array($result['data'] ?? null) ? $result['data'] : [];

        if (empty($allPrograms)) {
            return [
                'totalPrograms' => 0,
                'activePrograms' => 0,
                'completedPrograms' => 0,
                'nonActivePrograms' => 0,
                'totalTarget' => 0,
                'totalCollected' => 0,
                'collectionPercentage' => 0,
                'averageTarget' => 0,
                'averageCollected' => 0,
                'totalDonors' => 0,
                'berandaPrograms' => 0,
                'newPrograms' => 0
            ];
        }

        $totalPrograms = count($allPrograms);
        $activePrograms = 0;
        $completedPrograms = 0;
        $nonActivePrograms = 0;
        $berandaPrograms = 0;
        $newPrograms = 0; // Optional: add date filter if needed in future
        $totalTarget = 0;
        $totalCollected = 0;
        $totalDonors = 0;

        foreach ($allPrograms as $program) {
            // Count by status
            switch (strtolower($program['status'])) {
                case 'aktif':
                    $activePrograms++;
                    break;
                case 'selesai':
                    $completedPrograms++;
                    break;
                case 'nonaktif':
                    $nonActivePrograms++;
                    break;
            }

            // Count beranda programs
            if ($program['tampil_beranda'] == 1) {
                $berandaPrograms++;
            }

            // Calculate totals
            $targetAmount = (float)($program['target_nominal'] ?? $program['target_donasi'] ?? 0);
            $collectedAmount = (float)($program['collected_amount'] ?? $program['terkumpul'] ?? 0);
            $donorCount = (int)($program['donor_count'] ?? $program['jumlah_donatur'] ?? 0);

            $totalTarget += $targetAmount;
            $totalCollected += $collectedAmount;
            $totalDonors += $donorCount;
        }

        return [
            'totalPrograms' => $totalPrograms,
            'activePrograms' => $activePrograms,
            'completedPrograms' => $completedPrograms,
            'nonActivePrograms' => $nonActivePrograms,
            'berandaPrograms' => $berandaPrograms,
            'newPrograms' => $newPrograms,
            'totalTarget' => $totalTarget,
            'totalCollected' => $totalCollected,
            'totalDonors' => $totalDonors,
            'collectionPercentage' => $totalTarget > 0 ? round(($totalCollected / $totalTarget) * 100, 2) : 0,
            'averageTarget' => $totalPrograms > 0 ? round($totalTarget / $totalPrograms) : 0,
            'averageCollected' => $totalPrograms > 0 ? round($totalCollected / $totalPrograms) : 0
        ];

    } catch (Exception $e) {
        error_log("Error calculating program stats: " . $e->getMessage());

        // Return fallback data
        return [
            'totalPrograms' => 0,
            'activePrograms' => 0,
            'completedPrograms' => 0,
            'nonActivePrograms' => 0,
            'totalTarget' => 0,
            'totalCollected' => 0,
            'totalDonors' => 0,
            'collectionPercentage' => 0,
            'averageTarget' => 0,
            'averageCollected' => 0,
            'error' => 'Failed to calculate stats from database'
        ];
    }
}

try {
    $stats = calculateProgramStats();

    echo json_encode([
        'success' => true,
        'message' => 'Statistik program donasi berhasil dimuat',
        'data' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan saat memuat statistik program donasi',
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}
?>
