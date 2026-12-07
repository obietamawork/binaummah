<?php
/**
 * 👥 PENGGUNA MODEL - BMT BINA UMMAH
 *
 * Model for user data operations
 * Handles CRUD operations for pengguna table
 *
 * @author BMT Development Team
 * @version 1.0.0
 * @since 2025-08-06
 */

require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../../../core/Model.php';

class PenggunaModel extends Model {

    protected $table = 'pengguna';
    protected $primaryKey = 'id';

    /**
     * Get all users with pagination
     */
    public function getAll($page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;

        $sql = "
            SELECT
                id,
                nama_lengkap,
                email,
                alamat,
                nomor_whatsapp,
                foto_profil,
                role,
                status,
                google_2fa_secret,
                google_2fa_enabled,
                google_2fa_recovery_codes,
                google_2fa_setup_at,
                tanggal_dibuat,
                tanggal_diperbarui,
                tanggal_dinonaktifkan,
                last_login
            FROM {$this->table}
            ORDER BY tanggal_dibuat DESC
            LIMIT ? OFFSET ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit, $offset]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Process 2FA status untuk frontend
        foreach ($data as &$user) {
            $user['two_fa_enabled'] = (bool)$user['google_2fa_enabled'];
            $user['two_fa_secret'] = $user['google_2fa_secret'];
            $user['photo_profile'] = $user['foto_profil']; // Alias untuk frontend
            $user['full_name'] = $user['nama_lengkap']; // Alias untuk frontend
            $user['phone'] = $user['nomor_whatsapp']; // Alias untuk frontend
            $user['address'] = $user['alamat']; // Alias untuk frontend
            $user['created_at'] = $user['tanggal_dibuat']; // Alias untuk frontend
        }

        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$this->table}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute();
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $limit,
            'total' => (int)$total,
            'last_page' => ceil($total / $limit)
        ];
    }

    /**
     * Search users
     */
    public function search($query, $page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;
        $searchTerm = '%' . $query . '%';

        $sql = "
            SELECT
                id,
                nama_lengkap,
                email,
                alamat,
                nomor_whatsapp,
                foto_profil,
                role,
                status,
                tanggal_dibuat,
                tanggal_dinonaktifkan
            FROM {$this->table}
            WHERE
                nama_lengkap LIKE ? OR
                email LIKE ? OR
                nomor_whatsapp LIKE ? OR
                alamat LIKE ?
            ORDER BY tanggal_dibuat DESC
            LIMIT ? OFFSET ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $limit, $offset]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $countSql = "
            SELECT COUNT(*) as total
            FROM {$this->table}
            WHERE
                nama_lengkap LIKE ? OR
                email LIKE ? OR
                nomor_whatsapp LIKE ? OR
                alamat LIKE ?
        ";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $limit,
            'total' => (int)$total,
            'last_page' => ceil($total / $limit)
        ];
    }

    /**
     * Get user by ID
     */
    public function getById($id) {
        $sql = "
            SELECT
                id,
                nama_lengkap,
                email,
                alamat,
                nomor_whatsapp,
                foto_profil,
                password,
                role,
                status,
                google_2fa_secret,
                google_2fa_enabled,
                google_2fa_recovery_codes,
                google_2fa_setup_at,
                tanggal_dibuat,
                tanggal_diperbarui,
                tanggal_dinonaktifkan,
                last_login
            FROM {$this->table}
            WHERE id = ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Add aliases untuk frontend compatibility
            $user['two_fa_enabled'] = (bool)$user['google_2fa_enabled'];
            $user['two_fa_secret'] = $user['google_2fa_secret'];
            $user['photo_profile'] = $user['foto_profil'];
            $user['full_name'] = $user['nama_lengkap'];
            $user['phone'] = $user['nomor_whatsapp'];
            $user['address'] = $user['alamat'];
            $user['created_at'] = $user['tanggal_dibuat'];
        }

        return $user;
    }

    /**
     * Create new user
     */
    public function create($data) {
        // Password sudah di-hash di Controller, tidak perlu hash lagi di sini

        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');

        $sql = "
            INSERT INTO {$this->table}
            (" . implode(', ', $fields) . ", tanggal_dibuat)
            VALUES (" . implode(', ', $placeholders) . ", NOW())
        ";

        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute(array_values($data));

        if ($success) {
            return $this->db->lastInsertId();
        }

        return false;
    }

    /**
     * Update user
     */
    public function update($id, $data) {
        // Password sudah di-hash di Controller, tidak perlu hash lagi di sini
        // Hanya hapus password jika kosong
        if (isset($data['password']) && empty($data['password'])) {
            // Don't update password if empty string is provided
            unset($data['password']);
        }

        $fields = [];
        $values = [];

        foreach ($data as $field => $value) {
            $fields[] = "{$field} = ?";
            $values[] = $value;
        }

        $values[] = $id; // Add ID for WHERE clause

        $sql = "
            UPDATE {$this->table}
            SET " . implode(', ', $fields) . "
            WHERE id = ?
        ";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    /**
     * Delete user
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id]);
    }

    /**
     * Check if email exists
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = ?";
        $params = [$email];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }

    /**
     * Get user statistics
     */
    public function getStats() {
        // Total users
        $totalSql = "SELECT COUNT(*) as total FROM {$this->table}";
        $totalStmt = $this->db->prepare($totalSql);
        $totalStmt->execute();
        $total = $totalStmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Active users
        $activeSql = "SELECT COUNT(*) as active FROM {$this->table} WHERE status = 'aktif'";
        $activeStmt = $this->db->prepare($activeSql);
        $activeStmt->execute();
        $active = $activeStmt->fetch(PDO::FETCH_ASSOC)['active'];

        // Users by role
        $roleSql = "
            SELECT
                role,
                COUNT(*) as count
            FROM {$this->table}
            GROUP BY role
        ";
        $roleStmt = $this->db->prepare($roleSql);
        $roleStmt->execute();
        $roles = $roleStmt->fetchAll(PDO::FETCH_ASSOC);

        // Users with 2FA enabled
        $twoFaSql = "SELECT COUNT(*) as twofa FROM {$this->table} WHERE google_2fa_enabled = 1";
        $twoFaStmt = $this->db->prepare($twoFaSql);
        $twoFaStmt->execute();
        $twofa = $twoFaStmt->fetch(PDO::FETCH_ASSOC)['twofa'];

        // Recent registrations (last 30 days)
        $recentSql = "
            SELECT COUNT(*) as recent
            FROM {$this->table}
            WHERE tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ";
        $recentStmt = $this->db->prepare($recentSql);
        $recentStmt->execute();
        $recent = $recentStmt->fetch(PDO::FETCH_ASSOC)['recent'];

        return [
            'total_users' => (int)$total,
            'active_users' => (int)$active,
            'inactive_users' => (int)($total - $active),
            'users_with_2fa' => (int)$twofa,
            'recent_registrations' => (int)$recent,
            'users_by_role' => $roles
        ];
    }

    /**
     * Get users by role
     */
    public function getByRole($role, $page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;

        $sql = "
            SELECT
                id,
                nama_lengkap,
                email,
                alamat,
                nomor_whatsapp,
                foto_profil,
                role,
                status,
                tanggal_dibuat,
                tanggal_dinonaktifkan
            FROM {$this->table}
            WHERE role = ?
            ORDER BY tanggal_dibuat DESC
            LIMIT ? OFFSET ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$role, $limit, $offset]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} WHERE role = ?";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute([$role]);
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $limit,
            'total' => (int)$total,
            'last_page' => ceil($total / $limit)
        ];
    }

    /**
     * Get active users only
     */
    public function getActiveUsers($page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;

        $sql = "
            SELECT
                id,
                nama_lengkap,
                email,
                alamat,
                nomor_whatsapp,
                foto_profil,
                role,
                status,
                tanggal_dibuat,
                tanggal_dinonaktifkan
            FROM {$this->table}
            WHERE status = 'aktif'
            ORDER BY tanggal_dibuat DESC
            LIMIT ? OFFSET ?
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit, $offset]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'aktif'";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute();
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $limit,
            'total' => (int)$total,
            'last_page' => ceil($total / $limit)
        ];
    }

    /**
     * Bulk update user status
     */
    public function bulkUpdateStatus($userIds, $status) {
        if (empty($userIds) || !in_array($status, ['aktif', 'nonaktif'])) {
            return false;
        }

        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $params = array_merge([$status], $userIds);

        $sql = "
            UPDATE {$this->table}
            SET
                status = ?,
                tanggal_dinonaktifkan = " . ($status === 'nonaktif' ? 'NOW()' : 'NULL') . "
            WHERE id IN ({$placeholders})
        ";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

}
?>
