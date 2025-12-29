<?php
// شروع session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';

// بررسی اتصال به دیتابیس
if (!isset($conn) || $conn->connect_error) {
    $_SESSION['error'] = "خطا در اتصال به دیتابیس. لطفاً دیتابیس را بررسی کنید.";
    header("Location: index.php");
    exit();
}

require_once 'includes/validate.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// فقط کاربران عادی می‌توانند رزرو کنند
if ($_SESSION['user_role'] != 'user') {
    $_SESSION['error'] = "فقط کاربران عادی می‌توانند کتاب رزرو کنند.";
    header("Location: index.php");
    exit();
}

// دریافت book_id از POST
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['book_id'])) {
    $book_id = (int)$_POST['book_id'];
    $user_id = $_SESSION['user_id'];
    
    // بررسی وجود کتاب
    $book_check = $conn->prepare("SELECT id, title, available_quantity FROM books WHERE id = ?");
    $book_check->bind_param("i", $book_id);
    $book_check->execute();
    $book_result = $book_check->get_result();
    
    if ($book_result->num_rows == 0) {
        $_SESSION['error'] = "کتاب مورد نظر یافت نشد.";
        header("Location: index.php");
        exit();
    }
    
    $book = $book_result->fetch_assoc();
    
    // بررسی موجودی
    if ($book['available_quantity'] < 1) {
        $_SESSION['error'] = "کتاب '" . $book['title'] . "' موجود نیست.";
        header("Location: index.php");
        exit();
    }
    
    // بررسی آیا کاربر قبلاً این کتاب را رزرو کرده است
    $reservation_check = $conn->prepare("SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status IN ('در انتظار', 'رزرو شده', 'تحویل شده')");
    $reservation_check->bind_param("ii", $user_id, $book_id);
    $reservation_check->execute();
    $reservation_check->store_result();
    
    if ($reservation_check->num_rows > 0) {
        $_SESSION['error'] = "شما قبلاً کتاب '" . $book['title'] . "' را رزرو کرده‌اید.";
        header("Location: index.php");
        exit();
    }
    
    // شروع تراکنش
    $conn->begin_transaction();
    
    try {
        // کاهش موجودی کتاب
        $update_book = $conn->prepare("UPDATE books SET available_quantity = available_quantity - 1 WHERE id = ? AND available_quantity > 0");
        $update_book->bind_param("i", $book_id);
        $update_book->execute();
        
        if ($update_book->affected_rows == 0) {
            throw new Exception("خطا در کاهش موجودی کتاب. ممکن است موجودی به‌روز نشده باشد.");
        }
        
        // ایجاد رزرو
        $insert_reservation = $conn->prepare("INSERT INTO reservations (user_id, book_id, status, reserve_date) VALUES (?, ?, 'در انتظار', NOW())");
        $insert_reservation->bind_param("ii", $user_id, $book_id);
        
        if (!$insert_reservation->execute()) {
            throw new Exception("خطا در ایجاد رزرو: " . $insert_reservation->error);
        }
        
        $conn->commit();
        $_SESSION['message'] = "کتاب '" . $book['title'] . "' با موفقیت رزرو شد. منتظر تأیید ادمین باشید.";
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "خطا در رزرو کتاب: " . $e->getMessage();
    }
    
    header("Location: user_dashboard.php");
    exit();
    
} else {
    // اگر از طریق POST نیامده باشد
    $_SESSION['error'] = "درخواست نامعتبر است.";
    header("Location: index.php");
    exit();
}
?>