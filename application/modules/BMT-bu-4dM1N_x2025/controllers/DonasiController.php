<?php
/**
 * DonasiController - Admin Donasi Controller
 * BMT Bina Ummah - Admin Donation Management
 */

defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../../../core/Controller.php';
require_once __DIR__ . '/../../../core/Auth.php';
require_once __DIR__ . '/../../../helpers/UrlHelper.php';
require_once __DIR__ . '/../models/DonasiModel.php';

class DonasiController extends Controller {

    private $donasiModel;
    private $auth;

    public function __construct() {
        $this->auth = Auth::getInstance();
        $this->donasiModel = new DonasiModel();

        // Check admin authentication
        $legacyOk = function_exists('is_admin_authenticated') && is_admin_authenticated();
        $adminOk = $this->auth->isAuthenticated() && $this->auth->isAdmin();
        if (!($adminOk || $legacyOk)) {
            if (function_exists('send_sanitized_404')) { send_sanitized_404(); }
            http_response_code(404);
            include PROJECT_ROOT . '/application/views/public/404.php';
            return;
        }
    }

    /**
     * Redirect to login page
     */
    private function redirectToLogin() {
        if (function_exists('send_sanitized_404')) { send_sanitized_404(); }
        http_response_code(404);
        include PROJECT_ROOT . '/application/views/public/404.php';
        exit;
    }

    /**
     * Send JSON response
     */
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Get input from GET/POST
     */
    private function getInput($key, $default = null, $method = 'REQUEST') {
        switch (strtoupper($method)) {
            case 'GET':
                return isset($_GET[$key]) ? $_GET[$key] : $default;
            case 'POST':
                return isset($_POST[$key]) ? $_POST[$key] : $default;
            default:
                return isset($_REQUEST[$key]) ? $_REQUEST[$key] : $default;
        }
    }

    /**
     * Default method - show donasi page
     */
    public function index() {
        $data = [
            'pageTitle' => 'Data Donasi - Admin BMT Bina Ummah',
            'page_description' => 'Kelola dan pantau transaksi donasi secara real-time',
            'current_module' => 'donasi'
        ];

        $this->loadLayout('donasi', $data, 'BMT-bu-4dM1N_x2025');
    }

    /**
     * Get donation list via AJAX
     */
    public function getList() {
        try {
            $filters = [
                'page' => $this->getInput('page', 1, 'GET'),
                'limit' => $this->getInput('limit', 10, 'GET'),
                'status' => $this->getInput('status', 'all', 'GET'),
                'search' => $this->getInput('search', '', 'GET'),
                'date_range' => $this->getInput('date_range', 'all', 'GET')
            ];

            $result = $this->donasiModel->getList($filters);

            $this->jsonResponse([
                'success' => true,
                'data' => $result['data'],
                'pagination' => $result['pagination'],
                'filters' => $filters
            ]);

        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal memuat data donasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get donation details
     */
    public function getDetail($id) {
        try {
            $donation = $this->donasiModel->getById($id);

            if (!$donation) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Data donasi tidak ditemukan'
                ], 404);
                return;
            }

            $this->jsonResponse([
                'success' => true,
                'data' => $donation
            ]);

        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal memuat detail donasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify donation
     */
    public function verify() {
        try {
            $id = $this->getInput('id', null, 'POST');
            $notes = $this->getInput('notes', '', 'POST');

            if (empty($id)) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'ID donasi harus diisi'
                ], 400);
                return;
            }

            $result = $this->donasiModel->verify($id, $this->auth->id(), $notes);

            if ($result) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Donasi berhasil diverifikasi'
                ]);
            } else {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Gagal memverifikasi donasi'
                ], 500);
            }

        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal memverifikasi donasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reject donation
     */
    public function reject() {
        try {
            $id = $this->getInput('id', null, 'POST');
            $reason = $this->getInput('reason', '', 'POST');

            if (empty($id)) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'ID donasi harus diisi'
                ], 400);
                return;
            }

            if (empty($reason)) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Alasan penolakan harus diisi'
                ], 400);
                return;
            }

            $result = $this->donasiModel->reject($id, $this->auth->id(), $reason);

            if ($result) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Donasi berhasil ditolak'
                ]);
            } else {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Gagal menolak donasi'
                ], 500);
            }

        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal menolak donasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get statistics
     */
    public function getStats() {
        try {
            $period = $this->getInput('period', 'all', 'GET');
            $stats = $this->donasiModel->getStats($period);

            $this->jsonResponse([
                'success' => true,
                'data' => $stats,
                'period' => $period
            ]);

        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal memuat statistik donasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export donations
     */
    public function export() {
        try {
            $filters = [
                'status' => $this->getInput('status', 'all', 'GET'),
                'date_from' => $this->getInput('date_from', null, 'GET'),
                'date_to' => $this->getInput('date_to', null, 'GET'),
                'program_id' => $this->getInput('program_id', null, 'GET')
            ];

            $donations = $this->donasiModel->getForExport($filters);

            // Generate CSV
            $filename = 'donasi_export_' . date('Y-m-d_H-i-s') . '.csv';

            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            $output = fopen('php://output', 'w');

            // CSV headers
            fputcsv($output, [
                'No Referensi',
                'Nama Donatur',
                'No WhatsApp',
                'Nominal',
                'Program',
                'Metode Pembayaran',
                'Status',
                'Pesan Doa',
                'Tanggal Dibuat',
                'Tanggal Verifikasi'
            ]);

            // CSV data
            foreach ($donations as $donation) {
                fputcsv($output, [
                    $donation['nomor_referensi'],
                    $donation['nama_lengkap'],
                    $donation['nomor_whatsapp'],
                    $donation['nominal_donasi'],
                    $donation['program_nama'],
                    $donation['metode_pembayaran'],
                    $donation['status_donasi'],
                    $donation['pesan_doa'],
                    $donation['tanggal_dibuat'],
                    $donation['tanggal_verifikasi']
                ]);
            }

            fclose($output);

        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal mengekspor data donasi: ' . $e->getMessage()
            ], 500);
        }
    }
}
?>
