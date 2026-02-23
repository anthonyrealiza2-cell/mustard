-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 23, 2026 at 02:12 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db`
--

-- --------------------------------------------------------

--
-- Table structure for table `brand_tbl`
--

CREATE TABLE `brand_tbl` (
  `brand_id` int(11) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `group_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `group_tbl`
--

CREATE TABLE `group_tbl` (
  `group_id` int(10) NOT NULL,
  `group_name` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `group_tbl`
--

INSERT INTO `group_tbl` (`group_id`, `group_name`) VALUES
(1, 'DEVICES AND EQUIPMENT'),
(2, 'ROUGHING INS'),
(3, 'WIRING'),
(4, 'CONSUMABLES'),
(5, 'CHIPPING'),
(6, 'TOOLS');

-- --------------------------------------------------------

--
-- Table structure for table `orderlist_tbl`
--

CREATE TABLE `orderlist_tbl` (
  `order_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `unitcost_vatex` int(11) NOT NULL,
  `totalcost_vatex` int(11) NOT NULL,
  `margin` int(11) NOT NULL,
  `unit_sell` int(11) NOT NULL,
  `total_sell` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pricelist_tbl`
--

CREATE TABLE `pricelist_tbl` (
  `item_id` int(11) NOT NULL,
  `system_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `subproduct_id` int(11) NOT NULL,
  `brand_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `model` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `moq` int(11) NOT NULL,
  `sdp` int(11) NOT NULL,
  `srp` int(11) NOT NULL,
  `msrp` int(11) NOT NULL,
  `year_validity` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_tbl`
--

CREATE TABLE `product_tbl` (
  `product_id` int(11) NOT NULL,
  `product` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subproduct_tbl`
--

CREATE TABLE `subproduct_tbl` (
  `subproduct_id` int(11) NOT NULL,
  `subproduct` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `supplier_tbl`
--

CREATE TABLE `supplier_tbl` (
  `supplier_id` int(11) NOT NULL,
  `supplier` varchar(100) NOT NULL,
  `group_id` int(10) NOT NULL,
  `address` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_tbl`
--

CREATE TABLE `system_tbl` (
  `system_id` int(11) NOT NULL,
  `system` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `brand_tbl`
--
ALTER TABLE `brand_tbl`
  ADD PRIMARY KEY (`brand_id`),
  ADD KEY `brand_group` (`group_id`);

--
-- Indexes for table `group_tbl`
--
ALTER TABLE `group_tbl`
  ADD PRIMARY KEY (`group_id`);

--
-- Indexes for table `orderlist_tbl`
--
ALTER TABLE `orderlist_tbl`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `order_price` (`item_id`);

--
-- Indexes for table `pricelist_tbl`
--
ALTER TABLE `pricelist_tbl`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `brand_price` (`brand_id`),
  ADD KEY `product_price` (`product_id`),
  ADD KEY `system_price` (`system_id`),
  ADD KEY `subproduct_price` (`subproduct_id`);

--
-- Indexes for table `product_tbl`
--
ALTER TABLE `product_tbl`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `subproduct_tbl`
--
ALTER TABLE `subproduct_tbl`
  ADD PRIMARY KEY (`subproduct_id`);

--
-- Indexes for table `supplier_tbl`
--
ALTER TABLE `supplier_tbl`
  ADD PRIMARY KEY (`supplier_id`),
  ADD KEY `supplier_group` (`group_id`);

--
-- Indexes for table `system_tbl`
--
ALTER TABLE `system_tbl`
  ADD PRIMARY KEY (`system_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `brand_tbl`
--
ALTER TABLE `brand_tbl`
  MODIFY `brand_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orderlist_tbl`
--
ALTER TABLE `orderlist_tbl`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pricelist_tbl`
--
ALTER TABLE `pricelist_tbl`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_tbl`
--
ALTER TABLE `product_tbl`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subproduct_tbl`
--
ALTER TABLE `subproduct_tbl`
  MODIFY `subproduct_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `supplier_tbl`
--
ALTER TABLE `supplier_tbl`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_tbl`
--
ALTER TABLE `system_tbl`
  MODIFY `system_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `brand_tbl`
--
ALTER TABLE `brand_tbl`
  ADD CONSTRAINT `brand_group` FOREIGN KEY (`group_id`) REFERENCES `group_tbl` (`group_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orderlist_tbl`
--
ALTER TABLE `orderlist_tbl`
  ADD CONSTRAINT `order_price` FOREIGN KEY (`item_id`) REFERENCES `pricelist_tbl` (`item_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pricelist_tbl`
--
ALTER TABLE `pricelist_tbl`
  ADD CONSTRAINT `brand_price` FOREIGN KEY (`brand_id`) REFERENCES `brand_tbl` (`brand_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `product_price` FOREIGN KEY (`product_id`) REFERENCES `product_tbl` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `subproduct_price` FOREIGN KEY (`subproduct_id`) REFERENCES `subproduct_tbl` (`subproduct_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `system_price` FOREIGN KEY (`system_id`) REFERENCES `system_tbl` (`system_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `supplier_tbl`
--
ALTER TABLE `supplier_tbl`
  ADD CONSTRAINT `supplier_group` FOREIGN KEY (`group_id`) REFERENCES `group_tbl` (`group_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
