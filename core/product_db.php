<?php
/**
 * ProductDB.php - Xử lý database liên quan đến sản phẩm
 */

class ProductDB {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Lấy tất cả sản phẩm
     * @param int $limit
     * @return array
     */
    public function getAll($limit = 0) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                ORDER BY p.id DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy sản phẩm theo ID
     * @param int $id
     * @return array|null
     */
    public function getById($id) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.id = :id 
                LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Lấy sản phẩm theo slug
     * @param string $slug
     * @return array|null
     */
    public function getBySlug($slug) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.slug = :slug 
                LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Lấy sản phẩm theo danh mục
     * @param int $categoryId
     * @param int $limit
     * @return array
     */
    public function getByCategory($categoryId, $limit = 0) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.category_id = :category_id 
                ORDER BY p.id DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['category_id' => $categoryId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy sản phẩm nổi bật
     * @param int $limit
     * @return array
     */
    public function getFeatured($limit = 8) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.is_featured = 1 
                ORDER BY p.id DESC 
                LIMIT :limit";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy sản phẩm mới nhất
     * @param int $limit
     * @return array
     */
    public function getLatest($limit = 8) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                ORDER BY p.created_at DESC, p.id DESC 
                LIMIT :limit";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy sản phẩm bán chạy
     * @param int $limit
     * @return array
     */
    public function getBestSellers($limit = 8) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                ORDER BY p.sold_count DESC 
                LIMIT :limit";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy sản phẩm đang giảm giá
     * @param int $limit
     * @return array
     */
    public function getOnSale($limit = 8) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.sale_price > 0 AND p.sale_price < p.price 
                ORDER BY p.id DESC 
                LIMIT :limit";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Tìm kiếm sản phẩm
     * @param string $keyword
     * @param int $limit
     * @return array
     */
    public function search($keyword, $limit = 0) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.name LIKE :keyword 
                   OR p.description LIKE :keyword 
                ORDER BY p.name ASC";
        
        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['keyword' => '%' . $keyword . '%']);
        return $stmt->fetchAll();
    }
    
    /**
     * Thêm sản phẩm mới
     * @param array $data
     * @return array
     */
    public function create($data) {
        if (empty($data['name'])) {
            return [
                'success' => false,
                'message' => 'Tên sản phẩm không được để trống!'
            ];
        }
        
        try {
            $slug = $this->createSlug($data['name']);
            
            $sql = "INSERT INTO products (name, slug, description, price, sale_price, 
                    image, category_id, stock, is_featured, created_at) 
                    VALUES (:name, :slug, :description, :price, :sale_price, 
                    :image, :category_id, :stock, :is_featured, NOW())";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? '',
                'price' => $data['price'] ?? 0,
                'sale_price' => $data['sale_price'] ?? 0,
                'image' => $data['image'] ?? '',
                'category_id' => $data['category_id'] ?? null,
                'stock' => $data['stock'] ?? 0,
                'is_featured' => $data['is_featured'] ?? 0
            ]);
            
            return [
                'success' => true,
                'message' => 'Thêm sản phẩm thành công!',
                'id' => $this->pdo->lastInsertId()
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Cập nhật sản phẩm
     * @param int $id
     * @param array $data
     * @return array
     */
    public function update($id, $data) {
        if (empty($data['name'])) {
            return [
                'success' => false,
                'message' => 'Tên sản phẩm không được để trống!'
            ];
        }
        
        try {
            $slug = $this->createSlug($data['name']);
            
            $sql = "UPDATE products SET 
                    name = :name, 
                    slug = :slug, 
                    description = :description, 
                    price = :price, 
                    sale_price = :sale_price, 
                    image = :image, 
                    category_id = :category_id, 
                    stock = :stock, 
                    is_featured = :is_featured,
                    updated_at = NOW() 
                    WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'id' => $id,
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? '',
                'price' => $data['price'] ?? 0,
                'sale_price' => $data['sale_price'] ?? 0,
                'image' => $data['image'] ?? '',
                'category_id' => $data['category_id'] ?? null,
                'stock' => $data['stock'] ?? 0,
                'is_featured' => $data['is_featured'] ?? 0
            ]);
            
            return [
                'success' => true,
                'message' => 'Cập nhật sản phẩm thành công!'
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Xóa sản phẩm
     * @param int $id
     * @return array
     */
    public function delete($id) {
        try {
            $sql = "DELETE FROM products WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            
            return [
                'success' => true,
                'message' => 'Xóa sản phẩm thành công!'
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Cập nhật số lượng tồn kho
     * @param int $id
     * @param int $quantity - Số lượng thay đổi (âm = giảm, dương = tăng)
     * @return bool
     */
    public function updateStock($id, $quantity) {
        try {
            $sql = "UPDATE products SET stock = stock + :quantity WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['quantity' => $quantity, 'id' => $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Tăng số lượng đã bán
     * @param int $id
     * @param int $quantity
     * @return bool
     */
    public function increaseSoldCount($id, $quantity = 1) {
        try {
            $sql = "UPDATE products SET sold_count = sold_count + :quantity WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['quantity' => $quantity, 'id' => $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Đếm tổng số sản phẩm
     * @param int|null $categoryId
     * @return int
     */
    public function count($categoryId = null) {
        if ($categoryId) {
            $sql = "SELECT COUNT(*) as total FROM products WHERE category_id = :category_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['category_id' => $categoryId]);
        } else {
            $sql = "SELECT COUNT(*) as total FROM products";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
        }
        
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
    
    /**
     * Phân trang sản phẩm
     * @param int $page
     * @param int $perPage
     * @param int|null $categoryId
     * @return array
     */
    public function paginate($page = 1, $perPage = 12, $categoryId = null) {
        $page = max(1, (int)$page);
        $offset = ($page - 1) * $perPage;
        
        // Đếm tổng
        $total = $this->count($categoryId);
        $totalPages = ceil($total / $perPage);
        
        // Lấy dữ liệu
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id";
        
        $params = [];
        if ($categoryId) {
            $sql .= " WHERE p.category_id = :category_id";
            $params['category_id'] = $categoryId;
        }
        
        $sql .= " ORDER BY p.id DESC LIMIT {$offset}, {$perPage}";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'perPage' => $perPage
        ];
    }
    
    /**
     * Lấy sản phẩm liên quan
     * @param int $productId
     * @param int $limit
     * @return array
     */
    public function getRelated($productId, $limit = 4) {
        // Lấy category của sản phẩm hiện tại
        $product = $this->getById($productId);
        if (!$product || !$product['category_id']) {
            return [];
        }
        
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.category_id = :category_id AND p.id != :product_id 
                ORDER BY RAND() 
                LIMIT :limit";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':category_id', $product['category_id'], PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Tạo slug từ chuỗi
     * @param string $str
     * @return string
     */
    private function createSlug($str) {
        $str = mb_strtolower($str, 'UTF-8');
        
        $vietnamese = [
            'à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ',
            'è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ',
            'ì','í','ị','ỉ','ĩ',
            'ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ',
            'ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ',
            'ỳ','ý','ỵ','ỷ','ỹ',
            'đ'
        ];
        
        $replacements = [
            'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
            'e','e','e','e','e','e','e','e','e','e','e',
            'i','i','i','i','i',
            'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
            'u','u','u','u','u','u','u','u','u','u','u',
            'y','y','y','y','y',
            'd'
        ];
        
        $str = str_replace($vietnamese, $replacements, $str);
        $str = preg_replace('/[^a-z0-9\s-]/', '', $str);
        $str = preg_replace('/[\s-]+/', '-', $str);
        $str = trim($str, '-');
        
        return $str;
    }
    
    /**
     * Lấy giá hiển thị (giá sale nếu có, không thì giá gốc)
     * @param array $product
     * @return float
     */
    public static function getDisplayPrice($product) {
        if (!empty($product['sale_price']) && $product['sale_price'] > 0 && $product['sale_price'] < $product['price']) {
            return $product['sale_price'];
        }
        return $product['price'];
    }
    
    /**
     * Kiểm tra sản phẩm còn hàng không
     * @param array $product
     * @return bool
     */
    public static function isInStock($product) {
        return !isset($product['stock']) || $product['stock'] > 0;
    }
}
