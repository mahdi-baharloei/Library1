<?php
// شروع session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';

// بررسی اتصال به دیتابیس
if (!isset($conn) || $conn->connect_error) {
    $_SESSION['error'] = "خطا در اتصال به دیتابیس.";
    header("Location: index.php");
    exit();
}

require_once 'includes/validate.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || !isset($_GET['book_id'])) {
    $_SESSION['error'] = "پارامترهای لازم ارسال نشده است.";
    header("Location: index.php");
    exit();
}

$review_id = (int)$_GET['id'];
$book_id = (int)$_GET['book_id'];

// دریافت اطلاعات نظر
$review_stmt = $conn->prepare("SELECT * FROM book_reviews WHERE id = ?");
$review_stmt->bind_param("i", $review_id);
$review_stmt->execute();
$review_result = $review_stmt->get_result();

if ($review_result->num_rows == 0) {
    $_SESSION['error'] = "نظر مورد نظر یافت نشد.";
    header("Location: index.php");
    exit();
}

$review = $review_result->fetch_assoc();

// بررسی دسترسی
if (!can_edit_review($review['user_id'])) {
    $_SESSION['error'] = "شما دسترسی لازم برای حذف این نظر را ندارید.";
    header("Location: book_reviews.php?id=" . $book_id);
    exit();
}

// حذف نظر
$delete_stmt = $conn->prepare("DELETE FROM book_reviews WHERE id = ?");
$delete_stmt->bind_param("i", $review_id);

if ($delete_stmt->execute()) {
    // محاسبه میانگین امتیاز جدید
    $avg_stmt = $conn->prepare("SELECT AVG(rating) as avg_rating FROM book_reviews WHERE book_id = ?");
    $avg_stmt->bind_param("i", $book_id);
    $avg_stmt->execute();
    $avg_result = $avg_stmt->get_result()->fetch_assoc();
    
    $new_rating = $avg_result['avg_rating'] ? round($avg_result['avg_rating']) : NULL;
    
    // به‌روزرسانی امتیاز کتاب
    $update_book = $conn->prepare("UPDATE books SET rating = ? WHERE id = ?");
    $update_book->bind_param("ii", $new_rating, $book_id);
    $update_book->execute();
    
    $_SESSION['message'] = "نظر با موفقیت حذف شد.";
} else {
    $_SESSION['error'] = "خطا در حذف نظر.";
}

header("Location: book_reviews.php?id=" . $book_id);
exit();
?>