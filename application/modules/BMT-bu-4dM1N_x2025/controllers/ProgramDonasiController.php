<?php
require_once __DIR__ . '/../../../core/Controller.php';
require_once __DIR__ . '/../../../core/Auth.php';
require_once __DIR__ . '/../../../helpers/UrlHelper.php';

class ProgramDonasiController extends Controller
{
    public function __construct()
    {
        parent::__construct();

        $auth = Auth::getInstance();
        $legacyOk = function_exists('is_admin_authenticated') && is_admin_authenticated();
        if (!$auth->isAuthenticated() && !$legacyOk) {
            if (function_exists('send_sanitized_404')) { send_sanitized_404(); }
            http_response_code(404);
            include PROJECT_ROOT . '/application/views/public/404.php';
            exit;
        }
    }

    public function index()
    {
        $data = ['pageTitle' => 'Program Donasi'];
        $this->loadLayout('program-donasi', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Halaman tambah program (form)
    public function create()
    {
        $data = [
            'pageTitle' => 'Tambah Program Donasi',
            'mode' => 'create',
            'program' => null
        ];
        $this->loadLayout('program-donasi-form', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Halaman edit program (form)
    public function edit($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            header('Location: ' . base_url('set/program-donasi'));
            exit;
        }
        require_once __DIR__ . '/../models/ProgramDonasiModel.php';
        $model = new ProgramDonasiModel();
        $res = $model->getById($id);
        $program = ($res['success'] ?? false) ? ($res['data'] ?? null) : null;
        if (!$program) {
            header('Location: ' . base_url('set/program-donasi'));
            exit;
        }
        $data = [
            'pageTitle' => 'Edit Program Donasi #' . $id,
            'mode' => 'edit',
            'program' => $program
        ];
        $this->loadLayout('program-donasi-form', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Halaman detail program
    public function detail($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            header('Location: ' . base_url('set/program-donasi'));
            exit;
        }
        require_once __DIR__ . '/../models/ProgramDonasiModel.php';
        $model = new ProgramDonasiModel();
        $res = $model->getById($id);
        $program = ($res['success'] ?? false) ? ($res['data'] ?? null) : null;
        if (!$program) {
            header('Location: ' . base_url('set/program-donasi'));
            exit;
        }
        // Ambil gallery (jika format sidecar sudah dipakai di API)
        $sidecar = __DIR__ . '/../../../../public_html/assets/uploads/program-donasi/program-' . $id . '.json';
        if (file_exists($sidecar)) {
            $json = json_decode(@file_get_contents($sidecar), true);
            if (is_array($json) && isset($json['images'])) {
                $program['gallery'] = $json['images'];
            }
        }
        $data = [
            'pageTitle' => 'Detail Program Donasi #' . $id,
            'program' => $program
        ];
        $this->loadLayout('program-donasi-detail', $data, 'BMT-bu-4dM1N_x2025');
    }
}