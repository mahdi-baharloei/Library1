<?php
require_once 'includes/config.php';
require_once 'includes/validate.php';
redirect_if_not_admin();

if (!isset($_GET['id'])) {
    header("Location: admin_books.php");
    exit();
}

$id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$book = $result->fetch_assoc();

if (!$book) {
    $_SESSION['error'] = "کتاب مورد نظر یافت نشد.";
    header("Location: admin_books.php");
    exit();
}

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_book'])) {
    $title = validate_input($_POST['title']);
    $author = validate_input($_POST['author']);
    $genre = validate_input($_POST['genre']);
    $description = validate_input($_POST['description']);
    $notes = validate_input($_POST['notes']);
    $available = isset($_POST['available']) ? 1 : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    $available_quantity = isset($_POST['available_quantity']) ? (int)$_POST['available_quantity'] : $quantity;

    // بررسی موجودی
    if ($available_quantity > $quantity) {
        $available_quantity = $quantity;
    }
    if ($available_quantity < 0) {
        $available_quantity = 0;
    }

    $cover_image = $book['cover_image'];
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $file_path)) {
            if (!empty($book['cover_image']) && file_exists($book['cover_image'])) {
                unlink($book['cover_image']);
            }
            $cover_image = $file_path;
        }
    }

    if (empty($title) || empty($author) || empty($genre) || $quantity < 1) {
        $error = "عنوان، نویسنده، ژانر و تعداد کتاب ضروری هستند.";
    } else {
        $update = $conn->prepare("UPDATE books SET title=?, author=?, genre=?, description=?, notes=?, cover_image=?, available=?, quantity=?, available_quantity=? WHERE id=?");
        $update->bind_param("ssssssiiii", $title, $author, $genre, $description, $notes, $cover_image, $available, $quantity, $available_quantity, $id);

        if ($update->execute()) {
            $_SESSION['message'] = "کتاب با موفقیت ویرایش شد.";
            header("Location: admin_books.php");
            exit();
        } else {
            $error = "خطا در بروزرسانی اطلاعات!";
        }
    }
}
?>

<?php
$page_title = "ویرایش کتاب - " . htmlspecialchars($book['title']);
$header_content = "ویرایش اطلاعات کتاب";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <h2>ویرایش کتاب: <?php echo htmlspecialchars($book['title']); ?></h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="edit-form">
        <div class="form-grid">
            <div class="form-group">
                <label for="title">عنوان کتاب *</label>
                <input type="text" id="title" name="title" class="form-input" value="<?php echo htmlspecialchars($book['title']); ?>" required>
            </div>

            <div class="form-group">
                <label for="author">نویسنده *</label>
                <input type="text" id="author" name="author" class="form-input" value="<?php echo htmlspecialchars($book['author']); ?>" required>
            </div>

            <div class="form-group">
                <label for="genre">ژانر *</label>
                <select id="genre" name="genre" class="form-select" required>
                    <option value="">انتخاب ژانر</option>
                    <option value="تخیلی" <?php echo $book['genre'] == 'تخیلی' ? 'selected' : ''; ?>>تخیلی</option>
                    <option value="علمی" <?php echo $book['genre'] == 'علمی' ? 'selected' : ''; ?>>علمی</option>
                    <option value="تاریخی" <?php echo $book['genre'] == 'تاریخی' ? 'selected' : ''; ?>>تاریخی</option>
                    <option value="روانشناسی" <?php echo $book['genre'] == 'روانشناسی' ? 'selected' : ''; ?>>روانشناسی</option>
                    <option value="رمان" <?php echo $book['genre'] == 'رمان' ? 'selected' : ''; ?>>رمان</option>
                </select>
            </div>

            <div class="form-group">
                <label for="quantity">تعداد کل *</label>
                <input type="number" id="quantity" name="quantity" class="form-input" 
                       value="<?php echo isset($book['quantity']) ? $book['quantity'] : 1; ?>" 
                       min="1" required>
            </div>

            <div class="form-group">
                <label for="available_quantity">موجودی فعلی *</label>
                <input type="number" id="available_quantity" name="available_quantity" class="form-input" 
                       value="<?php echo isset($book['available_quantity']) ? $book['available_quantity'] : ($book['available'] ? 1 : 0); ?>" 
                       min="0" max="<?php echo isset($book['quantity']) ? $book['quantity'] : 1; ?>" required>
                <small>نمی‌تواند از تعداد کل بیشتر باشد</small>
            </div>

            <div class="form-group">
                <label for="cover_image">تصویر جلد کتاب</label>
                <input type="file" id="cover_image" name="cover_image" class="form-input" accept="image/*">
                <?php if (!empty($book['cover_image'])): ?>
                    <div class="current-image">
                        <img src="<?php echo htmlspecialchars($book['cover_image']); ?>" 
                             alt="تصویر فعلی" 
                             class="book-cover-preview">
                        <br>
                        <small>تصویر فعلی</small>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-group full-width">
                <label for="description">توضیحات کتاب</label>
                <textarea id="description" name="description" class="form-input" rows="3" placeholder="توضیحات درباره کتاب..."><?php echo htmlspecialchars($book['description']); ?></textarea>
            </div>

            <div class="form-group full-width">
                <label for="notes">یادداشت‌ها</label>
                <textarea id="notes" name="notes" class="form-input" rows="2" placeholder="یادداشت‌های شخصی درباره کتاب..."><?php echo htmlspecialchars($book['notes']); ?></textarea>
            </div>

            <div class="form-group full-width">
                <label class="checkbox-label">
                    <input type="checkbox" name="available" value="1" <?php echo $book['available'] ? 'checked' : ''; ?>> 
                    کتاب فعال است و قابل نمایش می‌باشد
                </label>
            </div>

            <div class="form-group full-width">
                <button type="submit" name="update_book" class="btn btn-success btn-block">
                    ذخیره تغییرات
                </button>
            </div>
        </div>
    </form>

    <div class="action-buttons">
        <a href="admin_books.php" class="btn btn-primary">بازگشت به لیست کتاب‌ها</a>
        <a href="book_reviews.php?id=<?php echo $book['id']; ?>" class="btn btn-warning">نظرات کتاب</a>
    </div>

    <div class="stats-section">
        <h3>اطلاعات آماری کتاب</h3>
        <div class="grid grid-3">
            <?php
            $review_count = $conn->prepare("SELECT COUNT(*) as count FROM book_reviews WHERE book_id = ?");
            $review_count->bind_param("i", $id);
            $review_count->execute();
            $review_stats = $review_count->get_result()->fetch_assoc();

            $avg_rating = $conn->prepare("SELECT AVG(rating) as avg FROM book_reviews WHERE book_id = ?");
            $avg_rating->bind_param("i", $id);
            $avg_rating->execute();
            $rating_stats = $avg_rating->get_result()->fetch_assoc();

            $reservation_count = $conn->prepare("SELECT COUNT(*) as count FROM reservations WHERE book_id = ?");
            $reservation_count->bind_param("i", $id);
            $reservation_count->execute();
            $reservation_stats = $reservation_count->get_result()->fetch_assoc();
            ?>
            
            <div class="stats-card">
                <h4>نظرات</h4>
                <div class="number"><?php echo $review_stats['count']; ?></div>
                <small>تعداد نظر</small>
            </div>
            
            <div class="stats-card">
                <h4>امتیاز متوسط</h4>
                <div class="number">
                    <?php echo $rating_stats['avg'] ? number_format($rating_stats['avg'], 1) : '--'; ?>
                </div>
                <small>از ۵ امتیاز</small>
            </div>
            
            <div class="stats-card">
                <h4>رزروها</h4>
                <div class="number"><?php echo $reservation_stats['count']; ?></div>
                <small>تعداد رزرو</small>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('quantity').addEventListener('input', function() {
    const quantity = parseInt(this.value) || 1;
    const availableInput = document.getElementById('available_quantity');
    
    if (availableInput.value > quantity) {
        availableInput.value = quantity;
    }
    
    availableInput.max = quantity;
});
</script>

<?php require_once 'includes/footer.php'; ?>

<?php 
$stmt->close();
if (isset($review_count)) $review_count->close();
if (isset($avg_rating)) $avg_rating->close();
if (isset($reservation_count)) $reservation_count->close();
$conn->close(); 
?>