<?php
require_once 'includes/config.php';
require_once 'includes/validate.php';

if (isset($_SESSION['user_id'])) {
    redirect_based_on_role();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        die('CSRF token validation failed');
    }

    $username = validate_input($_POST['username']);
    $password = validate_input($_POST['password']);
    $email = validate_input($_POST['email']);
    $confirm_password = validate_input($_POST['confirm_password']);
    
    $errors = [];
    
    if (empty($username) || empty($password) || empty($email)) {
        $errors[] = "تمام فیلدها باید پر شوند.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "رمز عبور و تکرار آن مطابقت ندارند.";
    }
    
    if (!validate_email($email)) {
        $errors[] = "فرمت ایمیل نامعتبر است.";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "رمز عبور باید حداقل ۶ کاراکتر باشد.";
    }
    
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check_stmt->bind_param("ss", $username, $email);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        $errors[] = "نام کاربری یا ایمیل قبلاً استفاده شده است.";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, role, created_at) VALUES (?, ?, ?, 'user', NOW())");
        $stmt->bind_param("sss", $username, $hashed_password, $email);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "ثبت‌نام با موفقیت انجام شد. لطفاً وارد شوید.";
            header("Location: login.php");
            exit();
        } else {
            $errors[] = "خطا در ثبت‌نام. لطفاً دوباره تلاش کنید.";
        }
    }
}
?>

<?php
$page_title = "ثبت‌نام در کتابخانه نوتلند";
$header_content = "ثبت‌نام در کتابخانه نوتلند";

require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <div class="auth-wrapper">
        <div class="auth-card">
            <h2 class="auth-title">ایجاد حساب کاربری جدید</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <div><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>
            
            <form method="post" action="" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i> نام کاربری *
                    </label>
                    <input type="text" id="username" name="username" class="form-input" required 
                           placeholder="نام کاربری دلخواه خود را وارد کنید"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope"></i> ایمیل *
                    </label>
                    <input type="email" id="email" name="email" class="form-input" required 
                           placeholder="example@email.com"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i> رمز عبور *
                    </label>
                    <div class="password-container">
                        <input type="password" id="password" name="password" class="form-input" required 
                               placeholder="رمز عبور قوی انتخاب کنید (حداقل ۶ کاراکتر)">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar">
                            <div class="strength-fill"></div>
                        </div>
                        <small class="strength-text">قدرت رمز عبور: ضعیف</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label">
                        <i class="fas fa-lock"></i> تکرار رمز عبور *
                    </label>
                    <div class="password-container">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" required 
                               placeholder="رمز عبور را مجدداً وارد کنید">
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="terms" required>
                        <span>با <a href="#" class="terms-link">قوانین و شرایط</a> استفاده از سیستم موافقم</span>
                    </label>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-success btn-block btn-auth">
                        <i class="fas fa-user-plus"></i> ایجاد حساب کاربری
                    </button>
                </div>
            </form>
            
            <div class="auth-links">
                <p>قبلاً حساب کاربری دارید؟</p>
                <a href="login.php" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i> ورود به حساب کاربری
                </a>
                
                <div class="mt-4">
                    <a href="index.php" class="btn btn-link">
                        <i class="fas fa-arrow-right"></i> بازگشت به صفحه اصلی
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const toggle = field.nextElementSibling.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        toggle.classList.remove('fa-eye');
        toggle.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        toggle.classList.remove('fa-eye-slash');
        toggle.classList.add('fa-eye');
    }
}

document.getElementById('password').addEventListener('input', function(e) {
    const password = e.target.value;
    const strengthFill = document.querySelector('.strength-fill');
    const strengthText = document.querySelector('.strength-text');
    
    let strength = 0;
    let color = '#e74c3c';
    let text = 'ضعیف';
    
    if (password.length >= 6) strength++;
    if (password.length >= 8) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    if (strength <= 2) {
        color = '#e74c3c';
        text = 'ضعیف';
    } else if (strength <= 3) {
        color = '#f39c12';
        text = 'متوسط';
    } else {
        color = '#2ecc71';
        text = 'قوی';
    }
    
    const width = (strength / 5) * 100;
    strengthFill.style.width = width + '%';
    strengthFill.style.backgroundColor = color;
    strengthText.textContent = 'قدرت رمز عبور: ' + text;
    strengthText.style.color = color;
});

document.querySelector('.auth-form').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const terms = document.querySelector('input[name="terms"]');
    
    if (password.length < 6) {
        e.preventDefault();
        alert('رمز عبور باید حداقل ۶ کاراکتر باشد.');
        return false;
    }
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('رمز عبور و تکرار آن مطابقت ندارند.');
        return false;
    }
    
    if (!terms.checked) {
        e.preventDefault();
        alert('لطفاً با قوانین و شرایط موافقت کنید.');
        return false;
    }
    
    return true;
});
</script>

<?php require_once 'includes/footer.php'; ?>