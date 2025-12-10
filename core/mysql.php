<?php
/**
 * MySQL.php - Class wrapper cho các thao tác MySQL cơ bản
 * Cung cấp các phương thức CRUD đơn giản
 */

class MySQL {
    private $pdo;
    private $table;
    private $lastInsertId;
    private $rowCount;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Set bảng làm việc
     * @param string $table
     * @return $this
     */
    public function table($table) {
        $this->table = $table;
        return $this;
    }
    
    /**
     * Lấy tất cả bản ghi
     * @param string $orderBy
     * @param string $order
     * @return array
     */
    public function getAll($orderBy = 'id', $order = 'DESC') {
        $sql = "SELECT * FROM {$this->table} ORDER BY {$orderBy} {$order}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy bản ghi theo ID
     * @param int $id
     * @return array|null
     */
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Lấy bản ghi theo điều kiện
     * @param array $conditions - ['field' => 'value']
     * @param string $orderBy
     * @param string $order
     * @return array
     */
    public function getWhere($conditions, $orderBy = 'id', $order = 'DESC') {
        $where = [];
        $params = [];
        
        foreach ($conditions as $field => $value) {
            $where[] = "{$field} = :{$field}";
            $params[$field] = $value;
        }
        
        $whereClause = implode(' AND ', $where);
        $sql = "SELECT * FROM {$this->table} WHERE {$whereClause} ORDER BY {$orderBy} {$order}";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy một bản ghi theo điều kiện
     * @param array $conditions
     * @return array|null
     */
    public function getOneWhere($conditions) {
        $where = [];
        $params = [];
        
        foreach ($conditions as $field => $value) {
            $where[] = "{$field} = :{$field}";
            $params[$field] = $value;
        }
        
        $whereClause = implode(' AND ', $where);
        $sql = "SELECT * FROM {$this->table} WHERE {$whereClause} LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Thêm bản ghi mới
     * @param array $data - ['field' => 'value']
     * @return int|false - ID của bản ghi mới hoặc false nếu thất bại
     */
    public function insert($data) {
        $fields = array_keys($data);
        $placeholders = array_map(function($f) { return ':' . $f; }, $fields);
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($data);
            $this->lastInsertId = $this->pdo->lastInsertId();
            return $this->lastInsertId;
        } catch (PDOException $e) {
            error_log("MySQL Insert Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Cập nhật bản ghi
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        $set = [];
        foreach ($data as $field => $value) {
            $set[] = "{$field} = :{$field}";
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE id = :id";
        $data['id'] = $id;
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($data);
            $this->rowCount = $stmt->rowCount();
            return true;
        } catch (PDOException $e) {
            error_log("MySQL Update Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Cập nhật bản ghi theo điều kiện
     * @param array $conditions
     * @param array $data
     * @return bool
     */
    public function updateWhere($conditions, $data) {
        $set = [];
        $params = [];
        
        foreach ($data as $field => $value) {
            $set[] = "{$field} = :set_{$field}";
            $params["set_{$field}"] = $value;
        }
        
        $where = [];
        foreach ($conditions as $field => $value) {
            $where[] = "{$field} = :where_{$field}";
            $params["where_{$field}"] = $value;
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE " . implode(' AND ', $where);
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $this->rowCount = $stmt->rowCount();
            return true;
        } catch (PDOException $e) {
            error_log("MySQL UpdateWhere Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Xóa bản ghi theo ID
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $this->rowCount = $stmt->rowCount();
            return $this->rowCount > 0;
        } catch (PDOException $e) {
            error_log("MySQL Delete Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Xóa bản ghi theo điều kiện
     * @param array $conditions
     * @return bool
     */
    public function deleteWhere($conditions) {
        $where = [];
        $params = [];
        
        foreach ($conditions as $field => $value) {
            $where[] = "{$field} = :{$field}";
            $params[$field] = $value;
        }
        
        $sql = "DELETE FROM {$this->table} WHERE " . implode(' AND ', $where);
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $this->rowCount = $stmt->rowCount();
            return true;
        } catch (PDOException $e) {
            error_log("MySQL DeleteWhere Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Đếm số bản ghi
     * @param array $conditions
     * @return int
     */
    public function count($conditions = []) {
        if (empty($conditions)) {
            $sql = "SELECT COUNT(*) as total FROM {$this->table}";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
        } else {
            $where = [];
            $params = [];
            
            foreach ($conditions as $field => $value) {
                $where[] = "{$field} = :{$field}";
                $params[$field] = $value;
            }
            
            $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE " . implode(' AND ', $where);
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
        }
        
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
    
    /**
     * Tìm kiếm
     * @param string $field
     * @param string $keyword
     * @param string $orderBy
     * @param string $order
     * @return array
     */
    public function search($field, $keyword, $orderBy = 'id', $order = 'DESC') {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} LIKE :keyword ORDER BY {$orderBy} {$order}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['keyword' => '%' . $keyword . '%']);
        return $stmt->fetchAll();
    }
    
    /**
     * Phân trang
     * @param int $page
     * @param int $perPage
     * @param array $conditions
     * @param string $orderBy
     * @param string $order
     * @return array ['data' => array, 'total' => int, 'totalPages' => int, 'currentPage' => int]
     */
    public function paginate($page = 1, $perPage = 10, $conditions = [], $orderBy = 'id', $order = 'DESC') {
        $page = max(1, (int)$page);
        $offset = ($page - 1) * $perPage;
        
        // Đếm tổng số bản ghi
        $total = $this->count($conditions);
        $totalPages = ceil($total / $perPage);
        
        // Lấy dữ liệu
        if (empty($conditions)) {
            $sql = "SELECT * FROM {$this->table} ORDER BY {$orderBy} {$order} LIMIT {$offset}, {$perPage}";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
        } else {
            $where = [];
            $params = [];
            
            foreach ($conditions as $field => $value) {
                $where[] = "{$field} = :{$field}";
                $params[$field] = $value;
            }
            
            $sql = "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $where) . 
                   " ORDER BY {$orderBy} {$order} LIMIT {$offset}, {$perPage}";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
        }
        
        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'perPage' => $perPage
        ];
    }
    
    /**
     * Thực thi raw query
     * @param string $sql
     * @param array $params
     * @return array|bool
     */
    public function raw($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            // Kiểm tra nếu là SELECT query
            if (stripos($sql, 'SELECT') === 0) {
                return $stmt->fetchAll();
            }
            
            $this->rowCount = $stmt->rowCount();
            $this->lastInsertId = $this->pdo->lastInsertId();
            return true;
        } catch (PDOException $e) {
            error_log("MySQL Raw Query Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Bắt đầu transaction
     */
    public function beginTransaction() {
        $this->pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        $this->pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->pdo->rollBack();
    }
    
    /**
     * Lấy ID của bản ghi vừa thêm
     * @return int
     */
    public function getLastInsertId() {
        return $this->lastInsertId;
    }
    
    /**
     * Lấy số dòng bị ảnh hưởng
     * @return int
     */
    public function getRowCount() {
        return $this->rowCount;
    }
    
    /**
     * Kiểm tra bản ghi có tồn tại không
     * @param array $conditions
     * @return bool
     */
    public function exists($conditions) {
        return $this->count($conditions) > 0;
    }
}
