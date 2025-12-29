<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'user') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "شناسه رزرو مشخص نشده است.";
    header("Location: user_dashboard.php");
    exit();
}

$reservation_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// بررسی مالکیت رزرو
$check_sql = "SELECT r.id, b.title, b.id as book_id, r.status FROM reservations r 
              JOIN books b ON r.book_id = b.id 
              WHERE r.id = ? AND r.user_id = ? AND r.status = 'در انتظار'";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $reservation_id, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows == 0) {
    $_SESSION['error'] = "رزرو یافت نشد یا قابل لغو نیست.";
    header("Location: user_dashboard.php");
    exit();
}

$reservation = $check_result->fetch_assoc();
$book_id = $reservation['book_id'];

// فقط رزروهای در انتظار قابل لغو هستند
if ($reservation['status'] != 'در انتظار') {
    $_SESSION['error'] = "فقط رزروهای در انتظار قابل لغو هستند.";
    header("Location: user_dashboard.php");
    exit();
}

// شروع تراکنش
$conn->begin_transaction();

try {
    // 1. لغو رزرو
    $update_sql = "UPDATE reservations SET status = 'لغو شده' WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $reservation_id);
    
    if (!$update_stmt->execute()) {
        throw new Exception("خطا در لغو رزرو");
    }

    // 2. افزایش موجودی کتاب
    $book_sql = "UPDATE books SET available_quantity = available_quantity + 1 WHERE id = ?";
    $book_stmt = $conn->prepare($book_sql);
    $book_stmt->bind_param("i", $book_id);
    
    if (!$book_stmt->execute()) {
        throw new Exception("خطا در بروزرسانی موجودی کتاب");
    }

    $conn->commit();
    $_SESSION['message'] = "رزرو کتاب '" . $reservation['title'] . "' با موفقیت لغو شد.";
    
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "خطا در لغو رزرو: " . $e->getMessage();
}

$check_stmt->close();
if (isset($update_stmt)) $update_stmt->close();
if (isset($book_stmt)) $book_stmt->close();

header("Location: user_dashboard.php");
exit();
?>