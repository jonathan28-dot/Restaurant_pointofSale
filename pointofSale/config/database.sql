-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 11, 2026 at 12:40 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shop_management`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `GetMonthlyPayments` (IN `month_year` VARCHAR(7))   BEGIN
    SELECT 
        s.name,
        s.staff_id,
        s.position,
        s.salary as base_salary,
        COALESCE(SUM(p.amount), 0) as total_amount,
        COALESCE(SUM(p.bonus), 0) as total_bonus,
        COALESCE(SUM(p.deduction), 0) as total_deduction,
        COALESCE(SUM(p.net_amount), 0) as total_net
    FROM staff s
    LEFT JOIN staff_payments p ON s.id = p.staff_id AND p.month_year = month_year AND p.status = 'completed'
    WHERE s.status = 'active'
    GROUP BY s.id
    ORDER BY s.name;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GetStaffAttendanceSummary` (IN `staff_id_param` INT, IN `year_param` INT, IN `month_param` INT)   BEGIN
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as days_present,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as days_absent,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as days_late,
        SUM(hours_worked) as total_hours,
        SUM(overtime_hours) as total_overtime
    FROM staff_attendance
    WHERE staff_id = staff_id_param
    AND YEAR(date) = year_param
    AND MONTH(date) = month_param;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `created_at`) VALUES
(1, 'Fufu & Starches', '2026-06-09 09:41:44'),
(2, 'Sauces & Stews', '2026-06-09 09:41:44'),
(3, 'Grilled Meats', '2026-06-09 09:41:44'),
(4, 'Fish & Seafood', '2026-06-09 09:41:44'),
(5, 'Vegetable', '2026-06-09 09:41:44'),
(18, 'fish', '2026-06-09 09:16:44');

-- --------------------------------------------------------

--
-- Table structure for table `discounts`
--

CREATE TABLE `discounts` (
  `id` int(11) NOT NULL,
  `type` enum('percentage','fixed') DEFAULT 'percentage',
  `value` decimal(10,2) NOT NULL,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `duration_type` enum('hours','days','weeks','weekend','custom') DEFAULT 'custom',
  `is_recurring_weekend` tinyint(1) DEFAULT 0,
  `active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discounts`
--

INSERT INTO `discounts` (`id`, `type`, `value`, `start_date`, `end_date`, `duration_type`, `is_recurring_weekend`, `active`, `updated_at`) VALUES
(7, 'fixed', 100.00, NULL, NULL, 'custom', 0, 1, '2026-06-09 09:49:38');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `parent_id` int(11) DEFAULT NULL,
  `is_replied` tinyint(1) DEFAULT 0,
  `sender_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`, `parent_id`, `is_replied`, `sender_id`) VALUES
(1, 1, 'The report', 'Hey bro i have not seen the report, i have been waiting for it so that i can summarizethe product and see what is missing and what we can restock', 'info', 1, '2026-03-30 11:30:51', NULL, 0, NULL),
(3, 2, 'Password Changed', 'Your password has been changed by the administrator.', 'warning', 1, '2026-04-01 12:00:35', NULL, 0, 1),
(4, 2, 'Update', 'hey we have an update, we have changed your login ddetail, use theis detail for your next login,\r\n\r\nEmail: josbosimwenda@gmail.com\r\nPassword: 28122003', 'info', 1, '2026-04-01 12:10:48', NULL, 1, 1),
(5, 1, 'RE: Update', 'thanks for the update and for letting me know', 'reply', 1, '2026-04-01 12:12:39', 4, 1, 2),
(6, 2, 'Checking', 'Hey bro how are you doing and how is the market today', 'info', 1, '2026-04-01 12:14:35', NULL, 0, 1),
(7, 2, 'Profile Updated', 'Your profile information has been updated successfully.', 'info', 1, '2026-04-01 12:17:42', NULL, 0, 1),
(8, 2, 'Profile Updated', 'Your profile information has been updated successfully.', 'info', 1, '2026-04-01 12:17:49', NULL, 0, 1),
(9, 3, 'Welcome to the System', 'Your account has been created successfully! You can now log in and start using the system.\n\nUsername: Chadi Bosimwenda\nPassword: 20032812', 'success', 1, '2026-04-01 14:53:38', NULL, 0, 1),
(10, 3, 'update', 'kindly report tomorrow by 8 ', 'warning', 1, '2026-04-01 17:24:58', NULL, 0, 1),
(11, 2, 'Profile Updated', 'Your profile information has been updated successfully.', 'info', 0, '2026-06-09 11:47:45', NULL, 0, 1),
(12, 2, 'Update', 'hi, this is the admin', 'info', 1, '2026-06-09 11:48:18', NULL, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `used`, `created_at`) VALUES
(16, 2, '8f6b08c89e43a13d256603b3dbb8257c', '2026-04-01 20:46:03', 0, '2026-04-01 17:46:03'),
(17, 3, '4b8eeaf01bfb7c5f1376ef860ec5226b', '2026-04-01 20:46:48', 0, '2026-04-01 17:46:48');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `cost_price` decimal(10,2) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `barcode`, `name`, `category_id`, `supplier_id`, `expiry_date`, `cost_price`, `price`, `stock`, `description`, `image`, `created_at`) VALUES
(107, 'FU123456', 'Pondu (Cassava)', 5, NULL, NULL, NULL, 2500.00, -1, 'Traditional Congolese pondu made from fermented cassava.', '1780998281_1775129254_39d54315f5d4507e89f163cfd924d976.jpg', '2026-06-09 09:41:44'),
(108, 'FU234567', 'Litunga (Corn Fufu)', 1, NULL, NULL, NULL, 2200.00, -1, 'Smooth corn-based fufu, popular in Western DRC. Pairs perfectly with okra or groundnut soup.', NULL, '2026-06-09 09:41:44'),
(109, 'FU345678', 'Chikwangue (Cassava Bread)', 1, NULL, NULL, NULL, 1800.00, -1, 'Traditional fermented cassava stick wrapped in banana leaves. A staple in Northern Congo.', NULL, '2026-06-09 09:41:44'),
(110, 'SA123456', 'Saka Saka (Cassava Leaves Stew)', 2, NULL, NULL, NULL, 3500.00, 0, 'Rich and creamy stew made from finely grated cassava leaves, palm oil, and smoked fish. Served with fufu.', NULL, '2026-06-09 09:41:44'),
(111, 'SA234567', 'Pondu Madesu', 5, NULL, NULL, NULL, 1500.00, -4, 'National dish of DRC! Pondu slow-cooked in rich palm oil sauce with aromatic spices.', '1780998484_1775130324_2c0d489071ce2f82d3e5d2a9efc33ace.jpg', '2026-06-09 09:41:44'),
(112, 'SA345678', 'Dongo Dongo (Okra Stew)', 2, NULL, NULL, NULL, 3200.00, 0, 'Traditional okra stew with smoked fish, palm oil, and local spices. Slippery and delicious!', NULL, '2026-06-09 09:41:44'),
(113, 'GR123456', 'Mbisi (Grilled Fish)', 3, NULL, NULL, NULL, 2000.00, -2, 'Fresh tilapia marinated with spices, wrapped in banana leaves, and grilled to perfection.', '1780998403_1775129703_6a8b859724691787d17f1ebe120ebd80.jpg', '2026-06-09 09:41:44'),
(114, 'GR234567', 'Mikate (Spicy Beef Skewers)', 3, NULL, NULL, NULL, 4200.00, -1, 'Tender beef pieces marinated in congolese spices with peanut sauce. Grilled on open flame.', NULL, '2026-06-09 09:41:44'),
(115, 'PO123456', 'Madesu(Beans)', 2, NULL, NULL, NULL, 1000.00, -2, 'Madesu, sprinkled with pili-pili spice for a spicy kick. Congolese street food favorite.', '1780998554_1775130792_aeb2b280e77673e35db413a339177b83.jpg', '2026-06-09 09:41:44');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `invoice_no` varchar(50) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `payable` decimal(10,2) DEFAULT NULL,
  `paid` decimal(10,2) DEFAULT NULL,
  `balance` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `user_id`, `invoice_no`, `total`, `discount`, `payable`, `paid`, `balance`, `payment_method`, `created_at`) VALUES
(17, 1, 'INV-20260609-2686', 4500.00, 100.00, 4400.00, 4400.00, 0.00, 'cash', '2026-06-09 09:49:58'),
(18, 1, 'INV-20260609-3098', 15200.00, 100.00, 15100.00, 15100.00, 0.00, 'mpesa', '2026-06-09 11:45:54'),
(19, 2, 'INV-20260609-9293', 3000.00, 100.00, 2900.00, 2900.00, 0.00, 'cash', '2026-06-09 11:49:33');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `quantity`, `price`) VALUES
(85, 17, 107, 1, 2500.00),
(86, 17, 113, 1, 2000.00),
(87, 18, 111, 4, 1500.00),
(88, 18, 115, 1, 1000.00),
(89, 18, 108, 1, 2200.00),
(90, 18, 114, 1, 4200.00),
(91, 18, 109, 1, 1800.00),
(92, 19, 115, 1, 1000.00),
(93, 19, 113, 1, 2000.00);

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `staff_id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `mpesa_number` varchar(20) DEFAULT NULL,
  `position` varchar(100) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `hire_date` date NOT NULL,
  `salary` decimal(10,2) NOT NULL,
  `payment_type` enum('monthly','weekly','daily','hourly') DEFAULT 'monthly',
  `emergency_contact` varchar(20) DEFAULT NULL,
  `emergency_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('active','inactive','on_leave','terminated') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `staff_id`, `name`, `email`, `phone`, `mpesa_number`, `position`, `department`, `hire_date`, `salary`, `payment_type`, `emergency_contact`, `emergency_name`, `address`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'STF202401001', 'Jean-Pierre Mukendi', 'jean.mukendi@restaurant.com', '0712345678', '0712345678', 'Head Chef', 'Kitchen', '2024-01-15', 85000.00, 'monthly', '0723456789', 'Marie Mukendi', '123 Kinshasa Ave, Nairobi', 'on_leave', 'Expert in traditional Congolese cuisine', '2026-06-09 09:53:56', '2026-06-09 09:54:31'),
(2, 'STF202401002', 'Fatou Masudi', 'fatou.masudi@restaurant.com', '0723456789', '0723456789', 'Sous Chef', 'Kitchen', '2024-02-01', 65000.00, 'monthly', '0734567890', 'Karim Masudi', '456 Lubumbashi Rd, Nairobi', 'active', 'Specializes in sauces and stews', '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(3, 'STF202401003', 'Kofi Bemba', 'kofi.bemba@restaurant.com', '0734567890', '0734567890', 'Kitchen Assistant', 'Kitchen', '2024-02-10', 35000.00, 'monthly', '0745678901', 'Amina Bemba', '789 Banana Leaf St, Nairobi', 'active', 'Assists with food preparation', '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(4, 'STF202401004', 'Grace Nkosi', 'grace.nkosi@restaurant.com', '0745678901', '0745678901', 'Restaurant Manager', 'Management', '2024-01-20', 95000.00, 'monthly', '0756789012', 'Peter Nkosi', '321 Congo Square, Nairobi', 'active', 'Overall restaurant operations', '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(5, 'STF202401005', 'David Lumbu', 'david.lumbu@restaurant.com', '0756789012', '0756789012', 'Cashier', 'Front of House', '2024-03-01', 40000.00, 'monthly', '0767890123', 'Esther Lumbu', '654 Market St, Nairobi', 'active', 'Handles all customer payments', '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(6, 'STF202401006', 'Sarah Kabongo', 'sarah.kabongo@restaurant.com', '0767890123', '0767890123', 'Waitress', 'Service', '2024-03-05', 38000.00, 'monthly', '0778901234', 'Joseph Kabongo', '987 Service Lane, Nairobi', 'active', 'Fluent in French and English', '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(7, 'STF202401007', 'Michelle Tshibanda', 'michelle.tshibanda@restaurant.com', '0778901234', '0778901234', 'Waitress', 'Service', '2024-03-10', 38000.00, 'monthly', '0789012345', 'Robert Tshibanda', '147 Guest St, Nairobi', 'active', 'Excellent customer service', '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(8, 'STF202401008', 'Pierre Kalala', 'pierre.kalala@restaurant.com', '0789012345', '0789012345', 'Bartender', 'Bar', '2024-03-15', 45000.00, 'monthly', '0790123456', 'Claire Kalala', '258 Bar St, Nairobi', 'active', 'Expert in Congolese drinks', '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(9, 'STF202401009', 'Alice Mwamba', 'alice.mwamba@restaurant.com', '0790123456', '0790123456', 'Cleaner', 'Maintenance', '2024-04-01', 25000.00, 'monthly', '0701234567', 'John Mwamba', '369 Clean St, Nairobi', 'active', 'Maintains kitchen cleanliness', '2026-06-09 09:53:56', '2026-06-09 09:53:56');

-- --------------------------------------------------------

--
-- Table structure for table `staff_attendance`
--

CREATE TABLE `staff_attendance` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `hours_worked` decimal(5,2) DEFAULT NULL,
  `status` enum('present','absent','late','half_day','holiday') DEFAULT 'present',
  `overtime_hours` decimal(5,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_attendance`
--

INSERT INTO `staff_attendance` (`id`, `staff_id`, `date`, `check_in`, `check_out`, `hours_worked`, `status`, `overtime_hours`, `notes`, `created_at`) VALUES
(1, 1, '2024-04-01', '08:00:00', '17:00:00', 9.00, 'present', 0.00, NULL, '2026-06-09 09:53:56'),
(2, 1, '2024-04-02', '08:00:00', '17:30:00', 9.50, 'present', 0.50, NULL, '2026-06-09 09:53:56'),
(3, 1, '2024-04-03', '08:00:00', '17:00:00', 9.00, 'present', 0.00, NULL, '2026-06-09 09:53:56'),
(4, 2, '2024-04-01', '08:30:00', '17:00:00', 8.50, 'present', 0.00, NULL, '2026-06-09 09:53:56'),
(5, 2, '2024-04-02', '08:30:00', '17:00:00', 8.50, 'present', 0.00, NULL, '2026-06-09 09:53:56'),
(6, 3, '2024-04-01', '09:00:00', '17:00:00', 8.00, 'late', 0.00, NULL, '2026-06-09 09:53:56'),
(7, 4, '2024-04-01', '08:00:00', '18:00:00', 10.00, 'present', 1.00, NULL, '2026-06-09 09:53:56'),
(8, 5, '2024-04-01', '09:00:00', '17:00:00', 8.00, 'present', 0.00, NULL, '2026-06-09 09:53:56');

-- --------------------------------------------------------

--
-- Table structure for table `staff_documents`
--

CREATE TABLE `staff_documents` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `document_type` enum('contract','id_card','resume','certificate','training','other') NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `file_type` varchar(100) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_leave_requests`
--

CREATE TABLE `staff_leave_requests` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `leave_type` enum('annual','sick','unpaid','maternity','paternity','bereavement','study') DEFAULT 'annual',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` int(11) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approval_date` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_leave_requests`
--

INSERT INTO `staff_leave_requests` (`id`, `staff_id`, `leave_type`, `start_date`, `end_date`, `total_days`, `reason`, `status`, `approved_by`, `approval_date`, `rejection_reason`, `created_at`, `updated_at`) VALUES
(1, 3, 'annual', '2024-05-01', '2024-05-14', 14, 'Family vacation to Kinshasa', 'approved', 1, '2026-06-09 12:53:56', NULL, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(2, 5, 'sick', '2024-04-10', '2024-04-12', 3, 'Flu and fever', 'approved', 1, '2026-06-09 12:53:56', NULL, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(3, 7, 'unpaid', '2024-06-15', '2024-06-20', 6, 'Personal matters', 'pending', NULL, NULL, NULL, '2026-06-09 09:53:56', '2026-06-09 09:53:56');

-- --------------------------------------------------------

--
-- Table structure for table `staff_payments`
--

CREATE TABLE `staff_payments` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `payment_no` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `bonus` decimal(10,2) DEFAULT 0.00,
  `deduction` decimal(10,2) DEFAULT 0.00,
  `net_amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` enum('cash','mpesa','bank') NOT NULL,
  `mpesa_number` varchar(20) DEFAULT NULL,
  `mpesa_transaction_id` varchar(100) DEFAULT NULL,
  `payment_for` enum('salary','bonus','advance','commission','reimbursement') DEFAULT 'salary',
  `month_year` varchar(10) DEFAULT NULL COMMENT 'Format: YYYY-MM',
  `description` text DEFAULT NULL,
  `status` enum('pending','completed','failed','cancelled') DEFAULT 'completed',
  `paid_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_payments`
--

INSERT INTO `staff_payments` (`id`, `staff_id`, `payment_no`, `amount`, `bonus`, `deduction`, `net_amount`, `payment_date`, `payment_method`, `mpesa_number`, `mpesa_transaction_id`, `payment_for`, `month_year`, `description`, `status`, `paid_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'PAY202403001', 85000.00, 5000.00, 1000.00, 89000.00, '2024-03-28', 'mpesa', '0712345678', 'MPESA123456', 'salary', '2024-03', 'March salary + performance bonus', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(2, 2, 'PAY202403002', 65000.00, 3000.00, 500.00, 67500.00, '2024-03-28', 'mpesa', '0723456789', 'MPESA123457', 'salary', '2024-03', 'March salary', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(3, 3, 'PAY202403003', 35000.00, 0.00, 0.00, 35000.00, '2024-03-28', 'cash', NULL, NULL, 'salary', '2024-03', 'March salary', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(4, 4, 'PAY202403004', 95000.00, 10000.00, 2000.00, 103000.00, '2024-03-28', 'bank', NULL, NULL, 'salary', '2024-03', 'March salary + management bonus', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(5, 5, 'PAY202403005', 40000.00, 2000.00, 0.00, 42000.00, '2024-03-28', 'mpesa', '0756789012', 'MPESA123458', 'salary', '2024-03', 'March salary + attendance bonus', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(6, 6, 'PAY202403006', 38000.00, 1500.00, 0.00, 39500.00, '2024-03-28', 'cash', NULL, NULL, 'salary', '2024-03', 'March salary', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(7, 7, 'PAY202403007', 38000.00, 1500.00, 0.00, 39500.00, '2024-03-28', 'mpesa', '0778901234', 'MPESA123459', 'salary', '2024-03', 'March salary', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(8, 8, 'PAY202403008', 45000.00, 2500.00, 0.00, 47500.00, '2024-03-28', 'cash', NULL, NULL, 'salary', '2024-03', 'March salary', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(9, 1, 'PAY202402001', 85000.00, 4000.00, 500.00, 88500.00, '2024-02-28', 'mpesa', '0712345678', 'MPESA122456', 'salary', '2024-02', 'February salary', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(10, 2, 'PAY202402002', 65000.00, 2000.00, 0.00, 67000.00, '2024-02-28', 'mpesa', '0723456789', 'MPESA122457', 'salary', '2024-02', 'February salary', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56'),
(11, 4, 'PAY202402003', 95000.00, 8000.00, 1000.00, 102000.00, '2024-02-28', 'bank', NULL, NULL, 'salary', '2024-02', 'February salary + bonus', 'completed', 1, '2026-06-09 09:53:56', '2026-06-09 09:53:56');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `company` varchar(100) DEFAULT NULL,
  `reg_date` date DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','admin') DEFAULT 'admin',
  `phone` varchar(20) DEFAULT NULL,
  `location` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_image` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `email`, `password`, `role`, `phone`, `location`, `created_at`, `profile_image`, `bio`, `last_login`, `updated_at`) VALUES
(1, 'Super Admin', 'superadmin', 'admin@shop.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin', '1234567890', 'Main Office', '2026-03-30 08:21:57', NULL, 'I am the SuperAdmin of the store', NULL, '2026-03-31 19:58:24'),
(2, 'Jonathan Bosimwenda', 'Jonathan', 'josbosimwenda@gmail.com', '$2y$10$/suxxN/Fyc5Wrv6xfW0.suF2XKJpaLJkfkjVIIv6zfLJNmCfxcL3m', 'admin', '0768062600', ' Highrise estate J3 D13', '2026-03-30 08:30:05', NULL, 'I am Jonathan Bosimwenda and i manage the store ', '2026-04-01 14:09:24', '2026-04-01 15:37:53'),
(3, 'Chadi Bosi', 'Chadi Bosimwenda', 'bilema.bosimwenda@students.jkuat.ac.ke', '$2y$10$Ekb58BHzxDE16KNfqwFbD.ht4gg/yu/0c9Qg6MrPl8Xz6sI7H.Sqy', 'admin', '+254851600109', 'Kampala', '2026-04-01 14:53:38', NULL, NULL, NULL, '2026-04-01 15:43:46');

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_active_staff`
-- (See below for the actual view)
--
CREATE TABLE `view_active_staff` (
`id` int(11)
,`staff_id` varchar(50)
,`name` varchar(100)
,`position` varchar(100)
,`department` varchar(100)
,`phone` varchar(20)
,`mpesa_number` varchar(20)
,`salary` decimal(10,2)
,`hire_date` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_monthly_salary_summary`
-- (See below for the actual view)
--
CREATE TABLE `view_monthly_salary_summary` (
`department` varchar(100)
,`staff_count` bigint(21)
,`total_budget` decimal(32,2)
,`total_paid` decimal(32,2)
,`pending_payment` decimal(33,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `view_staff_payments`
-- (See below for the actual view)
--
CREATE TABLE `view_staff_payments` (
`id` int(11)
,`staff_id` int(11)
,`payment_no` varchar(50)
,`amount` decimal(10,2)
,`bonus` decimal(10,2)
,`deduction` decimal(10,2)
,`net_amount` decimal(10,2)
,`payment_date` date
,`payment_method` enum('cash','mpesa','bank')
,`mpesa_number` varchar(20)
,`mpesa_transaction_id` varchar(100)
,`payment_for` enum('salary','bonus','advance','commission','reimbursement')
,`month_year` varchar(10)
,`description` text
,`status` enum('pending','completed','failed','cancelled')
,`paid_by` int(11)
,`created_at` timestamp
,`updated_at` timestamp
,`staff_name` varchar(100)
,`staff_code` varchar(50)
,`position` varchar(100)
,`department` varchar(100)
,`paid_by_name` varchar(100)
);

-- --------------------------------------------------------

--
-- Structure for view `view_active_staff`
--
DROP TABLE IF EXISTS `view_active_staff`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_active_staff`  AS SELECT `staff`.`id` AS `id`, `staff`.`staff_id` AS `staff_id`, `staff`.`name` AS `name`, `staff`.`position` AS `position`, `staff`.`department` AS `department`, `staff`.`phone` AS `phone`, `staff`.`mpesa_number` AS `mpesa_number`, `staff`.`salary` AS `salary`, `staff`.`hire_date` AS `hire_date` FROM `staff` WHERE `staff`.`status` = 'active' ORDER BY `staff`.`name` ASC ;

-- --------------------------------------------------------

--
-- Structure for view `view_monthly_salary_summary`
--
DROP TABLE IF EXISTS `view_monthly_salary_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_monthly_salary_summary`  AS SELECT `s`.`department` AS `department`, count(`s`.`id`) AS `staff_count`, sum(`s`.`salary`) AS `total_budget`, coalesce(sum(`p`.`net_amount`),0) AS `total_paid`, sum(`s`.`salary`) - coalesce(sum(`p`.`net_amount`),0) AS `pending_payment` FROM (`staff` `s` left join `staff_payments` `p` on(`s`.`id` = `p`.`staff_id` and `p`.`month_year` = date_format(curdate(),'%Y-%m') and `p`.`status` = 'completed')) WHERE `s`.`status` = 'active' GROUP BY `s`.`department` ;

-- --------------------------------------------------------

--
-- Structure for view `view_staff_payments`
--
DROP TABLE IF EXISTS `view_staff_payments`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_staff_payments`  AS SELECT `p`.`id` AS `id`, `p`.`staff_id` AS `staff_id`, `p`.`payment_no` AS `payment_no`, `p`.`amount` AS `amount`, `p`.`bonus` AS `bonus`, `p`.`deduction` AS `deduction`, `p`.`net_amount` AS `net_amount`, `p`.`payment_date` AS `payment_date`, `p`.`payment_method` AS `payment_method`, `p`.`mpesa_number` AS `mpesa_number`, `p`.`mpesa_transaction_id` AS `mpesa_transaction_id`, `p`.`payment_for` AS `payment_for`, `p`.`month_year` AS `month_year`, `p`.`description` AS `description`, `p`.`status` AS `status`, `p`.`paid_by` AS `paid_by`, `p`.`created_at` AS `created_at`, `p`.`updated_at` AS `updated_at`, `s`.`name` AS `staff_name`, `s`.`staff_id` AS `staff_code`, `s`.`position` AS `position`, `s`.`department` AS `department`, `u`.`name` AS `paid_by_name` FROM ((`staff_payments` `p` join `staff` `s` on(`p`.`staff_id` = `s`.`id`)) left join `users` `u` on(`p`.`paid_by` = `u`.`id`)) ORDER BY `p`.`created_at` DESC ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `discounts`
--
ALTER TABLE `discounts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `sale_items_ibfk_2` (`product_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`),
  ADD KEY `idx_staff_id` (`staff_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_position` (`position`),
  ADD KEY `idx_department` (`department`),
  ADD KEY `idx_staff_name` (`name`),
  ADD KEY `idx_staff_phone` (`phone`);

--
-- Indexes for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`staff_id`,`date`),
  ADD KEY `idx_date` (`date`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `staff_documents`
--
ALTER TABLE `staff_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_staff_id` (`staff_id`),
  ADD KEY `idx_document_type` (`document_type`),
  ADD KEY `fk_document_user` (`uploaded_by`);

--
-- Indexes for table `staff_leave_requests`
--
ALTER TABLE `staff_leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_staff_id` (`staff_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_dates` (`start_date`,`end_date`),
  ADD KEY `fk_leave_approver` (`approved_by`);

--
-- Indexes for table `staff_payments`
--
ALTER TABLE `staff_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_no` (`payment_no`),
  ADD KEY `idx_staff_id` (`staff_id`),
  ADD KEY `idx_payment_no` (`payment_no`),
  ADD KEY `idx_payment_date` (`payment_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_paid_by` (`paid_by`),
  ADD KEY `idx_payment_staff_date` (`staff_id`,`payment_date`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `discounts`
--
ALTER TABLE `discounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=116;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `staff_documents`
--
ALTER TABLE `staff_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff_leave_requests`
--
ALTER TABLE `staff_leave_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `staff_payments`
--
ALTER TABLE `staff_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD CONSTRAINT `fk_attendance_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_documents`
--
ALTER TABLE `staff_documents`
  ADD CONSTRAINT `fk_document_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_document_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `staff_leave_requests`
--
ALTER TABLE `staff_leave_requests`
  ADD CONSTRAINT `fk_leave_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_leave_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_payments`
--
ALTER TABLE `staff_payments`
  ADD CONSTRAINT `fk_payment_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payment_user` FOREIGN KEY (`paid_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
