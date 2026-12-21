-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 21, 2026 at 01:47 PM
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
-- Database: `borneo_elixir`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `action_type` enum('PRICE_CHANGE','STOCK_CHANGE','ORDER_STATUS_CHANGE') NOT NULL,
  `target_table` varchar(50) NOT NULL,
  `target_id` int(10) UNSIGNED NOT NULL,
  `old_value` varchar(255) NOT NULL,
  `new_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`log_id`, `admin_id`, `action_type`, `target_table`, `target_id`, `old_value`, `new_value`) VALUES
(1, 1, 'PRICE_CHANGE', 'products', 3, 'RM 159.90', 'RM 169.90'),
(2, 1, 'STOCK_CHANGE', 'products', 1, '20', '18'),
(3, 1, 'ORDER_STATUS_CHANGE', 'orders', 4, 'Confirmed', 'Processing'),
(4, 1, 'ORDER_STATUS_CHANGE', 'orders', 5, 'Confirmed', 'Cancelled');

-- --------------------------------------------------------

--
-- Table structure for table `cart_item`
--

CREATE TABLE `cart_item` (
  `cart_item_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1 CHECK (`quantity` >= 1 and `quantity` <= 9999),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `category_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`category_id`, `category_name`, `slug`, `description`) VALUES
(1, 'Artisanal Fragrances', 'artisanal-fragrances', 'High-concentration Extrait de Parfum formulations inspired by rare Bornean rainforest botanicals.'),
(2, 'Traditional Food & Delicacies', 'traditional-food-delicacies', 'Authentic Sarawakian culinary heritage, featuring handcrafted premium Kek Lapis.'),
(3, 'Traditional Beverages', 'traditional-beverages', 'Small-batch artisanal Bornean Tuak rice wines infused with native botanicals (21+ non-Muslim only).'),
(4, 'Cultural Apparel', 'cultural-apparel', 'Traditional Melanau ceremonial garments and bespoke Sarawakian ethnic attire.'),
(5, 'Handicrafts & Accessories', 'handicrafts-accessories', 'Handwoven Pua Kumbu, Songket textiles, Penan rattan weaves, and indigenous beadwork.');

-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `order_id` int(10) UNSIGNED NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `status` enum('Pending Payment','Confirmed','Processing','Completed','Cancelled','Failed') NOT NULL DEFAULT 'Pending Payment',
  `subtotal` decimal(10,2) NOT NULL,
  `voucher_code` varchar(30) DEFAULT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` decimal(8,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `free_sample_included` tinyint(1) NOT NULL DEFAULT 0,
  `age_verified` tinyint(1) NOT NULL DEFAULT 0,
  `shipping_address_snapshot` varchar(350) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order`
--

INSERT INTO `order` (`order_id`, `order_number`, `user_id`, `status`, `subtotal`, `voucher_code`, `discount_amount`, `shipping_fee`, `total_amount`, `free_sample_included`, `age_verified`, `shipping_address_snapshot`) VALUES
(1, 'BE-20261015-0001', 1, 'Completed', 385.00, 'ELIXIR10', 38.50, 18.00, 364.50, 1, 0, 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan, Sarawak'),
(2, 'BE-20261104-0002', 2, 'Completed', 455.00, NULL, 0.00, 12.00, 467.00, 1, 0, 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan, Sarawak'),
(4, 'BE-20261221-8299', 3, 'Confirmed', 249.00, 'ELIXIR10', 24.90, 12.00, 236.10, 1, 0, 'Nasi Lemak Bamboo, 94600 Kota Samarahann, Sarawak');

-- --------------------------------------------------------

--
-- Table structure for table `order_item`
--

CREATE TABLE `order_item` (
  `order_item_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL CHECK (`quantity` >= 1),
  `unit_price` decimal(8,2) NOT NULL,
  `line_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_item`
--

INSERT INTO `order_item` (`order_item_id`, `order_id`, `product_id`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 1, 1, 249.00, 249.00),
(2, 1, 5, 2, 68.00, 136.00),
(3, 4, 1, 1, 249.00, 249.00);

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `gateway` enum('SenangPay','iPay88') NOT NULL,
  `payment_method` enum('FPX','DuitNow QR','TnG eWallet','GrabPay','Card') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_status` enum('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
  `transaction_ref` varchar(64) NOT NULL,
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `order_id`, `gateway`, `payment_method`, `amount`, `payment_status`, `transaction_ref`, `paid_at`) VALUES
(1, 1, 'SenangPay', 'FPX', 364.50, 'Paid', 'SP-FPX-202610150001', '2026-10-15 10:21:14'),
(2, 2, 'SenangPay', 'DuitNow QR', 467.00, 'Paid', 'SP-DQR-202611040002', '2026-11-04 14:46:02'),
(4, 4, 'SenangPay', 'FPX', 236.10, 'Paid', 'SE-20261221013444-4', '2026-12-21 01:34:44');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `vendor_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL CHECK (char_length(`name`) >= 3 and char_length(`name`) <= 100),
  `description` text NOT NULL CHECK (char_length(`description`) >= 20 and char_length(`description`) <= 1000),
  `price` decimal(8,2) NOT NULL CHECK (`price` > 0.00 and `price` <= 99999.99),
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0 CHECK (`stock` <= 9999),
  `image_filename` varchar(255) NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `requires_age_verification` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`product_id`, `category_id`, `vendor_id`, `name`, `description`, `price`, `stock`, `image_filename`, `is_available`, `requires_age_verification`) VALUES
(1, 1, 1, 'Rafflesia Nocturne Extrait 50ml', 'High-concentration Bornean floral extrait inspired by rare Sarawak rainforest blooms and warm amber.', 249.00, 20, 'prod_01_rafflesia_nocturne.webp', 1, 0),
(2, 1, 1, 'Bario Cedar & Oud Extrait 50ml', 'Deep woody extrait de parfum blending highland Bornean cedarwood, smoky agarwood, and warm spice.', 279.00, 12, 'prod_02_bario_cedar_oud.webp', 1, 0),
(3, 1, 1, 'Kuching Pepper Mist Extrait 30ml', 'Crisp aromatic fragrance pairing genuine Sarawak black peppercorn with bright bergamot and vetiver.', 169.90, 3, 'prod_03_kuching_pepper_mist.webp', 1, 0),
(4, 1, 1, 'Santubong Breeze Discovery Set', 'Curated 4x5ml artisanal extrait sample vial collection showcasing LAB13 signature rainforest scents.', 89.00, 25, 'prod_04_santubong_discovery.webp', 1, 0),
(5, 2, 2, 'Heritage Kek Lapis Masam Manis', 'Authentic handcrafted Sarawak layered cake baked with golden butter and tangy haw flakes.', 68.00, 20, 'prod_05_kek_lapis_masam_manis.webp', 1, 0),
(6, 2, 2, 'Royal Kek Lapis Prune Classic', 'Rich multi-layered Sarawak heritage cake infused with slow-steamed sweet prunes and warm spices.', 75.00, 15, 'prod_06_kek_lapis_prune.webp', 1, 0),
(7, 2, 2, 'Kek Lapis Pandan Cheese', 'Velvety fragrant pandan layered cake balanced with savoury cream cheese for festive gifting.', 72.50, 4, 'prod_07_kek_lapis_pandan.webp', 1, 0),
(8, 2, 2, 'Sarawak Gawai Gift Box Assortment', 'Festive gift box containing four miniature handcrafted Kek Lapis loaves sealed for express air delivery.', 128.00, 10, 'prod_08_gawai_kek_lapis_box.webp', 1, 0),
(9, 3, 3, 'Classic Bario Rice Tuak 500ml', 'Small-batch traditional Dayak fermented rice wine crafted from heirloom Bario highland rice.', 95.00, 14, 'prod_09_classic_bario_tuak.webp', 1, 1),
(10, 3, 3, 'Wild Borneo Ginger Tuak 500ml', 'Contemporary artisanal rice wine infused with aromatic Sarawakian wild ginger and honey notes.', 108.00, 9, 'prod_10_ginger_tuak.webp', 1, 1),
(11, 3, 3, 'Hibiscus & Roselle Botanical Tuak 500ml', 'Ruby-tinted small-batch rice wine layered with tart local roselle petals and light floral sweetness.', 112.00, 2, 'prod_11_roselle_tuak.webp', 1, 1),
(12, 3, 3, 'Artisanal Tuak Tasting Flight Trio', 'Three 200ml tasting bottles featuring Classic, Ginger, and Pandan botanical rice wine infusions.', 145.00, 0, 'prod_12_tuak_tasting_trio.webp', 0, 1),
(13, 4, 4, 'Baju Melanau Lelaki Heritage Set', 'Traditional black velvet Melanau men ceremonial attire finished with intricate gold embroidered trim.', 420.00, 6, 'prod_13_baju_melanau_lelaki.webp', 1, 0),
(14, 4, 4, 'Baju Melanau Wanita Baban Ensemble', 'Bespoke Melanau women cultural blouse and woven sarong tailored for weddings and cultural festivals.', 480.00, 5, 'prod_14_baju_melanau_wanita.webp', 1, 0),
(15, 4, 4, 'Songket-Trimmed Modern Kurung Melanau', 'Contemporary everyday silhouette blending breathable silk-cotton with traditional Melanau border motifs.', 265.00, 11, 'prod_15_modern_kurung_melanau.webp', 1, 0),
(16, 4, 4, 'Embroidered Melanau Ceremonial Sash', 'Hand-finished gold-thread cultural waist sash designed to complement formal Bornean heritage wear.', 115.00, 16, 'prod_16_melanau_sash.webp', 1, 0),
(17, 5, 5, 'Handwoven Pua Kumbu Table Runner', 'Authentic Iban ceremonial ikat textile handwoven by rural Sarawak artisans using natural dyes.', 320.00, 4, 'prod_17_pua_kumbu_runner.webp', 1, 0),
(18, 5, 5, 'Sarawak Songket Silk Clutch Bag', 'Structured evening clutch handcrafted with genuine Sarawakian gold-threaded Songket fabric.', 195.00, 8, 'prod_18_songket_clutch.webp', 1, 0),
(19, 5, 5, 'Penan Handwoven Rattan Tote Basket', 'Durable eco-friendly everyday basket intricately plaited by indigenous Penan weaving communities.', 135.00, 19, 'prod_19_penan_rattan_tote.webp', 1, 0),
(20, 5, 5, 'Traditional Sarawak Beaded Necklace', 'Hand-strung geometric glass bead statement necklace inspired by Orang Ulu heritage patterns.', 148.50, 1, 'prod_20_sarawak_bead_necklace.webp', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `product_comment`
--

CREATE TABLE `product_comment` (
  `comment_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `author_name` varchar(100) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_comment`
--

INSERT INTO `product_comment` (`comment_id`, `product_id`, `user_id`, `author_name`, `rating`, `comment`, `created_at`) VALUES
(11, 1, 4, 'Melissa Anak Jawan', 5, 'Rafflesia Nocturne holds up really well in Kuching humidity and smells genuinely distinctive. Delivered quickly to Petra Jaya in leak-proof packaging.', '2026-12-01 11:20:00'),
(12, 11, 4, 'Melissa Anak Jawan', 5, 'Crisp roselle tang balanced with smooth fermented rice notes. The padded bottle box kept everything safe and the age-verification prompt was clear.', '2026-12-05 19:45:00'),
(13, 2, 5, 'Mohd Faizal bin Rahman', 5, 'Rich woody agarwood and cedar dry-down that lasts through a full workday. Well worth the price for a local Sarawakian extrait.', '2026-12-02 15:10:00'),
(14, 6, 5, 'Mohd Faizal bin Rahman', 4, 'Moist layers with generous prune flavour and not overly sweet. Express air delivery to Miri kept the cake fresh in its thermal wrap.', '2026-12-07 10:35:00'),
(15, 5, 2, 'Test', 5, 'Authentic Sarawak Kek Lapis with rich butter aroma and neat layers. Arrived fresh in Kota Samarahan.', '2026-12-03 18:05:00'),
(16, 19, 2, 'Test', 4, 'Sturdy Penan handwoven rattan tote and lightweight for daily errands. Great craftsmanship.', '2026-12-08 20:15:00'),
(17, 9, 3, 'Test 2', 5, 'Clean heirloom Bario rice finish without any harsh aftertaste. Padded bottle packaging arrived intact.', '2026-12-04 21:00:00'),
(18, 13, 3, 'Test 2', 5, 'High-quality velvet and neat gold embroidery on the Baju Melanau set. Fits comfortably and looks great.', '2026-12-10 14:25:00');

-- --------------------------------------------------------

--
-- Table structure for table `product_tag`
--

CREATE TABLE `product_tag` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `tag_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_tag`
--

INSERT INTO `product_tag` (`product_id`, `tag_id`) VALUES
(1, 1),
(1, 4),
(2, 1),
(2, 4),
(3, 1),
(4, 1),
(4, 4),
(5, 2),
(5, 3),
(6, 2),
(6, 3),
(7, 2),
(8, 2),
(8, 3),
(8, 4),
(9, 1),
(9, 3),
(9, 6),
(10, 1),
(10, 6),
(11, 1),
(11, 6),
(12, 1),
(12, 4),
(12, 6),
(13, 2),
(13, 3),
(14, 2),
(14, 3),
(15, 2),
(15, 5),
(16, 2),
(16, 5),
(17, 2),
(17, 5),
(18, 2),
(18, 4),
(18, 5),
(19, 2),
(19, 5),
(20, 2),
(20, 4);

-- --------------------------------------------------------

--
-- Table structure for table `tag`
--

CREATE TABLE `tag` (
  `tag_id` int(10) UNSIGNED NOT NULL,
  `tag_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tag`
--

INSERT INTO `tag` (`tag_id`, `tag_name`) VALUES
(1, 'Bornean Botanical'),
(2, 'Handmade'),
(3, 'Gawai Special'),
(4, 'Gift Ready'),
(5, 'Heritage Textile'),
(6, '21+ Non-Muslim');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `role` enum('member','admin') NOT NULL DEFAULT 'member',
  `full_name` varchar(100) NOT NULL CHECK (char_length(`full_name`) >= 3 and char_length(`full_name`) <= 100),
  `email` varchar(100) NOT NULL,
  `contact_number` varchar(15) NOT NULL,
  `address_line` varchar(200) NOT NULL CHECK (char_length(`address_line`) >= 10 and char_length(`address_line`) <= 200),
  `postcode` char(5) NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` enum('Johor','Kedah','Kelantan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis','Pulau Pinang','Sabah','Sarawak','Selangor','Terengganu','W.P. Kuala Lumpur','W.P. Labuan','W.P. Putrajaya') NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `role`, `full_name`, `email`, `contact_number`, `address_line`, `postcode`, `city`, `state`, `password_hash`, `is_active`) VALUES
(1, 'admin', 'Darryiell Karllen', 'admin@borneoelixir.my', '0138124567', 'Lot 88, Jalan Tun Jugah, Tabuan Jaya', '93350', 'Kuching', 'Sarawak', '$2y$10$8RTxI3RqxWpA9KHIEUk.6.VbTuXA/Zhl01pLXlYoPtl.nBnawOhCi', 1),
(2, 'member', 'Test', 'test@example.com', '0128765432', 'Lot 12, Jalan Muara Tuang', '94300', 'Kota Samarahan', 'Sarawak', '$2y$10$waT/fk78o6ILgWV1A3SbT.R31MMBqtO1TBjrImw7wDBVesf//k2I6', 1),
(3, 'member', 'Test 2', 'test2@gmail.com', '01129393683', 'Nasi Lemak Bamboo', '94600', 'Kota Samarahann', 'Sarawak', '$2y$10$8fjh7JC951sqrPsCOLtu3.qT3Y8QxZsiEMjKnCPgI5JzBE.913USe', 1),
(4, 'member', 'Melissa Anak Jawan', 'melissa.jawan@example.com', '0146728910', 'No. 24, Lorong Astana 3, Petra Jaya', '93050', 'Kuching', 'Sarawak', '$2y$10$DcE6yrpw20cWTBFm7DqdWeVsOOOz1t28NBgZCpjC5Uoli.uZJj2Si', 1),
(5, 'member', 'Mohd Faizal bin Rahman', 'faizal.rahman@example.com', '0138954120', 'Lot 2180, Jalan Pujut 7C, Taman Bayshore', '98000', 'Miri', 'Sarawak', '$2y$10$8yMd9CXM8hHsGNK.iveUqe8Ncl1YjDsXfyKjJMVWvaS/IpEq6RzxW', 1);

-- --------------------------------------------------------

--
-- Table structure for table `vendor`
--

CREATE TABLE `vendor` (
  `vendor_id` int(10) UNSIGNED NOT NULL,
  `vendor_name` varchar(100) NOT NULL,
  `core_specialty` varchar(255) NOT NULL,
  `website_or_social` varchar(255) DEFAULT NULL,
  `shipping_requirement` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendor`
--

INSERT INTO `vendor` (`vendor_id`, `vendor_name`, `core_specialty`, `website_or_social`, `shipping_requirement`) VALUES
(1, 'LAB13 Extrait de Parfum', 'High-concentration artisanal Extrait de Parfum inspired by Bornean botanicals', 'https://www.instagram.com/lab13_extraitdeparfum', 'Courier-compliant flammable liquid packaging'),
(2, 'Kek Lapis Warisan Sdn Bhd', 'Authentic handcrafted Sarawakian layered cakes baked with heritage recipes', 'https://lapiswarisan.com/', 'Express air delivery with food-grade thermal wrap'),
(3, 'Tuak Atelier', 'Small-batch contemporary artisanal Bornean rice wine with local botanical infusions', 'https://tuakatelier.com/', '21+ non-Muslim verified shipping & padded bottle box'),
(4, 'Butik Busana Melanau', 'Traditional Melanau ethnic attire and bespoke cultural heritage ensembles', 'https://www.tiktok.com/@butikbusanamelanau', 'Tracked protective garment box'),
(5, 'Tanoti Crafts', 'Handwoven Sarawakian textiles including Songket, Pua Kumbu, and Penan rattan crafts', 'https://tanoticrafts.com/', 'Tracked protective craft box');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_audit_admin` (`admin_id`),
  ADD KEY `idx_audit_action_created` (`action_type`);

--
-- Indexes for table `cart_item`
--
ALTER TABLE `cart_item`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD UNIQUE KEY `uq_cart_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_cart_product` (`product_id`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `uq_order_number` (`order_number`),
  ADD KEY `idx_order_status_created` (`status`),
  ADD KEY `idx_order_user_status` (`user_id`,`status`);

--
-- Indexes for table `order_item`
--
ALTER TABLE `order_item`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `idx_oi_order` (`order_id`),
  ADD KEY `idx_oi_product` (`product_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `uq_payment_ref` (`transaction_ref`),
  ADD KEY `idx_payment_order` (`order_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `uq_product_cat_name` (`category_id`,`name`),
  ADD KEY `idx_product_vendor` (`vendor_id`),
  ADD KEY `idx_product_cat_avail_price` (`category_id`,`is_available`,`price`);

--
-- Indexes for table `product_comment`
--
ALTER TABLE `product_comment`
  ADD PRIMARY KEY (`comment_id`),
  ADD KEY `fk_comments_product` (`product_id`),
  ADD KEY `fk_comments_user` (`user_id`);

--
-- Indexes for table `product_tag`
--
ALTER TABLE `product_tag`
  ADD PRIMARY KEY (`product_id`,`tag_id`),
  ADD KEY `fk_pt_tag` (`tag_id`);

--
-- Indexes for table `tag`
--
ALTER TABLE `tag`
  ADD PRIMARY KEY (`tag_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_user_email` (`email`);

--
-- Indexes for table `vendor`
--
ALTER TABLE `vendor`
  ADD PRIMARY KEY (`vendor_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `cart_item`
--
ALTER TABLE `cart_item`
  MODIFY `cart_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `order`
--
ALTER TABLE `order`
  MODIFY `order_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `order_item`
--
ALTER TABLE `order_item`
  MODIFY `order_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `product_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `product_comment`
--
ALTER TABLE `product_comment`
  MODIFY `comment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `tag`
--
ALTER TABLE `tag`
  MODIFY `tag_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `vendor`
--
ALTER TABLE `vendor`
  MODIFY `vendor_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `user` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `cart_item`
--
ALTER TABLE `cart_item`
  ADD CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `order_item`
--
ALTER TABLE `order_item`
  ADD CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_oi_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON UPDATE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`) ON UPDATE CASCADE;

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `category` (`category_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_product_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendor` (`vendor_id`) ON UPDATE CASCADE;

--
-- Constraints for table `product_comment`
--
ALTER TABLE `product_comment`
  ADD CONSTRAINT `fk_comments_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `product_tag`
--
ALTER TABLE `product_tag`
  ADD CONSTRAINT `fk_pt_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pt_tag` FOREIGN KEY (`tag_id`) REFERENCES `tag` (`tag_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
