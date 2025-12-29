<?php
// حذف session_start() از اینجا چون در config.php وجود دارد
// فقط بررسی کن session شروع شده یا نه
?>
<nav class="main-navigation">
    <div class="nav-container">
        <div class="nav-item">
            <a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                <span class="nav-icon"></span>
                صفحه اصلی
            </a>
        </div>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <?php 
                $user_role = $_SESSION['user_role'] ?? null;
            ?>
            
            <?php if($user_role == 'super_admin' || $user_role == 'admin'): ?>
                <div class="nav-item">
                    <a href="admin_dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>">
                        <span class="nav-icon"></span>
                        پنل مدیریت
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="admin_books.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin_books.php' ? 'active' : ''; ?>">
                        <span class="nav-icon"></span>
                        مدیریت کتاب‌ها
                    </a>
                </div>
                
                <?php if($user_role == 'super_admin'): ?>
                    <div class="nav-item">
                        <a href="admin_users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin_users.php' ? 'active' : ''; ?>">
                            <span class="nav-icon"></span>
                            مدیریت کاربران
                        </a>
                    </div>
                <?php endif; ?>
                
                <div class="nav-item">
                    <a href="reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                        <span class="nav-icon"></span>
                        گزارشات
                    </a>
                </div>
                
            <?php elseif($user_role == 'user'): ?>
                <div class="nav-item">
                    <a href="user_dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'user_dashboard.php' ? 'active' : ''; ?>">
                        <span class="nav-icon"></span>
                        پنل کاربری
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="edit_profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'edit_profile.php' ? 'active' : ''; ?>">
                        <span class="nav-icon"></span>
                        ویرایش پروفایل
                    </a>
                </div>
            <?php endif; ?>
            
            <div class="nav-item">
                <a href="logout.php" class="nav-link logout-btn">
                    <span class="nav-icon"></span>
                    خروج
                </a>
            </div>
            
        <?php else: ?>
            <div class="nav-item">
                <a href="login.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"></span>
                    ورود
                </a>
            </div>
            <div class="nav-item">
                <a href="register.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"></span>
                    ثبت‌نام
                </a>
            </div>
        <?php endif; ?>
    </div>
</nav>

<style>
.logout-btn {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
    color: white !important;
}
</style>