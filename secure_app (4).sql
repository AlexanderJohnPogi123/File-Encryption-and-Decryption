-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 25, 2026 at 10:07 AM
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
-- Database: `secure_app`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `gmail` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `gmail`, `password`, `created_at`) VALUES
(1, 'alex the admin', 'adlexadmin@gmail.com', '$2y$10$f1oSY.QzDrmxVgfjiQwFUOTSdMGpid0ahF8UYLvpv6yH4IWTuHQkW', '2026-03-08 03:36:11'),
(2, 'alex pogi123', 'alexpogi123@gmail.com', '$2y$10$5gwoFLopB7oBA9ec3ue5PuDzI8LMKvnhfciybW9e2iw6VRGwB0PY6', '2026-03-08 03:39:24');

-- --------------------------------------------------------

--
-- Table structure for table `chat_logs`
--

CREATE TABLE `chat_logs` (
  `id` int(11) NOT NULL,
  `user_message` text NOT NULL,
  `bot_response` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_logs`
--

INSERT INTO `chat_logs` (`id`, `user_message`, `bot_response`, `created_at`) VALUES
(1, 'hi', 'I am currently offline. Please try again later.', '2026-03-19 05:43:53'),
(2, 'company', 'I am currently offline. Please try again later.', '2026-03-19 05:44:53'),
(3, 'Company', 'I am currently offline. Please try again later.', '2026-03-19 05:45:00'),
(4, 'agents', 'I am currently offline. Please try again later.', '2026-03-20 14:20:33'),
(5, 'hi', 'I am currently offline. Please try again later.', '2026-03-20 14:20:38'),
(6, 'hi', 'I am currently offline. Please try again later.', '2026-03-25 07:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `message`, `created_at`) VALUES
(1, 'Akitoshi', 'jek@gmail.com', '09164639837', 'Hi can i ask what is the price of Amani and is it negotiable?', '2026-03-25 08:32:13'),
(2, '123', 'admin@gmail.com1', '213', '123123123', '2026-03-25 08:35:45'),
(3, 'qwe', 'test@gmail.com', '091234518717', 'wqewqeqwe', '2026-03-25 08:36:09');

-- --------------------------------------------------------

--
-- Table structure for table `propertiies`
--

CREATE TABLE `propertiies` (
  `id` int(11) NOT NULL,
  `title` text NOT NULL,
  `display_image` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `location` text NOT NULL,
  `description` text NOT NULL,
  `bedrooms` int(11) NOT NULL,
  `bathrooms` int(11) NOT NULL,
  `image` text NOT NULL,
  `view_images` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `views` int(11) DEFAULT 0,
  `view_count` int(11) DEFAULT 0,
  `property_page` varchar(50) NOT NULL,
  `reserved` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `propertiies`
--

INSERT INTO `propertiies` (`id`, `title`, `display_image`, `type`, `price`, `location`, `description`, `bedrooms`, `bathrooms`, `image`, `view_images`, `created_at`, `views`, `view_count`, `property_page`, `reserved`) VALUES
(22, 'Daniella Intimo', '', '', 1200000.00, 'Brgy. Pandac, Pavia, Iloilo', 'A popular townhouse model in Monticello Intimo, a gated residential community in Brgy. Pandac, Pavia, Iloilo. It’s an ideal home for families who want modern yet affordable living close to schools, markets, and major roads. The Daniella unit typically offers:\r\n\r\n• 3 bedrooms for comfortable family living\r\n• 2 bathrooms\r\n• A total floor area of 60 sqm on a 50 sqm lot\r\n• Practical spaces including living, dining, kitchen, garage provision, and balcony\r\n• Designed for a low-maintenance lifestyle with efficient layout and community amenities like a multi-purpose hall and open court.', 3, 2, '1774425930_1774397914_MCI D Masterbedroom (1).jpg', NULL, '2026-03-25 08:05:30', 9, 0, 'monticello', 0),
(23, 'Alice Townhouse', '', '', 2400000.00, 'Monticello Intimo, Pandac, Pavia, Iloilo', 'The Alice Townhouse is a charming 2‑storey home designed for modern family living. Featuring 3 bedrooms, a toilet &amp; bath, and a functional living and dining area, it combines comfort and practicality in a compact footprint. Its thoughtfully planned layout maximizes space while providing privacy for every family member.\r\n\r\nLocated within the secure and gated Monticello Intimo community, Alice Townhouse offers peace of mind with 24/7 security, landscaped common areas, and easy access to schools, markets, and transport. Ideal for young families or professionals looking for a safe, convenient, and stylish home in Pavia, Iloilo.\r\n-\r\n-\r\n-', 3, 1, '1774426611_1774354193_20230608_152045.jpg', NULL, '2026-03-25 08:16:51', 2, 0, 'monticello', 0),
(24, 'Amani House Model', '', '', 2700000.00, 'Amani Village, Pavia, Iloilo City', 'The Amina is a single‑attached house model often offered in developments (including by developers like NextAsia Land), featuring family‑oriented layouts:\r\n\r\n✅ 3 Bedroom provision\r\n✅ Living area, dining area, kitchen\r\n✅ 1 Toilet &amp; Bath\r\n✅ 1 Carpark provision\r\nThis type of home is designed for practical family living with a balanced mix of space and affordability.', 3, 1, '1774427288_1774354193_20230608_153216.jpg', NULL, '2026-03-25 08:28:08', 4, 0, 'amani', 0);

-- --------------------------------------------------------

--
-- Table structure for table `property_images`
--

CREATE TABLE `property_images` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_images`
--

INSERT INTO `property_images` (`id`, `property_id`, `image`) VALUES
(85, 22, 'pqs1XXvjhhf0BQfSE2o3Zi2VU2IwqoggXNohhZxBUsVcgDFknmoIIE1f2sc6RnNxOlZW9w5T1FulCtScfw/ZDQ=='),
(86, 22, 'pqs1XXvjhhf0BQfSE2o3ZumkVe7zU9vmSYPOCWlk2YEVEEU9IHJgazpYAdt5Pme3'),
(87, 22, 'pqs1XXvjhhf0BQfSE2o3ZnhuzuXFaxCkfCVOr7wIBKGPvwW22dkC3Azp6JJFIppxTkwiGmDfN66lEh0n5EtPKQ=='),
(88, 22, 'pqs1XXvjhhf0BQfSE2o3ZttJu8TumIbiHUpctCaCPz+2Ay4vPA7mwkEWL2JnS17mGE/h1o5CZpEvg37hf9hRPw=='),
(89, 23, '2Xpq+Waz/aKs8D6LIuOqmZ5e+KzO8JAfclYLqTMLPOvxuU4Xb0Ke4ZUnj8/asnMx'),
(90, 23, '2Xpq+Waz/aKs8D6LIuOqmZ5e+KzO8JAfclYLqTMLPOu5FUwBVU5m/86PfCdw4iGU'),
(91, 23, '2Xpq+Waz/aKs8D6LIuOqmd0QeEreeBU1id94htI0VmFoixkS+p/3cPtNlCbHK0/x'),
(92, 23, '2Xpq+Waz/aKs8D6LIuOqmcI2lvJYFkh9loiMHula2wypBDjttrxtDFpj+4jcK0FssLXjbjw9xUs/r3d8j2X4yAN/Uy6a7V7GCl+wgoZje8Y='),
(93, 23, '2Xpq+Waz/aKs8D6LIuOqmeiE4ktcfCgawhcjyhUyRxgo89vIUEMhrWLdNYKMSRd+hfFQ0zgT9MXE64BPU67+l1SJQaY7/7Y6sZ2fD/5aMBw='),
(94, 24, 'k6QqkVLxOSSSYX+FDzxnXyAWNtQJRlni7cJuq57iQ/UCpIPz7BYvJZvDFNGIrS/9'),
(95, 24, 'k6QqkVLxOSSSYX+FDzxnX85wD2Ns/2tAQLW8fArGbEFah7Iqk7wM/R98YAYeRy+wLae3HqfYDXqVpASKLxROSDwJkGK0bpeSz8wOlwPw8IE='),
(96, 24, 'k6QqkVLxOSSSYX+FDzxnX6F4+5kQcKrLPQES5cUAd19WI+VB+v70k+nDvj25sfHU7nHNpA1qJSnvNzGA5d8YhhPsMlhP0eYiZeQ4yCMc2ko='),
(97, 24, 'k6QqkVLxOSSSYX+FDzxnX2tN1y4d7Jo5L15f+BhT2oKpEHhO8Vkuew88kJEXKHAhAbTzsJk+ZHu/iX7ikB1lZADQpFRdKaQK3tKAJesML6s='),
(98, 24, 'Me2O0v0fUZ8oh8CvnQxU4TkTTFrSXoUuyGUUhSeu75V+g4c6xJOsxuDoqE7RntzeCRi6xhnOmheOgv4+nELZEzoZuiCMc6v/n/mDrZZMiYk=');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(10) UNSIGNED NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `property` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `time` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `fullname`, `email`, `phone`, `property`, `date`, `time`, `created_at`) VALUES
(11, 'alex', 'alex123@gmail.com', '09876543210', '', '2002-02-11', '11:30:00', '2026-03-15 05:38:34'),
(12, 'alex', 'adlexadmin@gmail.com', '09123456789', 'Amani Town House - amani', '2026-02-11', '11:30:00', '2026-03-25 00:31:04'),
(13, 'alex', 'adlexadmin@gmail.com', '09123456789', 'Amani Town House - amani', '2026-02-11', '11:11:00', '2026-03-25 00:37:20'),
(14, 'alex', 'adlexadmin@gmail.com', '09123456789', 'Diane - monticello', '1111-11-11', '11:11:00', '2026-03-25 00:38:16'),
(15, 'admin', 'admin@gmail.com', '091234518717', 'Amani House Model - amani', '2026-03-26', '05:07:00', '2026-03-25 09:04:47');

-- --------------------------------------------------------

--
-- Table structure for table `userss`
--

CREATE TABLE `userss` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL,
  `visited_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `userss`
--

INSERT INTO `userss` (`id`, `ip_address`, `user_agent`, `visited_at`) VALUES
(1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-09 10:22:59'),
(2, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-09 10:25:02'),
(3, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-11 02:47:57'),
(4, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-11 02:55:31'),
(5, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-11 03:01:04'),
(6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-11 03:23:11'),
(7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-11 03:25:34'),
(8, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-12 12:38:57'),
(9, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-14 12:47:05'),
(10, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-14 13:09:39'),
(11, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-14 13:30:34'),
(12, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-14 13:30:43'),
(13, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-14 13:59:24'),
(14, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-15 03:42:26'),
(15, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-15 03:42:26'),
(16, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-16 12:15:42'),
(17, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-16 12:43:06'),
(18, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-17 04:46:03'),
(19, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-18 10:31:46'),
(20, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-18 11:57:38'),
(21, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-19 05:39:17'),
(22, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 02:25:19'),
(23, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 12:24:30'),
(24, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 13:08:42'),
(25, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '2026-03-20 14:17:52'),
(26, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-23 08:37:30'),
(27, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 03:11:30'),
(28, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 OPR/128.0.0.0', '2026-03-25 07:25:05'),
(29, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-25 08:49:42');

-- --------------------------------------------------------

--
-- Table structure for table `vlogs`
--

CREATE TABLE `vlogs` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `video_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vlogs`
--

INSERT INTO `vlogs` (`id`, `title`, `video_path`, `created_at`) VALUES
(5, 'Alice Walkthrough PHASE 1', '1774429361_Screen Recording 2026-02-12 160405.mp4', '2026-03-25 09:02:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gmail` (`gmail`);

--
-- Indexes for table `chat_logs`
--
ALTER TABLE `chat_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `propertiies`
--
ALTER TABLE `propertiies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `property_images`
--
ALTER TABLE `property_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `userss`
--
ALTER TABLE `userss`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vlogs`
--
ALTER TABLE `vlogs`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chat_logs`
--
ALTER TABLE `chat_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `propertiies`
--
ALTER TABLE `propertiies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `property_images`
--
ALTER TABLE `property_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `userss`
--
ALTER TABLE `userss`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `vlogs`
--
ALTER TABLE `vlogs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `property_images`
--
ALTER TABLE `property_images`
  ADD CONSTRAINT `property_images_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `propertiies` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
