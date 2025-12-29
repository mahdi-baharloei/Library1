<?php
require_once 'includes/config.php';
require_once 'includes/validate.php';
require_admin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_book'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "خطای امنیتی: درخواست نامعتبر است.";
        header("Location: admin_dashboard.php");
        exit();
    }
    
    $title = validate_input($_POST['title']);
    $author = validate_input($_POST['author']);
    $genre = validate_input($_POST['genre']);
    
    // حذف reading_status
    
    $rating = NULL;
    
    $description = validate_input($_POST['description']);
    $notes = validate_input($_POST['notes']);
    $available = isset($_POST['available']) ? 1 : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    if ($quantity < 1) $quantity = 1;

    $cover_image = NULL;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $file_name = uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $file_path)) {
                $cover_image = $file_path;
            }
        }
    }

    $errors = [];
    
    if (empty($title) || strlen($title) > 255) {
        $errors[] = "عنوان کتاب الزامی است و نباید بیشتر از ۲۵۵ کاراکتر باشد.";
    }
    
    if (empty($author) || strlen($author) > 255) {
        $errors[] = "نویسنده کتاب الزامی است و نباید بیشتر از ۲۵۵ کاراکتر باشد.";
    }
    
    if (empty($genre) || !in_array($genre, ['تخیلی', 'علمی', 'تاریخی', 'روانشناسی', 'رمان'])) {
        $errors[] = "ژانر کتاب الزامی است و باید از مقادیر معتبر انتخاب شود.";
    }
    
    // حذف valid_statuses
    
    if ($rating !== NULL && ($rating < 1 || $rating > 5)) {
        $errors[] = "امتیاز باید بین ۱ تا ۵ باشد.";
    }
    
    if ($quantity < 1) {
        $errors[] = "تعداد باید حداقل ۱ باشد.";
    }
    
    if (strlen($description) > 2000) {
        $errors[] = "توضیحات نباید بیشتر از ۲۰۰۰ کاراکتر باشد.";
    }
    
    if (strlen($notes) > 1000) {
        $errors[] = "یادداشت‌ها نباید بیشتر از ۱۰۰۰ کاراکتر باشد.";
    }

    if (empty($errors)) {
        try {
           $sql = "INSERT INTO books (title, author, genre, description, cover_image, notes, available, quantity, available_quantity, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssiii", $title, $author, $genre, $description, $cover_image, $notes, $available, $quantity, $quantity);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "کتاب با موفقیت اضافه شد.";
            } else {
                $_SESSION['error'] = "خطا در افزودن کتاب: " . htmlspecialchars($stmt->error);
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $_SESSION['error'] = "خطای دیتابیس: " . htmlspecialchars($e->getMessage());
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
    
    header("Location: admin_dashboard.php");
    exit();
}

$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM books) as total_books,
        (SELECT SUM(available_quantity) FROM books) as available_books,
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM reservations WHERE status='رزرو شده') as active_reservations,
        (SELECT SUM(quantity) FROM books) as total_quantity,
        (SELECT AVG(rating) FROM books WHERE rating IS NOT NULL) as avg_rating
")->fetch_assoc();

$genre_stats = $conn->query("
    SELECT genre, COUNT(*) as count 
    FROM books 
    GROUP BY genre
");

$recent_books = $conn->query("SELECT * FROM books ORDER BY id DESC LIMIT 5");

$active_reservations = $conn->query("
    SELECT r.id, u.username, b.title, r.reserve_date
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN books b ON r.book_id = b.id
    WHERE r.status = 'رزرو شده'
    ORDER BY r.reserve_date DESC
    LIMIT 10
");
?>

<?php
$page_title = "پنل مدیریت کتابخانه";
$header_content = "پنل مدیریت کتابخانه - آمار و گزارشات";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="role-banner">
        <?php if (is_super_admin()): ?>
            <div class="alert alert-success">
                <i></i> شما به عنوان <strong>مدیر کل</strong> وارد شده‌اید.
            </div>
        <?php elseif (is_admin()): ?>
            <div class="alert alert-info">
                <i class="fas fa-user-shield"></i> شما به عنوان <strong>ادمین</strong> وارد شده‌اید.
            </div>
        <?php endif; ?>
    </div>

    <h2 class="section-title">آمار کلی کتابخانه</h2>
    <div class="grid grid-4">
        <div class="stats-card">
            <h3>عنوان کتاب‌ها</h3>
            <div class="number"><?php echo htmlspecialchars($stats['total_books']); ?></div>
            <small>عنوان در سیستم</small>
        </div>
        <div class="stats-card">
            <h3>جلدهای موجود</h3>
            <div class="number"><?php echo htmlspecialchars($stats['available_books']); ?></div>
            <small>قابل رزرو</small>
        </div>
        <div class="stats-card">
            <h3>کاربران</h3>
            <div class="number"><?php echo htmlspecialchars($stats['total_users']); ?></div>
            <small>کاربر ثبت‌نام شده</small>
        </div>
        <div class="stats-card">
            <h3>رزروهای فعال</h3>
            <div class="number"><?php echo htmlspecialchars($stats['active_reservations']); ?></div>
            <small>رزرو جاری</small>
        </div>
    </div>

    <div class="grid grid-3">
        <div class="stats-card">
            <h3>تعداد کل</h3>
            <div class="number"><?php echo htmlspecialchars($stats['total_quantity']); ?></div>
            <small>جلد کتاب</small>
        </div>
        <div class="stats-card">
            <h3>در انتظار تایید</h3>
            <div class="number">
                <?php 
                $pending = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status='در انتظار'")->fetch_assoc()['count'];
                echo $pending;
                ?>
            </div>
            <small>رزرو در انتظار</small>
        </div>
        <div class="stats-card">
            <h3>میانگین امتیاز</h3>
            <div class="number"><?php echo number_format(htmlspecialchars($stats['avg_rating']), 1); ?></div>
            <small>از ۵ امتیاز</small>
        </div>
    </div>

    <div class="quick-actions grid grid-3">
        <a href="admin_books.php" class="btn btn-primary btn-block">
            <i class="fas fa-book"></i> مدیریت کتاب‌ها
        </a>
        <a href="admin_users.php" class="btn btn-warning btn-block">
            <i class="fas fa-users"></i> مدیریت کاربران
        </a>
        <a href="reports.php" class="btn btn-info btn-block">
            <i class="fas fa-chart-bar"></i> گزارشات
        </a>
    </div>

    <div class="section">
        <h3 class="section-title">رزروهای فعال</h3>
        <?php if ($active_reservations->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>کاربر</th>
                            <th>کتاب</th>
                            <th>تاریخ رزرو</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $active_reservations->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo date('Y/m/d H:i', strtotime($row['reserve_date'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="update_reservation.php?id=<?php echo htmlspecialchars($row['id']); ?>&status=تحویل شده" 
                                       class="btn btn-success">تحویل</a>
                                    <a href="update_reservation.php?id=<?php echo htmlspecialchars($row['id']); ?>&status=لغو شده" 
                                       class="btn btn-danger">لغو</a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-success">هیچ رزرو فعالی وجود ندارد.</div>
        <?php endif; ?>
    </div>

    <div class="section">
        <h3 class="section-title">آخرین کتاب‌های اضافه شده</h3>
        <?php if ($recent_books->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>عنوان</th>
                            <th>نویسنده</th>
                            <th>ژانر</th>
                            <th>تعداد</th>
                            <th>موجودی</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $recent_books->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo htmlspecialchars($row['author']); ?></td>
                            <td><?php echo htmlspecialchars($row['genre']); ?></td>
                            <td><?php echo isset($row['quantity']) ? $row['quantity'] : 1; ?></td>
                            <td>
                                <?php if (isset($row['available_quantity']) && $row['available_quantity'] > 0): ?>
                                    <span class="text-success"><?php echo $row['available_quantity']; ?> جلد</span>
                                <?php else: ?>
                                    <span class="text-danger">ناموجود</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">هیچ کتابی یافت نشد.</div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.getElementById('description').addEventListener('input', function() {
        const maxLength = 2000;
        const currentLength = this.value.length;
        const remaining = maxLength - currentLength;
        document.getElementById('desc-counter').textContent = remaining + ' کاراکتر باقی مانده';
    });

    document.getElementById('notes').addEventListener('input', function() {
        const maxLength = 1000;
        const currentLength = this.value.length;
        const remaining = maxLength - currentLength;
        document.getElementById('notes-counter').textContent = remaining + ' کاراکتر باقی مانده';
    });

    document.getElementById('cover_image').addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const maxSize = 5 * 1024 * 1024;
            if (file.size > maxSize) {
                alert('حجم فایل نباید بیشتر از ۵ مگابایت باشد.');
                this.value = '';
            }
            
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                alert('فرمت فایل باید JPG, PNG یا GIF باشد.');
                this.value = '';
            }
        }
    });

    function validateBookForm() {
        const title = document.getElementById('title').value.trim();
        const author = document.getElementById('author').value.trim();
        const genre = document.getElementById('genre').value;
        const quantity = document.getElementById('quantity').value;
        
        if (title.length === 0) {
            alert('عنوان کتاب الزامی است.');
            return false;
        }
        
        if (author.length === 0) {
            alert('نویسنده کتاب الزامی است.');
            return false;
        }
        
        if (genre.length === 0) {
            alert('ژانر کتاب الزامی است.');
            return false;
        }
        
        if (quantity < 1) {
            alert('تعداد کتاب باید حداقل ۱ باشد.');
            return false;
        }
        
        return true;
    }
</script>

<?php require_once 'includes/footer.php'; ?>