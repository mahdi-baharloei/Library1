<?php
// شروع session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';

// اگر اتصال به دیتابیس مشکل دارد
if (!isset($conn) || $conn->connect_error) {
    $_SESSION['error'] = "خطا در اتصال به دیتابیس. لطفاً دیتابیس را بررسی کنید.";
    header("Location: admin_books.php");
    exit();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'super_admin')) {
    header("Location: login.php");
    exit();
}

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (isset($_GET['id'], $_GET['status'])) {
    $id = (int)$_GET['id'];
    $status = $_GET['status'];
    
    $allowed_statuses = ['در انتظار', 'رزرو شده', 'تحویل شده', 'برگشت داده شده', 'لغو شده'];
    if (!in_array($status, $allowed_statuses)) {
        $_SESSION['error'] = "وضعیت نامعتبر است.";
        header("Location: admin_books.php");
        exit();
    }

    $conn->begin_transaction();
    
    try {
        // دریافت اطلاعات رزرو
        $get_reservation = $conn->prepare("SELECT book_id, status FROM reservations WHERE id = ?");
        $get_reservation->bind_param("i", $id);
        $get_reservation->execute();
        $reservation = $get_reservation->get_result()->fetch_assoc();
        
        if (!$reservation) {
            throw new Exception("رزرو یافت نشد.");
        }
        
        $book_id = $reservation['book_id'];
        $old_status = $reservation['status'];
        
        // منطق مدیریت موجودی
        if (($old_status == 'در انتظار' || $old_status == 'رزرو شده') && 
            ($status == 'لغو شده' || $status == 'برگشت داده شده')) {
            // افزایش موجودی چون رزرو لغو یا کتاب برگشت داده شده
            $update_book = $conn->prepare("UPDATE books SET available_quantity = available_quantity + 1 WHERE id = ?");
            $update_book->bind_param("i", $book_id);
            $update_book->execute();
        }
        
        if (($old_status == 'لغو شده' || $old_status == 'برگشت داده شده') && 
            ($status == 'در انتظار' || $status == 'رزرو شده')) {
            // کاهش موجودی چون دوباره رزرو شده
            $update_book = $conn->prepare("UPDATE books SET available_quantity = available_quantity - 1 WHERE id = ? AND available_quantity > 0");
            $update_book->bind_param("i", $book_id);
            $update_book->execute();
        }
        
        // آپدیت وضعیت رزرو
        if ($status === 'تحویل شده') {
            $stmt = $conn->prepare("UPDATE reservations SET status = ?, pickup_date = NOW() WHERE id = ?");
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
            
        } elseif ($status === 'برگشت داده شده') {
            $stmt = $conn->prepare("UPDATE reservations SET status = ?, return_date = NOW() WHERE id = ?");
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
            
        } else {
            $stmt = $conn->prepare("UPDATE reservations SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
        }
        
        $conn->commit();
        
        $_SESSION['message'] = "وضعیت رزرو با موفقیت به '$status' تغییر یافت.";
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "خطا در به روزرسانی وضعیت رزرو: " . $e->getMessage();
    }
}

$referer = $_SERVER['HTTP_REFERER'] ?? 'admin_books.php';
header("Location: " . $referer);
exit();
?>