<?php
/**
 * PengaturanModel - Model untuk mengelola pengaturan website
 * BMT Bina Ummah - PHP Native HMVC
 */

require_once __DIR__ . '/../../config/Database.php';

class PengaturanModel
{
    private $db_conn;

    public function __construct()
    {
        $this->db_conn = Database::getInstance()->getConnection();
    }

    /**
     * Get all pengaturan website
     */
    public function getPengaturanWebsite()
    {
        try {
            $stmt = $this->db_conn->prepare("
                SELECT
                    id,
                    logo_utama,
                    logo_partner,
                    url_youtube,
                    url_instagram,
                    url_facebook,
                    url_google_maps,
                    nomor_whatsapp,
                    alamat_lengkap,
                    terakhir_diubah
                FROM pengaturan_website
                WHERE id = 1
            ");

            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$result) {
                // Create default pengaturan if not exists
                return $this->createDefaultPengaturan();
            }

            return $result;

        } catch (Exception $e) {
            error_log('PengaturanModel getPengaturanWebsite error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update pengaturan website
     */
    public function updatePengaturanWebsite($data)
    {
        try {
            $stmt = $this->db_conn->prepare("
                UPDATE pengaturan_website
                SET
                    logo_utama = ?,
                    logo_partner = ?,
                    url_youtube = ?,
                    url_instagram = ?,
                    url_facebook = ?,
                    url_google_maps = ?,
                    nomor_whatsapp = ?,
                    alamat_lengkap = ?,
                    terakhir_diubah = NOW()
                WHERE id = 1
            ");

            return $stmt->execute([
                $data['logo_utama'] ?? null,
                $data['logo_partner'] ?? null,
                $data['url_youtube'] ?? null,
                $data['url_instagram'] ?? null,
                $data['url_facebook'] ?? null,
                $data['url_google_maps'] ?? null,
                $data['nomor_whatsapp'] ?? null,
                $data['alamat_lengkap'] ?? null
            ]);

        } catch (Exception $e) {
            error_log('PengaturanModel updatePengaturanWebsite error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all metode pembayaran
     */
    public function getMetodePembayaran()
    {
        try {
            $stmt = $this->db_conn->prepare("
                SELECT
                    id,
                    nama_metode,
                    kode,
                    status,
                    type_table,
                    type_id,
                    deskripsi,
                    created_at,
                    updated_at
                FROM metode_pembayaran
                ORDER BY id ASC
            ");

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log('PengaturanModel getMetodePembayaran error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Update metode pembayaran
     */
    public function updateMetodePembayaran($id, $data)
    {
        try {
            $stmt = $this->db_conn->prepare("
                UPDATE metode_pembayaran
                SET
                    nama_metode = ?,
                    kode = ?,
                    status = ?,
                    type_table = ?,
                    type_id = ?,
                    deskripsi = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");

            return $stmt->execute([
                $data['nama_metode'],
                $data['kode'],
                $data['status'],
                $data['type_table'] ?? null,
                $data['type_id'] ?? null,
                $data['deskripsi'] ?? null,
                $id
            ]);

        } catch (Exception $e) {
            error_log('PengaturanModel updateMetodePembayaran error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Toggle status metode pembayaran
     */
    public function toggleStatusMetodePembayaran($id)
    {
        try {
            $stmt = $this->db_conn->prepare("
                UPDATE metode_pembayaran
                SET
                    status = CASE WHEN status = 'aktif' THEN 'nonaktif' ELSE 'aktif' END,
                    updated_at = NOW()
                WHERE id = ?
            ");

            return $stmt->execute([$id]);

        } catch (Exception $e) {
            error_log('PengaturanModel toggleStatusMetodePembayaran error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Create default pengaturan if not exists
     */
    private function createDefaultPengaturan()
    {
        try {
            $stmt = $this->db_conn->prepare("
                INSERT INTO pengaturan_website
                (id, logo_utama, logo_partner, url_youtube, url_instagram, url_facebook, url_google_maps, nomor_whatsapp, alamat_lengkap, terakhir_diubah)
                VALUES (1, NULL, NULL, '', '', '', '', '', '', NOW())
            ");

            $stmt->execute();

            return [
                'id' => 1,
                'logo_utama' => null,
                'logo_partner' => null,
                'url_youtube' => '',
                'url_instagram' => '',
                'url_facebook' => '',
                'url_google_maps' => '',
                'nomor_whatsapp' => '',
                'alamat_lengkap' => '',
                'terakhir_diubah' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            error_log('PengaturanModel createDefaultPengaturan error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Upload logo file
     */
    public function uploadLogo($file, $type = 'utama')
    {
        try {
            $upload_path = __DIR__ . '/../../../../assets/uploads/logo/';

            // Create directory if not exists
            if (!is_dir($upload_path)) {
                mkdir($upload_path, 0755, true);
            }

            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($file_extension, $allowed_types)) {
                throw new Exception('Format file tidak didukung');
            }

            $filename = 'logo_' . $type . '_' . time() . '.' . $file_extension;
            $target_path = $upload_path . $filename;

            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                return 'assets/uploads/logo/' . $filename;
            } else {
                throw new Exception('Gagal upload file');
            }

        } catch (Exception $e) {
            error_log('PengaturanModel uploadLogo error: ' . $e->getMessage());
            return false;
        }
    }
}
?>
