-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 19, 2025 at 05:21 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `library_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `genre` varchar(100) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `description` text DEFAULT NULL,
  `cover_image` varchar(500) DEFAULT NULL,
  `available` tinyint(1) DEFAULT 1,
  `quantity` int(11) DEFAULT 1,
  `available_quantity` int(11) DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `title`, `author`, `genre`, `rating`, `description`, `cover_image`, `available`, `quantity`, `available_quantity`, `notes`, `created_at`) VALUES
(1, 'شازده کوچولو', 'آنتوان دو سنت اگزوپری', 'تخیلی', 5, 'داستان فلسفی درباره دوستی و عشق', 'uploads/69380bd7e10e7.webp', 1, 1, 1, '', '2025-11-11 07:30:44'),
(2, 'صد سال تنهایی', 'گابریل گارسیا مارکز', 'رمان', NULL, 'رمانی از نویسنده کلمبیایی', 'uploads/69380b4999994.jpg', 1, 1, 1, '', '2025-11-11 07:30:44'),
(3, 'کیمیاگر', 'پائولو کوئیلو', 'رمان', 4, 'داستان چوپانی اسپانیایی به نام سانتیاگو', 'uploads/69380afaacbfe.jpg', 1, 1, 1, '', '2025-11-11 07:30:44'),
(4, 'مدیریت زمان', 'برایان تریسی', 'علمی', 3, 'روش‌های موثر برای مدیریت زمان', 'uploads/69380a7d6e50f.jpg', 1, 1, 1, '', '2025-11-11 07:30:44'),
(5, 'تاریخ ایران', 'عباس اقبال', 'تاریخی', 5, 'تاریخ کامل ایران از باستان تا معاصر', 'uploads/693808cc885bc.jpg', 1, 1, 1, '', '2025-11-11 07:30:44'),
(6, 'روانشناسی عزت نفس', 'ناتانیل براندن', 'روانشناسی', 5, 'مبانی روانشناسی عزت نفس', 'uploads/693808645d9fb.webp', 1, 1, 1, '', '2025-11-11 07:30:44'),
(8, 'نبرد من', 'آدولف هیتلر', 'رمان', 4, 'این کتاب بیانگر اندیشه‌های سیاسی هیتلر و ناسیونال سوسیالیسم است. هیتلر در سال ۱۹۲۴ هنگامی که در قلعه لاندسبرگ زندانی بود بخش نخست کتاب را با دیکته کردن جملات به منشی خود رودلف هس به وجود آورد. بخش دوم، پایان همان سال پس از آزادی زودهنگام او از زندان نوشته شد.', 'uploads/6936c07d4e86a.jpg', 1, 10, 4, '', '2025-12-08 12:11:41'),
(11, 'وداع با اسلحه', 'ارنست همینگوی', 'رمان', NULL, 'این کتاب بر پایهٔ تجربیات واقعی همینگوی در ارتش ایتالیا در جنگ جهانی اول نوشته شده‌است. الهام‌بخش شخصیت کاترین بارکلی، پرستاری با نام اگنس ون کوروسکی بوده‌است که در بیمارستان صلیب سرخ آمریکا در شهر میلان از همینگوی زخمی مراقبت کرده‌است. همینگوی عاشق ون کوروسکی بوده و قرار بوده با یکدیگر ازدواج کنند؛ اما به دلایلی نامشخص این اتفاق نمی‌افتد. کیتی کانل، خبرنگار مُد اهل پاریس نیز الهام‌بخش شخصیت هلن فرگوسن (Helen Ferguson) بوده‌است. کشیش داستان نیز کشیشی واقعی و ناشناخته با نام Don Giuseppe Bianchi بوده که کشیش هنگ‌های ۶۹اُم و ۷۰اُم بریگاد آنکونا بوده‌است. شخصیت اصلی رینالدی (Rinaldi) که در کتاب، دوست ستوان هنری است شناخته شده نیست؛ ولی در داستان در زمان ما اثر دیگری از همینگوی نیز حضور دارد.', 'uploads/6942b17f5951c.jpg', 1, 1, 0, 'این کتاب توسط نجف دریابندری به‌فارسی برگردانده و توسط انتشارات نیلوفر و انتشارات علمی فرهنگی چاپ شده‌است. این ترجمه جزو ترجمه‌های اولیه دریا بندری بوده‌است و وی در چاپ‌های بعدی ترجمه را مورد بازبینی قرار داد', '2025-12-17 13:34:55');

-- --------------------------------------------------------

--
-- Table structure for table `book_reviews`
--

CREATE TABLE `book_reviews` (
  `id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `review_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `genres`
--

CREATE TABLE `genres` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(20) DEFAULT '#95a5a6',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `genres`
--

INSERT INTO `genres` (`id`, `name`, `color`, `created_at`) VALUES
(1, 'تخیلی', '#e74c3c', '2025-12-17 13:17:38'),
(2, 'علمی', '#3498db', '2025-12-17 13:17:38'),
(3, 'تاریخی', '#9b59b6', '2025-12-17 13:17:38'),
(4, 'روانشناسی', '#2ecc71', '2025-12-17 13:17:38'),
(5, 'رمان', '#f39c12', '2025-12-17 13:17:38');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `status` enum('در انتظار','رزرو شده','تحویل شده','برگشت داده شده','لغو شده') DEFAULT 'در انتظار',
  `reserve_date` datetime DEFAULT current_timestamp(),
  `pickup_date` datetime DEFAULT NULL,
  `return_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `user_id`, `book_id`, `status`, `reserve_date`, `pickup_date`, `return_date`) VALUES
(2, 3, 8, 'برگشت داده شده', '2025-12-08 15:46:21', '2025-12-08 16:33:12', '2025-12-19 19:29:18'),
(3, 3, 6, 'برگشت داده شده', '2025-12-08 15:53:58', '2025-12-08 16:31:54', '2025-12-19 19:29:15'),
(4, 4, 6, 'برگشت داده شده', '2025-12-08 16:46:36', '2025-12-08 16:46:54', '2025-12-19 19:29:11'),
(5, 4, 6, 'برگشت داده شده', '2025-12-08 17:11:46', '2025-12-08 17:15:12', '2025-12-19 19:29:07'),
(6, 3, 6, 'برگشت داده شده', '2025-12-08 17:20:55', '2025-12-08 17:21:20', '2025-12-08 18:00:58'),
(7, 4, 11, 'لغو شده', '2025-12-19 19:20:42', NULL, NULL),
(8, 4, 8, 'برگشت داده شده', '2025-12-19 19:20:58', '2025-12-19 19:21:43', '2025-12-19 19:21:48'),
(9, 4, 11, 'برگشت داده شده', '2025-12-19 19:26:52', '2025-12-19 19:28:08', '2025-12-19 19:29:22'),
(10, 4, 8, 'برگشت داده شده', '2025-12-19 19:36:29', '2025-12-19 19:37:29', '2025-12-19 19:37:57');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(150) NOT NULL,
  `student_id` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `gender` enum('مرد','زن') DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('super_admin','admin','user') DEFAULT 'user',
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `student_id`, `phone`, `gender`, `address`, `created_at`, `role`, `created_by`) VALUES
(1, 'admin', '$2y$10$10jQYx.7xJIW3sbZYjxEzuExqLBO/7p//ENnDBfQrMrR1yihKu2G6', 'admin@library.com', NULL, NULL, NULL, NULL, '2025-11-11 07:30:44', 'super_admin', NULL),
(3, 'mahdi', '202cb962ac59075b964b07152d234b70', 'learndlteam@gmail.com', NULL, NULL, NULL, NULL, '2025-12-08 11:55:12', 'admin', NULL),
(4, 'nutlandz', '202cb962ac59075b964b07152d234b70', 'nutlandzd@gmail.com', NULL, NULL, NULL, NULL, '2025-12-08 13:05:13', 'user', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_title` (`title`),
  ADD KEY `idx_author` (`author`),
  ADD KEY `idx_genre` (`genre`),
  ADD KEY `idx_available` (`available`);

--
-- Indexes for table `book_reviews`
--
ALTER TABLE `book_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_book_user` (`book_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `genres`
--
ALTER TABLE `genres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_book_id` (`book_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_reserve_date` (`reserve_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `created_by` (`created_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `book_reviews`
--
ALTER TABLE `book_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `genres`
--
ALTER TABLE `genres`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `book_reviews`
--
ALTER TABLE `book_reviews`
  ADD CONSTRAINT `book_reviews_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `book_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
