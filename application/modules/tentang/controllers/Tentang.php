<?php
class Tentang extends Controller {
    public function index() {
        // Ambil pengaturan website dari database (server-side, aman)
        require_once __DIR__ . '/../../../config/Database.php';
        $db = \Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT logo_utama, logo_partner, url_youtube, url_instagram, url_facebook, url_google_maps, nomor_whatsapp, alamat_lengkap FROM pengaturan_website WHERE id = 1");
        $stmt->execute();
        $pengaturan = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        $this->loadView('tentang', ['pengaturan' => $pengaturan], 'tentang');
    }
}
