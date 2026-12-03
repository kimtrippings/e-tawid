-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 08:43 AM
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
-- Database: `etawid`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `booking_code` varchar(24) NOT NULL,
  `route_code` enum('anilao-tingloy','tingloy-anilao') NOT NULL,
  `trip_type` enum('one_way','round_trip') NOT NULL DEFAULT 'one_way',
  `travel_date` date NOT NULL,
  `departure_time` varchar(20) NOT NULL,
  `vessel_name` varchar(100) DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `return_departure_time` varchar(20) DEFAULT NULL,
  `return_vessel_name` varchar(100) DEFAULT NULL,
  `passenger_count` tinyint(3) UNSIGNED NOT NULL,
  `lead_name` varchar(100) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `status` enum('pending','verified','on_board','cancelled','expired') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `booking_passengers`
--

CREATE TABLE `booking_passengers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `passenger_name` varchar(100) NOT NULL,
  `classification` enum('regular','student','senior_citizen','children') NOT NULL DEFAULT 'regular',
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `ticket_code` varchar(32) NOT NULL,
  `verification_token` char(32) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ticket_status` enum('pending','verified','on_board','expired') NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `port_turnover_settings`
--

CREATE TABLE `port_turnover_settings` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `anilao_origin` enum('Anilao','Talaga') NOT NULL DEFAULT 'Anilao',
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `route_schedules`
--

CREATE TABLE `route_schedules` (
  `route_code` enum('anilao-tingloy','tingloy-anilao') NOT NULL,
  `departure_time` varchar(20) NOT NULL,
  `vessel_name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schedule_change_history`
--

CREATE TABLE `schedule_change_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admin_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `admin_name` varchar(100) NOT NULL,
  `action` enum('added','updated','removed') NOT NULL,
  `old_route_code` varchar(32) DEFAULT NULL,
  `old_departure_time` varchar(20) DEFAULT NULL,
  `new_route_code` varchar(32) DEFAULT NULL,
  `new_departure_time` varchar(20) DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_disruptions`
--

CREATE TABLE `service_disruptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `travel_date` date NOT NULL,
  `reason` varchar(500) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_disruption_bookings`
--

CREATE TABLE `service_disruption_bookings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `disruption_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `booking_code` varchar(24) NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `recipient_email` varchar(254) DEFAULT NULL,
  `route_code` varchar(24) NOT NULL,
  `travel_date` date NOT NULL,
  `departure_time` varchar(20) NOT NULL,
  `vessel_name` varchar(50) NOT NULL,
  `trip_type` varchar(20) NOT NULL,
  `return_date` date DEFAULT NULL,
  `return_departure_time` varchar(20) DEFAULT NULL,
  `return_vessel_name` varchar(50) DEFAULT NULL,
  `notification_status` enum('pending','submitted','failed') NOT NULL DEFAULT 'pending',
  `attempted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_disruption_guard`
--

CREATE TABLE `service_disruption_guard` (
  `id` tinyint(3) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trip_inventory`
--

CREATE TABLE `trip_inventory` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `route_code` enum('anilao-tingloy','tingloy-anilao') NOT NULL,
  `travel_date` date NOT NULL,
  `departure_time` varchar(20) NOT NULL,
  `vessel_name` varchar(100) NOT NULL,
  `seat_capacity` smallint(5) UNSIGNED NOT NULL DEFAULT 148,
  `seats_available` smallint(5) UNSIGNED NOT NULL DEFAULT 148,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('passenger','port_staff','admin','management') NOT NULL DEFAULT 'passenger'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vessels`
--

CREATE TABLE `vessels` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `vessel_name` varchar(50) NOT NULL,
  `seat_capacity` smallint(5) UNSIGNED NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bookings_booking_code` (`booking_code`),
  ADD KEY `idx_bookings_travel_date` (`travel_date`),
  ADD KEY `idx_bookings_route_status` (`route_code`,`status`),
  ADD KEY `idx_bookings_user_created` (`user_id`,`created_at`);

--
-- Indexes for table `booking_passengers`
--
ALTER TABLE `booking_passengers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ticket_code` (`ticket_code`),
  ADD UNIQUE KEY `uq_ticket_verification_token` (`verification_token`),
  ADD KEY `idx_booking_passengers_booking` (`booking_id`);

--
-- Indexes for table `port_turnover_settings`
--
ALTER TABLE `port_turnover_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `route_schedules`
--
ALTER TABLE `route_schedules`
  ADD PRIMARY KEY (`route_code`,`departure_time`);

--
-- Indexes for table `schedule_change_history`
--
ALTER TABLE `schedule_change_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_schedule_history_changed_at` (`changed_at`),
  ADD KEY `idx_schedule_history_admin` (`admin_user_id`);

--
-- Indexes for table `service_disruptions`
--
ALTER TABLE `service_disruptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_service_disruptions_travel_date` (`travel_date`),
  ADD KEY `idx_service_disruptions_active_date` (`is_active`,`travel_date`);

--
-- Indexes for table `service_disruption_bookings`
--
ALTER TABLE `service_disruption_bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_service_disruption_booking` (`disruption_id`,`booking_id`),
  ADD KEY `idx_service_disruption_notification` (`disruption_id`,`notification_status`);

--
-- Indexes for table `service_disruption_guard`
--
ALTER TABLE `service_disruption_guard`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `trip_inventory`
--
ALTER TABLE `trip_inventory`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_trip_inventory` (`route_code`,`travel_date`,`departure_time`,`vessel_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_phone` (`phone`);

--
-- Indexes for table `vessels`
--
ALTER TABLE `vessels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_vessels_name` (`vessel_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `booking_passengers`
--
ALTER TABLE `booking_passengers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `schedule_change_history`
--
ALTER TABLE `schedule_change_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_disruptions`
--
ALTER TABLE `service_disruptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_disruption_bookings`
--
ALTER TABLE `service_disruption_bookings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trip_inventory`
--
ALTER TABLE `trip_inventory`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vessels`
--
ALTER TABLE `vessels`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `booking_passengers`
--
ALTER TABLE `booking_passengers`
  ADD CONSTRAINT `fk_booking_passengers_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
