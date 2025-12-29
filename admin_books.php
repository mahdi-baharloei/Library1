<?php
// خطاها را برای دیباگ فعال می‌کنیم
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ابتدا session را شروع می‌کنیم
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';

// بررسی اتصال به دیتابیس
if (!isset($conn) || $conn->connect_error) {
    die("<div style='padding: 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px;'>
        <h3>خطا در اتصال به دیتابیس</h3>
        <p>دیتابیس قابل اتصال نیست. لطفاً موارد زیر را بررسی کنید:</p>
        <ol>
            <li>آیا XAMPP/WAMPP روشن است؟</li>
            <li>آیا MySQL در حال اجراست؟</li>
            <li>آیا دیتابیس 'library_management' ایجاد شده است؟</li>
        </ol>
        <a href='setup.php' style='display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; margin-top: 10px;'>
            ایجاد خودکار دیتابیس
        </a>
    </div>");
}

require_once 'includes/validate.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'super_admin')) {
    header("Location: login.php");
    exit();
}

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// دریافت ژانرهای موجود
$genres_result = $conn->query("SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL AND genre != '' ORDER BY genre");
$existing_genres = [];
if ($genres_result) {
    while($row = $genres_result->fetch_assoc()) {
        $existing_genres[] = $row['genre'];
    }
}

$default_genres = ['تخیلی', 'علمی', 'تاریخی', 'روانشناسی', 'رمان'];
$all_genres = array_unique(array_merge($default_genres, $existing_genres));

// پردازش فرم افزودن کتاب
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_book'])) {
    $title = validate_input($_POST['title']);
    $author = validate_input($_POST['author']);
    
    if (!empty($_POST['custom_genre'])) {
        $genre = validate_input($_POST['custom_genre']);
    } else {
        $genre = validate_input($_POST['genre']);
    }
    
    $description = validate_input($_POST['description']);
    $notes = validate_input($_POST['notes']);
    $available = isset($_POST['available']) ? 1 : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    // تنظیم موجودی اولیه
    $available_quantity = $quantity;
    if (!$available) {
        $available_quantity = 0;
    }

    $cover_image = NULL;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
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
    
    if (empty($genre)) {
        $errors[] = "ژانر کتاب الزامی است.";
    }
    
    if ($quantity < 1) {
        $errors[] = "تعداد باید حداقل ۱ باشد.";
    }

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("INSERT INTO books (title, author, genre, description, cover_image, notes, available, quantity, available_quantity, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("ssssssiii", $title, $author, $genre, $description, $cover_image, $notes, $available, $quantity, $available_quantity);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "کتاب با موفقیت افزوده شد.";
            } else {
                $_SESSION['error'] = "خطا در افزودن کتاب: " . $conn->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $_SESSION['error'] = "خطا در افزودن کتاب: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
    
    header("Location: admin_books.php");
    exit();
}

// پردازش حذف کتاب
if (isset($_GET['delete_book'])) {
    $book_id = (int)$_GET['delete_book'];
    
    $check_reservation = $conn->prepare("SELECT id FROM reservations WHERE book_id = ? AND status IN ('در انتظار', 'رزرو شده')");
    $check_reservation->bind_param("i", $book_id);
    $check_reservation->execute();
    $check_reservation->store_result();
    
    if ($check_reservation->num_rows > 0) {
        $_SESSION['error'] = "این کتاب دارای رزرو فعال است و نمی‌توان حذف کرد.";
    } else {
        // دریافت اطلاعات کتاب برای حذف تصویر
        $book_info = $conn->prepare("SELECT cover_image FROM books WHERE id = ?");
        $book_info->bind_param("i", $book_id);
        $book_info->execute();
        $book_data = $book_info->get_result()->fetch_assoc();
        
        // حذف تصویر اگر وجود دارد
        if (!empty($book_data['cover_image']) && file_exists($book_data['cover_image'])) {
            unlink($book_data['cover_image']);
        }
        
        // حذف کتاب
        $delete_stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
        $delete_stmt->bind_param("i", $book_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['message'] = "کتاب با موفقیت حذف شد.";
        } else {
            $_SESSION['error'] = "خطا در حذف کتاب.";
        }
    }
    
    header("Location: admin_books.php");
    exit();
}

// دریافت لیست کتاب‌ها
$books = $conn->query("
    SELECT b.*, 
           COUNT(br.id) as review_count
    FROM books b
    LEFT JOIN book_reviews br ON b.id = br.book_id
    GROUP BY b.id
    ORDER BY b.id DESC
");

// آمار رزروها
$pending_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'در انتظار'")->fetch_assoc()['count'];
$confirmed_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'رزرو شده'")->fetch_assoc()['count'];
$delivered_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'تحویل شده'")->fetch_assoc()['count'];
$returned_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'برگشت داده شده'")->fetch_assoc()['count'];
$cancelled_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'لغو شده'")->fetch_assoc()['count'];

// رزروهای در انتظار
$pending_reserves = $conn->query("
    SELECT r.id, b.title, u.username, r.status, r.reserve_date 
    FROM reservations r 
    JOIN books b ON r.book_id=b.id 
    JOIN users u ON u.id=r.user_id 
    WHERE r.status = 'در انتظار'
    ORDER BY r.reserve_date ASC
");

// سایر رزروها
$active_reserves = $conn->query("
    SELECT r.id, b.title, u.username, r.status, r.reserve_date, r.pickup_date, r.return_date
    FROM reservations r 
    JOIN books b ON r.book_id=b.id 
    JOIN users u ON u.id=r.user_id 
    WHERE r.status IN ('رزرو شده', 'تحویل شده', 'برگشت داده شده', 'لغو شده')
    ORDER BY r.reserve_date DESC
");

// آمار سریع
$quick_stats = $conn->query("
    SELECT 
        COUNT(*) as total_books,
        COUNT(CASE WHEN available_quantity>0 THEN 1 END) as available_books,
        (SELECT COUNT(*) FROM book_reviews) as total_reviews
    FROM books
")->fetch_assoc();

// اگر query شکست خورد، مقادیر پیش‌فرض تعیین کن
if (!$quick_stats) {
    $quick_stats = [
        'total_books' => 0,
        'available_books' => 0,
        'total_reviews' => 0
    ];
}
?>

<?php
$page_title = "مدیریت کتاب‌ها - کتابخانه نوتلند";
$header_content = "مدیریت کامل کتاب‌ها - کتابخانه نوتلند";
$body_class = "not-index";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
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

    <div class="grid grid-4">
        <div class="stats-card">
            <h3>کل کتاب‌ها</h3>
            <div class="number"><?php echo $quick_stats['total_books']; ?></div>
            <small>کتاب در سیستم</small>
        </div>
        <div class="stats-card">
            <h3>کتاب‌های موجود</h3>
            <div class="number"><?php echo $quick_stats['available_books']; ?></div>
            <small>قابل رزرو</small>
        </div>
        <div class="stats-card">
            <h3>نظرات</h3>
            <div class="number"><?php echo $quick_stats['total_reviews']; ?></div>
            <small>تعداد نظر</small>
        </div>
        <div class="stats-card">
            <h3>امتیازها</h3>
            <div class="number">
                <?php 
                $avg_rating = $conn->query("SELECT AVG(rating) as avg FROM books WHERE rating IS NOT NULL")->fetch_assoc()['avg'];
                echo $avg_rating ? number_format($avg_rating, 1) : '0.0';
                ?>
            </div>
            <small>میانگین امتیاز</small>
        </div>
    </div>

    <div class="grid grid-5">
        <div class="stats-card status-pending">
            <h3>در انتظار</h3>
            <div class="number"><?php echo $pending_reservations; ?></div>
            <small>رزرو در انتظار تایید</small>
        </div>
        <div class="stats-card status-confirmed">
            <h3>تایید شده</h3>
            <div class="number"><?php echo $confirmed_reservations; ?></div>
            <small>رزرو تایید شده</small>
        </div>
        <div class="stats-card status-delivered">
            <h3>تحویل شده</h3>
            <div class="number"><?php echo $delivered_reservations; ?></div>
            <small>کتاب تحویل شده</small>
        </div>
        <div class="stats-card status-returned">
            <h3>برگشت داده</h3>
            <div class="number"><?php echo $returned_reservations; ?></div>
            <small>کتاب برگشت داده شده</small>
        </div>
        <div class="stats-card status-cancelled">
            <h3>لغو شده</h3>
            <div class="number"><?php echo $cancelled_reservations; ?></div>
            <small>رزرو لغو شده</small>
        </div>
    </div>

    <div class="section">
        <h2 class="section-title">افزودن کتاب جدید</h2>
        <div class="form-container">
            <form method="post" enctype="multipart/form-data" id="addBookForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="title">عنوان کتاب *</label>
                        <input type="text" id="title" name="title" class="form-input" required 
                               placeholder="عنوان کتاب را وارد کنید">
                    </div>

                    <div class="form-group">
                        <label for="author">نویسنده *</label>
                        <input type="text" id="author" name="author" class="form-input" required 
                               placeholder="نام نویسنده را وارد کنید">
                    </div>

                    <div class="form-group">
                        <label for="genre">ژانر *</label>
                        <select id="genre" name="genre" class="form-select" required>
                            <option value="">انتخاب ژانر</option>
                            <?php foreach ($all_genres as $g): ?>
                                <option value="<?php echo htmlspecialchars($g); ?>"><?php echo htmlspecialchars($g); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div style="margin-top: 10px;">
                            <input type="text" id="custom_genre" name="custom_genre" class="form-input" 
                                   placeholder="یا ژانر دلخواه خود را وارد کنید...">
                            <small style="color: #666;">می‌توانید هر ژانر دلخواهی وارد کنید</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="quantity">تعداد کتاب *</label>
                        <input type="number" id="quantity" name="quantity" class="form-input" 
                               value="1" min="1" required>
                    </div>

                    <div class="form-group">
                        <label for="cover_image">تصویر جلد کتاب</label>
                        <input type="file" id="cover_image" name="cover_image" class="form-input" accept="image/*">
                        <small>فرمت‌های مجاز: JPG, PNG, GIF, WebP (حداکثر 5MB)</small>
                    </div>

                    <div class="form-group full-width">
                        <label for="description">توضیحات کتاب</label>
                        <textarea id="description" name="description" class="form-input" rows="3" 
                                  placeholder="توضیحات درباره کتاب... (اختیاری)"></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="notes">یادداشت‌ها</label>
                        <textarea id="notes" name="notes" class="form-input" rows="2" 
                                  placeholder="یادداشت‌های شخصی درباره کتاب... (اختیاری)"></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label class="checkbox-label">
                            <input type="checkbox" id="available" name="available" value="1" checked> 
                            کتاب موجود است و قابل رزرو می‌باشد
                        </label>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" name="add_book" class="btn btn-success btn-block">
                            افزودن کتاب به کتابخانه
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="section">
        <h2 class="section-title">لیست کتاب‌ها 
            <span class="count-badge">(<?php echo $books ? $books->num_rows : 0; ?> کتاب)</span>
        </h2>
        
        <?php if ($books && $books->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>عنوان</th>
                            <th>نویسنده</th>
                            <th>ژانر</th>
                            <th>امتیاز</th>
                            <th>تعداد</th>
                            <th>موجودی</th>
                            <th>وضعیت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($b = $books->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($b['title']); ?></strong>
                                <?php if (!empty($b['cover_image'])): ?>
                                    <br><small>دارای تصویر</small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($b['author']); ?></td>
                            <td>
                                <span class="genre-badge">
                                    <?php echo htmlspecialchars($b['genre']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($b['rating']): ?>
                                    <div class="star-rating">
                                        <?php echo str_repeat('★', $b['rating']) . str_repeat('☆', 5 - $b['rating']); ?>
                                    </div>
                                    <small>(<?php echo $b['rating']; ?>/5)</small>
                                <?php else: ?>
                                    <span class="no-rating">بدون امتیاز</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $b['quantity']; ?> جلد</td>
                            <td><?php echo $b['available_quantity']; ?> جلد</td>
                            <td>
                                <span class="status-badge <?php echo $b['available_quantity'] > 0 ? 'available' : 'reserved'; ?>">
                                    <?php echo $b['available_quantity'] > 0 ? 'موجود' : 'ناموجود'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit_book.php?id=<?php echo $b['id']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        ویرایش
                                    </a>
                                    <a href="book_reviews.php?id=<?php echo $b['id']; ?>" 
                                       class="btn btn-warning btn-sm">
                                        نظرات
                                    </a>
                                    <a href="admin_books.php?delete_book=<?php echo $b['id']; ?>" 
                                       class="btn btn-danger btn-sm" 
                                       onclick="return confirm('آیا از حذف کتاب \'<?php echo addslashes($b['title']); ?>\' مطمئن هستید؟\n\nتمام نظرات و رزروهای مرتبط نیز حذف خواهند شد.')">
                                        حذف
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>هیچ کتابی یافت نشد</h3>
                <p>اولین کتاب خود را اضافه کنید!</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2 class="section-title">مدیریت رزروها</h2>
        
        <h3>رزروهای در انتظار تایید (<?php echo $pending_reserves ? $pending_reserves->num_rows : 0; ?>)</h3>
        <?php if ($pending_reserves && $pending_reserves->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>کتاب</th>
                            <th>کاربر</th>
                            <th>تاریخ درخواست</th>
                            <th>وضعیت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($r = $pending_reserves->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($r['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['username']); ?></td>
                            <td><?php echo date('Y/m/d - H:i', strtotime($r['reserve_date'])); ?></td>
                            <td>
                                <span class="status-badge status-pending">در انتظار</span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="update_reservation.php?id=<?php echo $r['id']; ?>&status=رزرو شده" 
                                       class="btn btn-success btn-sm" 
                                       onclick="return confirm('آیا مطمئن هستید این رزرو را تایید می‌کنید؟')">
                                        تایید رزرو
                                    </a>
                                    <a href="update_reservation.php?id=<?php echo $r['id']; ?>&status=لغو شده" 
                                       class="btn btn-danger btn-sm" 
                                       onclick="return confirm('آیا از لغو این رزرو مطمئن هستید؟')">
                                        لغو رزرو
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-success">
                هیچ رزروی در انتظار تایید وجود ندارد.
            </div>
        <?php endif; ?>
        
        <h3>سایر رزروها (<?php echo $active_reserves ? $active_reserves->num_rows : 0; ?>)</h3>
        <?php if ($active_reserves && $active_reserves->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>کتاب</th>
                            <th>کاربر</th>
                            <th>تاریخ رزرو</th>
                            <th>وضعیت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($r = $active_reserves->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($r['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['username']); ?></td>
                            <td>
                                <?php echo date('Y/m/d - H:i', strtotime($r['reserve_date'])); ?>
                                <?php if ($r['pickup_date']): ?>
                                    <br><small>تحویل: <?php echo date('Y/m/d', strtotime($r['pickup_date'])); ?></small>
                                <?php endif; ?>
                                <?php if ($r['return_date']): ?>
                                    <br><small>برگشت: <?php echo date('Y/m/d', strtotime($r['return_date'])); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo str_replace(' ', '-', $r['status']); ?>">
                                    <?php echo $r['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($r['status'] == 'رزرو شده'): ?>
                                    <div class="action-buttons">
                                        <a href="update_reservation.php?id=<?php echo $r['id']; ?>&status=تحویل شده" 
                                           class="btn btn-warning btn-sm" 
                                           onclick="return confirm('آیا مطمئن هستید کتاب تحویل داده شده است؟')">
                                            تحویل کتاب
                                        </a>
                                        <a href="update_reservation.php?id=<?php echo $r['id']; ?>&status=لغو شده" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('آیا از لغو این رزرو مطمئن هستید؟')">
                                            لغو رزرو
                                        </a>
                                    </div>
                                <?php elseif ($r['status'] == 'تحویل شده'): ?>
                                    <div class="action-buttons">
                                        <a href="update_reservation.php?id=<?php echo $r['id']; ?>&status=برگشت داده شده" 
                                           class="btn btn-info btn-sm" 
                                           onclick="return confirm('آیا مطمئن هستید کتاب برگشت داده شده است؟')">
                                            برگشت کتاب
                                        </a>
                                    </div>
                                <?php elseif ($r['status'] == 'برگشت داده شده'): ?>
                                    <span class="text-muted">کتاب برگشت داده شده</span>
                                <?php elseif ($r['status'] == 'لغو شده'): ?>
                                    <span class="text-muted">رزرو لغو شده</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                هیچ رزرو فعالی وجود ندارد.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.getElementById('addBookForm').addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const author = document.getElementById('author').value.trim();
        const genre = document.getElementById('genre').value;
        const customGenre = document.getElementById('custom_genre').value.trim();
        const quantity = document.getElementById('quantity').value;
        
        if (!title || !author) {
            e.preventDefault();
            alert('لطفاً عنوان و نویسنده کتاب را وارد کنید.');
            return false;
        }
        
        if (!genre && !customGenre) {
            e.preventDefault();
            alert('لطفاً ژانر کتاب را انتخاب یا وارد کنید.');
            return false;
        }
        
        if (quantity < 1) {
            e.preventDefault();
            alert('تعداد کتاب باید حداقل ۱ باشد.');
            return false;
        }
        
        const fileInput = document.getElementById('cover_image');
        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            const maxSize = 5 * 1024 * 1024;
            
            if (!allowedTypes.includes(file.type)) {
                e.preventDefault();
                alert('فرمت فایل تصویر مجاز نیست. فقط JPG, PNG, GIF, WebP مجاز هستند.');
                return false;
            }
            
            if (file.size > maxSize) {
                e.preventDefault();
                alert('حجم فایل تصویر باید کمتر از 5 مگابایت باشد.');
                return false;
            }
        }
        
        return true;
    });
    
    // استفاده از ژانر دلخواه اگر وارد شده باشد
    document.getElementById('custom_genre').addEventListener('input', function() {
        if (this.value.trim() !== '') {
            document.getElementById('genre').disabled = true;
        } else {
            document.getElementById('genre').disabled = false;
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>

<?php
if (isset($books)) $books->free();
if (isset($pending_reserves)) $pending_reserves->free();
if (isset($active_reserves)) $active_reserves->free();
$conn->close();
?>