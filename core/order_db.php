<?php
/**
 * OrderDB.php - Xử lý database liên quan đến đơn hàng
 */

class OrderDB {
    private $pdo;
    
    // Các trạng thái đơn hàng
    const STATUS_PENDING = 'pending';           // Chờ xử lý
    const STATUS_CONFIRMED = 'confirmed';       // Đã xác nhận
    const STATUS_PROCESSING = 'processing';     // Đang xử lý
    const STATUS_SHIPPING = 'shipping';         // Đang giao hàng
    const STATUS_DELIVERED = 'delivered';       // Đã giao hàng
    const STATUS_COMPLETED = 'completed';       // Hoàn thành
    const STATUS_CANCELLED = 'cancelled';       // Đã hủy
    const STATUS_REFUNDED = 'refunded';         // Đã hoàn tiền
    
    // Các phương thức thanh toán
    const PAYMENT_COD = 'cod';                  // Thanh toán khi nhận hàng
    const PAYMENT_BANKING = 'banking';          // Chuyển khoản ngân hàng
    const PAYMENT_MOMO = 'momo';                // Ví MoMo
    const PAYMENT_VNPAY = 'vnpay';              // VNPay
    const PAYMENT_ZALOPAY = 'zalopay';          // ZaloPay
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Lấy tất cả đơn hàng
     * @param int $limit
     * @return array
     */
    public function getAll($limit = 0) {
        $sql = "SELECT o.*, u.email as user_email, u.name as user_name 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                ORDER BY o.created_at DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy đơn hàng theo ID
     * @param int $id
     * @return array|null
     */
    public function getById($id) {
        $sql = "SELECT o.*, u.email as user_email, u.name as user_name 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                WHERE o.id = :id 
                LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Lấy đơn hàng theo mã đơn hàng
     * @param string $orderCode
     * @return array|null
     */
    public function getByCode($orderCode) {
        $sql = "SELECT o.*, u.email as user_email, u.name as user_name 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                WHERE o.order_code = :order_code 
                LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['order_code' => $orderCode]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Lấy đơn hàng theo user
     * @param int $userId
     * @param int $limit
     * @return array
     */
    public function getByUser($userId, $limit = 0) {
        $sql = "SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Lấy đơn hàng theo trạng thái
     * @param string $status
     * @param int $limit
     * @return array
     */
    public function getByStatus($status, $limit = 0) {
        $sql = "SELECT o.*, u.email as user_email, u.name as user_name 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                WHERE o.status = :status 
                ORDER BY o.created_at DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['status' => $status]);
        return $stmt->fetchAll();
    }
    
    /**
     * Tạo đơn hàng mới
     * @param array $orderData
     * @param array $items - Mảng các sản phẩm trong đơn hàng
     * @return array
     */
    public function create($orderData, $items) {
        try {
            $this->pdo->beginTransaction();
            
            // Tạo mã đơn hàng nếu chưa có
            if (empty($orderData['order_code'])) {
                $orderData['order_code'] = $this->generateOrderCode();
            }
            
            // Tính tổng tiền
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += $item['price'] * $item['quantity'];
            }
            
            $shipping_fee = $orderData['shipping_fee'] ?? 0;
            $discount = $orderData['discount'] ?? 0;
            $total = $subtotal + $shipping_fee - $discount;
            
            // Thêm đơn hàng
            $sql = "INSERT INTO orders (order_code, user_id, customer_name, customer_email, 
                    customer_phone, shipping_address, subtotal, shipping_fee, discount, 
                    total, payment_method, status, note, created_at) 
                    VALUES (:order_code, :user_id, :customer_name, :customer_email, 
                    :customer_phone, :shipping_address, :subtotal, :shipping_fee, :discount, 
                    :total, :payment_method, :status, :note, NOW())";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'order_code' => $orderData['order_code'],
                'user_id' => $orderData['user_id'] ?? null,
                'customer_name' => $orderData['customer_name'],
                'customer_email' => $orderData['customer_email'],
                'customer_phone' => $orderData['customer_phone'],
                'shipping_address' => $orderData['shipping_address'],
                'subtotal' => $subtotal,
                'shipping_fee' => $shipping_fee,
                'discount' => $discount,
                'total' => $total,
                'payment_method' => $orderData['payment_method'] ?? self::PAYMENT_COD,
                'status' => self::STATUS_PENDING,
                'note' => $orderData['note'] ?? ''
            ]);
            
            $orderId = $this->pdo->lastInsertId();
            
            // Thêm chi tiết đơn hàng
            $sqlItem = "INSERT INTO order_items (order_id, product_id, product_name, 
                        product_image, price, quantity, subtotal) 
                        VALUES (:order_id, :product_id, :product_name, :product_image, 
                        :price, :quantity, :subtotal)";
            $stmtItem = $this->pdo->prepare($sqlItem);
            
            foreach ($items as $item) {
                $stmtItem->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'product_image' => $item['product_image'] ?? '',
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['price'] * $item['quantity']
                ]);
                
                // Giảm số lượng tồn kho (nếu cần)
                // $this->updateProductStock($item['product_id'], $item['quantity']);
            }
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'message' => 'Đặt hàng thành công!',
                'order_id' => $orderId,
                'order_code' => $orderData['order_code']
            ];
            
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return [
                'success' => false,
                'message' => 'Lỗi đặt hàng: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Cập nhật trạng thái đơn hàng
     * @param int $orderId
     * @param string $status
     * @return array
     */
    public function updateStatus($orderId, $status) {
        $validStatuses = [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
            self::STATUS_PROCESSING,
            self::STATUS_SHIPPING,
            self::STATUS_DELIVERED,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
            self::STATUS_REFUNDED
        ];
        
        if (!in_array($status, $validStatuses)) {
            return [
                'success' => false,
                'message' => 'Trạng thái không hợp lệ!'
            ];
        }
        
        try {
            $sql = "UPDATE orders SET status = :status, updated_at = NOW() WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['status' => $status, 'id' => $orderId]);
            
            return [
                'success' => true,
                'message' => 'Cập nhật trạng thái thành công!'
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Hủy đơn hàng
     * @param int $orderId
     * @param string $reason
     * @return array
     */
    public function cancel($orderId, $reason = '') {
        $order = $this->getById($orderId);
        
        if (!$order) {
            return [
                'success' => false,
                'message' => 'Đơn hàng không tồn tại!'
            ];
        }
        
        // Chỉ cho phép hủy đơn hàng ở trạng thái pending hoặc confirmed
        if (!in_array($order['status'], [self::STATUS_PENDING, self::STATUS_CONFIRMED])) {
            return [
                'success' => false,
                'message' => 'Không thể hủy đơn hàng ở trạng thái này!'
            ];
        }
        
        try {
            $sql = "UPDATE orders SET status = :status, cancel_reason = :reason, 
                    updated_at = NOW() WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'status' => self::STATUS_CANCELLED,
                'reason' => $reason,
                'id' => $orderId
            ]);
            
            // Hoàn lại số lượng tồn kho (nếu cần)
            // $this->restoreProductStock($orderId);
            
            return [
                'success' => true,
                'message' => 'Hủy đơn hàng thành công!'
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Lấy chi tiết đơn hàng (các sản phẩm)
     * @param int $orderId
     * @return array
     */
    public function getOrderItems($orderId) {
        $sql = "SELECT * FROM order_items WHERE order_id = :order_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Đếm số đơn hàng theo trạng thái
     * @param string $status
     * @return int
     */
    public function countByStatus($status = null) {
        if ($status) {
            $sql = "SELECT COUNT(*) as total FROM orders WHERE status = :status";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['status' => $status]);
        } else {
            $sql = "SELECT COUNT(*) as total FROM orders";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
        }
        
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
    
    /**
     * Tính tổng doanh thu
     * @param string $startDate
     * @param string $endDate
     * @return float
     */
    public function getTotalRevenue($startDate = null, $endDate = null) {
        $sql = "SELECT SUM(total) as revenue FROM orders WHERE status = :status";
        $params = ['status' => self::STATUS_COMPLETED];
        
        if ($startDate) {
            $sql .= " AND DATE(created_at) >= :start_date";
            $params['start_date'] = $startDate;
        }
        
        if ($endDate) {
            $sql .= " AND DATE(created_at) <= :end_date";
            $params['end_date'] = $endDate;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result['revenue'] ?? 0;
    }
    
    /**
     * Lấy thống kê đơn hàng
     * @return array
     */
    public function getStatistics() {
        return [
            'pending' => $this->countByStatus(self::STATUS_PENDING),
            'confirmed' => $this->countByStatus(self::STATUS_CONFIRMED),
            'processing' => $this->countByStatus(self::STATUS_PROCESSING),
            'shipping' => $this->countByStatus(self::STATUS_SHIPPING),
            'delivered' => $this->countByStatus(self::STATUS_DELIVERED),
            'completed' => $this->countByStatus(self::STATUS_COMPLETED),
            'cancelled' => $this->countByStatus(self::STATUS_CANCELLED),
            'total' => $this->countByStatus(),
            'revenue' => $this->getTotalRevenue()
        ];
    }
    
    /**
     * Tìm kiếm đơn hàng
     * @param string $keyword
     * @return array
     */
    public function search($keyword) {
        $sql = "SELECT o.*, u.email as user_email, u.name as user_name 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                WHERE o.order_code LIKE :keyword 
                   OR o.customer_name LIKE :keyword 
                   OR o.customer_email LIKE :keyword 
                   OR o.customer_phone LIKE :keyword 
                ORDER BY o.created_at DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['keyword' => '%' . $keyword . '%']);
        return $stmt->fetchAll();
    }
    
    /**
     * Phân trang đơn hàng
     * @param int $page
     * @param int $perPage
     * @param string $status
     * @return array
     */
    public function paginate($page = 1, $perPage = 10, $status = null) {
        $page = max(1, (int)$page);
        $offset = ($page - 1) * $perPage;
        
        // Đếm tổng
        $total = $this->countByStatus($status);
        $totalPages = ceil($total / $perPage);
        
        // Lấy dữ liệu
        $sql = "SELECT o.*, u.email as user_email, u.name as user_name 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id";
        
        $params = [];
        if ($status) {
            $sql .= " WHERE o.status = :status";
            $params['status'] = $status;
        }
        
        $sql .= " ORDER BY o.created_at DESC LIMIT {$offset}, {$perPage}";
        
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
     * Tạo mã đơn hàng duy nhất
     * @return string
     */
    private function generateOrderCode() {
        do {
            $code = 'ORD' . date('Ymd') . strtoupper(substr(uniqid(), -6));
            $exists = $this->getByCode($code);
        } while ($exists);
        
        return $code;
    }
    
    /**
     * Lấy danh sách trạng thái
     * @return array
     */
    public static function getStatusList() {
        return [
            self::STATUS_PENDING => 'Chờ xử lý',
            self::STATUS_CONFIRMED => 'Đã xác nhận',
            self::STATUS_PROCESSING => 'Đang xử lý',
            self::STATUS_SHIPPING => 'Đang giao hàng',
            self::STATUS_DELIVERED => 'Đã giao hàng',
            self::STATUS_COMPLETED => 'Hoàn thành',
            self::STATUS_CANCELLED => 'Đã hủy',
            self::STATUS_REFUNDED => 'Đã hoàn tiền'
        ];
    }
    
    /**
     * Lấy danh sách phương thức thanh toán
     * @return array
     */
    public static function getPaymentMethods() {
        return [
            self::PAYMENT_COD => 'Thanh toán khi nhận hàng (COD)',
            self::PAYMENT_BANKING => 'Chuyển khoản ngân hàng',
            self::PAYMENT_MOMO => 'Ví MoMo',
            self::PAYMENT_VNPAY => 'VNPay',
            self::PAYMENT_ZALOPAY => 'ZaloPay'
        ];
    }
    
    /**
     * Lấy tên trạng thái
     * @param string $status
     * @return string
     */
    public static function getStatusName($status) {
        $list = self::getStatusList();
        return $list[$status] ?? 'Không xác định';
    }
    
    /**
     * Lấy class CSS cho badge trạng thái
     * @param string $status
     * @return string
     */
    public static function getStatusBadgeClass($status) {
        $classes = [
            self::STATUS_PENDING => 'bg-warning',
            self::STATUS_CONFIRMED => 'bg-info',
            self::STATUS_PROCESSING => 'bg-primary',
            self::STATUS_SHIPPING => 'bg-primary',
            self::STATUS_DELIVERED => 'bg-success',
            self::STATUS_COMPLETED => 'bg-success',
            self::STATUS_CANCELLED => 'bg-danger',
            self::STATUS_REFUNDED => 'bg-secondary'
        ];
        
        return $classes[$status] ?? 'bg-secondary';
    }
}
