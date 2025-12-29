<?php
require_once 'includes/config.php';
require_once 'includes/validate.php';

if (isset($_SESSION['user_id'])) {
    redirect_based_on_role();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = validate_input($_POST['username']);
    $password = validate_input($_POST['password']);
    
    if (!empty($username) && !empty($password)) {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (md5($password) === $user['password'] || password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                
                redirect_based_on_role();
            }
        }
        
        $error = "نام کاربری یا رمز عبور اشتباه است.";
    } else {
        $error = "لطفاً تمام فیلدها را پر کنید.";
    }
}
?>

<?php
$page_title = "ورود به سیستم - کتابخانه نوتلند";
$header_content = "ورود به سیستم کتابخانه نوتلند";

require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <div class="auth-wrapper">
        <div class="auth-card">
            <h2 class="auth-title">ورود به حساب کاربری</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <div class="alert-content">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?php echo $error; ?></div>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="post" action="" class="auth-form">
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i> نام کاربری
                    </label>
                    <input type="text" id="username" name="username" class="form-input" required 
                           placeholder="نام کاربری خود را وارد کنید">
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i> رمز عبور
                    </label>
                    <div class="password-container">
                        <input type="password" id="password" name="password" class="form-input" required 
                               placeholder="رمز عبور خود را وارد کنید">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="remember" name="remember">
                        <span>مرا به خاطر بسپار</span>
                    </label>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-success btn-block btn-auth">
                        <i class="fas fa-sign-in-alt"></i> ورود به سیستم
                    </button>
                </div>
            </form>
            
            <div class="auth-links">
                <p>حساب کاربری ندارید؟</p>
                <a href="register.php" class="btn btn-primary btn-block">
                    <i class="fas fa-user-plus"></i> ایجاد حساب جدید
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

document.querySelector('.auth-form').addEventListener('submit', function(e) {
    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    
    if (!username.trim() || !password.trim()) {
        e.preventDefault();
        alert('لطفاً تمام فیلدها را پر کنید.');
        return false;
    }
    
    return true;
});
</script>

<?php require_once 'includes/footer.php'; ?>