<?php
require_once 'includes/config.php';
require_once 'includes/validate.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

$reservations_stmt = $conn->prepare("
    SELECT r.*, b.title, b.author, b.genre
    FROM reservations r
    JOIN books b ON r.book_id = b.id
    WHERE r.user_id = ?
    ORDER BY r.reserve_date DESC
");
$reservations_stmt->bind_param("i", $user_id);
$reservations_stmt->execute();
$reservations = $reservations_stmt->get_result();

$active_reservations = $conn->prepare("
    SELECT COUNT(*) as count FROM reservations 
    WHERE user_id = ? AND status IN ('در انتظار', 'رزرو شده')
");
$active_reservations->bind_param("i", $user_id);
$active_reservations->execute();
$active_count = $active_reservations->get_result()->fetch_assoc()['count'];

// آمار کتاب‌های موجود (برای کاربر فقط تعداد عنوان‌های موجود)
$available_books_stmt = $conn->prepare("SELECT COUNT(*) as count FROM books WHERE available_quantity > 0");
$available_books_stmt->execute();
$available_books = $available_books_stmt->get_result()->fetch_assoc()['count'];
?>

<?php
$page_title = "پنل کاربری - " . htmlspecialchars($user['username']);
$header_content = "پنل کاربری کتابخانه نوتلند";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <h1>پنل کاربری</h1>
    
    <div class="alert alert-info">
        <i class="fas fa-user"></i> شما به عنوان <strong>کاربر عادی</strong> وارد شده‌اید.
    </div>
    
    <div class="user-info-card">
        <h3>اطلاعات حساب کاربری</h3>
        <div class="grid grid-3">
            <div class="info-item">
                <strong>نام کاربری:</strong> <?php echo htmlspecialchars($user['username']); ?>
            </div>
            <div class="info-item">
                <strong>ایمیل:</strong> <?php echo htmlspecialchars($user['email']); ?>
            </div>
            <div class="info-item">
                <strong>تاریخ عضویت:</strong> <?php echo date('Y/m/d', strtotime($user['created_at'])); ?>
            </div>
        </div>
        <div class="user-actions">
            <a href="edit_profile.php" class="btn btn-primary">ویرایش پروفایل</a>
            <a href="index.php" class="btn btn-success">مشاهده کتاب‌ها</a>
        </div>
    </div>
    
    <div class="grid grid-3">
        <div class="stats-card">
            <h3>رزروهای فعال</h3>
            <div class="number"><?php echo $active_count; ?></div>
            <small>در حال استفاده</small>
        </div>
        <div class="stats-card">
            <h3>کل رزروها</h3>
            <div class="number"><?php echo $reservations->num_rows; ?></div>
            <small>تاریخچه رزروها</small>
        </div>
        <div class="stats-card">
            <h3>کتاب‌های موجود</h3>
            <div class="number"><?php echo $available_books; ?></div>
            <small>عنوان قابل رزرو</small>
        </div>
    </div>
    
    <div class="section">
        <h3>رزروهای شما (<?php echo $reservations->num_rows; ?>)</h3>
        
        <?php if ($reservations->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>کتاب</th>
                            <th>نویسنده</th>
                            <th>ژانر</th>
                            <th>تاریخ رزرو</th>
                            <th>وضعیت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($reservation = $reservations->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($reservation['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($reservation['author']); ?></td>
                            <td><?php echo htmlspecialchars($reservation['genre']); ?></td>
                            <td><?php echo date('Y/m/d - H:i', strtotime($reservation['reserve_date'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo str_replace(' ', '-', $reservation['status']); ?>">
                                    <?php echo $reservation['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($reservation['status'] == 'در انتظار'): ?>
                                    <a href="cancel_reservation.php?id=<?php echo $reservation['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('آیا از لغو این رزرو مطمئن هستید؟')">
                                        لغو رزرو
                                    </a>
                                <?php elseif ($reservation['status'] == 'رزرو شده'): ?>
                                    <span class="text-success">در انتظار تحویل</span>
                                <?php elseif ($reservation['status'] == 'تحویل شده'): ?>
                                    <span class="text-info">در حال مطالعه</span>
                                <?php elseif ($reservation['status'] == 'برگشت داده شده'): ?>
                                    <span class="text-muted">پایان یافته</span>
                                <?php elseif ($reservation['status'] == 'لغو شده'): ?>
                                    <span class="text-danger">لغو شده</span>
                                <?php else: ?>
                                    <span class="text-muted">--</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <p>شما هنوز هیچ کتابی رزرو نکرده‌اید.</p>
                <a href="index.php" class="btn btn-success">رزرو کتاب جدید</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<?php
$user_stmt->close();
$reservations_stmt->close();
$active_reservations->close();
$available_books_stmt->close();
$conn->close();
?>