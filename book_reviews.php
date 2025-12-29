<?php
// شروع session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';

// بررسی اتصال به دیتابیس
if (!isset($conn) || $conn->connect_error) {
    die("<div style='padding: 20px; margin: 20px; background: #f8d7da; color: #721c24; border-radius: 5px;'>
        <h3>خطا در اتصال به دیتابیس</h3>
        <p>برای مشاهده نظرات، ابتدا باید دیتابیس متصل باشد.</p>
        <a href='setup.php' class='btn btn-primary'>ایجاد دیتابیس</a>
    </div>");
}

require_once 'includes/validate.php';

// دریافت book_id
$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$view_only = isset($_GET['view']) ? true : false;

// اگر کاربر لاگین کرده، نقشش را بگیر
$user_role = isset($_SESSION['user_id']) ? $_SESSION['user_role'] : 'guest';
$is_logged_in = isset($_SESSION['user_id']);

// اطلاعات کتاب
$book_stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
$book_stmt->bind_param("i", $book_id);
$book_stmt->execute();
$book_result = $book_stmt->get_result();

if ($book_result->num_rows == 0) {
    $_SESSION['error'] = "کتاب مورد نظر یافت نشد.";
    header("Location: index.php");
    exit();
}

$book = $book_result->fetch_assoc();

// پردازش فرم نظر (فقط اگر کاربر لاگین کرده و کاربر عادی باشد)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_review']) && !$view_only) {
    if (!$is_logged_in) {
        $_SESSION['error'] = "برای ثبت نظر باید وارد حساب کاربری خود شوید.";
        header("Location: login.php");
        exit();
    }
    
    if ($user_role != 'user') {
        $_SESSION['error'] = "فقط کاربران عادی می‌توانند نظر دهند.";
        header("Location: book_reviews.php?id=" . $book_id);
        exit();
    }
    
    $rating = (int)$_POST['rating'];
    $review_text = validate_input($_POST['review_text']);
    $user_id = $_SESSION['user_id'];

    if (validate_rating($rating)) {
        // بررسی آیا کاربر قبلاً نظر داده
        $check_stmt = $conn->prepare("SELECT id FROM book_reviews WHERE book_id = ? AND user_id = ?");
        $check_stmt->bind_param("ii", $book_id, $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // به‌روزرسانی نظر موجود
            $update_stmt = $conn->prepare("UPDATE book_reviews SET rating = ?, review_text = ?, created_at = NOW() WHERE book_id = ? AND user_id = ?");
            $update_stmt->bind_param("isii", $rating, $review_text, $book_id, $user_id);
            $update_stmt->execute();
            $_SESSION['message'] = "نظر شما با موفقیت به‌روزرسانی شد.";
        } else {
            // ثبت نظر جدید
            $insert_stmt = $conn->prepare("INSERT INTO book_reviews (book_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("iiis", $book_id, $user_id, $rating, $review_text);
            $insert_stmt->execute();
            $_SESSION['message'] = "نظر شما با موفقیت ثبت شد.";
        }
        
        // به‌روزرسانی میانگین امتیاز کتاب
        $avg_stmt = $conn->prepare("
            UPDATE books 
            SET rating = (
                SELECT AVG(rating) 
                FROM book_reviews 
                WHERE book_id = ?
            ) 
            WHERE id = ?
        ");
        $avg_stmt->bind_param("ii", $book_id, $book_id);
        $avg_stmt->execute();
        
        header("Location: book_reviews.php?id=" . $book_id);
        exit();
    } else {
        $_SESSION['error'] = "امتیاز باید بین ۱ تا ۵ باشد.";
    }
}

// دریافت نظرات کتاب
$reviews_stmt = $conn->prepare("
    SELECT br.*, u.username, u.email
    FROM book_reviews br 
    JOIN users u ON br.user_id = u.id 
    WHERE br.book_id = ? 
    ORDER BY br.created_at DESC
");
$reviews_stmt->bind_param("i", $book_id);
$reviews_stmt->execute();
$reviews = $reviews_stmt->get_result();

// آمار نظرات
$review_stats = $conn->prepare("
    SELECT 
        COUNT(*) as total_reviews,
        AVG(rating) as avg_rating,
        COUNT(CASE WHEN rating = 5 THEN 1 END) as five_star,
        COUNT(CASE WHEN rating = 4 THEN 1 END) as four_star,
        COUNT(CASE WHEN rating = 3 THEN 1 END) as three_star,
        COUNT(CASE WHEN rating = 2 THEN 1 END) as two_star,
        COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star
    FROM book_reviews 
    WHERE book_id = ?
");
$review_stats->bind_param("i", $book_id);
$review_stats->execute();
$stats_result = $review_stats->get_result();
$stats = $stats_result->fetch_assoc();

if (!$stats) {
    $stats = [
        'total_reviews' => 0,
        'avg_rating' => 0,
        'five_star' => 0,
        'four_star' => 0,
        'three_star' => 0,
        'two_star' => 0,
        'one_star' => 0
    ];
}

// نظر کاربر فعلی (اگر لاگین کرده و کاربر عادی باشد)
$user_review = null;
if ($is_logged_in && $user_role == 'user') {
    $user_review_stmt = $conn->prepare("SELECT * FROM book_reviews WHERE book_id = ? AND user_id = ?");
    $user_review_stmt->bind_param("ii", $book_id, $_SESSION['user_id']);
    $user_review_stmt->execute();
    $user_review_result = $user_review_stmt->get_result();
    $user_review = $user_review_result->fetch_assoc();
}
?>

<?php
$page_title = "نظرات و امتیازها - " . htmlspecialchars($book['title']);
$header_content = "سیستم نظرات و امتیازدهی کتابخانه نوتلند";
$body_class = "not-index";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <div class="book-header">
        <?php if (!empty($book['cover_image']) && file_exists($book['cover_image'])): ?>
            <img src="<?php echo $book['cover_image']; ?>" 
                 alt="<?php echo htmlspecialchars($book['title']); ?>"
                 class="book-cover-large">
        <?php else: ?>
            <div class="book-cover-placeholder">کتاب</div>
        <?php endif; ?>
        
        <h1><?php echo htmlspecialchars($book['title']); ?></h1>
        <p class="book-author-large"><?php echo htmlspecialchars($book['author']); ?></p>
        <p>
            <span class="badge badge-genre <?php echo strtolower($book['genre']); ?>">
                <?php echo htmlspecialchars($book['genre']); ?>
            </span>
        </p>
        
        <?php if ($stats['total_reviews'] > 0): ?>
            <div class="rating-summary">
                <div class="rating-stars-large">
                    <?php echo str_repeat('★', round($stats['avg_rating'])) . str_repeat('☆', 5 - round($stats['avg_rating'])); ?>
                </div>
                <div class="rating-number">
                    <?php echo number_format($stats['avg_rating'], 1); ?> از ۵
                </div>
                <div class="rating-count">
                    بر اساس <?php echo $stats['total_reviews']; ?> نظر
                </div>
            </div>
        <?php else: ?>
            <div class="rating-summary">
                <div class="rating-stars-large">
                    ☆☆☆☆☆
                </div>
                <div class="no-rating-text">هنوز امتیازی ثبت نشده است</div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success animate-slide-up">
            <i class="fas fa-check-circle"></i>
            <div class="alert-content">
                <div class="alert-title">موفقیت</div>
                <div class="alert-message"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
            </div>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error animate-slide-up">
            <i class="fas fa-exclamation-circle"></i>
            <div class="alert-content">
                <div class="alert-title">خطا</div>
                <div class="alert-message"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            </div>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>

    <?php if ($user_role == 'user' && !$view_only): ?>
        <div class="review-form-container card">
            <h3><?php echo $user_review ? 'ویرایش نظر شما' : 'ثبت نظر جدید'; ?></h3>
            
            <form method="post" action="" id="reviewForm">
                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="rating">امتیاز شما به این کتاب *</label>
                        <select id="rating" name="rating" class="form-select" required>
                            <option value="">انتخاب امتیاز</option>
                            <option value="5" <?php echo $user_review && $user_review['rating'] == 5 ? 'selected' : ''; ?>>عالی (۵)</option>
                            <option value="4" <?php echo $user_review && $user_review['rating'] == 4 ? 'selected' : ''; ?>>خوب (۴)</option>
                            <option value="3" <?php echo $user_review && $user_review['rating'] == 3 ? 'selected' : ''; ?>>متوسط (۳)</option>
                            <option value="2" <?php echo $user_review && $user_review['rating'] == 2 ? 'selected' : ''; ?>>ضعیف (۲)</option>
                            <option value="1" <?php echo $user_review && $user_review['rating'] == 1 ? 'selected' : ''; ?>>بسیار ضعیف (۱)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>پیش‌نمایش امتیاز:</label>
                        <div id="rating-preview" class="rating-stars-large">
                            <?php if ($user_review): ?>
                                <?php echo str_repeat('★', $user_review['rating']) . str_repeat('☆', 5 - $user_review['rating']); ?>
                            <?php else: ?>
                                ☆☆☆☆☆
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="review_text">نظر شما</label>
                    <textarea id="review_text" name="review_text" class="form-input" rows="4" 
                              placeholder="نظر خود درباره این کتاب را بنویسید... (اختیاری)"><?php echo $user_review ? htmlspecialchars($user_review['review_text']) : ''; ?></textarea>
                    <small class="form-help">نوشتن نظر اختیاری است. می‌توانید فقط امتیاز دهید.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" name="add_review" class="btn btn-success">
                        <i class="fas fa-paper-plane"></i>
                        <?php echo $user_review ? 'به‌روزرسانی نظر' : 'ثبت نظر'; ?>
                    </button>
                    
                    <?php if ($user_review): ?>
                        <a href="delete_review.php?id=<?php echo $user_review['id']; ?>&book_id=<?php echo $book_id; ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('آیا از حذف نظر خود مطمئن هستید؟')">
                            <i class="fas fa-trash"></i>
                            حذف نظر
                        </a>
                    <?php endif; ?>
                    
                    <a href="book_reviews.php?id=<?php echo $book_id; ?>&view=1" class="btn btn-outline">
                        <i class="fas fa-eye"></i>
                        فقط مشاهده
                    </a>
                </div>
            </form>
        </div>
    <?php elseif (!$is_logged_in && !$view_only): ?>
        <div class="alert alert-info card">
            <i class="fas fa-info-circle"></i>
            <div class="alert-content">
                <h4 class="alert-title">برای ثبت نظر وارد شوید</h4>
                <p class="alert-message">برای ثبت نظر و امتیاز دادن به این کتاب، لطفاً وارد حساب کاربری خود شوید.</p>
            </div>
            <div class="auth-buttons mt-4">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    ورود
                </a>
                <a href="register.php" class="btn btn-success">
                    <i class="fas fa-user-plus"></i>
                    ثبت‌نام
                </a>
            </div>
        </div>
    <?php elseif ($user_role != 'user' && !$view_only): ?>
        <div class="alert alert-warning card">
            <i class="fas fa-exclamation-triangle"></i>
            <div class="alert-content">
                <h4 class="alert-title">شما مدیر هستید</h4>
                <p class="alert-message">مدیران نمی‌توانند برای کتاب‌ها نظر بدهند.</p>
                <p class="alert-message">برای مشاهده نظرات از دکمه زیر استفاده کنید:</p>
            </div>
            <div class="mt-4">
                <a href="book_reviews.php?id=<?php echo $book_id; ?>&view=1" class="btn btn-info">
                    <i class="fas fa-eye"></i>
                    مشاهده نظرات
                </a>
            </div>
        </div>
    <?php endif; ?>

    <h3 class="page-title">نظرات کاربران (<?php echo $stats['total_reviews']; ?> نظر)</h3>
    
    <?php if ($reviews->num_rows > 0): ?>
        <div class="reviews-list">
            <?php while ($review = $reviews->fetch_assoc()): ?>
                <div class="review-item card hover-lift">
                    <div class="review-header">
                        <div class="review-user">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($review['username'], 0, 1)); ?>
                            </div>
                            <div class="user-info">
                                <h4 class="username"><?php echo htmlspecialchars($review['username']); ?></h4>
                                <small class="review-date"><?php echo date('Y/m/d H:i', strtotime($review['created_at'])); ?></small>
                            </div>
                        </div>
                        <div class="review-meta">
                            <div class="rating">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <span class="star <?php echo $i <= $review['rating'] ? 'filled' : ''; ?>">★</span>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-number">(<?php echo $review['rating']; ?>/5)</span>
                        </div>
                    </div>
                    
                    <?php if (!empty($review['review_text'])): ?>
                        <div class="review-content">
                            <?php echo nl2br(htmlspecialchars($review['review_text'])); ?>
                        </div>
                    <?php else: ?>
                        <div class="review-content no-text">بدون متن</div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state card">
            <div class="empty-icon">
                <i class="fas fa-comment-slash" style="font-size: 3rem;"></i>
            </div>
            <h3 class="empty-title">هنوز نظری برای این کتاب ثبت نشده است</h3>
            <p class="empty-message">اولین نفری باشید که برای این کتاب نظر می‌دهد.</p>
            <?php if (!$is_logged_in && !$view_only): ?>
                <div class="auth-buttons mt-6">
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i>
                        ورود برای نظر دادن
                    </a>
                    <a href="register.php" class="btn btn-success">
                        <i class="fas fa-user-plus"></i>
                        ثبت‌نام
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    document.getElementById('rating').addEventListener('change', function() {
        const rating = parseInt(this.value);
        const preview = document.getElementById('rating-preview');
        
        if (rating >= 1 && rating <= 5) {
            let stars = '';
            for (let i = 0; i < 5; i++) {
                stars += i < rating ? '★' : '☆';
            }
            preview.innerHTML = stars;
        } else {
            preview.innerHTML = '☆☆☆☆☆';
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>

<?php
// بستن connection ها
$book_stmt->close();
$reviews_stmt->close();
$review_stats->close();
if (isset($user_review_stmt)) $user_review_stmt->close();
$conn->close();
?>