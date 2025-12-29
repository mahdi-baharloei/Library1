<?php
require_once 'includes/config.php';
require_once 'includes/validate.php';
redirect_if_not_logged_in();

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    $_SESSION['error'] = "کاربر یافت نشد.";
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $username = validate_input($_POST['username']);
    $email = validate_input($_POST['email']);
    $current_password = validate_input($_POST['current_password']);
    $new_password = validate_input($_POST['new_password']);
    $confirm_password = validate_input($_POST['confirm_password']);
    
    $errors = [];
    
    if (empty($username) || empty($email)) {
        $errors[] = "نام کاربری و ایمیل ضروری هستند.";
    }
    
    if (!validate_email($email)) {
        $errors[] = "فرمت ایمیل نامعتبر است.";
    }
    
    $check = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
    $check->bind_param("ssi", $username, $email, $user_id);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $errors[] = "نام کاربری یا ایمیل قبلاً استفاده شده است.";
    }
    
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "برای تغییر رمز عبور، رمز فعلی را وارد کنید.";
        } elseif (md5($current_password) !== $user['password'] && !password_verify($current_password, $user['password'])) {
            $errors[] = "رمز عبور فعلی اشتباه است.";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "رمز عبور جدید و تأیید آن مطابقت ندارند.";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "رمز عبور جدید باید حداقل ۶ کاراکتر باشد.";
        }
    }
    
    if (empty($errors)) {
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
            $update->bind_param("sssi", $username, $email, $hashed_password, $user_id);
        } else {
            $update = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            $update->bind_param("ssi", $username, $email, $user_id);
        }
        
        if ($update->execute()) {
            $_SESSION['username'] = $username;
            $success = "اطلاعات پروفایل با موفقیت به‌روزرسانی شد.";
        } else {
            $error = "خطا در بروزرسانی اطلاعات!";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<?php
$page_title = "ویرایش پروفایل - " . htmlspecialchars($user['username']);
$header_content = "ویرایش پروفایل کاربری";
$body_class = "not-index";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <h2>ویرایش پروفایل</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="form-container">
        <form method="post" action="">
            <div class="form-group">
                <label for="username">نام کاربری *</label>
                <input type="text" id="username" name="username" class="form-input" 
                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">ایمیل *</label>
                <input type="email" id="email" name="email" class="form-input" 
                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            
            <div class="password-section">
                <h4>تغییر رمز عبور (اختیاری)</h4>
                
                <div class="form-group">
                    <label for="current_password">رمز عبور فعلی</label>
                    <input type="password" id="current_password" name="current_password" 
                           class="form-input" placeholder="در صورت تغییر رمز عبور وارد کنید">
                </div>
                
                <div class="form-group">
                    <label for="new_password">رمز عبور جدید</label>
                    <input type="password" id="new_password" name="new_password" 
                           class="form-input" placeholder="رمز عبور جدید (حداقل ۶ کاراکتر)">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">تأیید رمز عبور جدید</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           class="form-input" placeholder="تکرار رمز عبور جدید">
                </div>
                
                <small>اگر نمی‌خواهید رمز عبور را تغییر دهید، فیلدهای مربوط به رمز عبور را خالی بگذارید.</small>
            </div>
            
            <div class="user-info-section">
                <h4 style='color:red'>اطلاعات حساب</h4>
                <p><strong>شناسه کاربری:</strong> <?php echo $user['id']; ?></p>
                
                <p><strong>تاریخ عضویت:</strong> <?php echo date('Y/m/d', strtotime($user['created_at'])); ?></p>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="update_profile" class="btn btn-success">
                    ذخیره تغییرات
                </button>
                <a href="user_dashboard.php" class="btn btn-primary">
                    بازگشت
                </a>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const newPasswordField = document.getElementById('new_password');
        const confirmPasswordField = document.getElementById('confirm_password');
        
        newPasswordField.addEventListener('input', function() {
            if (this.value.length > 0) {
                document.getElementById('current_password').required = true;
                confirmPasswordField.required = true;
            } else {
                document.getElementById('current_password').required = false;
                confirmPasswordField.required = false;
            }
        });
        
        document.querySelector('form').addEventListener('submit', function(e) {
            const newPass = newPasswordField.value;
            const confirmPass = confirmPasswordField.value;
            
            if (newPass !== confirmPass) {
                e.preventDefault();
                alert('رمز عبور جدید و تأیید آن مطابقت ندارند.');
                confirmPasswordField.focus();
                return false;
            }
            
            if (newPass.length > 0 && newPass.length < 6) {
                e.preventDefault();
                alert('رمز عبور جدید باید حداقل ۶ کاراکتر باشد.');
                newPasswordField.focus();
                return false;
            }
            
            return true;
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>

<?php
$stmt->close();
$conn->close();
?>