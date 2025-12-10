<?php
/**
 * Auth.php - Xử lý xác thực người dùng
 * Đăng nhập, đăng xuất, kiểm tra session
 */

class Auth
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Đăng nhập người dùng
     * @param string $email
     * @param string $password
     * @return array ['success' => bool, 'message' => string, 'user' => array|null]
     */
    public function login($email, $password)
    {
        // Validate dữ liệu
        if (empty($email) || empty($password)) {
            return [
                'success' => false,
                'message' => 'Vui lòng nhập đầy đủ email và mật khẩu!',
                'user' => null
            ];
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Email không hợp lệ!',
                'user' => null
            ];
        }

        try {
            // Truy vấn user từ database
            $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Email không tồn tại trong hệ thống!',
                    'user' => null
                ];
            }

            // So sánh password (plain text - nên dùng password_verify trong production)
            if ($password !== $user['password']) {
                return [
                    'success' => false,
                    'message' => 'Mật khẩu không chính xác!',
                    'user' => null
                ];
            }

            // Đăng nhập thành công - lưu session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['email']; // Bảng users chỉ có email và password
            $_SESSION['logged_in'] = true;

            return [
                'success' => true,
                'message' => 'Đăng nhập thành công!',
                'user' => $user
            ];

        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Lỗi hệ thống: ' . $e->getMessage(),
                'user' => null
            ];
        }
    }

    /**
     * Đăng xuất người dùng
     */
    public function logout()
    {
        // Xóa tất cả session data
        $_SESSION = [];

        // Xóa session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Hủy session
        session_destroy();

        return [
            'success' => true,
            'message' => 'Đăng xuất thành công!'
        ];
    }

    /**
     * Kiểm tra người dùng đã đăng nhập chưa
     */
    public function isLoggedIn()
    {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Lấy thông tin user đang đăng nhập
     */
    public function getCurrentUser()
    {
        if (!$this->isLoggedIn()) {
            return null;
        }

        try {
            $sql = "SELECT * FROM users WHERE id = :id LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['id' => $_SESSION['user_id']]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Lấy user ID hiện tại
     */
    public function getUserId()
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Lấy user email hiện tại
     */
    public function getUserEmail()
    {
        return $_SESSION['user_email'] ?? null;
    }

    /**
     * Yêu cầu đăng nhập - redirect nếu chưa đăng nhập
     */
    public function requireLogin($redirectUrl = 'index.php?page=login')
    {
        if (!$this->isLoggedIn()) {
            header("Location: " . $redirectUrl);
            exit;
        }
    }

    /**
     * Đăng ký người dùng mới
     * Bảng users chỉ có 2 cột: email và password
     */
    public function register($email, $password, $name = '')
    {
        // Validate dữ liệu
        if (empty($email) || empty($password)) {
            return [
                'success' => false,
                'message' => 'Vui lòng nhập đầy đủ thông tin!'
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Email không hợp lệ!'
            ];
        }

        if (strlen($password) < 6) {
            return [
                'success' => false,
                'message' => 'Mật khẩu phải có ít nhất 6 ký tự!'
            ];
        }

        try {
            // Kiểm tra email đã tồn tại chưa
            $sql = "SELECT id FROM users WHERE email = :email LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['email' => $email]);

            if ($stmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'Email đã được sử dụng!'
                ];
            }

            // Thêm user mới - chỉ có email và password
            $sql = "INSERT INTO users (email, password) VALUES (:email, :password)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'email' => $email,
                'password' => $password // Nên dùng password_hash() trong production
            ]);

            return [
                'success' => true,
                'message' => 'Đăng ký thành công! Vui lòng đăng nhập.'
            ];

        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Lỗi hệ thống: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Kiểm tra người dùng có phải là admin không
     * @return bool
     */
    public function isAdmin()
    {
        if (!$this->isLoggedIn()) {
            return false;
        }

        try {
            $user = $this->getCurrentUser();
            if ($user && isset($user['role'])) {
                return $user['role'] === 'admin';
            }
            // Nếu không có cột role, kiểm tra theo email (tạm thời)
            return isset($user['email']) && strpos($user['email'], 'admin') !== false;
        } catch (Exception $e) {
            return false;
        }
    }
}
