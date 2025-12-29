<?php
// شروع session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';

// بررسی اتصال به دیتابیس
if (!isset($conn) || $conn->connect_error) {
    die("<div style='padding: 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px;'>
        <h3>خطا در اتصال به دیتابیس</h3>
        <p>برای مشاهده گزارشات، ابتدا باید دیتابیس متصل باشد.</p>
        <a href='setup.php' style='display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; margin-top: 10px;'>
            ایجاد خودکار دیتابیس
        </a>
    </div>");
}

require_once 'includes/validate.php';

// بررسی دسترسی ادمین
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'super_admin')) {
    header("Location: login.php");
    exit();
}

$start_date = isset($_GET['start_date']) ? validate_input($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? validate_input($_GET['end_date']) : '';
$report_type = isset($_GET['report_type']) ? validate_input($_GET['report_type']) : 'overview';

// آمار کلی
$overview_stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM books) as total_books,
        (SELECT SUM(available_quantity) FROM books) as available_books,
        (SELECT SUM(quantity) FROM books) as total_quantity,
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM reservations WHERE status='رزرو شده') as active_reservations,
        (SELECT AVG(rating) FROM books WHERE rating IS NOT NULL) as avg_rating,
        (SELECT COUNT(*) FROM reservations WHERE DATE(reserve_date) = CURDATE()) as today_reservations
")->fetch_assoc();

// اگر query شکست خورد، مقادیر پیش‌فرض
if (!$overview_stats) {
    $overview_stats = [
        'total_books' => 0,
        'available_books' => 0,
        'total_quantity' => 0,
        'total_users' => 0,
        'active_reservations' => 0,
        'avg_rating' => 0,
        'today_reservations' => 0
    ];
}

// آمار ژانرها - ذخیره در آرایه
$genre_stats_query = $conn->query("
    SELECT genre, COUNT(*) as count,
           SUM(quantity) as total_quantity,
           SUM(available_quantity) as available_quantity,
           ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM books), 1) as percentage
    FROM books 
    GROUP BY genre
    ORDER BY count DESC
");

$genre_stats_array = [];
if ($genre_stats_query) {
    while ($genre = $genre_stats_query->fetch_assoc()) {
        $genre_stats_array[] = $genre;
    }
}

// آمار وضعیت رزروها - ذخیره در آرایه
$reservation_stats_query = $conn->query("
    SELECT 
        status,
        COUNT(*) as count,
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM reservations), 1) as percentage
    FROM reservations 
    GROUP BY status
    ORDER BY count DESC
");

$reservation_stats_array = [];
if ($reservation_stats_query) {
    while ($status = $reservation_stats_query->fetch_assoc()) {
        $reservation_stats_array[] = $status;
    }
}

// کتاب‌های پرامتیاز
$top_rated_books = $conn->query("
    SELECT title, author, genre, rating, quantity, available_quantity
    FROM books 
    WHERE rating IS NOT NULL 
    ORDER BY rating DESC, title 
    LIMIT 10
");

// آخرین رزروها
$recent_reservations = $conn->query("
    SELECT r.id, u.username, b.title, r.status, r.reserve_date
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN books b ON r.book_id = b.id
    ORDER BY r.reserve_date DESC
    LIMIT 15
");

// آمار ماهانه
$monthly_stats = $conn->query("
    SELECT 
        DATE_FORMAT(reserve_date, '%Y-%m') as month,
        COUNT(*) as reservation_count
    FROM reservations 
    WHERE reserve_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(reserve_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");
?>

<?php
$page_title = "گزارشات و آمار کتابخانه";
$header_content = "سیستم گزارش‌گیری و آمار کتابخانه";
require_once 'includes/header.php';
?>

<?php require_once 'includes/navigation.php'; ?>

<div class="container">
    <h2>گزارشات جامع کتابخانه</h2>
    
    <?php if (is_super_admin()): ?>
        <div class="alert alert-success">
            <i class="fas fa-crown"></i> شما به عنوان <strong>مدیر کل</strong> به تمام گزارشات دسترسی دارید.
        </div>
    <?php elseif (is_admin()): ?>
        <div class="alert alert-info">
            <i class="fas fa-user-shield"></i> شما به عنوان <strong>ادمین</strong> به گزارشات دسترسی دارید.
        </div>
    <?php endif; ?>
    
    <div class="filter-section">
        <form method="get" action="">
            <div class="grid grid-4">
                <div class="form-group">
                    <label for="report_type">نوع گزارش</label>
                    <select id="report_type" name="report_type" class="form-select">
                        <option value="overview" <?php echo $report_type == 'overview' ? 'selected' : ''; ?>>نمای کلی</option>
                        <option value="books" <?php echo $report_type == 'books' ? 'selected' : ''; ?>>آمار کتاب‌ها</option>
                        <option value="reservations" <?php echo $report_type == 'reservations' ? 'selected' : ''; ?>>آمار رزروها</option>
                        <?php if (is_super_admin()): ?>
                            <option value="users" <?php echo $report_type == 'users' ? 'selected' : ''; ?>>آمار کاربران</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="start_date">از تاریخ</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" class="form-input">
                </div>
                <div class="form-group">
                    <label for="end_date">تا تاریخ</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" class="form-input">
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">اعمال فیلتر</button>
                </div>
            </div>
        </form>
    </div>

    <h3>آمار کلی سیستم</h3>
    <div class="grid grid-4">
        <div class="stats-card">
            <h3>عنوان کتاب‌ها</h3>
            <div class="number"><?php echo $overview_stats['total_books']; ?></div>
            <small>عنوان در کتابخانه</small>
        </div>
        <div class="stats-card">
            <h3>تعداد کل</h3>
            <div class="number"><?php echo $overview_stats['total_quantity']; ?></div>
            <small>جلد کتاب</small>
        </div>
        <div class="stats-card">
            <h3>موجودی</h3>
            <div class="number"><?php echo $overview_stats['available_books']; ?></div>
            <small>جلد قابل رزرو</small>
        </div>
        <div class="stats-card">
            <h3>کاربران</h3>
            <div class="number"><?php echo $overview_stats['total_users']; ?></div>
            <small>کاربر ثبت‌نام شده</small>
        </div>
    </div>

    <div class="grid grid-3">
        <div class="stats-card">
            <h3>رزروهای فعال</h3>
            <div class="number"><?php echo $overview_stats['active_reservations']; ?></div>
            <small>رزرو جاری</small>
        </div>
        <div class="stats-card">
            <h3>رزروهای امروز</h3>
            <div class="number"><?php echo $overview_stats['today_reservations']; ?></div>
            <small>رزرو جدید</small>
        </div>
        <div class="stats-card">
            <h3>میانگین امتیاز</h3>
            <div class="number"><?php echo number_format($overview_stats['avg_rating'] ?: 0, 1); ?></div>
            <small>از ۵ امتیاز</small>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="chart-container">
            <h4>توزیع کتاب‌ها بر اساس ژانر</h4>
            <canvas id="genreChart" width="400" height="300"></canvas>
            <div class="chart-data">
                <?php foreach ($genre_stats_array as $genre): ?>
                    <div class="data-row">
                        <span><?php echo htmlspecialchars($genre['genre']); ?></span>
                        <span>
                            <strong><?php echo $genre['count']; ?></strong> عنوان، 
                            <strong><?php echo $genre['total_quantity']; ?></strong> جلد، 
                            موجودی: <strong><?php echo $genre['available_quantity']; ?></strong> جلد
                            (<?php echo $genre['percentage']; ?>%)
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="chart-container">
            <h4>وضعیت رزروها</h4>
            <canvas id="reservationChart" width="400" height="300"></canvas>
            <div class="chart-data">
                <?php foreach ($reservation_stats_array as $status): ?>
                    <div class="data-row">
                        <span><?php echo htmlspecialchars($status['status']); ?></span>
                        <span><strong><?php echo $status['count']; ?></strong> رزرو (<?php echo $status['percentage']; ?>%)</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <h3>کتاب‌های پرامتیاز</h3>
    <?php if ($top_rated_books && $top_rated_books->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>عنوان کتاب</th>
                        <th>نویسنده</th>
                        <th>ژانر</th>
                        <th>امتیاز</th>
                        <th>تعداد</th>
                        <th>موجودی</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($book = $top_rated_books->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                        <td>
                            <span class="genre-badge">
                                <?php echo htmlspecialchars($book['genre']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="star-rating">
                                <?php echo str_repeat('★', $book['rating']) . str_repeat('☆', 5 - $book['rating']); ?>
                            </span>
                            (<?php echo $book['rating']; ?>)
                        </td>
                        <td><?php echo $book['quantity']; ?> جلد</td>
                        <td>
                            <?php if ($book['available_quantity'] > 0): ?>
                                <span class="text-success"><?php echo $book['available_quantity']; ?> جلد</span>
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
        <div class="alert alert-info">هیچ کتاب امتیازدهی شده‌ای وجود ندارد.</div>
    <?php endif; ?>

    <h3>آخرین رزروها</h3>
    <?php if ($recent_reservations && $recent_reservations->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>کاربر</th>
                        <th>کتاب</th>
                        <th>تاریخ رزرو</th>
                        <th>وضعیت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $recent_reservations->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                        <td><?php echo date('Y/m/d H:i', strtotime($row['reserve_date'])); ?></td>
                        <td>
                            <span class="status status-<?php echo str_replace(' ', '-', $row['status']); ?>">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">هیچ رزروی ثبت نشده است.</div>
    <?php endif; ?>

    <h3>آمار رزروها</h3>
    <div class="grid grid-3">
        <?php foreach ($reservation_stats_array as $reservation): ?>
            <div class="stats-card">
                <h3><?php echo htmlspecialchars($reservation['status']); ?></h3>
                <div class="number"><?php echo $reservation['count']; ?></div>
                <small><?php echo $reservation['percentage']; ?>% از کل</small>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<script>
    // داده‌های chart ژانرها
    const genreLabels = [<?php 
        $labels = [];
        foreach($genre_stats_array as $genre) {
            $labels[] = "'" . addslashes($genre['genre']) . "'";
        }
        echo implode(', ', $labels);
    ?>];
    
    const genreData = [<?php 
        $data = [];
        foreach($genre_stats_array as $genre) {
            $data[] = $genre['count'];
        }
        echo implode(', ', $data);
    ?>];
    
    // داده‌های chart وضعیت رزروها
    const reservationLabels = [<?php 
        $labels = [];
        foreach($reservation_stats_array as $status) {
            $labels[] = "'" . addslashes($status['status']) . "'";
        }
        echo implode(', ', $labels);
    ?>];
    
    const reservationData = [<?php 
        $data = [];
        foreach($reservation_stats_array as $status) {
            $data[] = $status['count'];
        }
        echo implode(', ', $data);
    ?>];
    
    // ایجاد chart ژانرها
    if (genreLabels.length > 0 && genreData.length > 0) {
        const genreCtx = document.getElementById('genreChart').getContext('2d');
        const genreChart = new Chart(genreCtx, {
            type: 'doughnut',
            data: {
                labels: genreLabels,
                datasets: [{
                    data: genreData,
                    backgroundColor: [
                        '#e74c3c', '#3498db', '#9b59b6', '#2ecc71', '#f39c12',
                        '#1abc9c', '#34495e', '#7f8c8d', '#d35400', '#c0392b'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        rtl: true
                    }
                }
            }
        });
    }
    
    // ایجاد chart وضعیت رزروها
    if (reservationLabels.length > 0 && reservationData.length > 0) {
        const reservationCtx = document.getElementById('reservationChart').getContext('2d');
        const reservationChart = new Chart(reservationCtx, {
            type: 'pie',
            data: {
                labels: reservationLabels,
                datasets: [{
                    data: reservationData,
                    backgroundColor: [
                        '#3498db', '#2ecc71', '#f39c12', '#9b59b6', '#e74c3c',
                        '#1abc9c', '#34495e', '#7f8c8d', '#d35400', '#c0392b'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        rtl: true
                    }
                }
            }
        });
    }
</script>

<?php require_once 'includes/footer.php'; ?>

<?php
// بستن connection
if (isset($conn)) {
    $conn->close();
}
?>