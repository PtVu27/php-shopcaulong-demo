<?php
/**
 * CartDB - Class quản lý giỏ hàng (Session-based)
 */
class CartDB {
    private $pdo;
    private $productDB;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->productDB = new ProductDB($pdo);
        $this->initCart();
    }
    
    /**
     * Khởi tạo giỏ hàng trong session
     */
    private function initCart() {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }
    
    /**
     * Lấy toàn bộ giỏ hàng
     */
    public function getAll() {
        $cart = [];
        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $product = $this->productDB->getById($productId);
            if ($product) {
                $product['cart_quantity'] = $quantity;
                $product['subtotal'] = $product['price'] * $quantity;
                $cart[] = $product;
            }
        }
        return $cart;
    }
    
    /**
     * Thêm sản phẩm vào giỏ hàng
     */
    public function add($productId, $quantity = 1) {
        $product = $this->productDB->getById($productId);
        if (!$product) {
            return [
                'success' => false,
                'message' => 'Sản phẩm không tồn tại!'
            ];
        }
        
        if ($quantity < 1) {
            return [
                'success' => false,
                'message' => 'Số lượng không hợp lệ!'
            ];
        }
        
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] += $quantity;
        } else {
            $_SESSION['cart'][$productId] = $quantity;
        }
        
        return [
            'success' => true,
            'message' => 'Đã thêm sản phẩm vào giỏ hàng!',
            'cart_count' => $this->getCount(),
            'total' => $this->getTotal()
        ];
    }
    
    /**
     * Cập nhật số lượng sản phẩm
     */
    public function update($productId, $quantity) {
        if (!isset($_SESSION['cart'][$productId])) {
            return [
                'success' => false,
                'message' => 'Sản phẩm không có trong giỏ hàng!'
            ];
        }
        
        if ($quantity < 1) {
            return $this->remove($productId);
        }
        
        $_SESSION['cart'][$productId] = $quantity;
        
        return [
            'success' => true,
            'message' => 'Đã cập nhật số lượng!',
            'cart_count' => $this->getCount(),
            'total' => $this->getTotal()
        ];
    }
    
    /**
     * Xóa sản phẩm khỏi giỏ hàng
     */
    public function remove($productId) {
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
            return [
                'success' => true,
                'message' => 'Đã xóa sản phẩm khỏi giỏ hàng!',
                'cart_count' => $this->getCount(),
                'total' => $this->getTotal()
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Sản phẩm không có trong giỏ hàng!'
        ];
    }
    
    /**
     * Xóa toàn bộ giỏ hàng
     */
    public function clear() {
        $_SESSION['cart'] = [];
        return [
            'success' => true,
            'message' => 'Đã xóa toàn bộ giỏ hàng!'
        ];
    }
    
    /**
     * Lấy tổng số lượng sản phẩm trong giỏ
     */
    public function getCount() {
        return array_sum($_SESSION['cart']);
    }
    
    /**
     * Lấy số loại sản phẩm trong giỏ
     */
    public function getItemCount() {
        return count($_SESSION['cart']);
    }
    
    /**
     * Lấy tổng tiền giỏ hàng
     */
    public function getTotal() {
        $total = 0;
        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $product = $this->productDB->getById($productId);
            if ($product) {
                $total += $product['price'] * $quantity;
            }
        }
        return $total;
    }
    
    /**
     * Lấy tổng tiền đã format
     */
    public function getFormattedTotal() {
        return formatMoney($this->getTotal());
    }
    
    /**
     * Kiểm tra giỏ hàng có trống không
     */
    public function isEmpty() {
        return empty($_SESSION['cart']);
    }
    
    /**
     * Kiểm tra sản phẩm có trong giỏ hàng không
     */
    public function hasProduct($productId) {
        return isset($_SESSION['cart'][$productId]);
    }
    
    /**
     * Lấy số lượng của một sản phẩm trong giỏ
     */
    public function getQuantity($productId) {
        return isset($_SESSION['cart'][$productId]) ? $_SESSION['cart'][$productId] : 0;
    }
    
    /**
     * Áp dụng mã giảm giá (nếu có)
     */
    public function applyCoupon($code) {
        // TODO: Implement coupon system
        // Có thể tạo bảng coupons trong database
        $discount = 0;
        
        // Ví dụ mã giảm giá cứng
        $coupons = [
            'GIAM10' => ['type' => 'percent', 'value' => 10],
            'GIAM50K' => ['type' => 'fixed', 'value' => 50000],
            'GIAM100K' => ['type' => 'fixed', 'value' => 100000],
        ];
        
        $code = strtoupper($code);
        if (isset($coupons[$code])) {
            $coupon = $coupons[$code];
            $total = $this->getTotal();
            
            if ($coupon['type'] === 'percent') {
                $discount = $total * ($coupon['value'] / 100);
            } else {
                $discount = $coupon['value'];
            }
            
            $_SESSION['coupon'] = [
                'code' => $code,
                'discount' => $discount
            ];
            
            return [
                'success' => true,
                'message' => 'Đã áp dụng mã giảm giá!',
                'discount' => $discount
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Mã giảm giá không hợp lệ!'
        ];
    }
    
    /**
     * Xóa mã giảm giá
     */
    public function removeCoupon() {
        if (isset($_SESSION['coupon'])) {
            unset($_SESSION['coupon']);
        }
        return [
            'success' => true,
            'message' => 'Đã xóa mã giảm giá!'
        ];
    }
    
    /**
     * Lấy thông tin mã giảm giá đang áp dụng
     */
    public function getCoupon() {
        return isset($_SESSION['coupon']) ? $_SESSION['coupon'] : null;
    }
    
    /**
     * Lấy tổng tiền sau giảm giá
     */
    public function getFinalTotal() {
        $total = $this->getTotal();
        $coupon = $this->getCoupon();
        
        if ($coupon) {
            $total -= $coupon['discount'];
        }
        
        return max(0, $total);
    }
    
    /**
     * Tính phí vận chuyển
     */
    public function getShippingFee($province = '') {
        $total = $this->getTotal();
        
        // Miễn phí ship cho đơn hàng trên 500k
        if ($total >= 500000) {
            return 0;
        }
        
        // Phí ship mặc định
        $fee = 30000;
        
        // Các tỉnh miền núi phí cao hơn
        $remoteProvinces = ['Hà Giang', 'Cao Bằng', 'Lào Cai', 'Lai Châu', 'Điện Biên', 'Sơn La'];
        if (in_array($province, $remoteProvinces)) {
            $fee = 50000;
        }
        
        return $fee;
    }
    
    /**
     * Lấy dữ liệu giỏ hàng để tạo đơn hàng
     */
    public function getCartDataForOrder() {
        $items = [];
        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $product = $this->productDB->getById($productId);
            if ($product) {
                $items[] = [
                    'product_id' => $productId,
                    'product_name' => $product['name'],
                    'product_image' => $product['image'] ?? '',
                    'price' => $product['price'],
                    'quantity' => $quantity,
                    'subtotal' => $product['price'] * $quantity
                ];
            }
        }
        return $items;
    }
}
?>
