-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: mysql
-- Generation Time: Dec 19, 2025 at 05:27 PM
-- Server version: 8.0.37
-- PHP Version: 8.2.8

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ticketing_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `event_id` int NOT NULL,
  `organizer_id` int NOT NULL,
  `category_id` int NOT NULL,
  `event_name` varchar(200) NOT NULL,
  `description` text,
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `location` varchar(255) NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('draft','active','inactive','completed','cancelled') DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`event_id`, `organizer_id`, `category_id`, `event_name`, `description`, `event_date`, `event_time`, `location`, `city`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 'Seminar Bisnis', 'Seminar Bisnis cocok untuk anak muda', '2025-12-26', '11:00:00', 'South Tangerang, Banten, IDN', 'Tangerang Selatan', '693bf3a5a22c8.jpg', 'active', '2025-12-02 16:14:22', '2025-12-12 10:52:50'),
(2, 3, 6, 'Digital Marketing Seminar', 'Digital Marketing Seminar untuk semua kalangan', '2025-12-16', '10:00:00', 'South Tangerang, Banten, IDN', 'Tangerang Selatan', '693bf3e68f63c.jpg', 'active', '2025-12-02 16:44:35', '2025-12-12 10:52:22');

-- --------------------------------------------------------

--
-- Table structure for table `event_categories`
--

CREATE TABLE `event_categories` (
  `category_id` int NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `event_categories`
--

INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Konser', 'Konser musik dan hiburan', '2025-12-02 15:53:43'),
(2, 'Olahraga', 'Event olahraga dan pertandingan', '2025-12-02 15:53:43'),
(3, 'Seminar', 'Seminar dan workshop', '2025-12-02 15:53:43'),
(4, 'Festival', 'Festival dan pameran', '2025-12-02 15:53:43'),
(5, 'Theatre', 'Pertunjukan teater dan drama', '2025-12-02 15:53:43'),
(6, 'Conference', 'Konferensi dan meeting', '2025-12-02 15:53:43');

-- --------------------------------------------------------

--
-- Table structure for table `e_tickets`
--

CREATE TABLE `e_tickets` (
  `e_ticket_id` int NOT NULL,
  `order_id` int NOT NULL,
  `ticket_id` int NOT NULL,
  `ticket_code` varchar(100) NOT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `status` enum('valid','used','cancelled') DEFAULT 'valid',
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `e_tickets`
--

INSERT INTO `e_tickets` (`e_ticket_id`, `order_id`, `ticket_id`, `ticket_code`, `qr_code`, `status`, `used_at`, `created_at`) VALUES
(1, 1, 1, 'TIK20251202926012', NULL, 'valid', NULL, '2025-12-02 16:22:04');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('transfer_bank','e_wallet','credit_card') NOT NULL,
  `payment_status` enum('pending','paid','failed','cancelled') DEFAULT 'pending',
  `payment_proof` varchar(255) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `customer_id`, `order_number`, `total_amount`, `payment_method`, `payment_status`, `payment_proof`, `notes`, `created_at`, `updated_at`) VALUES
(1, 2, 'ORD202512028226', 2000000.00, 'e_wallet', 'paid', '692f11e532972.jpeg', 'test', '2025-12-02 16:20:01', '2025-12-02 16:22:04'),
(2, 2, 'ORD202512024250', 4000000.00, 'transfer_bank', 'failed', NULL, 'ok', '2025-12-02 16:23:19', '2025-12-02 16:25:10'),
(3, 4, 'ORD202512027616', 200000.00, 'credit_card', 'failed', '692f19b2f40ea.jpeg', 'ee', '2025-12-02 16:54:04', '2025-12-02 16:55:47'),
(4, 2, 'ORD202512137271', 100000.00, 'transfer_bank', 'pending', '693d0f7079da8.jpeg', '', '2025-12-13 06:54:08', '2025-12-13 07:02:08');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int NOT NULL,
  `order_id` int NOT NULL,
  `ticket_id` int NOT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `ticket_id`, `quantity`, `price`, `subtotal`) VALUES
(1, 1, 1, 1, 2000000.00, 2000000.00),
(2, 2, 1, 2, 2000000.00, 4000000.00),
(3, 3, 2, 2, 100000.00, 200000.00),
(4, 4, 2, 1, 100000.00, 100000.00);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int NOT NULL,
  `event_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `rating` int NOT NULL,
  `comment` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `ticket_id` int NOT NULL,
  `event_id` int NOT NULL,
  `ticket_category_id` int NOT NULL,
  `ticket_name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int NOT NULL,
  `available_quantity` int NOT NULL,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`ticket_id`, `event_id`, `ticket_category_id`, `ticket_name`, `price`, `quantity`, `available_quantity`, `description`, `created_at`) VALUES
(1, 1, 4, 'Tiket VIP', 2000000.00, 10, 7, 'test', '2025-12-02 16:18:58'),
(2, 2, 4, 'Tiket VIP', 100000.00, 5, 4, 'test', '2025-12-02 16:53:24');

-- --------------------------------------------------------

--
-- Table structure for table `ticket_categories`
--

CREATE TABLE `ticket_categories` (
  `ticket_category_id` int NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `description` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `ticket_categories`
--

INSERT INTO `ticket_categories` (`ticket_category_id`, `category_name`, `description`) VALUES
(1, 'VIP', 'Tiket Very Important Person'),
(2, 'VVIP', 'Tiket Very Very Important Person'),
(3, 'Regular', 'Tiket Reguler'),
(4, 'Presale', 'Tiket Pre-sale'),
(5, 'Early Bird', 'Tiket Early Bird');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','organizer','customer') NOT NULL DEFAULT 'customer',
  `status` enum('active','inactive','blocked') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `full_name`, `phone`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@ticketing.com', '$2y$10$hFurfWiUt1OGrNZuJsWbFeOjKp7BCzb20yYEsKyX/ZErhh07hdYE.', 'Administrator', '081234567890', 'admin', 'active', '2025-12-02 15:53:43', '2025-12-19 17:27:28'),
(2, 'customer', 'customer@yopmail.com', '$2y$10$hFurfWiUt1OGrNZuJsWbFeOjKp7BCzb20yYEsKyX/ZErhh07hdYE.', 'Customer', '083203902902', 'customer', 'active', '2025-12-02 16:01:05', '2025-12-19 17:27:35'),
(3, 'organizer', 'organizer@yopmail.com', '$2y$10$hFurfWiUt1OGrNZuJsWbFeOjKp7BCzb20yYEsKyX/ZErhh07hdYE.', 'organiiizer', '08302802789', 'organizer', 'active', '2025-12-02 16:11:50', '2025-12-19 17:27:38'),
(4, 'pembeli', 'pembeli@yopmail.com', '$2y$10$hFurfWiUt1OGrNZuJsWbFeOjKp7BCzb20yYEsKyX/ZErhh07hdYE.', 'pembeli', '0802384032', 'customer', 'active', '2025-12-02 16:51:50', '2025-12-19 17:27:42'),
(5, 'admin2', 'admin2@ticketing.com', '$2y$10$hFurfWiUt1OGrNZuJsWbFeOjKp7BCzb20yYEsKyX/ZErhh07hdYE.', 'Admin 2', '089327493274', 'admin', 'active', '2025-12-13 06:29:53', '2025-12-19 17:27:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `organizer_id` (`organizer_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `event_categories`
--
ALTER TABLE `event_categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `e_tickets`
--
ALTER TABLE `e_tickets`
  ADD PRIMARY KEY (`e_ticket_id`),
  ADD UNIQUE KEY `ticket_code` (`ticket_code`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `ticket_id` (`ticket_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `ticket_id` (`ticket_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`ticket_id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `ticket_category_id` (`ticket_category_id`);

--
-- Indexes for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  ADD PRIMARY KEY (`ticket_category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `event_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `category_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `e_tickets`
--
ALTER TABLE `e_tickets`
  MODIFY `e_ticket_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `ticket_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  MODIFY `ticket_category_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`organizer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `events_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`category_id`);

--
-- Constraints for table `e_tickets`
--
ALTER TABLE `e_tickets`
  ADD CONSTRAINT `e_tickets_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `e_tickets_ibfk_2` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`ticket_id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`ticket_id`);

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`ticket_category_id`) REFERENCES `ticket_categories` (`ticket_category_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
