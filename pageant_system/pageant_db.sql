-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2025 at 08:12 AM
-- Server version: 11.7.2-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pageant_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(30) DEFAULT 'Coordinator',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$y/xgP.Oq3v0KEYKEH8mwh.c.HRqqqMdvgc7TQcvTiy1xzbb9MDjeS', 'Coordinator', '2025-10-25 20:53:38');

-- --------------------------------------------------------

--
-- Table structure for table `contestants`
--

CREATE TABLE `contestants` (
  `contestant_id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `age` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contestants`
--

INSERT INTO `contestants` (`contestant_id`, `full_name`, `age`, `remarks`, `created_at`) VALUES
(5, 'pot', 18, 'aypon', '2025-10-25 21:52:19'),
(6, 'pao', 45, 'sadboi', '2025-10-25 21:53:16'),
(8, 'karl', 19, 'fboi', '2025-10-25 21:53:53'),
(9, 'gev', 30, 'kups', '2025-12-07 21:51:57');

-- --------------------------------------------------------

--
-- Table structure for table `criteria`
--

CREATE TABLE `criteria` (
  `criteria_id` int(11) NOT NULL,
  `criteria_name` varchar(100) NOT NULL,
  `percentage` decimal(5,2) NOT NULL CHECK (`percentage` >= 0 and `percentage` <= 100),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `criteria`
--

INSERT INTO `criteria` (`criteria_id`, `criteria_name`, `percentage`, `created_at`) VALUES
(1, 'dancing', 20.00, '2025-10-25 21:30:14'),
(2, 'singing', 30.00, '2025-10-25 21:30:27'),
(3, 'instinct', 40.00, '2025-10-25 21:30:46'),
(4, 'gown', 10.00, '2025-12-07 21:57:54');

-- --------------------------------------------------------

--
-- Table structure for table `judges`
--

CREATE TABLE `judges` (
  `judge_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `judges`
--

INSERT INTO `judges` (`judge_id`, `full_name`, `username`, `password`, `created_at`) VALUES
(1, 'Ronel Francisco', 'ronel27', '$2y$10$vak0RVw8.StA..AcrXhWDO5qElVVrv47bTH5MQj5HYBTx7O2QPKoO', '2025-10-25 21:04:48'),
(2, 'pot', 'pot', '$2y$10$G8odXEjAEiDZ9AFDBdh1hO441CvUyeYwOIYyBUHG4641aQWw4OphS', '2025-10-25 22:28:00');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `result_id` int(11) NOT NULL,
  `contestant_id` int(11) NOT NULL,
  `total_score` decimal(6,2) DEFAULT NULL,
  `rank` int(11) DEFAULT NULL,
  `computed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `results`
--

INSERT INTO `results` (`result_id`, `contestant_id`, `total_score`, `rank`, `computed_at`) VALUES
(1, 6, 78.00, 1, '2025-12-08 21:41:50'),
(2, 9, 71.45, 2, '2025-12-08 21:41:50'),
(3, 5, 70.50, 3, '2025-12-08 21:41:50'),
(4, 8, 18.10, 4, '2025-12-08 21:41:50');

-- --------------------------------------------------------

--
-- Table structure for table `scores`
--

CREATE TABLE `scores` (
  `score_id` int(11) NOT NULL,
  `judge_id` int(11) NOT NULL,
  `contestant_id` int(11) NOT NULL,
  `criteria_id` int(11) NOT NULL,
  `score` decimal(6,2) NOT NULL CHECK (`score` >= 0 and `score` <= 100),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `scores`
--

INSERT INTO `scores` (`score_id`, `judge_id`, `contestant_id`, `criteria_id`, `score`, `created_at`) VALUES
(64, 1, 8, 1, 4.00, '2025-12-07 22:36:03'),
(65, 1, 8, 2, 8.00, '2025-12-07 22:36:03'),
(66, 1, 8, 3, 8.00, '2025-12-07 22:36:03'),
(67, 1, 6, 1, 79.00, '2025-12-07 22:36:03'),
(68, 1, 6, 2, 79.00, '2025-12-07 22:36:03'),
(69, 1, 6, 3, 97.00, '2025-12-07 22:36:03'),
(70, 1, 5, 1, 7.00, '2025-12-07 22:36:03'),
(71, 1, 5, 2, 87.00, '2025-12-07 22:36:03'),
(72, 1, 5, 3, 78.00, '2025-12-07 22:36:03'),
(91, 2, 8, 1, 50.00, '2025-12-07 22:14:23'),
(92, 2, 8, 2, 9.00, '2025-12-07 22:14:23'),
(93, 2, 8, 3, 9.00, '2025-12-07 22:14:23'),
(94, 2, 6, 1, 77.99, '2025-12-07 22:14:23'),
(95, 2, 6, 2, 78.00, '2025-12-07 22:14:23'),
(96, 2, 6, 3, 78.00, '2025-12-07 22:14:23'),
(97, 2, 5, 1, 78.00, '2025-12-07 22:14:23'),
(98, 2, 5, 2, 78.00, '2025-12-07 22:14:23'),
(99, 2, 5, 3, 87.00, '2025-12-07 22:14:23'),
(100, 2, 9, 1, 90.00, '2025-12-07 22:14:23'),
(101, 2, 9, 2, 20.00, '2025-12-07 22:14:23'),
(102, 2, 9, 3, 50.00, '2025-12-07 22:14:23'),
(103, 2, 9, 4, 89.00, '2025-12-07 22:14:23'),
(107, 2, 8, 4, 90.00, '2025-12-07 22:14:23'),
(111, 2, 6, 4, 30.00, '2025-12-07 22:14:23'),
(115, 2, 5, 4, 40.00, '2025-12-07 22:14:23'),
(164, 1, 9, 1, 90.00, '2025-12-07 22:36:03'),
(165, 1, 9, 2, 90.00, '2025-12-07 22:36:03'),
(166, 1, 9, 3, 90.00, '2025-12-07 22:36:03'),
(167, 1, 9, 4, 90.00, '2025-12-07 22:36:03'),
(171, 1, 8, 4, 45.00, '2025-12-07 22:36:03'),
(175, 1, 6, 4, 45.00, '2025-12-07 22:36:03'),
(179, 1, 5, 4, 45.00, '2025-12-07 22:36:03');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('results_published', '0');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `contestants`
--
ALTER TABLE `contestants`
  ADD PRIMARY KEY (`contestant_id`);

--
-- Indexes for table `criteria`
--
ALTER TABLE `criteria`
  ADD PRIMARY KEY (`criteria_id`);

--
-- Indexes for table `judges`
--
ALTER TABLE `judges`
  ADD PRIMARY KEY (`judge_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`result_id`),
  ADD KEY `contestant_id` (`contestant_id`);

--
-- Indexes for table `scores`
--
ALTER TABLE `scores`
  ADD PRIMARY KEY (`score_id`),
  ADD UNIQUE KEY `judge_id` (`judge_id`,`contestant_id`,`criteria_id`),
  ADD KEY `contestant_id` (`contestant_id`),
  ADD KEY `criteria_id` (`criteria_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `contestants`
--
ALTER TABLE `contestants`
  MODIFY `contestant_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `criteria`
--
ALTER TABLE `criteria`
  MODIFY `criteria_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `judges`
--
ALTER TABLE `judges`
  MODIFY `judge_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `result_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `scores`
--
ALTER TABLE `scores`
  MODIFY `score_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=196;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`contestant_id`) REFERENCES `contestants` (`contestant_id`) ON DELETE CASCADE;

--
-- Constraints for table `scores`
--
ALTER TABLE `scores`
  ADD CONSTRAINT `scores_ibfk_1` FOREIGN KEY (`judge_id`) REFERENCES `judges` (`judge_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scores_ibfk_2` FOREIGN KEY (`contestant_id`) REFERENCES `contestants` (`contestant_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scores_ibfk_3` FOREIGN KEY (`criteria_id`) REFERENCES `criteria` (`criteria_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
