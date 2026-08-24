-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: May 31, 2026 at 09:04 AM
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
-- Database: `db_layout`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2a$12$2gQlWf2mbUi4beXqNHW1QO7QaxFVCU3/YDsmKMQwt5dLjwwCsIAKu');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Bokep Indo', 'bokep-indo'),
(2, 'Bokep Jilbab', 'bokep-jilbab'),
(3, 'Bokep Jepang', 'bokep-jepang'),
(4, 'Bokep Barat', 'bokep-barat');

-- --------------------------------------------------------

--
-- Table structure for table `photos`
--

CREATE TABLE `photos` (
  `id` int(11) NOT NULL,
  `album_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `photos`
--

INSERT INTO `photos` (`id`, `album_id`, `image_url`, `caption`) VALUES
(6, 2, 'uploads/gallery/6888926b5ae8d-47708980.png', NULL),
(7, 2, 'uploads/gallery/6888926b5c8ee-62979394.png', NULL),
(8, 2, 'uploads/gallery/6888926b5d439-96559453.png', NULL),
(9, 2, 'uploads/gallery/6888926b5e0af-278033721.png', NULL),
(10, 2, 'uploads/gallery/6888926b5e467-337274858.png', NULL),
(11, 2, 'uploads/gallery/6888926b5eed2-365728497.png', NULL),
(12, 2, 'uploads/gallery/6888926b5fd46-924036733.png', NULL),
(13, 2, 'uploads/gallery/6888926b60a86-1077019253.png', NULL),
(14, 2, 'uploads/gallery/6888926b60ee2-1506740447.png', NULL),
(15, 2, 'uploads/gallery/6888926b6156a-1719203149.png', NULL),
(16, 3, 'uploads/gallery/68889841c521b-433547739.png', NULL),
(17, 3, 'uploads/gallery/68889841c6943-490057850.png', NULL),
(18, 3, 'uploads/gallery/68889841c74e1-638695926.png', NULL),
(19, 3, 'uploads/gallery/68889841c83ba-1090892737.png', NULL),
(20, 3, 'uploads/gallery/68889841c89bc-1401695655.png', NULL),
(21, 3, 'uploads/gallery/68889841c92d5-1660326368.png', NULL),
(22, 3, 'uploads/gallery/68889841c9c63-1678700794.png', NULL),
(23, 3, 'uploads/gallery/68889841caa91-1694467246.png', NULL),
(24, 4, 'uploads/gallery/688898a5bc574-12440239.png', NULL),
(25, 4, 'uploads/gallery/688898a5bca72-395949902.png', NULL),
(26, 4, 'uploads/gallery/688898a5bd446-536210649.png', NULL),
(27, 4, 'uploads/gallery/688898a5bddd4-677338853.png', NULL),
(28, 4, 'uploads/gallery/688898a5be9a2-787443022.png', NULL),
(29, 4, 'uploads/gallery/688898a5bf61c-1520440720.png', NULL),
(30, 4, 'uploads/gallery/688898a5bfa19-1670091036.png', NULL),
(31, 4, 'uploads/gallery/688898a5c062c-1676792838.png', NULL),
(32, 4, 'uploads/gallery/688898a5c18ab-1699390065.png', NULL),
(33, 4, 'uploads/gallery/688898a5c1fa3-1990123124.png', NULL),
(34, 5, 'uploads/gallery/6888995552fc7-91337949.png', NULL),
(35, 5, 'uploads/gallery/688899555343f-421413798.jpeg', NULL),
(36, 5, 'uploads/gallery/6888995553824-455369798.png', NULL),
(37, 5, 'uploads/gallery/6888995553d99-891366881.png', NULL),
(38, 5, 'uploads/gallery/68889955542c8-1446304096.png', NULL),
(39, 5, 'uploads/gallery/688899555496e-1620620918.jpeg', NULL),
(40, 5, 'uploads/gallery/6888995554eaa-1639526409.png', NULL),
(41, 5, 'uploads/gallery/68889955553c4-1784802883.png', NULL),
(42, 5, 'uploads/gallery/6888995555725-1938121548.png', NULL),
(43, 5, 'uploads/gallery/6888995555b7b-2029526868.png', NULL),
(44, 6, 'uploads/gallery/688899827f283-46807227.png', NULL),
(45, 6, 'uploads/gallery/688899827f7a5-138528501.png', NULL),
(46, 6, 'uploads/gallery/688899827fc31-139216846.png', NULL),
(47, 6, 'uploads/gallery/6888998280190-378766976.png', NULL),
(48, 6, 'uploads/gallery/688899828067a-718445681.png', NULL),
(49, 6, 'uploads/gallery/6888998280e1b-792567689.png', NULL),
(50, 6, 'uploads/gallery/6888998281df5-1515458829.png', NULL),
(51, 6, 'uploads/gallery/6888998282e78-1626089917.png', NULL),
(52, 6, 'uploads/gallery/6888998283571-1950987641.png', NULL),
(53, 6, 'uploads/gallery/6888998283a6d-1975917343.png', NULL),
(54, 7, 'uploads/gallery/688899e48d6d3-127281569.png', NULL),
(55, 7, 'uploads/gallery/688899e48db13-269709450.jpeg', NULL),
(56, 7, 'uploads/gallery/688899e48df3a-342614912.png', NULL),
(57, 7, 'uploads/gallery/688899e48e239-876688838.png', NULL),
(58, 7, 'uploads/gallery/688899e48e6ea-937223667.png', NULL),
(59, 7, 'uploads/gallery/688899e48ed6c-1523671218.png', NULL),
(60, 7, 'uploads/gallery/688899e48fb01-1546986313.png', NULL),
(61, 7, 'uploads/gallery/688899e490926-1745303384.png', NULL),
(62, 7, 'uploads/gallery/688899e490dd4-1881140070.png', NULL),
(63, 7, 'uploads/gallery/688899e491236-2138476184.png', NULL),
(64, 8, 'uploads/gallery/68889a3514f3a-190067096.png', NULL),
(65, 8, 'uploads/gallery/68889a3517c07-868177046.png', NULL),
(66, 8, 'uploads/gallery/68889a351a49d-1167511643.png', NULL),
(67, 8, 'uploads/gallery/68889a351a8fa-1215814607.png', NULL),
(68, 8, 'uploads/gallery/68889a351ae63-1354965832.png', NULL),
(69, 8, 'uploads/gallery/68889a351b2ad-1401841582.png', NULL),
(70, 8, 'uploads/gallery/68889a351b77b-1428422008.png', NULL),
(71, 8, 'uploads/gallery/68889a351bbfe-1469565924.png', NULL),
(72, 8, 'uploads/gallery/68889a351c091-1618438634.png', NULL),
(73, 8, 'uploads/gallery/68889a351c475-1629858835.png', NULL),
(74, 9, 'uploads/gallery/68889a6f6b24e-77876591.png', NULL),
(75, 9, 'uploads/gallery/68889a6f6b781-94704416.png', NULL),
(76, 9, 'uploads/gallery/68889a6f6bc1c-348205316.png', NULL),
(77, 9, 'uploads/gallery/68889a6f6c071-551296546.jpeg', NULL),
(78, 9, 'uploads/gallery/68889a6f6c4c9-648431087.png', NULL),
(79, 9, 'uploads/gallery/68889a6f6cd1a-657487673.png', NULL),
(80, 9, 'uploads/gallery/68889a6f6d4cf-991689808.png', NULL),
(81, 9, 'uploads/gallery/68889a6f6dbfd-1223860935.png', NULL),
(82, 9, 'uploads/gallery/68889a6f6e59e-1565899891.png', NULL),
(83, 9, 'uploads/gallery/68889a6f6eaf4-1983885333.png', NULL),
(84, 10, 'uploads/gallery/68889aac1da5f-77356127.png', NULL),
(85, 10, 'uploads/gallery/68889aac1e291-205584738.png', NULL),
(86, 10, 'uploads/gallery/68889aac1e670-627992447.png', NULL),
(87, 10, 'uploads/gallery/68889aac1ea58-767558299.png', NULL),
(88, 10, 'uploads/gallery/68889aac1eeac-789762532.png', NULL),
(89, 10, 'uploads/gallery/68889aac1f33d-931412170.png', NULL),
(90, 10, 'uploads/gallery/68889aac1fbde-1026736305.png', NULL),
(91, 10, 'uploads/gallery/68889aac1ff0e-1165279954.png', NULL),
(92, 10, 'uploads/gallery/68889aac20447-1581437044.png', NULL),
(93, 10, 'uploads/gallery/68889aac207b9-2121959528.png', NULL),
(94, 11, 'uploads/gallery/68889accbf7f8-505172773.png', NULL),
(95, 11, 'uploads/gallery/68889accbfaa2-507227347.png', NULL),
(96, 11, 'uploads/gallery/68889accbfd80-941614538.png', NULL),
(97, 11, 'uploads/gallery/68889accc0100-1128667959.png', NULL),
(98, 11, 'uploads/gallery/68889accc0492-1354969672.png', NULL),
(99, 11, 'uploads/gallery/68889accc08e5-1760766010.png', NULL),
(100, 11, 'uploads/gallery/68889accc0bfc-1879591313.png', NULL),
(101, 11, 'uploads/gallery/68889accc0efb-1911892326.png', NULL),
(102, 11, 'uploads/gallery/68889accc12ca-1919521611.png', NULL),
(103, 11, 'uploads/gallery/68889accc18d4-2115865123.png', NULL),
(104, 12, 'uploads/gallery/68889af66995d-227509338.png', NULL),
(105, 12, 'uploads/gallery/68889af669ce2-274824956.png', NULL),
(106, 12, 'uploads/gallery/68889af66a0c2-619174399.png', NULL),
(107, 12, 'uploads/gallery/68889af66a635-764348286.png', NULL),
(108, 12, 'uploads/gallery/68889af66b1f2-818890453.png', NULL),
(109, 12, 'uploads/gallery/68889af66be62-1097282988.png', NULL),
(110, 12, 'uploads/gallery/68889af66c208-1215226197.png', NULL),
(111, 12, 'uploads/gallery/68889af66c5ef-1306052665.png', NULL),
(112, 12, 'uploads/gallery/68889af66c845-1815875772.png', NULL),
(113, 12, 'uploads/gallery/68889af66ca76-1820449874.png', NULL),
(114, 13, 'uploads/gallery/68889b1498cd2-236365298.png', NULL),
(115, 13, 'uploads/gallery/68889b1499327-373274701.png', NULL),
(116, 13, 'uploads/gallery/68889b14998cc-1133962576.png', NULL),
(117, 13, 'uploads/gallery/68889b1499ffc-1939481730.png', NULL),
(118, 13, 'uploads/gallery/68889b149aba5-2034921698.png', NULL),
(119, 14, 'uploads/gallery/6889a7e97dccb-88775345.jpg', NULL),
(120, 14, 'uploads/gallery/6889a7e97e953-97081214.jpg', NULL),
(121, 14, 'uploads/gallery/6889a7e97f1f0-350315725.jpg', NULL),
(122, 14, 'uploads/gallery/6889a7e97f75a-490556374.jpg', NULL),
(123, 14, 'uploads/gallery/6889a7e97fb74-908955134.jpg', NULL),
(124, 14, 'uploads/gallery/6889a7e980005-1514777875.jpg', NULL),
(125, 14, 'uploads/gallery/6889a7e980475-1792705829.jpg', NULL),
(126, 14, 'uploads/gallery/6889a7e980ae7-1912626184.jpg', NULL),
(127, 14, 'uploads/gallery/6889a7e9815ec-2063831914.jpg', NULL),
(128, 14, 'uploads/gallery/6889a7e981b02-2096896811.jpg', NULL),
(129, 15, 'uploads/gallery/6889a83aef8b6-181026608.png', NULL),
(130, 15, 'uploads/gallery/6889a83af00c3-367296140.png', NULL),
(131, 15, 'uploads/gallery/6889a83af05de-382177827.png', NULL),
(132, 15, 'uploads/gallery/6889a83af0e5d-559319255.png', NULL),
(133, 15, 'uploads/gallery/6889a83af190f-1157845572.png', NULL),
(134, 15, 'uploads/gallery/6889a83af1c97-1245933369.png', NULL),
(135, 15, 'uploads/gallery/6889a83af2170-1423944834.png', NULL),
(136, 15, 'uploads/gallery/6889a83af2653-1431556436.png', NULL),
(137, 15, 'uploads/gallery/6889a83af2b4c-1719696382.png', NULL),
(138, 15, 'uploads/gallery/6889a83af2fa6-1802176908.png', NULL),
(139, 16, 'uploads/gallery/6889a8702a7c6-419673308.png', NULL),
(140, 16, 'uploads/gallery/6889a8702aed6-859789198.png', NULL),
(141, 16, 'uploads/gallery/6889a8702b33b-1347227732.png', NULL),
(142, 16, 'uploads/gallery/6889a8702b773-1452712513.png', NULL),
(143, 16, 'uploads/gallery/6889a8702bbda-1674503345.png', NULL),
(144, 16, 'uploads/gallery/6889a8702c06c-1718011839.png', NULL),
(145, 16, 'uploads/gallery/6889a8702c618-1741711145.png', NULL),
(146, 16, 'uploads/gallery/6889a8702cebb-1937128464.png', NULL),
(147, 16, 'uploads/gallery/6889a8702d69f-1986214837.png', NULL),
(148, 16, 'uploads/gallery/6889a8702dbf9-2033998635.png', NULL),
(149, 17, 'uploads/gallery/6889a9b0217b1-19424195.png', NULL),
(150, 17, 'uploads/gallery/6889a9b021e37-210703333.png', NULL),
(151, 17, 'uploads/gallery/6889a9b0223c4-398002291.png', NULL),
(152, 17, 'uploads/gallery/6889a9b0229a5-407251586.png', NULL),
(153, 17, 'uploads/gallery/6889a9b022f4b-422081424.png', NULL),
(154, 17, 'uploads/gallery/6889a9b0232e9-783012022.png', NULL),
(155, 17, 'uploads/gallery/6889a9b0236e5-860948354.png', NULL),
(156, 17, 'uploads/gallery/6889a9b023a33-933617379.png', NULL),
(157, 17, 'uploads/gallery/6889a9b024003-1504597851.png', NULL),
(158, 17, 'uploads/gallery/6889a9b02446e-2039410825.png', NULL),
(159, 18, 'uploads/gallery/6889a9d908fd1-125859371.png', NULL),
(160, 18, 'uploads/gallery/6889a9d909392-127217070.png', NULL),
(161, 18, 'uploads/gallery/6889a9d9097cb-191558550.png', NULL),
(162, 18, 'uploads/gallery/6889a9d909d58-518107897.png', NULL),
(163, 18, 'uploads/gallery/6889a9d90a2dc-596220406.png', NULL),
(164, 18, 'uploads/gallery/6889a9d90a7f5-1047314337.png', NULL),
(165, 18, 'uploads/gallery/6889a9d90adcd-1562441128.png', NULL),
(166, 18, 'uploads/gallery/6889a9d90b57f-1599033313.png', NULL),
(167, 18, 'uploads/gallery/6889a9d90be94-1846505302.png', NULL),
(168, 18, 'uploads/gallery/6889a9d90c4b3-2096551958.png', NULL),
(169, 19, 'uploads/gallery/6889ba34858a6-57421188.png', NULL),
(170, 19, 'uploads/gallery/6889ba3485d2f-211539438.png', NULL),
(171, 19, 'uploads/gallery/6889ba3486375-447026113.png', NULL),
(172, 19, 'uploads/gallery/6889ba3486886-586517434.png', NULL),
(173, 19, 'uploads/gallery/6889ba3487c87-598109033.png', NULL),
(174, 19, 'uploads/gallery/6889ba3488441-779253263.png', NULL),
(175, 19, 'uploads/gallery/6889ba3488a24-1288346465.png', NULL),
(176, 19, 'uploads/gallery/6889ba3489b3d-1931442902.png', NULL),
(177, 19, 'uploads/gallery/6889ba348a13a-2023516594.png', NULL),
(178, 19, 'uploads/gallery/6889ba348a723-2060101494.png', NULL),
(179, 20, 'uploads/gallery/6889ba5ef3c15-22640346.png', NULL),
(180, 20, 'uploads/gallery/6889ba5ef4025-362006537.png', NULL),
(181, 20, 'uploads/gallery/6889ba5f004ed-624131916.png', NULL),
(182, 20, 'uploads/gallery/6889ba5f00976-797715393.png', NULL),
(183, 20, 'uploads/gallery/6889ba5f00d56-1198365831.png', NULL),
(184, 20, 'uploads/gallery/6889ba5f012d5-1551293584.png', NULL),
(185, 20, 'uploads/gallery/6889ba5f01861-1615742154.png', NULL),
(186, 20, 'uploads/gallery/6889ba5f0304a-1778834072.png', NULL),
(187, 20, 'uploads/gallery/6889ba5f03669-2027918664.png', NULL),
(188, 20, 'uploads/gallery/6889ba5f04131-2083358239.png', NULL),
(189, 21, 'uploads/gallery/6889ba89387a9-413847865.png', NULL),
(190, 21, 'uploads/gallery/6889ba8938d76-494501343.png', NULL),
(191, 21, 'uploads/gallery/6889ba893928a-514622310.png', NULL),
(192, 21, 'uploads/gallery/6889ba893987b-568749470.png', NULL),
(193, 21, 'uploads/gallery/6889ba8939ecc-802019343.png', NULL),
(194, 21, 'uploads/gallery/6889ba893a731-991901313.png', NULL),
(195, 21, 'uploads/gallery/6889ba893b343-1225336328.png', NULL),
(196, 21, 'uploads/gallery/6889ba893b9bc-1239065368.png', NULL),
(197, 21, 'uploads/gallery/6889ba893bdbe-1343631231.png', NULL),
(198, 21, 'uploads/gallery/6889ba893c1d7-1739637223.png', NULL),
(199, 22, 'uploads/gallery/6889baaabb725-143129902.png', NULL),
(200, 22, 'uploads/gallery/6889baaabbc86-269079593.png', NULL),
(201, 22, 'uploads/gallery/6889baaabc463-412449295.png', NULL),
(202, 22, 'uploads/gallery/6889baaabd0a1-872805767.png', NULL),
(203, 22, 'uploads/gallery/6889baaabd620-1445634230.png', NULL),
(204, 22, 'uploads/gallery/6889baaabdb7f-1795685555.png', NULL),
(205, 22, 'uploads/gallery/6889baaabe188-2050092347.png', NULL),
(206, 23, 'uploads/gallery/6889bad804b5c-32477462.jpg', NULL),
(207, 23, 'uploads/gallery/6889bad805337-245498126.jpg', NULL),
(208, 23, 'uploads/gallery/6889bad8059a3-709310659.jpg', NULL),
(209, 23, 'uploads/gallery/6889bad806536-1344894187.jpg', NULL),
(210, 23, 'uploads/gallery/6889bad8073a4-1440202157.jpg', NULL),
(211, 23, 'uploads/gallery/6889bad807b45-1690292400.jpg', NULL),
(212, 23, 'uploads/gallery/6889bad80816d-1833709514.jpg', NULL),
(213, 23, 'uploads/gallery/6889bad808795-1858265844.jpg', NULL),
(214, 23, 'uploads/gallery/6889bad808a94-1931272931.jpg', NULL),
(215, 23, 'uploads/gallery/6889bad808d44-2052775826.jpg', NULL),
(216, 24, 'uploads/gallery/6889bafeab13f-357663340.jpg', NULL),
(217, 24, 'uploads/gallery/6889bafeabf13-429325535.jpg', NULL),
(218, 24, 'uploads/gallery/6889bafeadeb2-479482735.jpg', NULL),
(219, 24, 'uploads/gallery/6889bafeae42b-540326478.jpg', NULL),
(220, 24, 'uploads/gallery/6889bafeae979-766835446.jpg', NULL),
(221, 24, 'uploads/gallery/6889bafeaefa6-947234693.jpg', NULL),
(222, 24, 'uploads/gallery/6889bafeaf84c-1115041986.jpg', NULL),
(223, 24, 'uploads/gallery/6889bafeb00da-1296162401.jpg', NULL),
(224, 24, 'uploads/gallery/6889bafeb05fc-1807319219.jpg', NULL),
(225, 24, 'uploads/gallery/6889bafeb0fb7-1833499994.jpg', NULL),
(226, 25, 'uploads/gallery/6889bb1f0847b-345113712.jpg', NULL),
(227, 25, 'uploads/gallery/6889bb1f08b99-683060073.jpg', NULL),
(228, 25, 'uploads/gallery/6889bb1f092fa-787297219.jpg', NULL),
(229, 25, 'uploads/gallery/6889bb1f09f7f-844087438.jpg', NULL),
(230, 25, 'uploads/gallery/6889bb1f0a8d4-854763239.jpg', NULL),
(231, 25, 'uploads/gallery/6889bb1f0ad20-1479296147.jpg', NULL),
(232, 25, 'uploads/gallery/6889bb1f0af58-1663888536.jpg', NULL),
(233, 25, 'uploads/gallery/6889bb1f0b150-1754753953.jpg', NULL),
(234, 25, 'uploads/gallery/6889bb1f0b37e-1797748098.jpg', NULL),
(235, 25, 'uploads/gallery/6889bb1f0b58a-2143908719.jpg', NULL),
(236, 26, 'uploads/gallery/6889bb3b5fd54-133736727.jpg', NULL),
(237, 26, 'uploads/gallery/6889bb3b5ffef-396563433.jpg', NULL),
(238, 26, 'uploads/gallery/6889bb3b601e6-550460072.jpg', NULL),
(239, 26, 'uploads/gallery/6889bb3b60425-904548955.jpg', NULL),
(240, 26, 'uploads/gallery/6889bb3b60647-1053713395.jpg', NULL),
(241, 26, 'uploads/gallery/6889bb3b6088d-1135015417.jpg', NULL),
(242, 26, 'uploads/gallery/6889bb3b60b23-1622284186.jpg', NULL),
(243, 26, 'uploads/gallery/6889bb3b60e06-1943637647.jpg', NULL),
(244, 26, 'uploads/gallery/6889bb3b61180-1995640786.jpg', NULL),
(245, 26, 'uploads/gallery/6889bb3b615c8-2020308483.jpg', NULL),
(246, 27, 'uploads/gallery/6889bb5a316fb-273938406.jpg', NULL),
(247, 27, 'uploads/gallery/6889bb5a32383-468318454.jpg', NULL),
(248, 27, 'uploads/gallery/6889bb5a32735-685668860.jpg', NULL),
(249, 27, 'uploads/gallery/6889bb5a32ba7-709495686.jpg', NULL),
(250, 27, 'uploads/gallery/6889bb5a33101-727960383.jpg', NULL),
(251, 27, 'uploads/gallery/6889bb5a33e80-964884994.jpg', NULL),
(252, 27, 'uploads/gallery/6889bb5a34a56-1334483835.jpg', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `photo_albums`
--

CREATE TABLE `photo_albums` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `cover_image_url` varchar(255) NOT NULL,
  `meta_description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `publish_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `photo_albums`
--

INSERT INTO `photo_albums` (`id`, `title`, `slug`, `cover_image_url`, `meta_description`, `created_at`, `publish_at`) VALUES
(2, 'Hijab Pramuka Gabut Abis Tepuk Pramuka part 1', 'hijab-pramuka-gabut-abis-tepuk-pramuka-part-1', 'uploads/gallery/6888925b065da-1077019253.png', NULL, '2025-07-29 09:20:27', '2025-07-29 11:20:27'),
(3, 'Hijab Pramuka Gabut Abis Tepuk Pramuka part 2', 'hijab-pramuka-gabut-abis-tepuk-pramuka-part-2', 'uploads/gallery/688893505a89b-433547739.png', NULL, '2025-07-29 09:24:32', '2025-07-29 11:24:32'),
(4, 'Hijab Bugil Indonesia part 1', 'hijab-bugil-indonesia-part-1', 'uploads/gallery/6888989baa5f7-1670091036.png', NULL, '2025-07-29 09:47:07', '2025-07-29 11:47:07'),
(5, 'Hijab Bugil Indonesia part 2', 'hijab-bugil-indonesia-part-2', 'uploads/gallery/688899484b5ec-1620620918.jpeg', NULL, '2025-07-29 09:50:00', '2025-07-29 11:50:00'),
(6, 'Hijab Bugil Indonesia part 3', 'hijab-bugil-indonesia-part-3', 'uploads/gallery/68889976928c4-139216846.png', NULL, '2025-07-29 09:50:46', '2025-07-29 11:50:46'),
(7, 'Hijab Bugil Indonesia part 4', 'hijab-bugil-indonesia-part-4', 'uploads/gallery/688899d75f122-269709450.jpeg', NULL, '2025-07-29 09:52:23', '2025-07-29 11:52:23'),
(8, 'Hijab Bugil Indonesia part 5', 'hijab-bugil-indonesia-part-5', 'uploads/gallery/68889a2a9647a-190067096.png', NULL, '2025-07-29 09:53:46', '2025-07-29 11:53:46'),
(9, 'Hijab Bugil Indonesia part 6', 'hijab-bugil-indonesia-part-6', 'uploads/gallery/68889a62b9d95-551296546.jpeg', NULL, '2025-07-29 09:54:42', '2025-07-29 11:54:42'),
(10, 'Hijab Bugil Indonesia part 7', 'hijab-bugil-indonesia-part-7', 'uploads/gallery/68889aa1e416e-1026736305.png', NULL, '2025-07-29 09:55:45', '2025-07-29 11:55:45'),
(11, 'Hijab Bugil Indonesia part 8', 'hijab-bugil-indonesia-part-8', 'uploads/gallery/68889ac224a15-1879591313.png', NULL, '2025-07-29 09:56:18', '2025-07-29 11:56:18'),
(12, 'Hijab Bugil Indonesia part 9', 'hijab-bugil-indonesia-part-9', 'uploads/gallery/68889ae99b999-1097282988.png', NULL, '2025-07-29 09:56:57', '2025-07-29 11:56:57'),
(13, 'Hijab Bugil Indonesia part 10', 'hijab-bugil-indonesia-part-10', 'uploads/gallery/68889b0d16448-1939481730.png', NULL, '2025-07-29 09:57:33', '2025-07-29 11:57:33'),
(14, 'Hijab Bugil Indonesia part 11', 'hijab-bugil-indonesia-part-11', 'uploads/gallery/6889a7dd32473-908955134.jpg', NULL, '2025-07-30 05:04:29', '2025-07-30 07:04:29'),
(15, 'Hijab Bugil Indonesia part 12', 'hijab-bugil-indonesia-part-12', 'uploads/gallery/6889a831c25a1-367296140.png', NULL, '2025-07-30 05:05:53', '2025-07-30 07:05:53'),
(16, 'Hijab Bugil Indonesia part 13', 'hijab-bugil-indonesia-part-13', 'uploads/gallery/6889a8625a040-1937128464.png', NULL, '2025-07-30 05:06:42', '2025-07-30 07:06:42'),
(17, 'Hijab Bugil Indonesia part 14', 'hijab-bugil-indonesia-part-14', 'uploads/gallery/6889a9a4107fa-783012022.png', NULL, '2025-07-30 05:12:04', '2025-07-30 07:12:04'),
(18, 'Hijab Bugil Indonesia part 15', 'hijab-bugil-indonesia-part-15', 'uploads/gallery/6889a9cd8db17-2096551958.png', NULL, '2025-07-30 05:12:45', '2025-07-30 07:12:45'),
(19, 'Hijab Bugil Indonesia part 16', 'hijab-bugil-indonesia-part-16', 'uploads/gallery/6889ba294819b-1288346465.png', NULL, '2025-07-30 06:22:33', '2025-07-30 08:22:33'),
(20, 'Hijab Bugil Indonesia part 17', 'hijab-bugil-indonesia-part-17', 'uploads/gallery/6889ba55228ca-1615742154.png', NULL, '2025-07-30 06:23:17', '2025-07-30 08:23:17'),
(21, 'Hijab Bugil Indonesia part 18', 'hijab-bugil-indonesia-part-18', 'uploads/gallery/6889ba7fbe943-494501343.png', NULL, '2025-07-30 06:23:59', '2025-07-30 08:23:59'),
(22, 'Hijab Bugil Indonesia part 19', 'hijab-bugil-indonesia-part-19', 'uploads/gallery/6889baa25ebf1-872805767.png', NULL, '2025-07-30 06:24:34', '2025-07-30 08:24:34'),
(23, 'Indo ABG part 1', 'indo-abg-part-1', 'uploads/gallery/6889bad07b8b5-1858265844.jpg', NULL, '2025-07-30 06:25:20', '2025-07-30 08:25:20'),
(24, 'Indo ABG part 2', 'indo-abg-part-2', 'uploads/gallery/6889baf799c55-1807319219.jpg', NULL, '2025-07-30 06:25:59', '2025-07-30 08:25:59'),
(25, 'Indo ABG part 3', 'indo-abg-part-3', 'uploads/gallery/6889bb166fa1b-1754753953.jpg', NULL, '2025-07-30 06:26:30', '2025-07-30 08:26:30'),
(26, 'Indo ABG part 4', 'indo-abg-part-4', 'uploads/gallery/6889bb34d1ad8-904548955.jpg', NULL, '2025-07-30 06:27:00', '2025-07-30 08:27:00'),
(27, 'Indo ABG part 5', 'indo-abg-part-5', 'uploads/gallery/6889bb5423b6b-685668860.jpg', 'Indo ABG Bugil di Kamar Mandi, Bokep ABG Bugil di Kamar Mandi, Bokep Indo', '2025-07-30 06:27:32', '2025-07-30 08:27:32');

-- --------------------------------------------------------

--
-- Table structure for table `tags`
--

CREATE TABLE `tags` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tags`
--

INSERT INTO `tags` (`id`, `name`, `slug`) VALUES
(1, 'bokep', 'bokep'),
(2, 'indo', 'indo'),
(3, 'viral', 'viral'),
(4, 'terbaru', 'terbaru'),
(5, 'ngentot', 'ngentot'),
(6, 'mahasiswi', 'mahasiswi'),
(7, 'toge', 'toge'),
(8, 'kenyal', 'kenyal'),
(9, 'jambak', 'jambak'),
(10, 'skandal', 'skandal'),
(11, 'binal', 'binal'),
(12, 'pacar', 'pacar'),
(13, 'cantik', 'cantik'),
(14, 'sepong', 'sepong'),
(15, 'toket', 'toket'),
(16, 'wot', 'wot'),
(17, 'ngewe', 'ngewe'),
(18, 'tidur', 'tidur'),
(19, 'jember', 'jember'),
(20, 'ML', 'ml'),
(21, 'orgasme', 'orgasme'),
(22, 'saiko', 'saiko'),
(23, 'jilbab', 'jilbab'),
(24, 'istri', 'istri'),
(25, 'tetangga', 'tetangga'),
(26, 'nadalyne', 'nadalyne'),
(27, 'crot', 'crot'),
(28, 'gangbang', 'gangbang'),
(29, 'chessty', 'chessty'),
(30, 'pipis', 'pipis'),
(31, 'memek', 'memek'),
(32, 'klimaks', 'klimaks'),
(33, 'msbreewc', 'msbreewc'),
(34, 'tante', 'tante'),
(35, 'gigolo', 'gigolo'),
(36, 'doggy', 'doggy'),
(37, 'topeng', 'topeng'),
(38, 'artis', 'artis'),
(39, 'natasha', 'natasha'),
(40, 'wilona', 'wilona'),
(41, 'barat', 'barat'),
(42, 'ashley adams', 'ashley-adams'),
(43, 'masturbasi', 'masturbasi'),
(44, 'diperkosa', 'diperkosa'),
(45, 'brutal', 'brutal'),
(46, 'jilmek', 'jilmek'),
(47, 'hostel', 'hostel'),
(48, 'sextape', 'sextape'),
(49, 'gisha forza', 'gisha-forza'),
(50, 'rusia', 'rusia'),
(51, 'shalina devine', 'shalina-devine'),
(52, 'pijat', 'pijat'),
(53, 'Monique Alexander', 'monique-alexander'),
(54, 'Chanel Preston', 'chanel-preston'),
(55, 'spa', 'spa'),
(56, 'jepang', 'jepang'),
(57, 'milf', 'milf'),
(58, 'Kotone Kuroki', 'kotone-kuroki'),
(59, 'kacamata', 'kacamata'),
(60, 'berondong', 'berondong'),
(61, 'nyepong', 'nyepong'),
(62, 'seksi', 'seksi');

-- --------------------------------------------------------

--
-- Table structure for table `videos`
--

CREATE TABLE `videos` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `embed_code` text NOT NULL,
  `thumbnail_url` varchar(255) NOT NULL,
  `duration` varchar(10) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `publish_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `videos`
--

INSERT INTO `videos` (`id`, `title`, `slug`, `embed_code`, `thumbnail_url`, `duration`, `meta_description`, `created_at`, `publish_at`) VALUES
(2, 'Masha dan Beruang 🏡👧 Top-10 Episode Musim Panas 😋🍒 Koleksi kartun episode terbaik', 'masha-dan-beruang-top-10-episode-musim-panas-koleksi-kartun-episode-terbaik', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/x-HR3vW5XTg?si=hPouhdzWlDi4W9Rx\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-24 10:54:31', '2025-07-27 16:26:27'),
(3, 'Monyet Bon Bon Imut merakit mobil lego dan makan es krim di taman', 'monyet-bon-bon-imut-merakit-mobil-lego-dan-makan-es-krim-di-taman', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/FWU0W0QNt74?si=6TJ8HWb7kqnyAm3U\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-24 13:56:55', '2025-07-27 16:26:27'),
(4, '199Day How To Complete Modern Essential House With Tunnel Swimming Pools', '199day-how-to-complete-modern-essential-house-with-tunnel-swimming-pools', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/l2PtYcdC4fI?si=9P1NMxDhz-ur1kmp\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-24 14:02:12', '2025-07-27 16:26:27'),
(5, 'AKHIRNYA GAME OPEN WORLD UPIN IPIN RILIS! Upin & Ipin Universe', 'akhirnya-game-open-world-upin-ipin-rilis-upin-ipin-universe', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/kNyJPlOdxQs?si=qiFHgxb3par2e5yX\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-24 14:05:02', '2025-07-27 16:26:27'),
(6, 'MIPAN & ZUZUZU Terjebak Di Dalam Restoran Papa Pizza\'s Pizzeria! Bersama Bonni & Jonjon Di Roblox', 'mipan-zuzuzu-terjebak-di-dalam-restoran-papa-pizza-s-pizzeria-bersama-bonni-jonjon-di-roblox', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/Z-T7PWrUKuw?si=tM4nf0JHf78C4dO8\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-24 14:19:32', '2025-07-27 16:26:27'),
(7, 'AKU GACHA JUTAAN RUPIAH UNTUK DAPAT BRAINROT SECRET! Steal a Brainrot', 'aku-gacha-jutaan-rupiah-untuk-dapat-brainrot-secret-steal-a-brainrot', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/ea4u55h1kd4?si=krCLi4kONOPxdN9w\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-24 14:20:38', '2025-07-27 16:26:27'),
(8, 'MEMBUAT PONDOK DI ATAS AIR RAWA & BERPETUALANG 4 HARI 3 MALAM SERTA PANEN PERANGKAP & MANCING TAJUR', 'membuat-pondok-di-atas-air-rawa-berpetualang-4-hari-3-malam-serta-panen-perangkap-mancing-tajur', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/K7pbr7aiE8k?si=X8xtRSfgOpMrPATk\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-24 14:22:19', '2025-07-27 16:26:27'),
(9, 'KOLAM LAMA TAK DIKURAS! MONSTER PENGHUNI KOLAM MAKIN BESAR DAN MENGERIKAN', 'kolam-lama-tak-dikuras-monster-penghuni-kolam-makin-besar-dan-mengerikan', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/5g5arlJ4hgw?si=tG4OxiVAnxbT5UKH\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-24 14:22:55', '2025-07-27 16:26:27'),
(10, '30 day and night journey with my children to catch fish - trap giant fish to sell at the market', '30-day-and-night-journey-with-my-children-to-catch-fish-trap-giant-fish-to-sell-at-the-market', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/cT_w0UVhsPU?si=P0CoTRE0GTYNliYD\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 12:32:32', '2025-07-27 16:26:27'),
(11, 'Tangkap Ikan Tropis Berwarna-warni di Telur Raksasa Berwarna-warni, Discus, Bayi Penyu, Ikan Mas,...', 'tangkap-ikan-tropis-berwarna-warni-di-telur-raksasa-berwarna-warni-discus-bayi-penyu-ikan-mas', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/3xDOIPP42JE?si=-woZdYLY1XAH-zI1\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 12:34:29', '2025-07-27 16:26:27'),
(12, 'Ginger dan Mama Kucing Jadi Pahlawan Kota Gara-gara Balon Udara Buatan Mereka 🎈', 'ginger-dan-mama-kucing-jadi-pahlawan-kota-gara-gara-balon-udara-buatan-mereka', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/9-rgBBW8Ey4?si=ZByVHYVZl8GBQP3-\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 12:35:48', '2025-07-27 16:26:27'),
(13, 'Mama Cat and Kitten Sell Sweet Strawberries Juice to Make Their Dream Water Park Trip Come True! 🍓💦🐾', 'mama-cat-and-kitten-sell-sweet-strawberries-juice-to-make-their-dream-water-park-trip-come-true', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/hGM9N5RCGGA?si=-DWc1OxaZLpW7k89\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 12:36:37', '2025-07-27 16:26:27'),
(14, 'Unboxing ROBOT Xiaomi yang ANJING BANGET!', 'unboxing-robot-xiaomi-yang-anjing-banget', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/VPtU5L7ntx0?si=KI2iKO942ERV1Ak9\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 12:41:10', '2025-07-27 16:26:27'),
(15, 'BANYAK KERANG DI PULAU INI PULANG LANGSUNG BAKAR DAN MAKAN BERSAMA ARTIS LALA WIDI', 'banyak-kerang-di-pulau-ini-pulang-langsung-bakar-dan-makan-bersama-artis-lala-widi', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/1-7GJGWb4wQ?si=Yy7sbDfIvhb7vv5_\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 12:42:29', '2025-07-27 16:26:27'),
(16, 'KERJA DIPABRIK SARDEN MALAH DIMINTA MASAK! 5000 KARYAWAN KENYANG!', 'kerja-dipabrik-sarden-malah-diminta-masak-5000-karyawan-kenyang', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/y4OGnuFXnUc?si=LCS5QzHCKzNpd4Ax\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 12:42:51', '2025-07-27 16:26:27'),
(17, '5 HARI CARI IKAN SAAT AIR SUNGAI SURUT & DAPAT BANYAK TANAMAN LIAR UNTUK DI MASAK😅 #bocahpecicilan', '5-hari-cari-ikan-saat-air-sungai-surut-dapat-banyak-tanaman-liar-untuk-di-masak-bocahpecicilan', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/GV0LYLDKHSo?si=a5PeG0VArqfBY0uZ\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 12:43:18', '2025-07-27 16:26:27'),
(18, 'Warga di Solok Temukan Hewan Langka Kucing Emas, Petugas Damkar Bantu Evakuasi #iNewsPagi 22/12', 'warga-di-solok-temukan-hewan-langka-kucing-emas-petugas-damkar-bantu-evakuasi-inewspagi-22-12', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/4vbyfqYwOiw?si=HKlV9gXNuTXrqlz1\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:51:06', '2025-07-27 16:26:27'),
(19, 'NASI LIWET IKAN GORENG MUJAIR HASIL ALAM', 'nasi-liwet-ikan-goreng-mujair-hasil-alam', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/BIFhOtQz_gg?si=Eha0E5pMudquwb_v\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:51:36', '2025-07-27 16:26:27'),
(20, 'Jepang - Kasih Makan Kucing', 'jepang-kasih-makan-kucing', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/GMvLopaIdhk?si=xEp3GxxyirRnhSEZ\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:52:08', '2025-07-27 16:26:00'),
(21, 'Viral -  PERTAMA KALI MUKBANG SEAFOOD LANGKA HARGA 5.000.000 !', 'viral-pertama-kali-mukbang-seafood-langka-harga-5-000-000', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/B1tyHzZPQhg?si=kVjBEH8qD8pIDdqv\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:52:35', '2025-07-27 16:26:00'),
(22, 'Barat - BELI GURITA BUAT AQUARIUM AIR LAUT AKU! INI ADALAH HEWAN TERPINTAR DI AQUARIUM AKU!', 'barat-beli-gurita-buat-aquarium-air-laut-aku-ini-adalah-hewan-terpintar-di-aquarium-aku', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/SZepcqQhJKY?si=934r9ScGOJKtgPZj\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:53:54', '2025-07-27 16:26:00'),
(23, 'Indo - ALSHAD BAWA HARIMAU KE RUMAH FADIL JAIDI ! PAK MUH KETAKUTAN !!', 'indo-alshad-bawa-harimau-ke-rumah-fadil-jaidi-pak-muh-ketakutan', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/kRw5v73QLa8?si=Kh_WlwbYb1zwkNXV\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:54:39', '2025-07-27 16:26:00'),
(24, 'Jepang - HADIAH ANNIV 5 | SERIUSAN INI PAK HARTONO...? HADIAHIN PULUHAN IKAN JUARANYA + KAYU RATUSAN TAHUN..!', 'jepang-hadiah-anniv-5-seriusan-ini-pak-hartono-hadiahin-puluhan-ikan-juaranya-kayu-ratusan-tahun', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/7oGH9k3vDJo?si=vn5Gc6WzriQWfwzV\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:55:11', '2025-07-27 16:26:00'),
(25, 'Viral - BIBIR GUE JONTOR MAKAN IKAN LAUT PEDAS ROSA MELDIANTI ! INI MAH CABE DI-IKANIN ! - PEDAS HANYA ILUSI', 'viral-bibir-gue-jontor-makan-ikan-laut-pedas-rosa-meldianti-ini-mah-cabe-di-ikanin-pedas-hanya-ilusi', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/R6wM5Lv3efQ?si=RyiftGEsYt3qGFkt\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:55:36', '2025-07-27 16:26:00'),
(26, 'Barat - FLAMINGO INI BISA PUP BENERAN?! | GOTTA GO FLAMINGO LITTLE LIVE PETS REVIEW & UNBOXING', 'barat-flamingo-ini-bisa-pup-beneran-gotta-go-flamingo-little-live-pets-review-unboxing', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/nyiBlB2ttgY?si=IKpmL1T-X3HOSodz\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:58:45', '2025-07-27 16:26:00'),
(27, 'Indo - PIHAK TOM LEMBONG JELAS DIUNTUNGKAN‼️PADA NGEH GAK⁉️ - FERRY IRWANDI', 'indo-pihak-tom-lembong-jelas-diuntungkan-pada-ngeh-gak-ferry-irwandi', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/aYLSEvqEtRM?si=MlF1BYvieuxrMqfq\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:59:14', '2025-07-27 16:26:00'),
(28, 'Jepang - DRAMA P3R4MP0K4N S4D1S DI PADANG TERBONGKAR ! PONAKAN KORBAN P3L4KUNY4..!!!', 'jepang-drama-p3r4mp0k4n-s4d1s-di-padang-terbongkar-ponakan-korban-p3l4kuny4', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/WQ8_IqtiO7I?si=HLnv6qq7_Sd2ggUg\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 13:59:43', '2025-07-27 16:26:00'),
(29, 'Viral - 10 Hari berburu sidat monster-spearfishing & jaring ikan bareng EXBEN keliling Indonesia!🇮🇩 #KOOKIKO', 'viral-10-hari-berburu-sidat-monster-spearfishing-jaring-ikan-bareng-exben-keliling-indonesia-kookiko', '<iframe width=\"560\" height=\"315\" src=\"https://www.youtube.com/embed/5u-thjiW374?si=e-mFzxeUNNwedc5J\" title=\"YouTube video player\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" referrerpolicy=\"strict-origin-when-cross-origin\" allowfullscreen></iframe>', 'https://placehold.co/600x400', '02:00', NULL, '2025-07-25 14:00:12', '2025-07-27 16:26:00'),
(30, 'Ngentot Mahasiswi Toge Kenyal Sambil Jambak', 'ngentot-mahasiswi-toge-kenyal-sambil-jambak', '<iframe src=\"https://streamtape.com/e/wOarkr7OGOCJXdQ/ngentot_mahasiswi_toge_kenyal_sambil_jambak.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>', 'uploads/videos/6889eddebaf2a-image.png', '02:01', NULL, '2025-07-30 08:54:23', '2025-07-30 10:54:00'),
(31, 'Skandal Bokep Angelina Mahasiswi Binal FULL', 'skandal-bokep-angelina-mahasiswi-binal-full', '<iframe src=\"https://streamtape.com/e/vQ9deYgDmbiL9W/skandal_bokep_angelina_mahasiswi_binal_full.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6889f16233d9a-thumb - skandal bokep angelina mahasiswi binal full.png', '02:00', NULL, '2025-07-30 10:18:10', '2025-07-30 12:18:00'),
(32, 'Pacar Cantik Lagi Asik Nyepong', 'pacar-cantik-lagi-asik-nyepong', '<iframe src=\"https://streamtape.com/e/jkl8xeb0Q8SzXzD/Pacar_cantik_lagi_asik_nyepong.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6889f27aad6dc-thumb - Pacar cantik lagi asik nyepong.png', '01:18', NULL, '2025-07-30 10:22:50', '2025-07-30 12:22:00'),
(33, 'Toket Gede Aylysa Pamer Susunya Eksis Abis', 'toket-gede-aylysa-pamer-susunya-eksis-abis', '<iframe src=\"https://streamtape.com/e/4veVKo79x6sKwdG/si_toket_gede_aylysa_pamer_susunya_eksis_abis.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6889f3695ec77-thumb - si toket gede aylysa pamer susunya eksis abis.png', '01:38', NULL, '2025-07-30 10:26:49', '2025-07-30 12:26:00'),
(34, 'Cewenya Doyan Ngewe WOT part 1', 'cewenya-doyan-ngewe-wot-part-1', '<iframe src=\"https://streamtape.com/e/dKrgQ6YX6KfkyVR/cewenya_doyan_ngewe_wot_part_1.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6889f4517d79d-thumb - cewenya doyan ngewe wot part 1.png', '02:20', NULL, '2025-07-30 10:30:41', '2025-07-30 12:30:00'),
(35, 'Mahasiswi Cewenya Doyan Sex Wot Cowonya Tidur 2', 'mahasiswi-cewenya-doyan-sex-wot-cowonya-tidur-2', '<iframe src=\"https://streamtape.com/e/1Bdj7yVjMZhe2Mb/Mahasiswi_Cewenya_Doyan_Sex_Wot_Cowo_Nya_Tidur_2_%5Buvh1%5D.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6889fc5854cab-thumb - Mahasiswi_Cewenya_Doyan_Sex_Wot_Cowo_Nya_Tidur_2_.png', '02:20', NULL, '2025-07-30 11:04:56', '2025-07-30 13:04:00'),
(36, 'Mahasiswi Jember Bergoyang', 'mahasiswi-jember-bergoyang', '<iframe src=\"https://streamtape.com/e/RXjq1a8ARgidAxe/Mahasiswi_Jember_Bergoyang_%5Bsmyp%5D.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6889fd05c8fca-thumb - 7 Mahasiswi_Jember_Bergoyang_[smyp].png', '07:51', NULL, '2025-07-30 11:07:49', '2025-07-30 13:07:00'),
(37, 'Mahasiswi Jember Bergoyang Part 2', 'mahasiswi-jember-bergoyang-part-2', '<iframe src=\"https://streamtape.com/e/jgjj26OjojuD60/Mahasiswi_Jember_Bergoyang_Part_2_%5Bektx%5D.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/688b344f8a04b-thumb - 8 Mahasiswi_Jember_Bergoyang_Part_2_[ektx].png', '01:32', NULL, '2025-07-31 09:15:59', '2025-07-31 11:15:00'),
(38, 'Mahasiswi Laura Akhirnya ML', 'mahasiswi-laura-akhirnya-ml', '<iframe src=\"https://streamtape.com/e/3DyZXr0V0DFd70X/Mahasiswi_Laura_Akhirnya_Ml_%5Benjp%5D.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/688b35b1ac9f0-thumb - 9 Mahasiswi_Laura_Akhirnya_Ml_[enjp].png', '07:57', NULL, '2025-07-31 09:21:53', '2025-07-31 11:21:00'),
(39, 'Mahasiswi Laura Akhirnya ML Part 2', 'mahasiswi-laura-akhirnya-ml-part-2', '<iframe src=\"https://streamtape.com/e/OkyJD3arv6TZ0Re/Mahasiswi_Laura_Akhirnya_Ml_Part_2_%5Bm5vh%5D.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/688b3667b1ba1-thumb - 10 Mahasiswi_Laura_Akhirnya_Ml_Part_2_[m5vh].png', '03:12', NULL, '2025-07-31 09:24:55', '2025-07-31 11:24:00'),
(40, 'Saiko Ngentot Seneng Banget Dia Orgasme di Lihat 2 Ribu Orang Viewer', 'saiko-ngentot-seneng-banget-dia-orgasme-di-lihat-2-ribu-orang-viewer', '<iframe src=\"https://streamtape.com/e/wJVYvMoal4CJmvM/11_Saiko_Ngentot_Seneng_Banget_Dia_Orgasme_Di_Lihat_2_Ribu_Orang_Viewer.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/688b6fcab7a27-thumb - Saiko Ngentot Seneng Banget Dia Orgasme Di Lihat 2 Ribu Orang Viewer.png', '34:49', NULL, '2025-07-31 13:29:46', '2025-07-31 15:29:46'),
(41, 'Drama Ngewe Diam-Diam Dengan Istri Tetangga Jilbab Nadalyne Dibalik Pintu', 'drama-ngewe-diam-diam-dengan-istri-tetangga-jilbab-nadalyne-dibalik-pintu', '<iframe src=\"https://streamtape.com/e/A2yXvoqLgmTvxl/12_Drama_Ngewe_Diam-Diam_Dengan_Istri_Tetangga_Jilbab_Nadalyne_Dibalik_Pintu.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/688b70ad47714-thumb - 12 Drama Ngewe Diam-Diam Dengan Istri Tetangga Jilbab Nadalyne Dibalik Pintu.png', '11:09', NULL, '2025-07-31 13:33:33', '2025-07-31 15:33:33'),
(42, 'Jilbab Binal Seneng Banget Kalo Ditembak Pejuh', 'jilbab-binal-seneng-banget-kalo-ditembak-pejuh', '<iframe src=\"https://streamtape.com/e/jv4O63BR0xSzwO7/13_Jilbab_Binal_Seneng_Banget_Kalo_Ditembak_Pejuh.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/688b71916b5f1-thumb - 13 Jilbab Binal Seneng Banget Kalo Ditembak Pejuh.png', '06:58', NULL, '2025-07-31 13:37:21', '2025-07-31 15:37:21'),
(43, 'Liatin Aku Diewe Aja Sayang', 'liatin-aku-diewe-aja-sayang', '<iframe src=\"https://streamtape.com/e/ywRMAoYbJKh1LL3/14_Liatin_Aku_Diewe_Aja_Sayang%21%21.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/688b72562cbb9-thumb - 14 Liatin Aku Diewe Aja Sayang!!.png', '04:34', NULL, '2025-07-31 13:40:38', '2025-07-31 15:40:38'),
(44, 'Salmaalea Crot Dalem Memek Bilang Kok Dikit Banget Gak Kerasa', 'salmaalea-crot-dalem-memek-bilang-kok-dikit-banget-gak-kerasa', '<iframe src=\"https://streamtape.com/e/e4rOWOOdRjHYW1d/15_Salmaalea_Crot_Dalem_Memek_Bilang_Kok_Dikit_Banget_Gak_Kerasa.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/688b73793f068-thumb - 15 Salmaalea Crot Dalem Memek Bilang Kok Dikit Banget Gak Kerasa.png', '09:37', NULL, '2025-07-31 13:45:29', '2025-07-31 15:45:29'),
(45, 'Pak RT Minta Jatah Kepada Warga Baru', 'pak-rt-minta-jatah-kepada-warga-baru', '<iframe src=\"https://streamtape.com/e/zVjQeXbrv8Soyd/16_Pak_RT_Minta_Jatah_Kepada_Warga_Baru.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/68903f1820aac-thumb - 16 Pak RT Minta Jatah Kepada Warga Baru.png', '10:35', NULL, '2025-08-04 05:03:20', '2025-08-04 07:03:20'),
(46, 'Chessty Kebiasaan Pas Dientot Malah Pipis Memeknya', 'chessty-kebiasaan-pas-dientot-malah-pipis-memeknya', '<iframe src=\"https://streamtape.com/e/gaMBz06dalhqjYK/17_Chessty_Kebiasaan_Pas_Dientot_Malah_Pipis_Memeknya.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/68904032be7f3-thumb - 17 Chessty Kebiasaan Pas Dientot Malah Pipis Memeknya.png', '11:48', NULL, '2025-08-04 05:08:02', '2025-08-04 07:08:02'),
(47, 'Percakapan Ngewe Cewek Cantik Dan Cowok Ganteng Sampai Klimaks Keduanya', 'percakapan-ngewe-cewek-cantik-dan-cowok-ganteng-sampai-klimaks-keduanya', '<iframe src=\"https://streamtape.com/e/KWqBgvR4eWT0kMb/18_Percakapan_Ngewe_Cewek_Cantik_Dan_Cowok_Ganteng_Sampai_Klimaks_Keduanya.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6890415959ef1-thumb - 18 Percakapan Ngewe Cewek Cantik Dan Cowok Ganteng Sampai Klimaks Keduanya.png', '14:35', NULL, '2025-08-04 05:12:57', '2025-08-04 07:12:57'),
(48, 'Msbreewc Nyangkut di Mesin Cuci', 'msbreewc-nyangkut-di-mesin-cuci', '<iframe src=\"https://streamtape.com/e/xlaWxZd0eqHkYaO/19_Msbreewc_Nyangkut_Di_Mesin_Cuci.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6890425e5deec-thumb - 19_Msbreewc_Nyangkut_Di_Mesin_Cuci.png', '15:29', NULL, '2025-08-04 05:17:18', '2025-08-04 07:17:18'),
(49, 'Tante Viee Sewa Pemuda Gigolo Untuk Memuaskannya', 'tante-viee-sewa-pemuda-gigolo-untuk-memuaskannya', '<iframe src=\"https://streamtape.com/e/JvdjjZQaMlFj0L6/20_Tante_Viee_Sewa_Pemuda_Gigolo_Untuk_Memuaskannya.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/68904342f0358-thumb - 20 Tante Viee Sewa Pemuda Gigolo Untuk Memuaskannya.png', '05:07', NULL, '2025-08-04 05:21:06', '2025-08-04 07:21:06'),
(51, 'Ditusuk Dari Belakang Sampai Crot', 'ditusuk-dari-belakang-sampai-crot', '<iframe src=\"https://streamtape.com/e/Pw1Qa4RePjI0q1p/21_Ditusuk_Dari_Belakang_-_Kingbokep.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891943196d64-thumb - 21 Ditusuk Dari Belakang - Kingbokep.png', '12:53', NULL, '2025-08-05 05:18:41', '2025-08-05 07:18:41'),
(52, 'Mirip Natasha Wilona (REVA Anak Jalanan)', 'mirip-natasha-wilona-reva-anak-jalanan', '<iframe src=\"https://streamtape.com/e/1Jlge3OaLPce4Oe/22_Mirip_Natasha_Wilona_REVA_Anak_Jalanan_-_Kingbokep.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/689194ee551a3-thumb - 22 Mirip Natasha Wilona REVA Anak Jalanan.png', '09:02', NULL, '2025-08-05 05:21:50', '2025-08-05 07:21:50'),
(53, 'Ashley Adams Kegep Masturbasi Langsung Diperkosa', 'ashley-adams-kegep-masturbasi-langsung-diperkosa', '<iframe src=\"https://streamtape.com/e/27XQZ8gLqQuZggY/1_Ashley_Adams_Kegep_Masturbasi_Langsung_Diperkosa.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891973d26572-thumb - 1 Ashley Adams Kegep Masturbasi Langsung Diperkosa.png', '13:11', NULL, '2025-08-05 05:31:41', '2025-08-05 07:31:41'),
(54, 'Mba Bule Diewe Brutal', 'mba-bule-diewe-brutal', '<iframe src=\"https://streamtape.com/e/lAKB0QxlR0t7Kyr/2_Mba_Bule_Diewe_Brutal.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/68919e2c50995-thumb - 2 Mba Bule Diewe Brutal.png', '01:20', NULL, '2025-08-05 06:01:16', '2025-08-05 08:01:16'),
(55, 'Dijilat Abis Itu Diewe Sampe Klimaks Terus Ngecrot', 'dijilat-abis-itu-diewe-sampe-klimaks-terus-ngecrot', '<iframe src=\"https://streamtape.com/e/mkBdxeKp6ehbgPA/3_Dijilat_Abis_Itu_Diewe_Sampe_Klimaks_Terus_Ngecrot.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/68919edf19499-thumb - 3 Dijilat Abis Itu Diewe Sampe Klimaks Terus Ngecrot.png', '12:22', NULL, '2025-08-05 06:04:15', '2025-08-05 08:04:15'),
(56, 'Lagi Ngewe di Hostel Direkam Sama Orang Lain', 'lagi-ngewe-di-hostel-direkam-sama-orang-lain', '<iframe src=\"https://streamtape.com/e/arjgzmz2g4SxDaP/4_Lagi_Ngewe_Di_Hostel_Direkam_Sama_Orang_Lain.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/68919f323126a-thumb - 4 Lagi Ngewe Di Hostel Direkam Sama Orang Lain.png', '16:06', NULL, '2025-08-05 06:05:38', '2025-08-05 08:05:38'),
(57, 'Cewek Rusia Gisha Forza Dimasukin Peler Raksasa', 'cewek-rusia-gisha-forza-dimasukin-peler-raksasa', '<iframe src=\"https://streamtape.com/e/PWGQ6d06LAF0zlb/5_Cewek_Rusia_Gisha_Forza_Dimasukkin_Peler_Raksasa.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/68919f8316bc0-thumb - 5 Cewek Rusia Gisha Forza Dimasukkin Peler Raksasa.png', '06:15', NULL, '2025-08-05 06:06:59', '2025-08-05 08:06:59'),
(58, 'Shalina Devine Buka Jasa Terapi Kontol', 'shalina-devine-buka-jasa-terapi-kontol', '<iframe src=\"https://streamtape.com/e/BeJwAzoB24HyePA/6_Shalina_Devine_Buka_Jasa_Terapi_Kontol.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/68919fd37e1b8-thumb - 6 Shalina Devine Buka Jasa Terapi Kontol.png', '10:34', NULL, '2025-08-05 06:08:19', '2025-08-05 08:08:19'),
(59, 'Tante Girang Monique Alexander dan Chanel Preston Nyobain Perawatan Khusus di SPA', 'tante-girang-monique-alexander-dan-chanel-preston-nyobain-perawatan-khusus-di-spa', '<iframe src=\"https://streamtape.com/e/kP0GjA9PRGtOkbB/7_Tante_Girang_Monique_Alexander_%26_Chanel_Preston_Nyobain_Perawatan_Khusus_di_SPA.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891a04e96610-thumb - 7 Tante Girang Monique Alexander & Chanel Preston Nyobain Perawatan Khusus di SPA.png', '11:12', NULL, '2025-08-05 06:10:22', '2025-08-05 08:10:22'),
(60, 'MILF Jepang Gempal Kotone Kuroki - Kisah Pertama yang Panas dan Penuh Gairah', 'milf-jepang-gempal-kotone-kuroki-kisah-pertama-yang-panas-dan-penuh-gairah', '<iframe src=\"https://streamtape.com/e/pr4mDYaMyPcr4lV/1_MILF_Jepang_Gempal_Kotone_Kuroki-_Kisah_Pertama_yang_Panas_dan_Penuh_Gairah.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891a3ba70d5e-thumb - 1 MILF Jepang Gempal Kotone Kuroki- Kisah Pertama yang Panas dan Penuh Gairah.png', '12:05', NULL, '2025-08-05 06:24:47', '2025-08-05 08:24:00'),
(61, 'Si Seksi Kacamata Nyobain Kontol Bule', 'si-seksi-kacamata-nyobain-kontol-bule', '<iframe src=\"https://streamtape.com/e/1a3JZYlGe3SeqZM/2_Si_Seksi_Kacamata_Nyobain_Kontol_Bule.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891da5ed9bab-thumb - 2 Si Seksi Kacamata Nyobain Kontol Bule.png', '11:04', NULL, '2025-08-05 10:18:06', '2025-08-05 12:18:06'),
(62, 'Adeknya Si Mayu Dibolak Balik', 'adeknya-si-mayu-dibolak-balik', '<iframe src=\"https://streamtape.com/e/4zL8OpkqdptKMo7/3_Adeknya_Si_Mayu_Dibolak_Balik.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891dab51e95b-thumb - 3 Adeknya Si Mayu Dibolak Balik.png', '1:25:41', NULL, '2025-08-05 10:19:33', '2025-08-05 12:19:33'),
(63, 'Si Tante Nyepong Berondong Sampe Puas', 'si-tante-nyepong-berondong-sampe-puas', '<iframe src=\"https://streamtape.com/e/8VKjpGjwXvUov3V/4_Si_Tante_Nyepong_Berondong_Sampe_Puas.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891db8fb066e-thumb - 4 Si Tante Nyepong Berondong Sampe Puas.png', '12:06', NULL, '2025-08-05 10:23:11', '2025-08-05 12:23:11'),
(64, 'Nolongin Kakek Bukannya Digaji Malah Dipake', 'nolongin-kakek-bukannya-digaji-malah-dipake', '<iframe src=\"https://streamtape.com/e/lDmBJamKBZU788X/5_Nolongin_Kakek_Bukannya_Digaji_Malah_Dipake.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891dbd38a41e-thumb - 5 Nolongin Kakek Bukannya Digaji Malah Dipake.png', '35:27', NULL, '2025-08-05 10:24:19', '2025-08-05 12:24:19'),
(65, 'Ni Abang Abangan Tinggal Bareng 100 Cewek', 'ni-abang-abangan-tinggal-bareng-100-cewek', '<iframe src=\"https://streamtape.com/e/GAzpKkg112tZow/6_Ni_Abang_Abangan_Tinggal_Bareng_100_Cewek.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891dc2c58f62-thumb - 6 Ni Abang Abangan Tinggal Bareng 100 Cewek.png', '05:07', NULL, '2025-08-05 10:25:48', '2025-08-05 12:25:48'),
(66, 'Cewe Seksi Dipake Paksa', 'cewe-seksi-dipake-paksa', '<iframe src=\"https://streamtape.com/e/zMJZkaDwPGIoAk/7_Cewe_Seksi_Dipake_Paksa.mp4\" width=\"800\" height=\"600\" allowfullscreen allowtransparency allow=\"autoplay\" scrolling=\"no\" frameborder=\"0\"></iframe>\r\n', 'uploads/videos/6891dc75f02bb-thumb - 7 Cewe Seksi Dipake Paksa.png', '40:35', 'Bokep Jepang Cewe Jepang Seksi Dipake Paksa', '2025-08-05 10:27:01', '2025-08-05 12:27:00');

-- --------------------------------------------------------

--
-- Table structure for table `video_categories`
--

CREATE TABLE `video_categories` (
  `video_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `video_categories`
--

INSERT INTO `video_categories` (`video_id`, `category_id`) VALUES
(30, 1),
(31, 1),
(32, 1),
(33, 1),
(34, 1),
(35, 1),
(36, 1),
(37, 1),
(38, 1),
(39, 1),
(40, 1),
(41, 1),
(41, 2),
(42, 1),
(42, 2),
(43, 1),
(43, 2),
(44, 1),
(45, 1),
(46, 1),
(47, 1),
(48, 1),
(49, 1),
(51, 1),
(52, 1),
(53, 4),
(54, 4),
(55, 4),
(56, 4),
(57, 4),
(58, 4),
(59, 4),
(60, 3),
(61, 3),
(62, 3),
(63, 3),
(64, 3),
(65, 3),
(66, 3);

-- --------------------------------------------------------

--
-- Table structure for table `video_tags`
--

CREATE TABLE `video_tags` (
  `video_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `video_tags`
--

INSERT INTO `video_tags` (`video_id`, `tag_id`) VALUES
(2, 1),
(2, 2),
(2, 3),
(2, 4),
(3, 1),
(3, 2),
(3, 3),
(3, 4),
(4, 1),
(4, 2),
(4, 3),
(4, 4),
(5, 1),
(5, 2),
(5, 3),
(5, 4),
(6, 1),
(6, 2),
(6, 3),
(6, 4),
(7, 1),
(7, 2),
(7, 3),
(7, 4),
(8, 1),
(8, 2),
(8, 3),
(8, 4),
(9, 1),
(9, 2),
(9, 3),
(9, 4),
(10, 1),
(10, 2),
(10, 3),
(10, 4),
(11, 1),
(11, 2),
(11, 3),
(11, 4),
(12, 1),
(12, 2),
(12, 3),
(12, 4),
(13, 1),
(13, 2),
(13, 3),
(13, 4),
(14, 1),
(14, 2),
(14, 3),
(14, 4),
(15, 1),
(15, 2),
(15, 3),
(15, 4),
(16, 1),
(16, 2),
(16, 3),
(16, 4),
(17, 1),
(17, 2),
(17, 3),
(17, 4),
(18, 1),
(18, 2),
(18, 3),
(18, 4),
(19, 1),
(19, 2),
(19, 3),
(19, 4),
(20, 1),
(20, 2),
(20, 3),
(20, 4),
(21, 1),
(21, 2),
(21, 3),
(21, 4),
(22, 1),
(22, 2),
(22, 3),
(22, 4),
(23, 1),
(23, 2),
(23, 3),
(23, 4),
(24, 1),
(24, 2),
(24, 3),
(24, 4),
(25, 1),
(25, 2),
(25, 3),
(25, 4),
(26, 1),
(26, 2),
(26, 3),
(26, 4),
(27, 1),
(27, 2),
(27, 3),
(27, 4),
(28, 1),
(28, 2),
(28, 3),
(28, 4),
(29, 1),
(29, 2),
(29, 3),
(29, 4),
(30, 1),
(30, 2),
(30, 3),
(30, 4),
(30, 5),
(30, 6),
(30, 7),
(30, 8),
(30, 9),
(31, 1),
(31, 2),
(31, 3),
(31, 4),
(31, 6),
(31, 10),
(31, 11),
(32, 1),
(32, 2),
(32, 3),
(32, 4),
(32, 12),
(32, 13),
(32, 14),
(33, 1),
(33, 2),
(33, 3),
(33, 4),
(33, 15),
(34, 1),
(34, 2),
(34, 3),
(34, 4),
(34, 16),
(34, 17),
(35, 1),
(35, 2),
(35, 3),
(35, 4),
(35, 6),
(35, 16),
(35, 18),
(36, 1),
(36, 2),
(36, 3),
(36, 4),
(36, 6),
(36, 19),
(37, 1),
(37, 2),
(37, 3),
(37, 4),
(37, 6),
(37, 19),
(38, 1),
(38, 2),
(38, 3),
(38, 4),
(38, 6),
(38, 20),
(39, 1),
(39, 2),
(39, 3),
(39, 4),
(39, 6),
(39, 20),
(40, 1),
(40, 2),
(40, 3),
(40, 4),
(40, 5),
(40, 21),
(40, 22),
(41, 1),
(41, 2),
(41, 3),
(41, 4),
(41, 17),
(41, 23),
(41, 24),
(41, 25),
(41, 26),
(42, 1),
(42, 2),
(42, 3),
(42, 4),
(42, 11),
(42, 23),
(42, 27),
(43, 1),
(43, 2),
(43, 3),
(43, 4),
(43, 23),
(43, 28),
(44, 1),
(44, 2),
(44, 3),
(44, 4),
(44, 27),
(45, 1),
(45, 2),
(45, 3),
(45, 4),
(46, 1),
(46, 2),
(46, 3),
(46, 4),
(46, 5),
(46, 29),
(46, 30),
(46, 31),
(47, 1),
(47, 2),
(47, 3),
(47, 4),
(47, 5),
(47, 13),
(47, 17),
(47, 21),
(47, 32),
(48, 1),
(48, 2),
(48, 3),
(48, 4),
(48, 33),
(49, 1),
(49, 2),
(49, 3),
(49, 4),
(49, 34),
(49, 35),
(51, 1),
(51, 2),
(51, 3),
(51, 4),
(51, 27),
(51, 36),
(51, 37),
(52, 1),
(52, 2),
(52, 3),
(52, 4),
(52, 38),
(52, 39),
(52, 40),
(53, 1),
(53, 3),
(53, 4),
(53, 41),
(53, 42),
(53, 43),
(53, 44),
(54, 1),
(54, 3),
(54, 4),
(54, 41),
(54, 45),
(55, 1),
(55, 3),
(55, 4),
(55, 21),
(55, 27),
(55, 32),
(55, 41),
(55, 46),
(56, 1),
(56, 3),
(56, 4),
(56, 41),
(56, 47),
(56, 48),
(57, 1),
(57, 3),
(57, 4),
(57, 41),
(57, 49),
(57, 50),
(58, 1),
(58, 3),
(58, 4),
(58, 41),
(58, 51),
(58, 52),
(59, 1),
(59, 3),
(59, 4),
(59, 41),
(59, 52),
(59, 53),
(59, 54),
(59, 55),
(60, 1),
(60, 3),
(60, 4),
(60, 56),
(60, 57),
(60, 58),
(61, 1),
(61, 3),
(61, 4),
(61, 56),
(61, 59),
(62, 1),
(62, 3),
(62, 4),
(62, 56),
(63, 1),
(63, 3),
(63, 4),
(63, 34),
(63, 56),
(63, 60),
(63, 61),
(64, 1),
(64, 3),
(64, 4),
(64, 56),
(65, 1),
(65, 3),
(65, 4),
(65, 28),
(65, 56),
(66, 1),
(66, 3),
(66, 4),
(66, 56),
(66, 62);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `album_id` (`album_id`);

--
-- Indexes for table `photo_albums`
--
ALTER TABLE `photo_albums`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `publish_at` (`publish_at`);

--
-- Indexes for table `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `videos`
--
ALTER TABLE `videos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `publish_at` (`publish_at`);

--
-- Indexes for table `video_categories`
--
ALTER TABLE `video_categories`
  ADD PRIMARY KEY (`video_id`,`category_id`);

--
-- Indexes for table `video_tags`
--
ALTER TABLE `video_tags`
  ADD PRIMARY KEY (`video_id`,`tag_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `photos`
--
ALTER TABLE `photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=253;

--
-- AUTO_INCREMENT for table `photo_albums`
--
ALTER TABLE `photo_albums`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `tags`
--
ALTER TABLE `tags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `videos`
--
ALTER TABLE `videos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
