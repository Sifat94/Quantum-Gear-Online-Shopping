-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 03, 2026 at 06:21 AM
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
-- Database: `quantum_geardb`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_email_changes`
--

CREATE TABLE `admin_email_changes` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `new_email` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_email_changes`
--

INSERT INTO `admin_email_changes` (`id`, `admin_id`, `new_email`, `token`, `status`, `created_at`) VALUES
(1, 1, 'abdullahalsifat41@gmail.com', 'b3c4a80a06e784326b686582a660d30d43c57d77d06ccbf891bd4e4f44b38554', 'pending', '2026-10-27 05:18:26'),
(2, 1, 'abdullahalsifat41@gmail.com', 'bd892ee83f19ebbc79cde966ce8791fb1bac7f57e3e258f63c47ded55c6c60e2', 'verified', '2026-10-27 05:23:30');

-- --------------------------------------------------------

--
-- Table structure for table `admin_panel`
--

CREATE TABLE `admin_panel` (
  `id` int(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_panel`
--

INSERT INTO `admin_panel` (`id`, `email`, `password`, `created_at`, `last_login`) VALUES
(1, 'abdullahalsifat41@gmail.com', '$2y$10$gFGUBr2gP6rxzdlecbFekOnDInVKtx47RHcrh19kQaEmTqQSsAruu', '2026-10-16 06:01:18', '2026-10-27 05:14:56'),
(2, 'abdullahallsifat94@gmail.com', 'sifat12345', '2026-10-27 15:25:33', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `color` varchar(50) NOT NULL DEFAULT '',
  `qty` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `image`, `description`, `status`, `created_at`) VALUES
(7, 'Lights', 'lights', NULL, NULL, NULL, 'active', '2026-10-15 11:24:13'),
(8, 'Smartwatches', 'smartwatches', NULL, NULL, 'this watch is for rich kids . It will help you to maintain your proper time in proper work', 'active', '2026-10-16 05:15:46'),
(9, 'Mobile phone', 'mobile-phone', NULL, NULL, NULL, 'active', '2026-10-18 04:32:33');

-- --------------------------------------------------------

--
-- Table structure for table `compare_list`
--

CREATE TABLE `compare_list` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(100) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `compare_list`
--

INSERT INTO `compare_list` (`id`, `user_id`, `session_id`, `product_id`, `created_at`) VALUES
(11, 13, 'dbfup006ra6if07okadbe6gbio', 4, '2026-10-25 20:03:40'),
(12, 13, 'dbfup006ra6if07okadbe6gbio', 9, '2026-10-25 20:11:19');

-- --------------------------------------------------------

--
-- Table structure for table `flash_sale`
--

CREATE TABLE `flash_sale` (
  `sale` tinyint(4) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `claimed` int(11) NOT NULL,
  `discount` int(11) NOT NULL,
  `end_time` datetime NOT NULL,
  `id` int(255) NOT NULL,
  `product_id` int(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `flash_sale`
--

INSERT INTO `flash_sale` (`sale`, `created_at`, `claimed`, `discount`, `end_time`, `id`, `product_id`) VALUES
(1, '2026-10-17 14:05:17', 92, 26, '2026-10-31 23:59:00', 6, 5);

-- --------------------------------------------------------

--
-- Table structure for table `hero_slides`
--

CREATE TABLE `hero_slides` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `tag` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `text` varchar(500) NOT NULL,
  `cta_text` varchar(100) NOT NULL,
  `cta_link` varchar(255) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hero_slides`
--

INSERT INTO `hero_slides` (`id`, `product_id`, `tag`, `title`, `text`, `cta_text`, `cta_link`, `image`, `sort_order`, `status`, `created_at`) VALUES
(2, NULL, 'Limited Sale', 'The Summer Sale', 'Tune Future', 'Buy Now', 'shop.php', 'https://www.bing.com/th/id/OGC.127d96dac90a4d17277ff61062112cb0?r=0&o=7&pid=1.7&rm=3&rurl=https%3a%2f%2fshoptech.com.pk%2fwp-content%2fuploads%2f2025%2f08%2fearbuds.gif&ehk=%2fG5OAXxPi2paODw4LDhZiPypT2lcy886VfGpGuvi4%2fg%3d', 0, 'active', '2026-10-16 08:01:11');

-- --------------------------------------------------------

--
-- Table structure for table `massegers`
--

CREATE TABLE `massegers` (
  `id` int(255) NOT NULL,
  `sender_name` varchar(255) NOT NULL,
  `sender_email` varchar(255) NOT NULL,
  `sender_phone` varchar(50) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `admin_reply` text DEFAULT NULL,
  `read_status` tinyint(4) NOT NULL,
  `replied` tinyint(4) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `massegers`
--

INSERT INTO `massegers` (`id`, `sender_name`, `sender_email`, `sender_phone`, `subject`, `message`, `admin_reply`, `read_status`, `replied`, `created_at`) VALUES
(9, 'Pixel Creative IT Institution', 'pixelcreativeitinstitution@gmail.com', 'N/A', 'Kire vai ?', 'Bujhlam na , product cancel kn dilen?', 'hamri marji', 1, 1, '2026-10-26 18:40:03');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(255) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_code` varchar(255) NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_phone` varchar(50) NOT NULL,
  `customer_email` varchar(255) DEFAULT NULL,
  `full_address` text NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'cod',
  `bkash_txn_id` varchar(50) DEFAULT NULL,
  `payment_status` varchar(30) NOT NULL DEFAULT 'pending',
  `status` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `stock_deducted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_code`, `customer_name`, `customer_phone`, `customer_email`, `full_address`, `total`, `payment_method`, `bkash_txn_id`, `payment_status`, `status`, `created_at`, `updated_at`, `confirmed_at`, `shipped_at`, `delivered_at`, `stock_deducted`) VALUES
(32, 12, 'QG-20261026-D42FD3', 'Abdullah Al Sifat', '01606324141', 'abdullahalsifat94@gmail.com', 'Rajshahi, Bangladesh', 310.00, 'cod', NULL, 'pending', 'confirmed', '2026-10-26 17:45:20', '2026-10-26 17:45:34', '2026-10-26 17:45:34', NULL, NULL, 1),
(33, 12, 'QG-20261026-3E032D', 'Abdullah Al Sifat', '01606324141', 'abdullahalsifat94@gmail.com', 'Rajshahi, Bangladesh', 310.00, 'cod', NULL, 'pending', 'confirmed', '2026-10-26 17:48:18', '2026-10-26 18:04:38', '2026-10-26 18:04:38', NULL, NULL, 1),
(34, 13, 'QG-20261027-D4F108', 'Rhridoy', '01606324141', 'abdullahallsifat94@gmail.com', 'Rajshahi, Bangladesh', 760.00, 'cod', NULL, 'pending', 'cancelled', '2026-10-26 18:38:44', '2026-10-26 18:38:55', NULL, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `color` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `qty` int(11) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `color`, `price`, `qty`, `image`, `created_at`) VALUES
(53, 32, 9, 'CURREN 8301  Luxury Stainless Steel Chronograph Men\'s Watch', 'Blue', 250.00, 1, 'https://currenbangladesh.com/wp-content/uploads/2025/11/9-580x580.webp', '2026-10-26 17:45:20'),
(54, 33, 9, 'CURREN 8301  Luxury Stainless Steel Chronograph Men\'s Watch', 'Blue', 250.00, 1, 'https://currenbangladesh.com/wp-content/uploads/2025/11/9-580x580.webp', '2026-10-26 17:48:18'),
(55, 34, 6, 'Smart Watches', NULL, 700.00, 1, 'https://media3.giphy.com/media/v1.Y2lkPTc5MGI3NjExNDBvYTZ2bWI3aHZhZG1naDEydzV0a2kzNjBrdHF5dHh6MGloOTBnYyZlcD12MV9naWZzX3NlYXJjaCZjdD1n/bW9xwryuwJjmnfFsDa/giphy.webp', '2026-10-26 18:38:44');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(255) NOT NULL,
  `discount` int(255) NOT NULL,
  `products_tag` varchar(50) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `category_name` varchar(255) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `rating` float(2,1) NOT NULL,
  `total_reviews` int(255) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL,
  `old_price` decimal(10,2) NOT NULL,
  `status` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `short_desc` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `discount`, `products_tag`, `category_id`, `category_name`, `product_name`, `brand`, `rating`, `total_reviews`, `stock`, `price`, `old_price`, `status`, `image`, `description`, `short_desc`) VALUES
(4, 12, 'NEW', 7, 'Lights', 'Night LED Light', NULL, 0.0, 0, 100, 150.00, 180.00, 'active', 'https://img.drz.lazcdn.com/static/bd/p/176def3ad1512b62df9d6f5826fdadec.png_400x400q75.avif', 'Product details of\r\nProduct Name: Light Controlled (Sensor) Square Shaped Night Light/ Dim Light \r\nKindly watch the video for better understanding.\r\nProduct Size: 6.5X6.5X4.7 cm\r\nPlug System: US type\r\nYou will get the exactly same products as per your order. \r\nSwitch Mode: Optical Sensing / Light Sensor\r\nLight Source: LED\r\nTexture Of Material: ABS Plastic\r\nVery Long life (Around 10000 hours) \r\nVoltage: 110-250V\r\nPower: 0.3W\r\nShape : Square', NULL),
(5, 23, 'NEW', 7, 'Lights', 'LED Sensor Light', NULL, 4.1, 21, 100, 500.00, 650.00, 'active', 'https://m.media-amazon.com/images/I/61OgX07LI8L._SL1500_.jpg', 'It is a sensor based LED light and it is the dynamical sensor light for a room', NULL),
(6, 30, 'HOT', 7, 'Smart watches', 'Smart Watches', NULL, 5.0, 1, 99, 700.00, 1000.00, 'active', 'https://media3.giphy.com/media/v1.Y2lkPTc5MGI3NjExNDBvYTZ2bWI3aHZhZG1naDEydzV0a2kzNjBrdHF5dHh6MGloOTBnYyZlcD12MV9naWZzX3NlYXJjaCZjdD1n/bW9xwryuwJjmnfFsDa/giphy.webp', '33 billion - that\'s the size the global smartwatch industry is poised to explode to by 2020. Which is mind-boggling, given that two years ago the number was $1.3 billion. But that was also before Apple, which operates less like a genial gadget manufacturer and more like an elite tech death squad that always goes for the jugular, got into the game - in its infancy, the Apple Watch is already believed to have (Tim Cook won\'t tell) carved out 75 per cent of the global market.', NULL),
(8, 0, 'HOT', 7, 'Lights', 'Auto On/Off Mini Wall LED Night Light', NULL, 4.0, 12, 100, 100.00, 0.00, 'active', 'https://tse1.mm.bing.net/th/id/OIP.k-oyjGVx7PhtxwyOWWi4agHaHa?r=0&rs=1&pid=ImgDetMain&o=7&rm=3', 'Product details of\r\nSmart Sensor: Built-in sensitive dusk-to-dawn smart light sensor, it switches automatically according to the brightness of the light environment. Turn on at dusk and off at dawn. Light is only active in darkness. No switch\r\nAppropriate Brightness: The soft glow light helps you find your way in the darkness, allows you to get up at night, get some water, use the restroom and return to bed without turning on any main lights but not dazzling\r\nEnergy Saving: Save money on energy and replacement. The nightlight is 0.5 Watt, no bulb replacement is needed. Light up 12hrs every day, only need 3Kwh a year. It can continually operate over 50000 hours.\r\nExtremely Compact: Gorgeously designed with a modern minimalist look, easily fits in small spaces and does not obstruct other outlets. Has a lifetime of 10,000+ hours. perfect for hallways, exhibition halls, hotel rooms,, bedrooms, kitchen, living room, nursery, kids room', NULL),
(9, 15, 'NEW', 8, 'Smartwatches', 'CURREN 8301  Luxury Stainless Steel Chronograph Men\'s Watch', NULL, 0.0, 0, 0, 250.00, 300.00, 'active', 'https://currenbangladesh.com/wp-content/uploads/2025/11/9-580x580.webp', 'PREMIUM DESIGN & PRECISION: A premium chronograph analog watch from CURREN. Featuring luminous hands, 3 working sub-dials, and an auto-date function, this watch is perfect for both daily wear and formal occasions.', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image`, `sort_order`, `created_at`) VALUES
(16, 8, 'https://img4.dhresource.com/webp/m/0x0/f3/albu/bw/t/24/f2d0dc91-8a0f-40e9-82cf-fe58ff89fbfb.jpg', 0, '2026-10-21 07:30:24'),
(17, 8, 'https://img.drz.lazcdn.com/static/bd/p/1bb3a113153ce7c8f5bed2574b42d321.jpg_720x720q80.jpg', 1, '2026-10-21 07:30:24'),
(27, 9, 'https://www.shobepai.com.bd/public/uploads/all/VpxCeBm2ZY32yVRBPEnxdI9Y2tUWKcpjUIAJdhU7.jpg', 0, '2026-10-26 17:47:17'),
(28, 9, 'https://tse2.mm.bing.net/th/id/OIP.15ru9AEBrxmk_Zvw3ZyucgHaHG?r=0&w=1000&h=959&rs=1&pid=ImgDetMain&o=7&rm=3', 1, '2026-10-26 17:47:17'),
(29, 9, 'https://montres-curren.com/cdn/shop/products/S1d0c559e25224f66b8913e074e087f158_1024x1024@2x.jpg?v=1646245012', 2, '2026-10-26 17:47:17');

-- --------------------------------------------------------

--
-- Table structure for table `product_specs`
--

CREATE TABLE `product_specs` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `spec_key` varchar(255) NOT NULL,
  `spec_value` varchar(255) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_specs`
--

INSERT INTO `product_specs` (`id`, `product_id`, `spec_key`, `spec_value`, `sort_order`, `created_at`) VALUES
(5, 9, 'Product Features / Specifications\r\n\r\nBrand: CURREN\r\nMovement: Japanese Quartz Movement\r\nDisplay: Analog with Working Sub-Dials & Auto Date\r\nDial Diameter: 47mm\r\nCase Material: High-Quality Alloy\r\nStrap Material: Stainless Steel\r\nWater Resistance: 3ATM / 3', 'Stop Watch functionality\r\nCategory & Tags', 0, '2026-10-26 17:47:17');

-- --------------------------------------------------------

--
-- Table structure for table `product_variant`
--

CREATE TABLE `product_variant` (
  `id` int(255) NOT NULL,
  `variant_value` varchar(255) NOT NULL,
  `color_hex` varchar(20) DEFAULT NULL,
  `stock_quantity` int(255) NOT NULL,
  `product_id` int(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_variant`
--

INSERT INTO `product_variant` (`id`, `variant_value`, `color_hex`, `stock_quantity`, `product_id`) VALUES
(25, 'Orange', '#FB9D18', 5, 8),
(26, 'Off-White', '#F2ED64', 3, 8),
(27, 'White', '#FFFFFF', 12, 8),
(37, 'Blue', '#241363', 4, 9),
(38, 'Chocolate', '#66250F', 5, 9),
(39, 'Black', '#000000', 10, 9);

-- --------------------------------------------------------

--
-- Table structure for table `recently_viewed`
--

CREATE TABLE `recently_viewed` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(100) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `viewed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `recently_viewed`
--

INSERT INTO `recently_viewed` (`id`, `user_id`, `session_id`, `product_id`, `viewed_at`) VALUES
(6, 13, 'dbfup006ra6if07okadbe6gbio', 9, '2026-10-26 01:42:01'),
(16, 13, 'dbfup006ra6if07okadbe6gbio', 8, '2026-10-26 01:54:35'),
(18, 13, 'dbfup006ra6if07okadbe6gbio', 4, '2026-10-26 01:58:42'),
(19, 13, 'dbfup006ra6if07okadbe6gbio', 5, '2026-10-26 01:58:50'),
(20, 13, 'dbfup006ra6if07okadbe6gbio', 6, '2026-10-26 01:58:58'),
(23, 11, '90do98tkclfffati9bfmg6ejee', 6, '2026-10-26 18:23:19'),
(24, 11, 'ifh5fbo180i7onvfkncraehg0p', 8, '2026-10-26 21:11:36'),
(25, 11, 'ifh5fbo180i7onvfkncraehg0p', 4, '2026-10-26 21:12:46'),
(26, 11, 'ifh5fbo180i7onvfkncraehg0p', 9, '2026-10-26 21:13:02'),
(27, 11, 'ifh5fbo180i7onvfkncraehg0p', 5, '2026-10-26 21:14:42'),
(28, 12, 'rm4digetqcjd5rsq10cgvqdmp2', 4, '2026-10-26 23:18:40'),
(32, 12, 'rm4digetqcjd5rsq10cgvqdmp2', 6, '2026-10-26 23:31:17'),
(34, 12, 'rm4digetqcjd5rsq10cgvqdmp2', 5, '2026-10-26 23:40:13'),
(37, 12, 'rm4digetqcjd5rsq10cgvqdmp2', 8, '2026-10-26 23:47:44'),
(39, 12, 'rm4digetqcjd5rsq10cgvqdmp2', 9, '2026-10-27 00:04:52'),
(41, 15, 'rmk9ejs57pbqh69voksd45pp7f', 5, '2026-10-27 01:04:10'),
(44, 15, 'rmk9ejs57pbqh69voksd45pp7f', 9, '2026-10-27 01:50:24'),
(45, 15, 'rmk9ejs57pbqh69voksd45pp7f', 4, '2026-10-27 01:50:27');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL DEFAULT 5,
  `verified` tinyint(1) DEFAULT 0,
  `review_text` text NOT NULL,
  `review_image` varchar(255) DEFAULT NULL,
  `admin_reply` text DEFAULT NULL,
  `admin_reply_at` timestamp NULL DEFAULT NULL,
  `admin_reply_by` varchar(100) DEFAULT NULL,
  `admin_reply_updated_at` timestamp NULL DEFAULT NULL,
  `product_bought` varchar(255) DEFAULT NULL,
  `avatar_initials` varchar(5) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_city` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `product_id`, `rating`, `verified`, `review_text`, `review_image`, `admin_reply`, `admin_reply_at`, `admin_reply_by`, `admin_reply_updated_at`, `product_bought`, `avatar_initials`, `customer_name`, `customer_city`, `created_at`) VALUES
(12, 11, 6, 5, 1, 'Sei Osthir', NULL, 'Thanks', '2026-10-26 17:09:35', 'abdullahallsifat94@gmail.com', NULL, 'Smart Watches', 'A', 'Abdullah all Sifat', NULL, '2026-10-26 12:23:19');

-- --------------------------------------------------------

--
-- Table structure for table `side_promos`
--

CREATE TABLE `side_promos` (
  `id` int(11) NOT NULL,
  `position` tinyint(4) NOT NULL DEFAULT 1,
  `badge` varchar(100) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `link` varchar(255) NOT NULL DEFAULT 'shop.php',
  `image` varchar(500) DEFAULT NULL,
  `bg_style` varchar(50) DEFAULT 'dark',
  `text_color` varchar(20) DEFAULT 'light',
  `sort_order` int(11) DEFAULT 0,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `side_promos`
--

INSERT INTO `side_promos` (`id`, `position`, `badge`, `title`, `subtitle`, `button_text`, `link`, `image`, `bg_style`, `text_color`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 5, NULL, 'Buy 1 Get 1', 'Gaming Controller', 'See Offers', 'shop.php', 'https://mir-s3-cdn-cf.behance.net/project_modules/1400/22b009241250745.6952bd695d838.gif', 'dark', 'light', 1, 'active', '2026-10-16 05:36:03', '2026-10-16 08:03:14');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `remember_token` varchar(255) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `otp_code` varchar(10) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `last_cart_reminder_at` datetime DEFAULT NULL,
  `allow_push` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `google_id`, `avatar`, `full_name`, `email`, `phone`, `password`, `status`, `remember_token`, `last_login`, `created_at`, `otp_code`, `otp_expiry`, `last_cart_reminder_at`, `allow_push`) VALUES
(14, '111437273823764142080', 'https://lh3.googleusercontent.com/a/ACg8ocLQ-GRLrQ6hCoiogRkWx9mMAxlr3Y2BdhVXmhUrdfagLGoHa4dQ=s96-c', 'Abdullah all Sifat', 'abdullahallsifat94@gmail.com', NULL, NULL, 'active', NULL, '2026-10-26 18:54:50', '2026-10-26 18:54:49', NULL, NULL, NULL, 0),
(15, '116344920781476275598', 'https://lh3.googleusercontent.com/a/ACg8ocIvatERDlLz-Xu-w22BkIuVKnMST3E-V9SZZW4Vo7ykfJHHmtg=s96-c', 'Pixel Creative IT Institution', 'pixelcreativeitinstitution@gmail.com', NULL, NULL, 'active', NULL, '2026-10-26 18:58:22', '2026-10-26 18:58:22', NULL, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_notifications`
--

CREATE TABLE `user_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_email_changes`
--
ALTER TABLE `admin_email_changes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`);

--
-- Indexes for table `admin_panel`
--
ALTER TABLE `admin_panel`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_product` (`user_id`,`product_id`),
  ADD UNIQUE KEY `unique_cart_item` (`user_id`,`product_id`,`color`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_cart_user` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `compare_list`
--
ALTER TABLE `compare_list`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_compare` (`user_id`,`session_id`,`product_id`);

--
-- Indexes for table `flash_sale`
--
ALTER TABLE `flash_sale`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_flash_product` (`product_id`);

--
-- Indexes for table `hero_slides`
--
ALTER TABLE `hero_slides`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`,`sort_order`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `massegers`
--
ALTER TABLE `massegers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_bkash_txn` (`bkash_txn_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_order_user` (`user_id`),
  ADD KEY `idx_order_email` (`customer_email`),
  ADD KEY `idx_order_phone` (`customer_phone`),
  ADD KEY `idx_order_status` (`status`),
  ADD KEY `idx_order_date` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `idx_oi_order` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_prod_category` (`category_id`),
  ADD KEY `idx_prod_status` (`status`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `product_specs`
--
ALTER TABLE `product_specs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `product_variant`
--
ALTER TABLE `product_variant`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_variant_product` (`product_id`);

--
-- Indexes for table `recently_viewed`
--
ALTER TABLE `recently_viewed`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_view` (`user_id`,`product_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_review_product` (`product_id`),
  ADD KEY `idx_review_user` (`user_id`);

--
-- Indexes for table `side_promos`
--
ALTER TABLE `side_promos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status_sort` (`status`,`sort_order`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_remember` (`remember_token`);

--
-- Indexes for table `user_notifications`
--
ALTER TABLE `user_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_user` (`user_id`),
  ADD KEY `idx_notif_read` (`is_read`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_email_changes`
--
ALTER TABLE `admin_email_changes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `admin_panel`
--
ALTER TABLE `admin_panel`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `compare_list`
--
ALTER TABLE `compare_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `flash_sale`
--
ALTER TABLE `flash_sale`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `hero_slides`
--
ALTER TABLE `hero_slides`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `massegers`
--
ALTER TABLE `massegers`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `product_specs`
--
ALTER TABLE `product_specs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `product_variant`
--
ALTER TABLE `product_variant`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `recently_viewed`
--
ALTER TABLE `recently_viewed`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `side_promos`
--
ALTER TABLE `side_promos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `user_notifications`
--
ALTER TABLE `user_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `carts_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `flash_sale`
--
ALTER TABLE `flash_sale`
  ADD CONSTRAINT `fk_flash_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `hero_slides`
--
ALTER TABLE `hero_slides`
  ADD CONSTRAINT `fk_hero_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `product_specs`
--
ALTER TABLE `product_specs`
  ADD CONSTRAINT `fk_specs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `product_variant`
--
ALTER TABLE `product_variant`
  ADD CONSTRAINT `fk_variant_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_notifications`
--
ALTER TABLE `user_notifications`
  ADD CONSTRAINT `user_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
