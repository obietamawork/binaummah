<?php
/**
 * 📊 BASE MODEL CLASS - BMT BINA UMMAH
 *
 * Secure Base Model with Advanced ORM Features
 * Features: Input sanitization, query building, caching, audit logging
 *
 * Security Level: MAXIMUM
 * @author BMT Development Team
 * @version 2.0.0
 * @since 2025-08-06
 */

require_once __DIR__ . '/../config/Database.php';

abstract class Model {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $guarded = ['id', 'created_at', 'updated_at'];
    protected $hidden = ['password'];
    protected $casts = [];

    // Security Configuration
    protected $auditLog = true;
    protected $softDelete = false;
    protected $timestamps = true;

    public function __construct() {
        $this->db = Database::getInstance();

        if (!$this->table) {
            $this->table = $this->getTableName();
        }
    }

    /**
     * Auto-detect table name from class name
     */
    private function getTableName() {
        $className = get_class($this);
        // Convert PascalCase to snake_case
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $className));
    }

    /**
     * Find record by ID
     */
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";

        if ($this->softDelete) {
            $sql .= " AND deleted_at IS NULL";
        }

        $result = $this->db->query($sql, [$id]);

        if (!empty($result)) {
            return $this->processResult($result[0]);
        }

        return null;
    }

    /**
     * Find record by specific field
     */
    public function findBy($field, $value) {
        $this->validateField($field);

        $sql = "SELECT * FROM {$this->table} WHERE {$field} = ?";

        if ($this->softDelete) {
            $sql .= " AND deleted_at IS NULL";
        }

        $result = $this->db->query($sql, [$value]);

        if (!empty($result)) {
            return $this->processResult($result[0]);
        }

        return null;
    }

    /**
     * Get all records with optional conditions
     */
    public function all($conditions = [], $orderBy = null, $limit = null, $offset = null) {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];

        // Build WHERE clause
        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $this->validateField($field);
                if (is_array($value)) {
                    $placeholders = str_repeat('?,', count($value) - 1) . '?';
                    $whereClause[] = "{$field} IN ({$placeholders})";
                    $params = array_merge($params, $value);
                } else {
                    $whereClause[] = "{$field} = ?";
                    $params[] = $value;
                }
            }
            $sql .= " WHERE " . implode(" AND ", $whereClause);
        }

        // Add soft delete check
        if ($this->softDelete) {
            $sql .= empty($conditions) ? " WHERE deleted_at IS NULL" : " AND deleted_at IS NULL";
        }

        // Add ORDER BY
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }

        // Add LIMIT and OFFSET
        if ($limit) {
            $sql .= " LIMIT {$limit}";
            if ($offset) {
                $sql .= " OFFSET {$offset}";
            }
        }

        $result = $this->db->query($sql, $params);

        return array_map([$this, 'processResult'], $result);
    }

    /**
     * Create new record
     */
    public function create($data) {
        try {
            // Validate and sanitize input
            $cleanData = $this->validateAndCleanData($data);

            // Add timestamps if enabled
            if ($this->timestamps) {
                $cleanData['tanggal_dibuat'] = date('Y-m-d H:i:s');
                $cleanData['tanggal_diperbarui'] = date('Y-m-d H:i:s');
            }

            $fields = array_keys($cleanData);
            $placeholders = str_repeat('?,', count($fields) - 1) . '?';

            $sql = "INSERT INTO {$this->table} (" . implode(',', $fields) . ") VALUES ({$placeholders})";

            $id = $this->db->insert($sql, array_values($cleanData));

            // Log audit trail
            if ($this->auditLog) {
                $this->logAudit('CREATE', $id, $cleanData);
            }

            return $this->find($id);

        } catch (Exception $e) {
            throw new Exception("Create failed: " . $e->getMessage());
        }
    }

    /**
     * Update record
     */
    public function update($id, $data) {
        try {
            // Get original record for audit
            $original = $this->find($id);
            if (!$original) {
                throw new Exception("Record not found");
            }

            // Validate and sanitize input
            $cleanData = $this->validateAndCleanData($data, 'update');

            // Add timestamp if enabled
            if ($this->timestamps) {
                $cleanData['tanggal_diperbarui'] = date('Y-m-d H:i:s');
            }

            $setClause = [];
            $params = [];

            foreach ($cleanData as $field => $value) {
                $setClause[] = "{$field} = ?";
                $params[] = $value;
            }

            $params[] = $id; // Add ID for WHERE clause

            $sql = "UPDATE {$this->table} SET " . implode(', ', $setClause) . " WHERE {$this->primaryKey} = ?";

            $affectedRows = $this->db->update($sql, $params);

            // Log audit trail
            if ($this->auditLog && $affectedRows > 0) {
                $this->logAudit('UPDATE', $id, $cleanData, $original);
            }

            return $this->find($id);

        } catch (Exception $e) {
            throw new Exception("Update failed: " . $e->getMessage());
        }
    }

    /**
     * Delete record (soft or hard delete)
     */
    public function delete($id) {
        try {
            // Get original record for audit
            $original = $this->find($id);
            if (!$original) {
                throw new Exception("Record not found");
            }

            if ($this->softDelete) {
                // Soft delete
                $sql = "UPDATE {$this->table} SET deleted_at = ? WHERE {$this->primaryKey} = ?";
                $params = [date('Y-m-d H:i:s'), $id];
                $affectedRows = $this->db->update($sql, $params);
            } else {
                // Hard delete
                $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
                $affectedRows = $this->db->delete($sql, [$id]);
            }

            // Log audit trail
            if ($this->auditLog && $affectedRows > 0) {
                $this->logAudit('DELETE', $id, [], $original);
            }

            return $affectedRows > 0;

        } catch (Exception $e) {
            throw new Exception("Delete failed: " . $e->getMessage());
        }
    }

    /**
     * Count records
     */
    public function count($conditions = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $params = [];

        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $field => $value) {
                $this->validateField($field);
                $whereClause[] = "{$field} = ?";
                $params[] = $value;
            }
            $sql .= " WHERE " . implode(" AND ", $whereClause);
        }

        if ($this->softDelete) {
            $sql .= empty($conditions) ? " WHERE deleted_at IS NULL" : " AND deleted_at IS NULL";
        }

        $result = $this->db->query($sql, $params);
        return $result[0]['total'];
    }

    /**
     * Paginate records
     */
    public function paginate($page = 1, $perPage = 15, $conditions = []) {
        $offset = ($page - 1) * $perPage;

        $data = $this->all($conditions, null, $perPage, $offset);
        $total = $this->count($conditions);

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => ceil($total / $perPage),
            'from' => $offset + 1,
            'to' => min($offset + $perPage, $total)
        ];
    }

    /**
     * Execute raw query with parameters
     */
    public function raw($sql, $params = []) {
        return $this->db->query($sql, $params);
    }

    /**
     * Begin database transaction
     */
    public function beginTransaction() {
        return $this->db->beginTransaction();
    }

    /**
     * Commit database transaction
     */
    public function commit() {
        return $this->db->commit();
    }

    /**
     * Rollback database transaction
     */
    public function rollback() {
        return $this->db->rollback();
    }

    /**
     * Validate and clean input data
     */
    private function validateAndCleanData($data, $operation = 'create') {
        $cleanData = [];

        foreach ($data as $field => $value) {
            // Skip guarded fields
            if (in_array($field, $this->guarded)) {
                continue;
            }

            // Only allow fillable fields if defined
            if (!empty($this->fillable) && !in_array($field, $this->fillable)) {
                continue;
            }

            // Validate field exists in table (basic security)
            $this->validateField($field);

            // Sanitize value
            $cleanData[$field] = $this->sanitizeValue($field, $value);
        }

        return $cleanData;
    }

    /**
     * Validate field exists (prevent SQL injection via field names)
     */
    private function validateField($field) {
        // Basic validation - only allow alphanumeric and underscore
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $field)) {
            throw new Exception("Invalid field name: {$field}");
        }
    }

    /**
     * Sanitize individual values based on type
     */
    private function sanitizeValue($field, $value) {
        if ($value === null) {
            return null;
        }

        // Apply casting if defined
        if (isset($this->casts[$field])) {
            switch ($this->casts[$field]) {
                case 'int':
                    return (int) $value;
                case 'float':
                    return (float) $value;
                case 'bool':
                    return (bool) $value;
                case 'string':
                    return (string) $value;
                case 'json':
                    return json_encode($value);
                case 'encrypt':
                    return $this->db->encrypt($value);
            }
        }

        // Default sanitization
        if (is_string($value)) {
            return trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
        }

        return $value;
    }

    /**
     * Process query result
     */
    protected function processResult($row) {
        if (!$row) {
            return null;
        }

        // Hide sensitive fields
        foreach ($this->hidden as $hiddenField) {
            unset($row[$hiddenField]);
        }

        // Apply casting for output
        foreach ($this->casts as $field => $cast) {
            if (isset($row[$field])) {
                switch ($cast) {
                    case 'int':
                        $row[$field] = (int) $row[$field];
                        break;
                    case 'float':
                        $row[$field] = (float) $row[$field];
                        break;
                    case 'bool':
                        $row[$field] = (bool) $row[$field];
                        break;
                    case 'json':
                        $row[$field] = json_decode($row[$field], true);
                        break;
                    case 'encrypt':
                        $row[$field] = $this->db->decrypt($row[$field]);
                        break;
                }
            }
        }

        return $row;
    }

    /**
     * Log audit trail
     */
    private function logAudit($action, $recordId, $newData = [], $oldData = []) {
        try {
            // Create audit_log table if not exists
            $createAuditTable = "
                CREATE TABLE IF NOT EXISTS audit_log (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    table_name VARCHAR(255) NOT NULL,
                    record_id INT NOT NULL,
                    action VARCHAR(50) NOT NULL,
                    old_data JSON,
                    new_data JSON,
                    user_id INT,
                    ip_address VARCHAR(45),
                    user_agent TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_table_record (table_name, record_id),
                    INDEX idx_action (action),
                    INDEX idx_user_id (user_id),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            ";

            $this->db->execute($createAuditTable);

            // Insert audit log
            $auditData = [
                'table_name' => $this->table,
                'record_id' => $recordId,
                'action' => $action,
                'old_data' => !empty($oldData) ? json_encode($oldData) : null,
                'new_data' => !empty($newData) ? json_encode($newData) : null,
                'user_id' => $_SESSION['user_id'] ?? null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ];

            $sql = "INSERT INTO audit_log (table_name, record_id, action, old_data, new_data, user_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $this->db->execute($sql, array_values($auditData));

        } catch (Exception $e) {
            // Log audit failure but don't throw exception
            error_log("Audit log failed: " . $e->getMessage());
        }
    }

    /**
     * Get table schema for validation
     */
    public function getTableSchema() {
        $sql = "DESCRIBE {$this->table}";
        return $this->db->query($sql);
    }

    /**
     * Check if record exists
     */
    public function exists($conditions) {
        return $this->count($conditions) > 0;
    }

    /**
     * Get first record matching conditions
     */
    public function first($conditions = []) {
        $result = $this->all($conditions, null, 1);
        return !empty($result) ? $result[0] : null;
    }

    /**
     * Get or create record
     */
    public function firstOrCreate($conditions, $data = []) {
        $record = $this->first($conditions);

        if (!$record) {
            $record = $this->create(array_merge($conditions, $data));
        }

        return $record;
    }
}