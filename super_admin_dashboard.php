<?php
require_once 'includes/config.php';
require_super_admin();

$page_title = "پنل مدیریت کل";
require_once 'includes/header.php';
?>
<?php require_once 'includes/navigation.php'; ?>
<div class="container">
    <h1>پنل مدیریت کل</h1>
    
    <div class="alert alert-info">
        <i class="fas fa-crown"></i> شما به عنوان <strong>مدیر کل</strong> وارد شده‌اید.
    </div>
    
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-users"></i> مدیریت کاربران
                </div>
                <div class="card-body">
                    <p>مدیریت کامل کاربران، ادمین‌ها و دسترسی‌ها</p>
                    <a href="manage_users.php" class="btn btn-primary">ورود به مدیریت کاربران</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-user-plus"></i> اضافه کردن ادمین جدید
                </div>
                <div class="card-body">
                    <p>فقط مدیر کل می‌تواند ادمین جدید اضافه کند</p>
                    <a href="add_admin.php" class="btn btn-success">اضافه کردن ادمین</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chart-bar"></i> آمار سیستم
                </div>
                <div class="card-body">
                    <p>کاربران کل: <?php 
                        $result = $conn->query("SELECT COUNT(*) as count FROM users");
                        echo $result->fetch_assoc()['count'];
                    ?></p>
                    <p>ادمین‌ها: <?php 
                        $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role IN ('admin', 'super_admin')");
                        echo $result->fetch_assoc()['count'];
                    ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>