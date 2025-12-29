<?php
// شروع session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';

// بررسی اتصال به دیتابیس - اگر مشکل داشت، خطا نشان می‌دهیم اما صفحه را ادامه می‌دهیم
if (!isset($conn) || $conn->connect_error) {
    $db_error = true;
} else {
    $db_error = false;
    require_once 'includes/validate.php';
}

$is_logged_in = isset($_SESSION['user_id']);
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;
$user_role = $is_logged_in ? $_SESSION['user_role'] : null;

// تنظیمات صفحه‌بندی
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// فیلترهای جستجو
$search = isset($_GET['search']) ? validate_input($_GET['search']) : '';
$genre_filter = isset($_GET['genre']) ? validate_input($_GET['genre']) : '';

// اگر اتصال به دیتابیس برقرار بود، کوئری‌ها را اجرا کن
if (!$db_error) {
    $where_conditions = [];
    $params = [];
    $types = '';
    
    if (!empty($search)) {
        $where_conditions[] = "(title LIKE ? OR author LIKE ? OR description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= 'sss';
    }
    
    if (!empty($genre_filter)) {
        $where_conditions[] = "genre = ?";
        $params[] = $genre_filter;
        $types .= 's';
    }
    
    $where_sql = '';
    if (!empty($where_conditions)) {
        $where_sql = "WHERE " . implode(' AND ', $where_conditions);
    }
    
    // کوئری اصلی برای دریافت کتاب‌ها
    $sql = "SELECT * FROM books $where_sql ORDER BY id DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    // تعداد کل کتاب‌ها برای صفحه‌بندی
    $count_sql = "SELECT COUNT(*) as total FROM books $where_sql";
    $count_stmt = $conn->prepare($count_sql);
    
    if (!empty($where_conditions)) {
        $count_params = array_slice($params, 0, count($params) - 2);
        $count_types = substr($types, 0, -2);
        
        if (!empty($count_params)) {
            $count_stmt->bind_param($count_types, ...$count_params);
        }
    }
    
    $count_stmt->execute();
    $total_result = $count_stmt->get_result();
    $total_books = $total_result->fetch_assoc()['total'];
    $total_pages = ceil($total_books / $limit);
    
    // آمار کلی - فقط اگر اتصال برقرار است
    $stats = $conn->query("
        SELECT 
            COUNT(*) as total_books,
            SUM(available_quantity) as total_available_books,
            SUM(quantity) as total_quantity_books
        FROM books
    ")->fetch_assoc();
    
    // مقداردهی پیش‌فرض اگر query شکست خورد
    if (!$stats) {
        $stats = [
            'total_books' => 0,
            'total_quantity_books' => 0,
            'total_available_books' => 0
        ];
    }
} else {
    // اگر اتصال به دیتابیس مشکل داشت، مقادیر پیش‌فرض
    $result = false;
    $total_books = 0;
    $total_pages = 1;
    $stats = [
        'total_books' => 0,
        'total_quantity_books' => 0,
        'total_available_books' => 0
    ];
}
?>

<?php
$page_title = "کتابخانه نوتلند - صفحه اصلی";
$header_content = "کتابخانه نوتلند - سیستم مدیریت کتاب‌ها";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <?php if ($db_error): ?>
        <div class="alert alert-error">
            <h3>⚠️ مشکل در اتصال به دیتابیس</h3>
            <p>در حال حاضر امکان نمایش کتاب‌ها وجود ندارد. لطفاً دیتابیس را بررسی کنید.</p>
            <a href="setup.php" class="btn btn-primary">ایجاد خودکار دیتابیس</a>
        </div>
    <?php endif; ?>
    
    <div class="stats-section">
        <h2 class="section-title">آمار کلی کتابخانه</h2>
        <div class="grid grid-3">
            <div class="stats-card">
                <div class="stats-number"><?php echo $stats['total_books']; ?></div>
                <div class="stats-label">عنوان کتاب</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo $stats['total_quantity_books']; ?></div>
                <div class="stats-label">جلد کتاب</div>
            </div>
            <div class="stats-card">
                <div class="stats-number"><?php echo $stats['total_available_books']; ?></div>
                <div class="stats-label">جلد قابل رزرو</div>
            </div>
        </div>
    </div>

    <div class="search-section">
        <h2 class="section-title">جستجو و فیلتر کتاب‌ها</h2>
        <form method="get" action="" class="search-form">
            <div class="form-grid">
                <div class="form-group">
                    <input type="text" name="search" placeholder="جستجوی کتاب، نویسنده یا توضیحات..." 
                           value="<?php echo htmlspecialchars($search); ?>" class="form-input">
                </div>
                <div class="form-group">
                    <select name="genre" class="form-select">
                        <option value="">همه ژانرها</option>
                        <option value="تخیلی" <?php echo $genre_filter == 'تخیلی' ? 'selected' : ''; ?>>تخیلی</option>
                        <option value="علمی" <?php echo $genre_filter == 'علمی' ? 'selected' : ''; ?>>علمی</option>
                        <option value="تاریخی" <?php echo $genre_filter == 'تاریخی' ? 'selected' : ''; ?>>تاریخی</option>
                        <option value="روانشناسی" <?php echo $genre_filter == 'روانشناسی' ? 'selected' : ''; ?>>روانشناسی</option>
                        <option value="رمان" <?php echo $genre_filter == 'رمان' ? 'selected' : ''; ?>>رمان</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-search">جستجو</button>
                </div>
            </div>
            
            <?php if (!empty($search) || !empty($genre_filter)): ?>
                <div class="filter-actions">
                    <a href="index.php" class="btn btn-danger">پاک کردن فیلترها</a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success">
            <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="books-section">
        <h2 class="section-title">کتاب‌های کتابخانه 
            <span style="font-size: 16px; color: #666; font-weight: normal;">
                (<?php echo $total_books; ?> عنوان کتاب یافت شد)
            </span>
        </h2>
        
        <?php if (!$db_error && $result && $result->num_rows > 0): ?>
            <div class="books-grid">
                <?php while ($row = $result->fetch_assoc()): 
                    $is_available = $row['available_quantity'] > 0;
                    $has_cover = !empty($row['cover_image']) && file_exists($row['cover_image']);
                    $genre_color = '';
                    switch($row['genre']) {
                        case 'تخیلی': $genre_color = '#e74c3c'; break;
                        case 'علمی': $genre_color = '#3498db'; break;
                        case 'تاریخی': $genre_color = '#9b59b6'; break;
                        case 'روانشناسی': $genre_color = '#2ecc71'; break;
                        case 'رمان': $genre_color = '#f39c12'; break;
                        default: $genre_color = '#95a5a6';
                    }
                    
                    // برای کاربر عادی یا مهمان: فقط نشان دادن موجود/ناموجود
                    // برای ادمین: نشان دادن تعداد
                    if ($is_logged_in && ($user_role == 'admin' || $user_role == 'super_admin')) {
                        $availability_text = $is_available ? 
                            "موجود ({$row['available_quantity']} جلد)" : 
                            "ناموجود";
                    } else {
                        $availability_text = $is_available ? "موجود" : "ناموجود";
                    }
                ?>
                    <div class="book-card-enhanced fade-in">
                        <?php if ($has_cover): ?>
                            <img src="<?php echo htmlspecialchars($row['cover_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($row['title']); ?>" 
                                 class="book-cover-enhanced"
                                 loading="lazy">
                        <?php else: ?>
                            <div class="cover-placeholder">
                                کتاب
                            </div>
                        <?php endif; ?>
                        
                        <div class="book-content-enhanced">
                            <h3 class="book-title-enhanced" title="<?php echo htmlspecialchars($row['title']); ?>">
                                <?php echo htmlspecialchars($row['title']); ?>
                            </h3>
                            
                            <div class="book-author">
                                <span>نویسنده:</span>
                                <span><?php echo htmlspecialchars($row['author']); ?></span>
                            </div>
                            
                            <div class="book-meta">
                                <div class="meta-item" style="border: 1px solid <?php echo $genre_color; ?>; color: <?php echo $genre_color; ?>;">
                                    <span>ژانر:</span>
                                    <span><?php echo $row['genre']; ?></span>
                                </div>
                                
                                <div class="meta-item">
                                    <span>تعداد:</span>
                                    <span><?php echo $row['quantity']; ?> جلد</span>
                                </div>
                                
                                <?php if ($row['rating']): ?>
                                    <div class="meta-item" style="color: #f39c12;">
                                        <span>امتیاز:</span>
                                        <span><?php echo $row['rating']; ?>/5</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($row['description'])): ?>
                                <div class="book-description-enhanced" title="<?php echo htmlspecialchars($row['description']); ?>">
                                    <?php echo htmlspecialchars(mb_substr($row['description'], 0, 150, 'UTF-8')); ?>
                                    <?php echo mb_strlen($row['description'], 'UTF-8') > 150 ? '...' : ''; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="book-footer">
                                <span class="availability-badge <?php echo $is_available ? 'available' : 'reserved'; ?>">
                                    <?php echo $availability_text; ?>
                                </span>
                                
                                <div class="book-actions-enhanced">
                                    <?php if ($is_logged_in && $user_role == 'user' && $is_available): ?>
                                        <form method="post" action="reserve_book.php" class="reserve-form" style="margin: 0;">
                                            <input type="hidden" name="book_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" class="btn btn-success btn-compact" 
                                                    onclick="return confirm('آیا مطمئن هستید که می‌خواهید این کتاب را رزرو کنید؟')"
                                                    title="رزرو این کتاب">
                                                رزرو
                                            </button>
                                        </form>
                                    <?php elseif ($is_logged_in && ($user_role == 'admin' || $user_role == 'super_admin')): ?>
                                        <a href="edit_book.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-primary btn-compact"
                                           title="ویرایش کتاب">
                                            ویرایش
                                        </a>
                                        <a href="book_reviews.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-warning btn-compact"
                                           title="مشاهده نظرات">
                                            نظرات
                                        </a>
                                    <?php elseif (!$is_logged_in && $is_available): ?>
                                        <a href="login.php" class="btn btn-success btn-compact">
                                            برای رزرو وارد شوید
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="book_reviews.php?id=<?php echo $row['id']; ?>&view=1" 
                                       class="btn btn-outline-primary btn-compact"
                                       title="مشاهده جزئیات">
                                        مشاهده
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&genre=<?php echo urlencode($genre_filter); ?>" 
                           class="pagination-link">
                            قبلی
                        </a>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&genre=<?php echo urlencode($genre_filter); ?>" 
                           class="pagination-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&genre=<?php echo urlencode($genre_filter); ?>" 
                           class="pagination-link">
                            بعدی
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php elseif ($db_error): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-database"></i></div>
                <h3 class="empty-title">مشکل در اتصال به دیتابیس</h3>
                <p class="empty-message">لطفاً دیتابیس را تنظیم کنید یا از دکمه زیر برای ایجاد خودکار استفاده کنید.</p>
                <div class="filter-actions">
                    <a href="setup.php" class="btn btn-primary">ایجاد خودکار دیتابیس</a>
                </div>
            </div>
        <?php elseif (!$db_error && $result && $result->num_rows == 0): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-book"></i></div>
                <h3 class="empty-title">کتابی یافت نشد</h3>
                <?php if (!empty($search) || !empty($genre_filter)): ?>
                    <p class="empty-message">با جستجوی شما هیچ کتابی مطابقت ندارد.</p>
                    <div class="filter-actions">
                        <a href="index.php" class="btn btn-danger">پاک کردن فیلترها</a>
                    </div>
                <?php else: ?>
                    <p class="empty-message">هنوز کتابی به کتابخانه اضافه نشده است.</p>
                <?php endif; ?>
                
                <?php if ($is_logged_in && ($user_role == 'admin' || $user_role == 'super_admin')): ?>
                    <div>
                        <a href="admin_books.php" class="btn btn-success">افزودن کتاب جدید</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-book"></i></div>
                <h3 class="empty-title">کتابخانه خالی است</h3>
                <p class="empty-message">هنوز کتابی اضافه نشده یا مشکلی در نمایش وجود دارد.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// اسکریپت برای تأیید رزرو
document.querySelectorAll('.reserve-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        if (!confirm('آیا مطمئن هستید که می‌خواهید این کتاب را رزرو کنید؟')) {
            e.preventDefault();
        }
    });
});

// اسکریپت برای جستجوی سریع
const searchInput = document.querySelector('input[name="search"]');
const genreSelect = document.querySelector('select[name="genre"]');

if (searchInput) {
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            this.form.submit();
        }
    });
}

// اسکریپت برای لود تصاویر
document.addEventListener('DOMContentLoaded', function() {
    const images = document.querySelectorAll('.book-cover-enhanced');
    images.forEach(img => {
        if (img.complete) {
            if (img.naturalWidth === 0) {
                img.style.display = 'none';
                img.parentElement.innerHTML = '<div class="cover-placeholder">کتاب</div>';
            }
        } else {
            img.addEventListener('error', function() {
                this.style.display = 'none';
                this.parentElement.innerHTML = '<div class="cover-placeholder">کتاب</div>';
            });
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>

<?php
// بستن connection ها
if (!$db_error && isset($conn)) {
    if (isset($stmt)) $stmt->close();
    if (isset($count_stmt)) $count_stmt->close();
    if (isset($total_result)) $total_result->close();
    $conn->close();
}
?>