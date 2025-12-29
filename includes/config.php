<?php
// شروع session باید اول از همه باشد
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// برای دیباگ خطاها را فعال می‌کنیم
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ==================== تنظیمات دیتابیس ====================
$servername = "localhost";
$username = "root";
$password = ""; // اگر پسورد دارید اینجا قرار دهید
$dbname = "library_management";

// ==================== اتصال به دیتابیس ====================
try {
    // ایجاد اتصال
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // بررسی خطای اتصال
    if ($conn->connect_error) {
        // ذخیره خطا در session برای نمایش در صفحات دیگر
        $_SESSION['db_error'] = "خطا در اتصال به دیتابیس: " . $conn->connect_error;
        
        // فقط اگر خطای جدی است، صفحه خطا نشان دهیم
        $current_page = basename($_SERVER['PHP_SELF']);
        $admin_pages = ['admin_books.php', 'admin_dashboard.php', 'admin_users.php', 'reports.php'];
        
        if (in_array($current_page, $admin_pages)) {
            // در صفحات ادمین خطا را نشان می‌دهیم
            error_reporting(E_ALL);
            ini_set('display_errors', 1);
        }
        
    } else {
        // تنظیم کدگذاری UTF-8
        $conn->set_charset("utf8");
        
        // حذف خطا از session اگر اتصال موفق بود
        if (isset($_SESSION['db_error'])) {
            unset($_SESSION['db_error']);
        }
    }
    
} catch (Exception $e) {
    // ذخیره خطا
    $_SESSION['db_error'] = "خطا در اتصال به دیتابیس: " . $e->getMessage();
}

// ==================== توابع مدیریت دسترسی ====================

/**
 * بررسی آیا کاربر مدیر کل است
 */
function is_super_admin() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'super_admin';
}

/**
 * بررسی آیا کاربر ادمین است (شامل مدیر کل)
 */
function is_admin() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && 
           ($_SESSION['user_role'] == 'admin' || $_SESSION['user_role'] == 'super_admin');
}

/**
 * بررسی آیا کاربر عادی است
 */
function is_user() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'user';
}

/**
 * دریافت نقش فعلی کاربر
 */
function get_current_role() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'guest';
}

/**
 * نیاز به دسترسی مدیر کل
 */
function require_super_admin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'super_admin') {
        $_SESSION['error'] = "دسترسی غیرمجاز - فقط مدیر کل می‌تواند وارد شود";
        header("Location: index.php");
        exit();
    }
}

/**
 * نیاز به دسترسی ادمین
 */
function require_admin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || 
        ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'super_admin')) {
        $_SESSION['error'] = "دسترسی غیرمجاز - نیاز به دسترسی ادمین";
        header("Location: index.php");
        exit();
    }
}

/**
 * نیاز به لاگین
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * بررسی امکان مدیریت کاربر
 */
function can_manage_user($target_user_id, $conn) {
    if (!isset($_SESSION['user_id'])) return false;
    
    if (is_super_admin()) return true;
    
    if ($_SESSION['user_role'] == 'admin') {
        $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->bind_param("i", $target_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            return ($user['role'] == 'user');
        }
    }
    
    return false;
}

/**
 * هدایت بر اساس نقش کاربر
 */
function redirect_based_on_role() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
    
    if (!isset($_SESSION['user_role'])) {
        header("Location: index.php");
        exit();
    }
    
    switch ($_SESSION['user_role']) {
        case 'super_admin':
        case 'admin':
            header("Location: admin_dashboard.php");
            break;
        case 'user':
            header("Location: user_dashboard.php");
            break;
        default:
            header("Location: index.php");
    }
    exit();
}

/**
 * هدایت اگر کاربر ادمین نباشد
 */
function redirect_if_not_admin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || 
        ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'super_admin')) {
        header("Location: index.php");
        exit();
    }
}

/**
 * هدایت اگر کاربر لاگین نباشد
 */
function redirect_if_not_logged_in() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// ==================== توابع امنیتی ====================

/**
 * تولید توکن CSRF
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * اعتبارسنجی توکن CSRF
 */
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Escape رشته برای HTML
 */
function escape_html($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// ==================== توابع کاربردی ====================

/**
 * بررسی موجودی کتاب
 */
function check_book_stock($book_id, $conn) {
    if (!$conn) return 0;
    
    $stmt = $conn->prepare("SELECT available_quantity FROM books WHERE id = ?");
    if (!$stmt) return 0;
    
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $book = $result->fetch_assoc();
        return $book['available_quantity'];
    }
    
    return 0;
}

/**
 * کاهش موجودی کتاب
 */
function decrease_book_stock($book_id, $conn) {
    if (!$conn) return false;
    
    $stmt = $conn->prepare("UPDATE books SET available_quantity = available_quantity - 1 WHERE id = ? AND available_quantity > 0");
    if (!$stmt) return false;
    
    $stmt->bind_param("i", $book_id);
    return $stmt->execute() && $stmt->affected_rows > 0;
}

/**
 * افزایش موجودی کتاب
 */
function increase_book_stock($book_id, $conn) {
    if (!$conn) return false;
    
    $stmt = $conn->prepare("UPDATE books SET available_quantity = available_quantity + 1 WHERE id = ?");
    if (!$stmt) return false;
    
    $stmt->bind_param("i", $book_id);
    return $stmt->execute();
}

/**
 * بررسی آیا کاربر می‌تواند کتاب را رزرو کند
 */
function can_user_reserve_book($user_id, $book_id, $conn) {
    if (!$conn) return false;
    
    // بررسی موجودی
    $stock = check_book_stock($book_id, $conn);
    if ($stock < 1) {
        return false;
    }
    
    // بررسی رزرو قبلی
    $stmt = $conn->prepare("SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status IN ('در انتظار', 'رزرو شده', 'تحویل شده')");
    if (!$stmt) return false;
    
    $stmt->bind_param("ii", $user_id, $book_id);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows == 0;
}

// ==================== توابع نمایشی ====================

/**
 * بررسی وضعیت نمایش تعداد (برای کاربران عادی/ادمین)
 */
function should_show_quantity_details($user_role) {
    return $user_role == 'admin' || $user_role == 'super_admin';
}

/**
 * دریافت متن وضعیت موجودی برای نمایش
 */
function get_availability_text($book, $user_role) {
    $available_quantity = isset($book['available_quantity']) ? $book['available_quantity'] : 0;
    
    if (should_show_quantity_details($user_role)) {
        // برای ادمین: نمایش تعداد دقیق
        return $available_quantity > 0 ? 
               "موجود ({$available_quantity} جلد)" : 
               "ناموجود";
    } else {
        // برای کاربر عادی: فقط موجود/ناموجود
        return $available_quantity > 0 ? "موجود" : "ناموجود";
    }
}

/**
 * برگرداندن کلاس CSS برای وضعیت موجودی
 */
function get_availability_class($available_quantity) {
    return $available_quantity > 0 ? 'available' : 'reserved';
}

// ==================== مدیریت Session ====================

// ثبت زمان آخرین فعالیت کاربر
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}

// بررسی timeout خودکار session (30 دقیقه)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}

// بررسی خطای دیتابیس و نمایش در صورت نیاز
if (isset($_SESSION['db_error'])) {
    // فقط در صفحه اصلی یا لاگین خطا را نشان بده
    $current_page = basename($_SERVER['PHP_SELF']);
    $show_error_pages = ['index.php', 'login.php', 'register.php'];
    
    if (in_array($current_page, $show_error_pages)) {
        $db_error = $_SESSION['db_error'];
        echo '<div style="background: #f8d7da; color: #721c24; padding: 15px; margin: 10px; border-radius: 5px; border: 1px solid #f5c6cb;">
                <strong>⚠️ خطا در اتصال به دیتابیس:</strong><br>
                ' . htmlspecialchars($db_error) . '<br><br>
                <small>لطفاً مطمئن شوید:
                <ol>
                    <li>MySQL در XAMPP روشن است</li>
                    <li>دیتابیس library_management ایجاد شده است</li>
                    <li>نام کاربری و رمز عبور صحیح است</li>
                </ol>
                </small>
                <a href="setup.php" style="display: inline-block; padding: 8px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; margin-top: 10px;">
                    🔧 ایجاد خودکار دیتابیس
                </a>
              </div>';
    }
}
?>