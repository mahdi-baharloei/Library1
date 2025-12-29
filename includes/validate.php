<?php
function validate_input($data) {
    if (!isset($data) || $data === null) {
        return '';
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validate_number($number) {
    return filter_var($number, FILTER_VALIDATE_INT) !== false;
}

function validate_rating($rating) {
    $rating = (int)$rating;
    return $rating >= 1 && $rating <= 5;
}

function validate_genre($genre) {
    $allowed_genres = ['تخیلی', 'علمی', 'تاریخی', 'روانشناسی', 'رمان'];
    return in_array($genre, $allowed_genres);
}

function can_edit_review($review_user_id) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // اگر کاربر صاحب نظر است
    if ($_SESSION['user_id'] == $review_user_id) {
        return true;
    }
    
    // اگر کاربر ادمین است
    if (isset($_SESSION['user_role']) && ($_SESSION['user_role'] == 'admin' || $_SESSION['user_role'] == 'super_admin')) {
        return true;
    }
    
    return false;
}

function validate_image_upload($file) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "خطا در آپلود فایل";
        return $errors;
    }
    
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024;
    
    if (!in_array($file['type'], $allowed_types)) {
        $errors[] = "فرمت فایل مجاز نیست. فقط JPG، PNG، GIF و WebP مجاز هستند.";
    }
    
    if ($file['size'] > $max_size) {
        $errors[] = "حجم فایل نباید بیشتر از 5 مگابایت باشد.";
    }
    
    return $errors;
}

function check_book_availability($book_id, $conn) {
    $stmt = $conn->prepare("SELECT available_quantity FROM books WHERE id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $book = $result->fetch_assoc();
        return $book['available_quantity'] > 0;
    }
    
    return false;
}

function user_has_active_reservation($user_id, $book_id, $conn) {
    $stmt = $conn->prepare("SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status IN ('در انتظار', 'رزرو شده', 'تحویل شده')");
    $stmt->bind_param("ii", $user_id, $book_id);
    $stmt->execute();
    $stmt->store_result();
    
    return $stmt->num_rows > 0;
}

// تابع جدید برای بررسی ورودی‌های فرم
function validate_form_inputs($inputs, $required_fields) {
    $errors = [];
    
    foreach ($required_fields as $field => $label) {
        if (empty(trim($inputs[$field]))) {
            $errors[] = "فیلد {$label} الزامی است.";
        }
    }
    
    return $errors;
}

// تابع برای بررسی طول رشته
function validate_string_length($string, $min = 0, $max = 255) {
    $length = mb_strlen($string, 'UTF-8');
    return $length >= $min && $length <= $max;
}

// تابع برای بررسی عدد مثبت
function validate_positive_number($number) {
    return is_numeric($number) && $number > 0;
}
?>