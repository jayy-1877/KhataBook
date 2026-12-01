-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 11, 2026 at 10:07 AM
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
-- Database: `udhaar_manager`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `Id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `shop_name` varchar(100) NOT NULL DEFAULT '',
  `mobile` varchar(15) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`Id`, `username`, `password`, `shop_name`, `mobile`) VALUES
(1, 'Jay Bhavsar', '$2y$10$lw85lcDGNLcIVqAcKmnIPu8LOzuklBG32luvyr5jwpOOW4ntyyKoW', 'Jay General Store', '9824665280'),
(3, 'Bhavy Shrimali', '$2y$10$b.hoyZJD64ITjsFEc5rUMuJPsLCSP/qEZ71WTc7fwMwoq6glB8f0q', 'Bhavy General Store', '9876543210');

-- --------------------------------------------------------

--
-- Table structure for table `credit`
--

CREATE TABLE `credit` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `credit_date` date NOT NULL,
  `description` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `credit`
--

INSERT INTO `credit` (`id`, `customer_id`, `amount`, `credit_date`, `description`) VALUES
(7, 16, 500.00, '2026-10-01', '5 kg Rice'),
(8, 10, 100.00, '2026-09-25', 'Parle-G Jumbo Pack - 1'),
(9, 17, 250.00, '2026-10-02', '2 kg Tea Packet'),
(10, 12, 2000.00, '2026-10-05', 'All Groceries'),
(11, 14, 300.00, '2026-09-20', '6 - Notebook'),
(13, 16, 40.00, '2026-10-06', '4 - Pen'),
(15, 21, 500.00, '2026-10-09', '5 - Jumbo Maggii'),
(16, 22, 3000.00, '2026-10-10', 'All Groceries'),
(17, 24, 310.00, '2026-09-21', 'Packets of Snacks');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL DEFAULT 1,
  `name` varchar(100) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `address` varchar(200) NOT NULL,
  `created_at` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`id`, `admin_id`, `name`, `mobile`, `address`, `created_at`) VALUES
(9, 3, 'Jay Bhavsar', '9824665280', 'Palanpur', '2026-10-03'),
(10, 1, 'Bhavy Shrimali', '9725143960', 'Chadotar', '2026-10-03'),
(12, 1, 'Mahesh Chaudhary', '8795462130', 'Palanpur', '2026-10-09'),
(14, 1, 'Mayank Thakor', '7538694120', 'City Ligtht , Palanpur', '2026-10-09'),
(15, 1, 'Hiren Gohil', '9874563210', 'Palanpur', '2026-10-09'),
(16, 1, 'Aditya Shrimali', '9974653210', 'Palanpur', '2026-10-09'),
(17, 1, 'Harsh Thakor', '9016775837', 'Palanpur', '2026-10-09'),
(18, 1, 'Krish Jethva', '7548963210', 'Chhapi', '2026-10-09'),
(19, 1, 'Jay Raval', '9856471233', 'Vadgam', '2026-10-09'),
(20, 1, 'Hitesh', '8293714560', 'Gathaman', '2026-10-09'),
(21, 1, 'Mayur Solanki', '7865123347', 'Deesa', '2026-10-09'),
(22, 1, 'Chirag Soni', '7643298743', 'Surat', '2026-10-11'),
(23, 1, 'Rahul Sharma', '7128934563', 'Kanodar', '2026-10-11'),
(24, 1, 'Om Bhavsar', '8975641237', 'Palanpur', '2026-10-11'),
(25, 1, 'Harsh Prajapati', '9824665280', 'Palanpur', '2026-10-11'),
(26, 1, 'Vipul Rajput', '9313308981', 'Majadar', '2026-10-11');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`id`, `customer_id`, `amount`, `payment_date`) VALUES
(5, 12, 1500.00, '2026-10-08'),
(6, 16, 300.00, '2026-10-09'),
(8, 22, 1000.00, '2026-10-11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`Id`);

--
-- Indexes for table `credit`
--
ALTER TABLE `credit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_credit_customer` (`customer_id`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer_admin` (`admin_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_payment_customer` (`customer_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `credit`
--
ALTER TABLE `credit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `credit`
--
ALTER TABLE `credit`
  ADD CONSTRAINT `fk_credit_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer`
--
ALTER TABLE `customer`
  ADD CONSTRAINT `fk_customer_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`Id`) ON DELETE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `fk_payment_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
