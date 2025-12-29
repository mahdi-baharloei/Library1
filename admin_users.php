<?php
require_once 'includes/config.php';
require_once 'includes/validate.php';
require_admin();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_user'])) {
    $username = validate_input($_POST['username']);
    $email = validate_input($_POST['email']);
    $password = validate_input($_POST['password']);
    $role = isset($_POST['is_admin']) ? 'admin' : 'user';
    
    if ($role == 'admin' && !is_super_admin()) {
        $_SESSION['error'] = "فقط مدیر کل می‌تواند ادمین جدید اضافه کند.";
        header("Location: admin_users.php");
        exit();
    }
    
    $errors = [];
    
    if (empty($username) || empty($email) || empty($password)) {
        $errors[] = "تمام فیلدهای ضروری را پر کنید.";
    }
    
    if (!validate_email($email)) {
        $errors[] = "فرمت ایمیل نامعتبر است.";
    }
    
    $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check->bind_param("ss", $username, $email);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $errors[] = "نام کاربری یا ایمیل قبلاً استفاده شده است.";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $created_by = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, role, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $username, $hashed_password, $email, $role, $created_by);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "کاربر با موفقیت افزوده شد.";
        } else {
            $_SESSION['error'] = "خطا در افزودن کاربر.";
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
    
    header("Location: admin_users.php");
    exit();
}

if (isset($_GET['delete_user'])) {
    $user_id = (int)$_GET['delete_user'];
    
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "نمی‌توانید حساب خود را حذف کنید.";
    } else {
        $check_reservations = $conn->prepare("SELECT id FROM reservations WHERE user_id = ? AND status IN ('در انتظار', 'رزرو شده')");
        $check_reservations->bind_param("i", $user_id);
        $check_reservations->execute();
        $check_reservations->store_result();
        
        if ($check_reservations->num_rows > 0) {
            $_SESSION['error'] = "کاربر دارای رزرو فعال است و قابل حذف نیست.";
        } else {
            $user_role_stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
            $user_role_stmt->bind_param("i", $user_id);
            $user_role_stmt->execute();
            $user_role = $user_role_stmt->get_result()->fetch_assoc()['role'];
            
            if (($user_role == 'admin' || $user_role == 'super_admin') && !is_super_admin()) {
                $_SESSION['error'] = "فقط مدیر کل می‌تواند ادمین‌ها را حذف کند.";
            } else {
                $delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $delete_stmt->bind_param("i", $user_id);
                
                if ($delete_stmt->execute()) {
                    $_SESSION['message'] = "کاربر با موفقیت حذف شد.";
                } else {
                    $_SESSION['error'] = "خطا در حذف کاربر.";
                }
            }
        }
    }
    
    header("Location: admin_users.php");
    exit();
}

if (isset($_GET['toggle_admin'])) {
    $user_id = (int)$_GET['toggle_admin'];
    
    if (!is_super_admin()) {
        $_SESSION['error'] = "فقط مدیر کل می‌تواند سطح دسترسی کاربران را تغییر دهد.";
        header("Location: admin_users.php");
        exit();
    }
    
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "نمی‌توانید سطح دسترسی خود را تغییر دهید.";
    } else {
        $current_role_stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $current_role_stmt->bind_param("i", $user_id);
        $current_role_stmt->execute();
        $current_role = $current_role_stmt->get_result()->fetch_assoc()['role'];
        
        $new_role = ($current_role == 'admin') ? 'user' : 'admin';
        
        $toggle_stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $toggle_stmt->bind_param("si", $new_role, $user_id);
        
        if ($toggle_stmt->execute()) {
            $_SESSION['message'] = "سطح دسترسی کاربر با موفقیت تغییر کرد.";
        } else {
            $_SESSION['error'] = "خطا در تغییر سطح دسترسی.";
        }
    }
    
    header("Location: admin_users.php");
    exit();
}

$users_result = $conn->query("
    SELECT u.*, 
           COUNT(r.id) as total_reservations,
           COUNT(CASE WHEN r.status IN ('در انتظار', 'رزرو شده') THEN 1 END) as active_reservations
    FROM users u
    LEFT JOIN reservations r ON u.id = r.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
");

$user_stats = $conn->query("
    SELECT 
        COUNT(*) as total_users,
        COUNT(CASE WHEN role IN ('admin', 'super_admin') THEN 1 END) as admin_users,
        COUNT(CASE WHEN role = 'user' THEN 1 END) as normal_users,
        (SELECT COUNT(*) FROM reservations WHERE DATE(created_at) = CURDATE()) as today_registrations
    FROM users
")->fetch_assoc();

$users_num_rows = $users_result ? $users_result->num_rows : 0;
?>

<?php
$page_title = "مدیریت کاربران";
$header_content = "مدیریت کاربران";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="grid grid-4">
        <div class="stats-card">
            <h3>کل کاربران</h3>
            <div class="number"><?php echo $user_stats['total_users']; ?></div>
            <small>کاربر ثبت‌نام شده</small>
        </div>
        <div class="stats-card">
            <h3>مدیران</h3>
            <div class="number"><?php echo $user_stats['admin_users']; ?></div>
            <small>کاربر ادمین</small>
        </div>
        <div class="stats-card">
            <h3>کاربران عادی</h3>
            <div class="number"><?php echo $user_stats['normal_users']; ?></div>
            <small>کاربر معمولی</small>
        </div>
        <div class="stats-card">
            <h3>ثبت‌نام امروز</h3>
            <div class="number"><?php echo $user_stats['today_registrations']; ?></div>
            <small>کاربر جدید</small>
        </div>
    </div>

    <h3>افزودن کاربر جدید</h3>
    <form method="post" class="grid grid-3">
        <div class="form-group">
            <input type="text" name="username" placeholder="نام کاربری *" class="form-input" required>
        </div>
        <div class="form-group">
            <input type="email" name="email" placeholder="ایمیل *" class="form-input" required>
        </div>
        <div class="form-group">
            <input type="password" name="password" placeholder="رمز عبور *" class="form-input" required>
        </div>
        <div class="form-group">
            <label class="form-checkbox">
                <input type="checkbox" name="is_admin" value="1" <?php echo is_super_admin() ? '' : 'disabled'; ?>> 
                <span>دسترسی ادمین <?php echo !is_super_admin() ? '(فقط مدیر کل)' : ''; ?></span>
            </label>
        </div>
        <div class="form-group" style="grid-column: span 2;">
            <button type="submit" name="add_user" class="btn btn-success btn-block">
                افزودن کاربر جدید
            </button>
        </div>
    </form>

    <h3>لیست کاربران (<?php echo $users_num_rows; ?> کاربر)</h3>
    <?php if ($users_result && $users_num_rows > 0): ?>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>نام کاربری</th>
                        <th>ایمیل</th>
                        <th>نوع حساب</th>
                        <th>تاریخ عضویت</th>
                        <th>رزروها</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($user = $users_result->fetch_assoc()): 
                        $is_admin_user = ($user['role'] == 'admin' || $user['role'] == 'super_admin');
                    ?>
                    <tr class="<?php echo $is_admin_user ? 'user-admin' : 'user-normal'; ?><?php echo $user['id'] == $_SESSION['user_id'] ? ' user-current' : ''; ?>">
                        <td>
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                            <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                <br><small>(شما)</small>
                            <?php endif; ?>
                            <?php if ($user['role'] == 'super_admin'): ?>
                                <br><small class="super-admin-badge">مدیر کل</small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="<?php echo $is_admin_user ? 'status-admin' : 'status-user'; ?>">
                                <?php echo $is_admin_user ? 'ادمین' : 'کاربر عادی'; ?>
                            </span>
                        </td>
                        <td><?php echo date('Y/m/d', strtotime($user['created_at'])); ?></td>
                        <td>
                            <span><?php echo $user['total_reservations']; ?></span>
                            <br>
                            <small>
                                <?php echo $user['active_reservations']; ?> فعال
                            </small>
                        </td>
                        <td>
                            <?php if ($user['active_reservations'] > 0): ?>
                                <span>دارای رزرو فعال</span>
                            <?php else: ?>
                                <span>بدون رزرو فعال</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_user.php?id=<?php echo $user['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    ویرایش اطلاعات
                                </a>
                                
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <?php if (is_super_admin() && $user['role'] != 'super_admin'): ?>
                                        <a href="admin_users.php?toggle_admin=<?php echo $user['id']; ?>" 
                                           class="btn btn-warning btn-sm"
                                           onclick="return confirm('آیا از تغییر سطح دسترسی کاربر مطمئن هستید؟')">
                                            <?php echo $is_admin_user ? 'تبدیل به کاربر عادی' : 'تبدیل به ادمین'; ?>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if (is_super_admin() || ($_SESSION['user_role'] == 'admin' && $user['role'] == 'user')): ?>
                                        <a href="admin_users.php?delete_user=<?php echo $user['id']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('آیا از حذف کاربر \"<?php echo addslashes($user['username']); ?>\" مطمئن هستید؟')">
                                            حذف کاربر
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span>--</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"></div>
            <h3 class="empty-title">هیچ کاربری یافت نشد</h3>
            <p class="empty-message">هنوز کاربری در سیستم ثبت‌نام نکرده است.</p>
            <a href="register.php" class="btn btn-primary">افزودن کاربر</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>

<?php
if (isset($users_result)) $users_result->free();
$conn->close();
?>