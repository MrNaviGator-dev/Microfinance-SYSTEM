-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 01, 2025 at 02:08 AM
-- Server version: 10.4.22-MariaDB
-- PHP Version: 7.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `2025`
--

-- --------------------------------------------------------

--
-- Table structure for table `about_us_mission`
--

CREATE TABLE `about_us_mission` (
  `id` int(11) NOT NULL,
  `mission` text NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `about_us_mission`
--

INSERT INTO `about_us_mission` (`id`, `mission`, `last_updated`) VALUES
(1, 'To empower individuals and businesses by providing accessible and reliable loan services tailored to their needs.', '2025-05-08 13:35:04');

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `fname` varchar(70) NOT NULL,
  `lname` varchar(60) NOT NULL,
  `phoneNumber` varchar(15) NOT NULL,
  `email` varchar(255) NOT NULL,
  `gender` varchar(25) NOT NULL,
  `position` varchar(18) NOT NULL,
  `region` varchar(30) NOT NULL,
  `district` varchar(30) NOT NULL,
  `street` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `fname`, `lname`, `phoneNumber`, `email`, `gender`, `position`, `region`, `district`, `street`, `password`) VALUES
(8, 'Godfrey', 'Boniface', '+255716294829', 'godfreyboniface11@gmail.com', 'Male', 'manager', 'Mbeya', 'mbeya urban', 'Mbeya', '$2y$10$OySTdIfadompXkQBKEtYvud870uony9tjxHm6c3r7/NX/OiwRELjy');

-- --------------------------------------------------------

--
-- Table structure for table `clients1`
--

CREATE TABLE `clients1` (
  `Id` int(11) NOT NULL,
  `fname` varchar(50) NOT NULL,
  `mname` varchar(30) NOT NULL,
  `surname` varchar(50) NOT NULL,
  `phoneNumber` varchar(15) NOT NULL,
  `DOB` date NOT NULL,
  `email` varchar(255) NOT NULL,
  `gender` varchar(20) NOT NULL,
  `region` varchar(55) NOT NULL,
  `district` varchar(55) NOT NULL,
  `street` varchar(55) NOT NULL,
  `admin_remarks` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `clients1`
--

INSERT INTO `clients1` (`Id`, `fname`, `mname`, `surname`, `phoneNumber`, `DOB`, `email`, `gender`, `region`, `district`, `street`, `admin_remarks`, `status`, `created_at`) VALUES
(47, 'Alex', 'Silvester', 'Chalamila', '0716294829', '2004-10-12', 'alexchalamila@gmail.com', 'Male', 'Songwe', 'Tunduma', 'Mpemba', 'Good, welcome to our offices for further steps', 'Approved', '2025-05-18 21:23:50'),
(48, 'Anna', 'J', 'Hamisi', '0778129215', '2002-10-14', 'annahamisi@gmail.com', 'Female', 'Kilimanjaro', 'Same', 'Boma', 'Good, welcome to our offices for further steps', 'Approved', '2025-05-18 21:23:50'),
(49, 'Godfrey', 'B', 'Boniface', '0697604454', '2015-10-06', 'godfrey22@gmail.com', 'Male', 'Arusha', 'Arusha City', 'Mianzini', 'Good, welcome to our offices for further steps', 'Approved', '2025-05-18 21:23:50'),
(50, 'Amani', 'J', 'Moshi', '0612930220', '2002-11-11', 'amanimoshi1@gmail.com', 'Male', 'Dar es Salaam', 'Kinondoni', 'Kinondoni', 'Dear, Amani J Moshi reveal your attachment and try again to apply.', 'Rejected', '2025-05-18 21:23:50'),
(51, 'Jackline', 'M', 'Matemu', '0628993388', '2000-02-15', 'jacklinematemu@gmail.com', 'Female', 'Kilimanjaro', 'Rombo', 'Rombo', 'Good, welcome to our offices for further steps', 'Approved', '2025-05-18 21:23:50'),
(53, 'Noel', 'Boniface', 'Mwansembo', '0654646645', '2024-10-15', 'noel20241@gmail.com', 'Male', 'Songwe', 'Tunduma', 'Sogea', 'You are not qualified, due to age limit.', 'Rejected', '2025-05-18 21:23:50');

-- --------------------------------------------------------

--
-- Table structure for table `clients2`
--

CREATE TABLE `clients2` (
  `id` int(11) NOT NULL,
  `id_type` varchar(120) NOT NULL,
  `occupation` varchar(60) NOT NULL,
  `address` varchar(120) NOT NULL,
  `id_number` varchar(60) NOT NULL,
  `id_attachment` varchar(255) NOT NULL,
  `passport_photo` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `clients2`
--

INSERT INTO `clients2` (`id`, `id_type`, `occupation`, `address`, `id_number`, `id_attachment`, `passport_photo`) VALUES
(47, 'National ID', 'Laboratory Scientist', '12, ARUSHA', '19991004512210000128', 'uploads/681df4b4b2365.pdf', 'uploads/6826ae43d715e_photo.png'),
(48, 'National ID', 'Laboratory Scientist', '12, ARUSHA', '19991004512210000128', 'uploads/681e75f318903_id.pdf', 'uploads/681e75f318bb0_photo.png'),
(49, 'National ID', 'Laboratory Scientist', '12, ARUSHA', '19991004512210000128', 'uploads/681df4c333eba.pdf', 'uploads/6826ae00dc649_photo.jpeg'),
(50, 'Voter ID', 'Daily worker ', 'P.O.BOX 33, KINONDONI', 'T-2231-2222-2221-21', 'uploads/681f4b77f2ea3.pdf', 'uploads/681f4b77f36bb.jpeg'),
(51, 'Voter ID', 'Day worker', '44, MOSHI', 'T-2231-2222-2221-21', 'uploads/681fe2f797bc3.pdf', 'uploads/681fe2f797e87.jpg'),
(53, 'Voter ID', 'Network administrator', 'P.O.BOX 45, SONGWE', 'T-2231-2222-2221-21', 'uploads/683b9850b3880_id.pdf', 'uploads/682262682aa84.png');

-- --------------------------------------------------------

--
-- Table structure for table `clients_additional_info`
--

CREATE TABLE `clients_additional_info` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `marital_status` varchar(50) DEFAULT NULL,
  `employment_status` varchar(50) DEFAULT NULL,
  `employer_name` varchar(100) DEFAULT NULL,
  `employment_duration` varchar(50) DEFAULT NULL,
  `monthly_income` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `clients_kin`
--

CREATE TABLE `clients_kin` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `relationship` varchar(50) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `kin_order` int(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `clients_uploads`
--

CREATE TABLE `clients_uploads` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `id_front` varchar(255) DEFAULT NULL,
  `id_back` varchar(255) DEFAULT NULL,
  `passport_photo` varchar(255) DEFAULT NULL,
  `other_document` varchar(255) DEFAULT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `collateral`
--

CREATE TABLE `collateral` (
  `id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `item_value` decimal(10,2) NOT NULL,
  `item_description` text DEFAULT NULL,
  `item_condition` varchar(100) DEFAULT NULL,
  `date_registered` datetime DEFAULT current_timestamp(),
  `item_photo` varchar(255) DEFAULT NULL,
  `client_id` int(11) DEFAULT NULL,
  `guarantor_id` int(11) DEFAULT NULL,
  `ownership_proof` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `collateral`
--

INSERT INTO `collateral` (`id`, `item_name`, `item_value`, `item_description`, `item_condition`, `date_registered`, `item_photo`, `client_id`, `guarantor_id`, `ownership_proof`) VALUES
(1, 'Car-Suzuki', '3000000.00', 'Bond', 'Good', '2025-05-10 16:00:22', 'uploads/collateral/681f4de6a558f.jpg', 47, 47, 'uploads/collateral/proofs/683b98efa7210.pdf'),
(2, 'House', '10000000.00', 'Bond for loan', 'Excellent', '2025-05-10 16:06:13', 'uploads/collateral/681f4f4554b52.jpg', 48, 48, 'uploads/collateral/proofs/681f7be72be61.pdf'),
(3, 'Plot of land', '20000000.00', 'Plot for Bond', 'Excellent', '2025-05-10 16:11:58', 'uploads/collateral/681f509e4662a.jpg', 49, 49, 'uploads/collateral/proofs/6820647267097.pdf'),
(13, 'Car-Suzuki', '12000000.00', 'Bond', 'Good', '2025-05-10 19:12:28', 'uploads/collateral/photos/681f7aecc5ea4.jpg', 50, 50, 'uploads/collateral/proofs/683b98cd66042.pdf'),
(14, 'Car', '50000.00', 'Bond', 'Fair', '2025-05-17 00:35:33', 'uploads/collateral/photos/6827afa561767.png', 51, 51, 'uploads/collateral/proofs/6827afa561ab5.pdf'),
(16, 'Plot', '6000000.00', 'Loan Bond', 'Excellent', '2025-05-22 15:13:55', 'uploads/collateral/photos/682f150391d5d.jpg', 53, 53, 'uploads/collateral/proofs/683b992535761.pdf');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `filled_applications`
--

CREATE TABLE `filled_applications` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `form_path` varchar(255) NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `filled_applications`
--

INSERT INTO `filled_applications` (`id`, `name`, `phone`, `email`, `form_path`, `submission_date`, `status`, `admin_remarks`) VALUES
(1, 'NaviGator Pro', '0716294829', 'navigator@gmail.com', 'uploads/filled_forms/6827c4062a369_NaviGator Pro.pdf', '2025-05-16 23:02:30', 'approved', 'Good, Welcome At Mianzini office'),
(2, 'PETER MKUMBO', '0716294829', 'petermkumbo11@gmail.com', 'uploads/filled_forms/682a5f3cb2675_PETER MKUMBO.pdf', '2025-05-18 22:29:16', 'approved', 'Good reference welcome to our office as directed on the map'),
(3, 'Agent Of Router', '2457689499444', 'agentofrouter@gmail.com', 'uploads/filled_forms/682a61759c47d_Agent Of Router.pdf', '2025-05-18 22:38:45', 'rejected', 'You are not Tanzanian'),
(5, 'Marry Mshubi', '0712435666', 'marrymshubi@gmail.com', 'uploads/filled_forms/682c6204186cc_Marry Mshubi.pdf', '2025-05-20 11:05:40', 'approved', 'Dear, Marry Mshubi congratulations to complete applications, please visit our office directed in map');

-- --------------------------------------------------------

--
-- Table structure for table `guarantor`
--

CREATE TABLE `guarantor` (
  `id` int(11) NOT NULL,
  `kin1_first_name` varchar(50) NOT NULL,
  `kin1_last_name` varchar(50) NOT NULL,
  `kin1_relationship` varchar(60) NOT NULL,
  `kin1_phone_number` varchar(15) NOT NULL,
  `kin1_region` varchar(70) NOT NULL,
  `kin1_district` varchar(60) NOT NULL,
  `kin1_street` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `guarantor`
--

INSERT INTO `guarantor` (`id`, `kin1_first_name`, `kin1_last_name`, `kin1_relationship`, `kin1_phone_number`, `kin1_region`, `kin1_district`, `kin1_street`) VALUES
(47, 'Stamina', 'Sholobwenzi', 'Community leader', '255716289900', 'Mtwara', 'Newala', 'Ruangwa'),
(48, 'Stamina', 'Sholobwenzi', 'Community leader', '255716289900', 'Lindi', 'Ruangwa', 'Ruangwa'),
(49, 'Huruma', 'Mwansembo', 'Brother', '2556784877484', 'Kilimanjaro', 'Moshi', 'Moshi'),
(50, 'Hemed', 'Mwaimu', 'Brother', '255678484884', 'Tanga', 'Lushoto', 'Lushoto'),
(51, 'Abel', 'Chapuga', 'Uncle', '0734256677', 'Morogoro', 'Morogoro', 'Lushoto'),
(52, 'Watson ', 'Boniface', 'Uncle', '255728833994', 'Morogoro', 'Kilombero', 'Kilombero'),
(53, 'Guara', 'Gant', 'Community leader', '25571635454', 'Katavi', 'Tanganyika', 'Katavi');

-- --------------------------------------------------------

--
-- Table structure for table `loan_applications`
--

CREATE TABLE `loan_applications` (
  `client_id` int(11) NOT NULL,
  `staff_registrar_id` int(11) NOT NULL,
  `loan_type` varchar(50) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `repayment_period` int(11) DEFAULT NULL,
  `purpose` text DEFAULT NULL,
  `total_repayment` decimal(10,0) NOT NULL,
  `daily_payment` decimal(10,0) NOT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `application_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `loan_applications`
--

INSERT INTO `loan_applications` (`client_id`, `staff_registrar_id`, `loan_type`, `amount`, `repayment_period`, `purpose`, `total_repayment`, `daily_payment`, `status`, `application_date`) VALUES
(47, 10, 'Education', '200000.00', 25, 'tution fee', '203000', '8000', 'Approved', '2025-05-09 15:43:54'),
(48, 10, 'Business', '100000.00', 25, 'Business activities', '101500', '4000', 'Approved', '2025-05-09 15:57:47'),
(49, 10, 'Education', '500000.00', 25, 'fees', '507500', '20000', 'Approved', '2025-05-13 01:39:47'),
(50, 10, 'Business', '50000.00', 25, 'business', '50750', '2000', 'Rejected', '2025-05-13 01:50:07'),
(51, 10, 'Business', '60000.00', 28, 'Business', '60900', '2143', 'Approved', '2025-05-13 02:17:49');

-- --------------------------------------------------------

--
-- Table structure for table `loan_repayments`
--

CREATE TABLE `loan_repayments` (
  `id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `remaining_balance` decimal(10,2) NOT NULL,
  `staff_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `manual_payments`
--

CREATE TABLE `manual_payments` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `receipt_number` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` datetime DEFAULT current_timestamp(),
  `payment_method` varchar(50) NOT NULL,
  `client_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `receipt_number`, `amount`, `payment_date`, `payment_method`, `client_id`) VALUES
(28, 'RCP-20250511-0001', '4000.00', '2025-05-11 16:36:12', 'At Office', 48),
(31, 'RCP-20250512-0001', '8000.00', '2025-05-12 00:14:05', 'At Office', 47),
(32, 'RCP-20250512-0002', '4000.00', '2025-05-12 00:14:39', 'At Office', 48),
(34, 'RCP-20250513-0002', '8000.00', '2025-05-13 02:26:52', 'At Office', 47),
(35, 'RCP-20250513-0003', '4000.00', '2025-05-13 02:27:14', 'At Office', 48),
(36, 'RCP-20250514-0001', '8000.00', '2025-05-14 02:06:59', 'At Office', 47),
(37, 'RCP-20250514-0002', '4000.00', '2025-05-14 02:09:42', 'At Office', 48),
(39, 'RCP-20250516-0001', '4000.00', '2025-05-16 03:14:27', 'At Office', 48),
(41, 'RCP-20250516-0003', '2143.00', '2025-05-16 03:19:16', 'At Office', 51),
(42, 'RCP-20250516-0004', '8000.00', '2025-05-16 03:26:17', 'At Office', 47),
(44, 'RCP-20250516-0005', '20000.00', '2025-05-16 03:44:54', 'At Office', 49),
(45, 'RCP-20250517-0001', '20000.00', '2025-05-17 00:30:01', 'At Office', 49),
(46, 'RCP-20250517-0002', '8000.00', '2025-05-17 00:30:31', 'At Office', 47),
(47, 'RCP-20250517-0003', '4000.00', '2025-05-17 00:31:02', 'At Office', 48),
(48, 'RCP-20250517-0004', '2143.00', '2025-05-17 00:31:25', 'At Office', 51),
(49, 'RCP-20250518-0001', '4000.00', '2025-05-18 16:58:24', 'At Office', 48),
(50, 'RCP-20250518-0002', '20000.00', '2025-05-18 20:41:30', 'At Office', 49),
(51, 'RCP-20250518-0003', '2143.00', '2025-05-18 20:41:39', 'At Office', 51),
(52, 'RCP-20250518-0004', '8000.00', '2025-05-18 20:41:54', 'At Office', 47),
(53, 'RCP-20250519-0001', '20000.00', '2025-05-19 02:42:13', 'At Office', 49),
(54, 'RCP-20250519-0002', '8000.00', '2025-05-19 02:42:23', 'At Office', 47),
(55, 'RCP-20250519-0003', '4000.00', '2025-05-19 02:42:33', 'At Office', 48),
(56, 'RCP-20250519-0004', '2143.00', '2025-05-19 02:42:42', 'At Office', 51),
(57, 'RCP-20250520-0001', '8000.00', '2025-05-20 02:40:55', 'At Office', 47),
(58, 'RCP-20250520-0002', '4000.00', '2025-05-20 02:41:03', 'At Office', 48),
(59, 'RCP-20250520-0003', '20000.00', '2025-05-20 02:41:11', 'At Office', 49),
(60, 'RCP-20250520-0004', '2143.00', '2025-05-20 02:41:20', 'At Office', 51),
(61, 'RCP-20250521-0001', '20000.00', '2025-05-21 23:36:55', 'At Office', 49),
(62, 'RCP-20250521-0002', '8000.00', '2025-05-21 23:37:19', 'At Office', 47),
(63, 'RCP-20250521-0003', '4000.00', '2025-05-21 23:37:30', 'At Office', 48),
(64, 'RCP-20250521-0004', '2143.00', '2025-05-21 23:37:40', 'At Office', 51),
(65, 'RCP-20250522-0001', '2143.00', '2025-05-22 00:06:14', 'At Office', 51),
(66, 'RCP-20250522-0002', '8000.00', '2025-05-22 00:06:42', 'At Office', 47),
(67, 'RCP-20250522-0003', '4000.00', '2025-05-22 00:06:50', 'At Office', 48),
(68, 'RCP-20250522-0004', '20000.00', '2025-05-22 00:07:32', 'At Office', 49),
(69, 'RCP-20250523-0001', '4000.00', '2025-05-23 00:17:58', 'At Office', 48),
(70, 'RCP-20250523-0002', '8000.00', '2025-05-23 00:18:24', 'At Office', 47),
(71, 'RCP-20250523-0003', '20000.00', '2025-05-23 00:18:31', 'At Office', 49),
(72, 'RCP-20250523-0004', '2143.00', '2025-05-23 00:18:40', 'At Office', 51),
(73, 'RCP-20250525-0001', '4000.00', '2025-05-25 00:06:08', 'At Office', 48),
(74, 'RCP-20250525-0002', '8000.00', '2025-05-25 00:06:18', 'At Office', 47),
(75, 'RCP-20250525-0003', '2143.00', '2025-05-25 00:06:27', 'At Office', 51),
(76, 'RCP-20250525-0004', '20000.00', '2025-05-25 00:06:35', 'At Office', 49),
(77, 'RCP-20250527-0001', '4000.00', '2025-05-27 15:09:37', 'At Office', 48),
(78, 'RCP-20250527-0002', '8000.00', '2025-05-27 15:09:48', 'At Office', 47),
(79, 'RCP-20250527-0003', '2143.00', '2025-05-27 15:09:58', 'At Office', 51),
(80, 'RCP-20250527-0004', '20000.00', '2025-05-27 15:10:07', 'At Office', 49),
(81, 'RCP-20250528-0001', '4000.00', '2025-05-28 22:39:05', 'At Office', 48),
(82, 'RCP-20250528-0002', '8000.00', '2025-05-28 22:39:13', 'At Office', 47),
(83, 'RCP-20250528-0003', '2143.00', '2025-05-28 22:39:22', 'At Office', 51),
(84, 'RCP-20250528-0004', '20000.00', '2025-05-28 22:39:29', 'At Office', 49),
(85, 'RCP-20250531-0001', '4000.00', '2025-05-31 20:52:11', 'At Office', 48),
(86, 'RCP-20250531-0002', '8000.00', '2025-05-31 20:52:21', 'At Office', 47),
(87, 'RCP-20250531-0003', '2143.00', '2025-05-31 20:52:31', 'At Office', 51),
(88, 'RCP-20250531-0004', '20000.00', '2025-05-31 20:52:40', 'At Office', 49);

-- --------------------------------------------------------

--
-- Table structure for table `reset_codes`
--

CREATE TABLE `reset_codes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `code` varchar(6) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `reset_codes`
--

INSERT INTO `reset_codes` (`id`, `user_id`, `code`, `created_at`) VALUES
(12, 12, '327934', '2025-05-19 17:50:18');

-- --------------------------------------------------------

--
-- Table structure for table `sms_logs`
--

CREATE TABLE `sms_logs` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `sent_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `sms_logs`
--

INSERT INTO `sms_logs` (`id`, `client_id`, `message`, `sent_date`) VALUES
(1, 47, 'Dear Alex Chalamila,\r\n\r\nThis is a reminder that your loan payment is overdue by 1 days. The outstanding amount is TSH 8,000.00. Please make your payment as soon as possible to avoid any penalties.\r\n\r\nIf you have already made the payment, please ignore this message.\r\n\r\nThank you.', '2025-05-11 23:12:20'),
(2, 47, 'Dear Alex Chalamila,\r\n\r\nThis is a reminder that your loan payment is overdue by 2 days. The outstanding amount is TSH 16,000.00. Please make your payment as soon as possible to avoid any penalties.\r\n\r\nIf you have already made the payment, please ignore this message.\r\n\r\nThank you.', '2025-05-14 02:06:27');

-- --------------------------------------------------------

--
-- Table structure for table `staffs`
--

CREATE TABLE `staffs` (
  `id` int(11) NOT NULL,
  `fname` varchar(80) NOT NULL,
  `mname` varchar(50) NOT NULL,
  `lname` varchar(80) NOT NULL,
  `phoneNumber` varchar(15) NOT NULL,
  `DOB` varchar(60) NOT NULL,
  `email` varchar(255) NOT NULL,
  `gender` varchar(25) NOT NULL,
  `region` varchar(50) NOT NULL,
  `district` varchar(60) NOT NULL,
  `position` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `staffs`
--

INSERT INTO `staffs` (`id`, `fname`, `mname`, `lname`, `phoneNumber`, `DOB`, `email`, `gender`, `region`, `district`, `position`, `password`) VALUES
(10, 'Germana', 'D', 'Sully', '+255624618721', '2015-06-15', 'germanasully1@gmail.com', 'Female', 'Manyara', 'Hanang\\\'', 'secretary', '$2y$10$PgJFgrHUbs2PqoTGYaxwaenm76ZJuCE/3v1ee1znfPEUs2XdYhoLa'),
(11, 'Watson', 'Boniface', 'Mwansembo', '0718397989', '1999-10-04', 'watsonhuruma14@gmail.com', 'Male', 'Lindi', 'Nachingwea', 'agent', '$2y$10$esDbfIL.SKOPVWIqYLhhQeGjbGwA6ps14WpqPgUgtCjck03ODcZ0e');

-- --------------------------------------------------------

--
-- Table structure for table `status_history`
--

CREATE TABLE `status_history` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `remarks` text DEFAULT NULL,
  `admin_username` varchar(100) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `status_history`
--

INSERT INTO `status_history` (`id`, `client_id`, `status`, `remarks`, `admin_username`, `timestamp`) VALUES
(1, 53, 'Rejected', 'You ere not qualified, due to age limit', 'godfreyboniface11@gmail.com', '2025-05-31 18:18:21');

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `id` int(11) NOT NULL,
  `fname` varchar(50) NOT NULL,
  `lname` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `utype` varchar(70) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `team_members`
--

INSERT INTO `team_members` (`id`, `fname`, `lname`, `email`, `password`, `utype`) VALUES
(10, 'Germana', 'Sully', 'germanasully1@gmail.com', '$2y$10$Cxu8gNoLb0qNBqhp5i0iTeAcj/jSeA0NqcZ2r3ODREzzV4SvsDcdu', 'worker'),
(12, 'Godfrey', 'Boniface', 'godfreyboniface11@gmail.com', '$2y$10$OySTdIfadompXkQBKEtYvud870uony9tjxHm6c3r7/NX/OiwRELjy', 'Admin'),
(13, 'Watson', 'Mwansembo', 'watsonhuruma14@gmail.com', '$2y$10$iOyzCkPMUd.dbnBT5sgbCOUQOqHc7fYKDIId7kD3LXiw..ZMRVAQu', 'worker');

-- --------------------------------------------------------

--
-- Table structure for table `team_members_about`
--

CREATE TABLE `team_members_about` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `team_members_about`
--

INSERT INTO `team_members_about` (`id`, `name`, `photo`, `position`) VALUES
(3, 'Watson Boniface', 'uploads/team/1745152857_HURUMA.jpeg', 'Manager'),
(4, 'Germana Sully', 'uploads/team/1745184325_Germana-removebg-preview.png', 'Secretary'),
(6, 'Peter Mkumbo', 'uploads/team/1745191383_peter mkumbo.png', 'Chairman');

-- --------------------------------------------------------

--
-- Table structure for table `upload`
--

CREATE TABLE `upload` (
  `id` int(11) NOT NULL,
  `passport_size` varchar(255) NOT NULL,
  `id_card` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `verification_codes`
--

CREATE TABLE `verification_codes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `code` varchar(6) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about_us_mission`
--
ALTER TABLE `about_us_mission`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `clients1`
--
ALTER TABLE `clients1`
  ADD PRIMARY KEY (`Id`);

--
-- Indexes for table `clients2`
--
ALTER TABLE `clients2`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `clients_additional_info`
--
ALTER TABLE `clients_additional_info`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `clients_kin`
--
ALTER TABLE `clients_kin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `clients_uploads`
--
ALTER TABLE `clients_uploads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `collateral`
--
ALTER TABLE `collateral`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `guarantor_id` (`guarantor_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `filled_applications`
--
ALTER TABLE `filled_applications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `guarantor`
--
ALTER TABLE `guarantor`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `loan_applications`
--
ALTER TABLE `loan_applications`
  ADD PRIMARY KEY (`client_id`);

--
-- Indexes for table `loan_repayments`
--
ALTER TABLE `loan_repayments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_id` (`loan_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `manual_payments`
--
ALTER TABLE `manual_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `reset_codes`
--
ALTER TABLE `reset_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `sms_logs`
--
ALTER TABLE `sms_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `staffs`
--
ALTER TABLE `staffs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `status_history`
--
ALTER TABLE `status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `team_members`
--
ALTER TABLE `team_members`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `team_members_about`
--
ALTER TABLE `team_members_about`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `upload`
--
ALTER TABLE `upload`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `verification_codes`
--
ALTER TABLE `verification_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `about_us_mission`
--
ALTER TABLE `about_us_mission`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `clients1`
--
ALTER TABLE `clients1`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `clients2`
--
ALTER TABLE `clients2`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `clients_additional_info`
--
ALTER TABLE `clients_additional_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clients_kin`
--
ALTER TABLE `clients_kin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clients_uploads`
--
ALTER TABLE `clients_uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `collateral`
--
ALTER TABLE `collateral`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `filled_applications`
--
ALTER TABLE `filled_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `guarantor`
--
ALTER TABLE `guarantor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `loan_applications`
--
ALTER TABLE `loan_applications`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `loan_repayments`
--
ALTER TABLE `loan_repayments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `manual_payments`
--
ALTER TABLE `manual_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `reset_codes`
--
ALTER TABLE `reset_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `sms_logs`
--
ALTER TABLE `sms_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `staffs`
--
ALTER TABLE `staffs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `status_history`
--
ALTER TABLE `status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `team_members`
--
ALTER TABLE `team_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `team_members_about`
--
ALTER TABLE `team_members_about`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `upload`
--
ALTER TABLE `upload`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `verification_codes`
--
ALTER TABLE `verification_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `collateral`
--
ALTER TABLE `collateral`
  ADD CONSTRAINT `collateral_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`) ON DELETE SET NULL,
  ADD CONSTRAINT `collateral_ibfk_2` FOREIGN KEY (`guarantor_id`) REFERENCES `guarantor` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `collateral_ibfk_3` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`),
  ADD CONSTRAINT `collateral_ibfk_4` FOREIGN KEY (`guarantor_id`) REFERENCES `guarantor` (`id`),
  ADD CONSTRAINT `collateral_ibfk_5` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`),
  ADD CONSTRAINT `collateral_ibfk_6` FOREIGN KEY (`guarantor_id`) REFERENCES `guarantor` (`id`),
  ADD CONSTRAINT `collateral_ibfk_7` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`),
  ADD CONSTRAINT `collateral_ibfk_8` FOREIGN KEY (`guarantor_id`) REFERENCES `guarantor` (`id`);

--
-- Constraints for table `loan_repayments`
--
ALTER TABLE `loan_repayments`
  ADD CONSTRAINT `loan_repayments_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loan_applications` (`client_id`),
  ADD CONSTRAINT `loan_repayments_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`),
  ADD CONSTRAINT `loan_repayments_ibfk_3` FOREIGN KEY (`staff_id`) REFERENCES `staffs` (`id`);

--
-- Constraints for table `manual_payments`
--
ALTER TABLE `manual_payments`
  ADD CONSTRAINT `manual_payments_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`) ON DELETE SET NULL;

--
-- Constraints for table `reset_codes`
--
ALTER TABLE `reset_codes`
  ADD CONSTRAINT `reset_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `team_members` (`id`);

--
-- Constraints for table `sms_logs`
--
ALTER TABLE `sms_logs`
  ADD CONSTRAINT `sms_logs_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`);

--
-- Constraints for table `verification_codes`
--
ALTER TABLE `verification_codes`
  ADD CONSTRAINT `verification_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `team_members` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
