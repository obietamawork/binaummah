<?php
require_once __DIR__ . '/../../../core/Controller.php';
require_once __DIR__ . '/../../../core/Auth.php';
require_once __DIR__ . '/../../../helpers/UrlHelper.php';

class DokumentasiController extends Controller
{
    public function __construct()
    {
        parent::__construct();

        $auth = Auth::getInstance();
        $legacyOk = function_exists('is_admin_authenticated') && is_admin_authenticated();
        if (!$auth->isAuthenticated() && !$legacyOk) {
            // Jangan bocorkan path login internal; tampilkan 404 senyap
            if (function_exists('send_sanitized_404')) { send_sanitized_404(); }
            http_response_code(404);
            include PROJECT_ROOT . '/application/views/public/404.php';
            exit;
        }
    }

    public function index()
    {
        $data = ['pageTitle' => 'Dokumentasi'];
    $this->loadLayout('dokumentasi', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Halaman tambah dokumentasi (form page)
    public function create()
    {
        $data = [
            'pageTitle' => 'Tambah Dokumentasi',
            'docMode' => 'create',
            'docId' => null
        ];
    $this->loadLayout('dokumentasi-form', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Halaman edit dokumentasi
    public function edit($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            header('Location: ' . base_url('set/dokumentasi'));
            exit;
        }
        $data = [
            'pageTitle' => 'Edit Dokumentasi #' . $id,
            'docMode' => 'edit',
            'docId' => $id
        ];
    $this->loadLayout('dokumentasi-form', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Halaman detail dokumentasi (admin view) – menggunakan layout admin tapi gaya publik sederhana
    public function detail($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            header('Location: ' . base_url('set/dokumentasi'));
            exit;
        }
        $data = [
            'pageTitle' => 'Detail Dokumentasi #' . $id,
            'docId' => $id
        ];
    $this->loadLayout('dokumentasi-detail', $data, 'BMT-bu-4dM1N_x2025');
    }
}