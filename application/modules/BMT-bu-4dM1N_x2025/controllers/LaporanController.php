<?php
require_once __DIR__ . '/../../../core/Controller.php';
require_once __DIR__ . '/../../../core/Auth.php';
require_once __DIR__ . '/../../../helpers/UrlHelper.php';

class LaporanController extends Controller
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
        $data = ['pageTitle' => 'Laporan & Analisis'];
        $this->loadLayout('laporan', $data, 'BMT-bu-4dM1N_x2025');
    }
}