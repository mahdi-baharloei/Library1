<?php

require_once 'includes/config.php';
require_once 'includes/validate.php';
require_admin();

if (!isset($_GET['id'])) {
    header("Location: admin_users.php");
    exit();
}

$user_id = (int)$_GET['id'];

if (!is_super_admin()) {
    $target_user_stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $target_user_stmt->bind_param("i", $user_id);
    $target_user_stmt->execute();
    $target_role = $target_user_stmt->get_result()->fetch_assoc()['role'];
    
    if ($target_role == 'admin' || $target_role == 'super_admin') {
        $_SESSION['error'] = "فقط مدیر کل می‌تواند ادمین‌ها را ویرایش کند.";
        header("Location: admin_users.php");
        exit();
    }
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    $_SESSION['error'] = "کاربر مورد نظر یافت نشد.";
    header("Location: admin_users.php");
    exit();
}

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_user'])) {
    $username = validate_input($_POST['username']);
    $email = validate_input($_POST['email']);
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    $change_password = isset($_POST['change_password']) && !empty($_POST['new_password']);
    
    if (empty($username) || empty($email)) {
        $error = "نام کاربری و ایمیل ضروری هستند.";
    } elseif (!validate_email($email)) {
        $error = "فرمت ایمیل نامعتبر است.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $check->bind_param("ssi", $username, $email, $user_id);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $error = "نام کاربری یا ایمیل قبلاً استفاده شده است.";
        } else {
            $new_role = $is_admin ? 'admin' : 'user';
            
            if ($new_role != $user['role'] && !is_super_admin()) {
                $error = "فقط مدیر کل می‌تواند نقش کاربران را تغییر دهد.";
            } else {
                if ($change_password) {
                    $new_password = validate_input($_POST['new_password']);
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $update = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ?, role = ? WHERE id = ?");
                    $update->bind_param("ssssi", $username, $email, $hashed_password, $new_role, $user_id);
                } else {
                    $update = $conn->prepare("UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?");
                    $update->bind_param("sssi", $username, $email, $new_role, $user_id);
                }
                
                if ($update->execute()) {
                    $_SESSION['message'] = "اطلاعات کاربر با موفقیت ویرایش شد.";
                    header("Location: admin_users.php");
                    exit();
                } else {
                    $error = "خطا در بروزرسانی اطلاعات کاربر!";
                }
            }
        }
    }
}
?>

<?php
$page_title = "ویرایش کاربر - " . htmlspecialchars($user['username']);
$header_content = "ویرایش اطلاعات کاربر";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <h2>ویرایش کاربر: <?php echo htmlspecialchars($user['username']); ?></h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" class="edit-form">
        <div class="form-grid">
            <div class="form-group">
                <label for="username">نام کاربری *</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">ایمیل *</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>

            <div class="form-group full-width">
                <label class="checkbox-label">
                    <input type="checkbox" name="change_password" id="change_password"> 
                    تغییر رمز عبور
                </label>
            </div>

            <div class="form-group full-width">
                <label for="new_password">رمز عبور جدید</label>
                <input type="password" id="new_password" name="new_password" placeholder="در صورت تغییر رمز عبور وارد کنید">
                <small>رمز عبور حداقل باید ۶ کاراکتر باشد.</small>
            </div>

            <div class="form-group full-width">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_admin" value="1" 
                           <?php echo ($user['role'] == 'admin' || $user['role'] == 'super_admin') ? 'checked' : ''; ?>
                           <?php echo !is_super_admin() ? 'disabled' : ''; ?>> 
                    دسترسی ادمین
                    <?php if (!is_super_admin()): ?>
                        <small>(فقط مدیر کل می‌تواند تغییر دهد)</small>
                    <?php endif; ?>
                </label>
                <small>کاربران ادمین به تمام بخش‌های مدیریت دسترسی دارند.</small>
            </div>

            <div class="stats-section full-width">
                <h4>اطلاعات آماری کاربر</h4>
                <div class="grid grid-3">
                    <?php
                    $reservation_count = $conn->prepare("SELECT COUNT(*) as count FROM reservations WHERE user_id = ?");
                    $reservation_count->bind_param("i", $user_id);
                    $reservation_count->execute();
                    $reservation_stats = $reservation_count->get_result()->fetch_assoc();

                    $review_count = $conn->prepare("SELECT COUNT(*) as count FROM book_reviews WHERE user_id = ?");
                    $review_count->bind_param("i", $user_id);
                    $review_count->execute();
                    $review_stats = $review_count->get_result()->fetch_assoc();

                    $active_reservations = $conn->prepare("SELECT COUNT(*) as count FROM reservations WHERE user_id = ? AND status = 'رزرو شده'");
                    $active_reservations->bind_param("i", $user_id);
                    $active_reservations->execute();
                    $active_stats = $active_reservations->get_result()->fetch_assoc();
                    ?>
                    
                    <div class="stats-card">
                        <h4>رزروها</h4>
                        <div class="number"><?php echo $reservation_stats['count']; ?></div>
                        <small>کل رزروها</small>
                    </div>
                    
                    <div class="stats-card">
                        <h4>نظرات</h4>
                        <div class="number"><?php echo $review_stats['count']; ?></div>
                        <small>تعداد نظر</small>
                    </div>
                    
                    <div class="stats-card">
                        <h4>فعال</h4>
                        <div class="number"><?php echo $active_stats['count']; ?></div>
                        <small>رزروهای فعال</small>
                    </div>
                </div>
            </div>

            <div class="form-group full-width">
                <button type="submit" name="update_user" class="btn btn-success">ذخیره تغییرات</button>
                <a href="admin_users.php" class="btn btn-primary">بازگشت</a>
            </div>
        </div>
    </form>
</div>

<script>
    document.getElementById('change_password').addEventListener('change', function() {
        const passwordField = document.getElementById('new_password');
        passwordField.disabled = !this.checked;
        if (!this.checked) {
            passwordField.value = '';
        }
    });
    
    document.getElementById('new_password').disabled = true;
</script>

<?php require_once 'includes/footer.php'; ?>

<?php 
$stmt->close();
if (isset($reservation_count)) $reservation_count->close();
if (isset($review_count)) $review_count->close();
if (isset($active_reservations)) $active_reservations->close();
$conn->close(); 
?>