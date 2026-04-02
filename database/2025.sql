-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 12, 2025 at 08:36 PM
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
(47, 'Alex', 'Silvester', 'Chalamila', '255716294829', '2004-10-12', 'alexchalamila@gmail.com', 'Male', 'Songwe', 'Tunduma', 'Mpemba', 'Good, welcome to our offices for further steps', 'Approved', '2025-05-18 21:23:50'),
(48, 'Anna', 'J', 'Hamisi', '255778129215', '2002-10-14', 'annahamisi@gmail.com', 'Female', 'Kilimanjaro', 'Same', 'Boma', 'Good, welcome to our offices for further steps', 'Approved', '2025-05-18 21:23:50'),
(49, 'Godfrey', 'B', 'Boniface', '255746294839', '2015-10-06', 'godfrey22@gmail.com', 'Male', 'Arusha', 'Arusha City', 'Mianzini', 'Good, welcome to our offices for further steps', 'Approved', '2025-05-18 21:23:50'),
(50, 'Amani', 'J', 'Moshi', '255628867642', '2002-11-11', 'amanimoshi1@gmail.com', 'Male', 'Dar es Salaam', 'Kinondoni', 'Kinondoni', 'Good you have successfully reach a minimum requirements to our system, reach with your collaterals at our office.', 'Approved', '2025-05-18 21:23:50'),
(51, 'Jackline', 'M', 'Matemu', '255746294839', '2000-02-15', 'jacklinematemu@gmail.com', 'Female', 'Kilimanjaro', 'Rombo', 'Rombo', 'Good, welcome to our offices for further steps', 'Approved', '2025-05-18 21:23:50'),
(53, 'Noel', 'Boniface', 'Mwansembo', '255746294839', '2024-10-15', 'noel20241@gmail.com', 'Male', 'Songwe', 'Tunduma', 'Sogea', 'Dear Noel, Mwansembo B Your application have been approved', 'Approved', '2025-05-18 21:23:50'),
(64, 'Peter', 'Jacob', 'Kibona', '255746294839', '2002-06-11', 'peterkibona@gmail.com', 'Male', 'Dar es Salaam', 'Temeke', 'Temeke', 'Good, Welcome to our office as located on the map', 'Approved', '2025-06-09 22:00:52'),
(65, 'Charity', 'Josephat', 'Nyahi', '255740404381', '2025-07-14', 'chanlove@gmail.com', 'Female', 'Iringa', 'Mafinga', 'Iringa', 'Good profile', 'Approved', '2025-07-06 09:43:49'),
(66, 'Kelly', 'Denis', 'Ngogo', '255716294829', '2025-07-23', 'kellyngogo@gmail.com', 'Male', 'Mbeya', 'Mbeya Urban', 'Mbeya', 'Good profile', 'Approved', '2025-07-06 23:15:34'),
(67, 'Aisha', 'A ', 'Mbwani', '255746294839', '2025-07-16', 'adam@gmail.com', 'Female', 'Dar es Salaam', 'Ilala', 'Ilala', 'Good profile, welcome to our office ASAP', 'Approved', '2025-07-13 23:21:02'),
(68, 'Huruma', 'Boniface', 'Mwasembo', '255716294829', '1999-10-04', 'hurumamwansembo@gmail.com', 'Male', 'Dar es Salaam', 'Ilala', 'Ilala', 'Good profile', 'Approved', '2025-07-15 21:04:59'),
(69, 'Felister', 'Rashid', 'Mtambo', '255742591025', '2003-06-17', 'felistermtambo@gmail.com', 'Female', 'Mbeya', 'Mbeya Urban', 'Mbeya', 'Bad', 'Approved', '2025-07-15 21:25:42');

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
(53, 'Voter ID', 'Network administrator', 'P.O.BOX 45, SONGWE', 'T-2231-2222-2221-21', 'uploads/683b9850b3880_id.pdf', 'uploads/682262682aa84.png'),
(64, 'Voter ID', 'Laboratory Scientist', '23, TEMEKE', 'T-2231-2222-2221-21', 'uploads/68475a9dbba18.pdf', 'uploads/68475a9dbbee2.png'),
(65, 'Voter ID', 'Laboratory Scientist', '23, TEMEKE', 'T-2231-2222-2221-21', 'uploads/68475aa503a1a.pdf', 'uploads/68475aa503e8a.png'),
(66, 'Voter ID', 'ARTIST', 'P.O.BOX 66, MBEYA', 'T-2231-2222-2221-21', 'uploads/686b03c4453e7.pdf', 'uploads/686b03c44585f.jpg'),
(67, 'National ID', 'Laboratory Scientist', 'P.O.BOX 77, MOSHI', '20001010020200101010', 'uploads/6876be49a8fb5.pdf', 'uploads/6876be49a94f1.jpg'),
(68, 'Passport', 'International Trader', 'P.O.BOX 33, ILALA', '786-663-342-1', 'uploads/6876c2f945d10.pdf', 'uploads/6876c2f945f94.jpg'),
(69, 'Voter ID', 'Mama ntilie', 'P.O.BOX 90, MBEYA', 'T-7766-1234-354-9', 'uploads/6876c7a8c1602.pdf', 'uploads/6876c7a8c1975.jpg');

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
(16, 'Plot', '6000000.00', 'Loan Bond', 'Excellent', '2025-05-22 15:13:55', 'uploads/collateral/photos/682f150391d5d.jpg', 53, 53, 'uploads/collateral/proofs/683b992535761.pdf'),
(17, 'Car-Suzuki', '4000000.00', 'Bond for Loan', 'Excellent', '2025-06-10 01:11:20', 'uploads/collateral/photos/68475c08a8e1d.jpg', 64, 54, 'uploads/collateral/proofs/68475c08ab988.pdf'),
(18, 'Plot of land', '4000000.00', 'Bond', 'Excellent', '2025-07-06 12:48:50', 'uploads/collateral/photos/686a468249de6.jpg', 65, 55, 'uploads/collateral/proofs/686a46824a79a.pdf'),
(19, 'Plot of land', '550000.00', 'Bond', 'Good', '2025-07-07 02:18:18', 'uploads/collateral/photos/686b043aa3a63.jpg', 66, 66, 'uploads/collateral/proofs/686b043aa43e3.pdf'),
(20, 'Block', '5000000.00', 'Bond', 'Excellent', '2025-07-16 00:09:51', 'uploads/collateral/photos/6876c39f97aa9.jpg', 68, 68, 'uploads/collateral/proofs/6876c39f98111.pdf'),
(21, 'House', '40500000.00', 'Bond', 'Excellent', '2025-07-16 00:30:52', 'uploads/collateral/photos/6876c88bc702e.jpg', 69, 69, 'uploads/collateral/proofs/6876c88bc754d.pdf');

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
(5, 'Marry Mshubi', '0712435666', 'marrymshubi@gmail.com', 'uploads/filled_forms/682c6204186cc_Marry Mshubi.pdf', '2025-05-20 11:05:40', 'approved', 'Dear, Marry Mshubi congratulations to complete applications, please visit our office directed in map'),
(6, 'Godfrey Boniface', '0746294839', 'godfreyboniface11@gmail.com', 'uploads/filled_forms/6844627c6519b_Godfrey Boniface.pdf', '2025-06-07 16:02:04', 'approved', 'Good'),
(7, 'Athuman Hamis', '0799005544', 'godfreybon@gmail.com', 'uploads/filled_forms/68475eed23803_Athuman Hamis.pdf', '2025-06-09 22:23:41', 'rejected', 'please review your form is empty'),
(8, 'Juma Hamis', '255746294839', 'godfreyboniface@gmail.com', 'uploads/filled_forms/687f49c7887bf_Juma Hamis.pdf', '2025-07-22 08:20:23', 'rejected', 'Form is not filled please fill'),
(9, 'Eliabu Cheyo', '0716294898', 'eliabucheyo9@gmail.com', 'uploads/filled_forms/6898a78f3c198_Eliabu Cheyo.pdf', '2025-08-10 14:07:11', 'rejected', 'please fill your form');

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
(53, 'Guara', 'Gant', 'Community leader', '25571635454', 'Katavi', 'Tanganyika', 'Katavi'),
(54, 'Godfret', 'Boniface', 'Brother', '0647474748', 'Mbeya', 'Mbeya Urban', 'Mbeye'),
(55, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(56, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(57, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(58, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(59, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(60, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(61, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(62, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(63, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(64, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', 'Iringa'),
(65, 'Josephati ', 'Nyahi', 'Father', '255746294839', 'Iringa', 'Iringa', '255746294839'),
(66, 'Godfrey', 'Boniface', 'Brother', '25546294829', 'Songwe', 'Momba', 'Tunduma'),
(67, 'Hamad', 'Jofrey', 'Uncle', '2556754663282', 'Kilimanjaro', 'Moshi', 'Moshi'),
(68, 'Grady', 'Mwasembo', 'Sister', '255628847642', 'Dar es Salaam', 'Ilala', 'Ilala'),
(69, 'Angela', 'Mwanaisha', 'Sister', '255766757689', 'Songwe', 'Tunduma', 'Tunduma');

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
  `application_date` datetime DEFAULT current_timestamp(),
  `control_number` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `loan_applications`
--

INSERT INTO `loan_applications` (`client_id`, `staff_registrar_id`, `loan_type`, `amount`, `repayment_period`, `purpose`, `total_repayment`, `daily_payment`, `status`, `application_date`, `control_number`) VALUES
(47, 10, 'Education', '200000.00', 25, 'tution fee', '203000', '8000', 'Approved', '2025-05-09 15:43:54', '991111026108'),
(48, 10, 'Business', '100000.00', 25, 'Business activities', '101500', '4000', 'Approved', '2025-05-09 15:57:47', '991111023293'),
(49, 10, 'Education', '500000.00', 25, 'fees', '507500', '20000', 'Approved', '2025-05-13 01:39:47', '991111022194'),
(50, 10, 'Business', '50000.00', 25, 'business', '50750', '2000', 'Approved', '2025-05-13 01:50:07', '991111029626'),
(51, 10, 'Business', '60000.00', 28, 'Business', '60900', '2143', 'Approved', '2025-05-13 02:17:49', '991111022392'),
(53, 10, 'Emergency', '50000.00', 3, 'storms disaster', '50750', '16917', 'Approved', '2025-06-14 16:40:10', '991111023691'),
(64, 10, 'Agriculture', '120000.00', 5, 'Modern agriculture', '121800', '24360', 'Approved', '2025-06-14 16:54:52', '991111024153'),
(65, 10, 'Agriculture', '70000.00', 28, 'Irrigations activities', '71050', '2538', 'Approved', '2025-07-06 13:12:07', '991111022244'),
(66, 10, 'Business', '70000.00', 4, 'Private', '71050', '17763', 'Approved', '2025-07-07 02:19:51', '991111029802'),
(68, 10, 'Business', '3000000.00', 20, 'Trading activities', '3045000', '152250', 'Approved', '2025-07-16 00:14:46', '991111028761'),
(69, 10, 'Business', '400000.00', 20, 'Business', '406000', '20300', 'Approved', '2025-07-16 00:33:30', '991111022436'),
(70, 10, 'Personal', '60000000.00', 20, 'personal issue', '60900000', '3045000', 'Pending', '2025-07-22 11:40:28', NULL);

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
  `client_id` int(11) DEFAULT NULL,
  `payment_description` varchar(255) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `receipt_number`, `amount`, `payment_date`, `payment_method`, `client_id`, `payment_description`, `staff_id`) VALUES
(28, 'RCP-20250511-0001', '4000.00', '2025-05-11 16:36:12', 'At Office', 48, NULL, NULL),
(31, 'RCP-20250512-0001', '8000.00', '2025-05-12 00:14:05', 'At Office', 47, NULL, NULL),
(32, 'RCP-20250512-0002', '4000.00', '2025-05-12 00:14:39', 'At Office', 48, NULL, NULL),
(34, 'RCP-20250513-0002', '8000.00', '2025-05-13 02:26:52', 'At Office', 47, NULL, NULL),
(35, 'RCP-20250513-0003', '4000.00', '2025-05-13 02:27:14', 'At Office', 48, NULL, NULL),
(36, 'RCP-20250514-0001', '8000.00', '2025-05-14 02:06:59', 'At Office', 47, NULL, NULL),
(37, 'RCP-20250514-0002', '4000.00', '2025-05-14 02:09:42', 'At Office', 48, NULL, NULL),
(39, 'RCP-20250516-0001', '4000.00', '2025-05-16 03:14:27', 'At Office', 48, NULL, NULL),
(41, 'RCP-20250516-0003', '2143.00', '2025-05-16 03:19:16', 'At Office', 51, NULL, NULL),
(42, 'RCP-20250516-0004', '8000.00', '2025-05-16 03:26:17', 'At Office', 47, NULL, NULL),
(44, 'RCP-20250516-0005', '20000.00', '2025-05-16 03:44:54', 'At Office', 49, NULL, NULL),
(45, 'RCP-20250517-0001', '20000.00', '2025-05-17 00:30:01', 'At Office', 49, NULL, NULL),
(46, 'RCP-20250517-0002', '8000.00', '2025-05-17 00:30:31', 'At Office', 47, NULL, NULL),
(47, 'RCP-20250517-0003', '4000.00', '2025-05-17 00:31:02', 'At Office', 48, NULL, NULL),
(48, 'RCP-20250517-0004', '2143.00', '2025-05-17 00:31:25', 'At Office', 51, NULL, NULL),
(49, 'RCP-20250518-0001', '4000.00', '2025-05-18 16:58:24', 'At Office', 48, NULL, NULL),
(50, 'RCP-20250518-0002', '20000.00', '2025-05-18 20:41:30', 'At Office', 49, NULL, NULL),
(51, 'RCP-20250518-0003', '2143.00', '2025-05-18 20:41:39', 'At Office', 51, NULL, NULL),
(52, 'RCP-20250518-0004', '8000.00', '2025-05-18 20:41:54', 'At Office', 47, NULL, NULL),
(53, 'RCP-20250519-0001', '20000.00', '2025-05-19 02:42:13', 'At Office', 49, NULL, NULL),
(54, 'RCP-20250519-0002', '8000.00', '2025-05-19 02:42:23', 'At Office', 47, NULL, NULL),
(55, 'RCP-20250519-0003', '4000.00', '2025-05-19 02:42:33', 'At Office', 48, NULL, NULL),
(56, 'RCP-20250519-0004', '2143.00', '2025-05-19 02:42:42', 'At Office', 51, NULL, NULL),
(57, 'RCP-20250520-0001', '8000.00', '2025-05-20 02:40:55', 'At Office', 47, NULL, NULL),
(58, 'RCP-20250520-0002', '4000.00', '2025-05-20 02:41:03', 'At Office', 48, NULL, NULL),
(59, 'RCP-20250520-0003', '20000.00', '2025-05-20 02:41:11', 'At Office', 49, NULL, NULL),
(60, 'RCP-20250520-0004', '2143.00', '2025-05-20 02:41:20', 'At Office', 51, NULL, NULL),
(61, 'RCP-20250521-0001', '20000.00', '2025-05-21 23:36:55', 'At Office', 49, NULL, NULL),
(62, 'RCP-20250521-0002', '8000.00', '2025-05-21 23:37:19', 'At Office', 47, NULL, NULL),
(63, 'RCP-20250521-0003', '4000.00', '2025-05-21 23:37:30', 'At Office', 48, NULL, NULL),
(64, 'RCP-20250521-0004', '2143.00', '2025-05-21 23:37:40', 'At Office', 51, NULL, NULL),
(65, 'RCP-20250522-0001', '2143.00', '2025-05-22 00:06:14', 'At Office', 51, NULL, NULL),
(66, 'RCP-20250522-0002', '8000.00', '2025-05-22 00:06:42', 'At Office', 47, NULL, NULL),
(67, 'RCP-20250522-0003', '4000.00', '2025-05-22 00:06:50', 'At Office', 48, NULL, NULL),
(68, 'RCP-20250522-0004', '20000.00', '2025-05-22 00:07:32', 'At Office', 49, NULL, NULL),
(69, 'RCP-20250523-0001', '4000.00', '2025-05-23 00:17:58', 'At Office', 48, NULL, NULL),
(70, 'RCP-20250523-0002', '8000.00', '2025-05-23 00:18:24', 'At Office', 47, NULL, NULL),
(71, 'RCP-20250523-0003', '20000.00', '2025-05-23 00:18:31', 'At Office', 49, NULL, NULL),
(72, 'RCP-20250523-0004', '2143.00', '2025-05-23 00:18:40', 'At Office', 51, NULL, NULL),
(73, 'RCP-20250525-0001', '4000.00', '2025-05-25 00:06:08', 'At Office', 48, NULL, NULL),
(74, 'RCP-20250525-0002', '8000.00', '2025-05-25 00:06:18', 'At Office', 47, NULL, NULL),
(75, 'RCP-20250525-0003', '2143.00', '2025-05-25 00:06:27', 'At Office', 51, NULL, NULL),
(76, 'RCP-20250525-0004', '20000.00', '2025-05-25 00:06:35', 'At Office', 49, NULL, NULL),
(77, 'RCP-20250527-0001', '4000.00', '2025-05-27 15:09:37', 'At Office', 48, NULL, NULL),
(78, 'RCP-20250527-0002', '8000.00', '2025-05-27 15:09:48', 'At Office', 47, NULL, NULL),
(79, 'RCP-20250527-0003', '2143.00', '2025-05-27 15:09:58', 'At Office', 51, NULL, NULL),
(80, 'RCP-20250527-0004', '20000.00', '2025-05-27 15:10:07', 'At Office', 49, NULL, NULL),
(81, 'RCP-20250528-0001', '4000.00', '2025-05-28 22:39:05', 'At Office', 48, NULL, NULL),
(82, 'RCP-20250528-0002', '8000.00', '2025-05-28 22:39:13', 'At Office', 47, NULL, NULL),
(83, 'RCP-20250528-0003', '2143.00', '2025-05-28 22:39:22', 'At Office', 51, NULL, NULL),
(84, 'RCP-20250528-0004', '20000.00', '2025-05-28 22:39:29', 'At Office', 49, NULL, NULL),
(85, 'RCP-20250531-0001', '4000.00', '2025-05-31 20:52:11', 'At Office', 48, NULL, NULL),
(86, 'RCP-20250531-0002', '8000.00', '2025-05-31 20:52:21', 'At Office', 47, NULL, NULL),
(87, 'RCP-20250531-0003', '2143.00', '2025-05-31 20:52:31', 'At Office', 51, NULL, NULL),
(88, 'RCP-20250531-0004', '20000.00', '2025-05-31 20:52:40', 'At Office', 49, NULL, NULL),
(89, 'RCP-20250604-0001', '4000.00', '2025-06-04 14:21:03', 'At Office', 48, NULL, NULL),
(90, 'RCP-20250604-0002', '8000.00', '2025-06-04 14:21:34', 'At Office', 47, NULL, NULL),
(91, 'RCP-20250604-0003', '2143.00', '2025-06-04 14:21:43', 'At Office', 51, NULL, NULL),
(92, 'RCP-20250604-0004', '20000.00', '2025-06-04 14:21:52', 'At Office', 49, NULL, NULL),
(93, 'RCP-20250606-0001', '2143.00', '2025-06-06 18:41:57', 'At Office', 51, NULL, NULL),
(94, 'RCP-20250606-0002', '4000.00', '2025-06-06 19:08:50', 'At Office', 48, NULL, NULL),
(95, 'RCP-20250610-0001', '4000.00', '2025-06-10 19:28:54', 'At Office', 48, NULL, NULL),
(96, 'RCP-20250610-0002', '8000.00', '2025-06-10 19:29:19', 'At Office', 47, NULL, NULL),
(97, 'RCP-20250610-0003', '2143.00', '2025-06-10 19:30:25', 'At Office', 51, NULL, NULL),
(98, 'RCP-20250614-0001', '4000.00', '2025-06-14 01:59:10', 'At Office', 48, NULL, NULL),
(99, 'RCP-20250614-0002', '8000.00', '2025-06-14 03:05:45', 'At Office', 47, NULL, NULL),
(100, 'RCP-20250614-0003', '2143.00', '2025-06-14 20:25:24', 'At Office', 51, NULL, NULL),
(101, 'RCP-20250615-0001', '144000.00', '2025-06-15 13:45:36', 'At Office', 47, NULL, NULL),
(102, 'RCP-20250615-0002', '64000.00', '2025-06-15 21:47:45', 'At Office', 48, NULL, NULL),
(103, 'RCP-20250615-0003', '2143.00', '2025-06-15 21:59:23', 'At Office', 51, NULL, NULL),
(104, 'RCP-20250615-0004', '20000.00', '2025-06-15 22:15:03', 'At Office', 49, NULL, NULL),
(105, 'RCP-20250707-0001', '3000.00', '2025-07-07 01:33:44', 'At Office', 65, NULL, NULL),
(106, 'RCP-20250707-0002', '2500.00', '2025-07-07 01:40:42', 'At Office', 51, NULL, NULL),
(107, 'RCP-20250707-0003', '220000.00', '2025-07-07 01:47:36', 'At Office', 49, NULL, NULL),
(109, 'RCP-20250707-0004', '50000.00', '2025-07-07 01:50:40', 'At Office', 50, NULL, NULL),
(110, 'RCP-20250707-0005', '17000.00', '2025-07-07 01:52:26', 'At Office', 53, NULL, NULL),
(111, 'RCP-20250707-0006', '121800.00', '2025-07-07 01:57:14', 'At Office', 64, NULL, NULL),
(112, 'RCP-20250707-0007', '18000.00', '2025-07-07 02:21:16', 'At Office', 66, NULL, NULL),
(113, 'RCP-20250714-0001', '33750.00', '2025-07-14 00:55:26', '', 53, NULL, 10),
(114, 'RCP-20250714-0002', '750.00', '2025-07-14 00:58:34', 'At Office', 50, NULL, NULL),
(117, 'RCP-20250714-0003', '3000.00', '2025-07-14 01:12:16', 'At Office', 49, NULL, NULL),
(118, 'RCP-20250714-0004', '53050.00', '2025-07-14 01:14:27', '', 66, NULL, 10),
(119, 'RCP-20250714-0005', '14766.00', '2025-07-14 01:16:04', '', 65, NULL, 10),
(120, 'RCP-20250714-0006', '9000.00', '2025-07-14 01:17:43', '', 51, NULL, 10),
(121, 'RCP-20250715-0001', '500.00', '2025-07-15 23:57:29', 'At Office', 49, NULL, NULL),
(122, 'RCP-20250716-0001', '500.00', '2025-07-16 00:02:08', 'At Office', 49, NULL, NULL),
(123, 'RCP-20250716-0002', '15000.00', '2025-07-16 00:21:16', 'At Office', 68, NULL, NULL),
(124, 'RCP-20250716-0003', '2500.00', '2025-07-16 01:30:36', 'At Office', 51, NULL, NULL),
(125, 'RCP-20250716-0004', '3000.00', '2025-07-16 03:56:10', 'At Office', 65, NULL, NULL),
(126, 'RCP-20250722-0001', '5000.00', '2025-07-22 11:35:39', 'At Office', 69, NULL, NULL);

--
-- Triggers `payments`
--
DELIMITER $$
CREATE TRIGGER `create_penalty` AFTER INSERT ON `payments` FOR EACH ROW BEGIN
    DECLARE overdue_days INT;
    DECLARE daily_payment DECIMAL(10,2);
    DECLARE total_repayment DECIMAL(10,2);
    DECLARE amount_paid DECIMAL(10,2);
    
    -- Get loan details
    SELECT 
        l.daily_payment,
        l.total_repayment,
        COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = NEW.client_id), 0)
    INTO daily_payment, total_repayment, amount_paid
    FROM loan_applications l
    WHERE l.client_id = NEW.client_id;
    
    -- Calculate overdue days
    SET overdue_days = DATEDIFF(CURDATE(), DATE_ADD((SELECT application_date FROM loan_applications WHERE client_id = NEW.client_id), INTERVAL 1 DAY)) - 
                      (SELECT COUNT(*) FROM payments WHERE client_id = NEW.client_id);
    
    -- If there are overdue days and client hasn't fully paid
    IF overdue_days > 0 AND amount_paid < total_repayment THEN
        -- Calculate penalty amount (1% of daily payment per overdue day)
        INSERT INTO penalties (client_id, amount)
        VALUES (NEW.client_id, daily_payment * overdue_days * 0.01);
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `payment_confirmations`
--

CREATE TABLE `payment_confirmations` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `sms_status` varchar(20) DEFAULT NULL,
  `sms_response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `payment_confirmations`
--

INSERT INTO `payment_confirmations` (`id`, `client_id`, `payment_id`, `payment_amount`, `sms_status`, `sms_response`, `created_at`) VALUES
(1, 50, 109, '2000.00', 'failed', '{\"success\":false,\"message\":\"Missing required fields.\",\"errors\":[\"Source, destination, and message are required.\"]}', '2025-07-06 22:50:43'),
(2, 53, 110, '17000.00', 'failed', '{\"success\":false,\"message\":\"Missing required fields.\",\"errors\":[\"Source, destination, and message are required.\"]}', '2025-07-06 22:52:28'),
(3, 64, 111, '25000.00', 'failed', '{\"success\":true,\"message\":\"SMS sent successfully!\"}', '2025-07-06 22:57:17'),
(4, 66, 112, '18000.00', 'success', '{\"success\":true,\"message\":\"SMS sent successfully!\"}', '2025-07-06 23:21:21'),
(5, 50, 114, '750.00', 'success', '{\"success\":true,\"message\":\"SMS sent successfully!\"}', '2025-07-13 21:58:37'),
(6, 49, 117, '3000.00', 'success', '{\"success\":true,\"message\":\"SMS sent successfully!\"}', '2025-07-13 22:12:24'),
(8, 49, 122, '500.00', 'success', '{\"success\":true,\"message\":\"SMS sent successfully!\"}', '2025-07-15 21:02:13'),
(9, 68, 123, '15000.00', 'success', '{\"success\":true,\"message\":\"SMS sent successfully!\"}', '2025-07-15 21:21:19'),
(10, 51, 124, '2500.00', 'success', '{\"success\":true,\"message\":\"SMS sent successfully!\"}', '2025-07-15 22:30:38'),
(11, 65, 125, '3000.00', 'success', '{\"success\":true,\"message\":\"SMS sent successfully!\"}', '2025-07-16 00:56:13');

-- --------------------------------------------------------

--
-- Table structure for table `penalties`
--

CREATE TABLE `penalties` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `penalty_date` datetime NOT NULL DEFAULT current_timestamp(),
  `paid_date` datetime DEFAULT NULL,
  `status` enum('unpaid','paid') NOT NULL DEFAULT 'unpaid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `penalties`
--

INSERT INTO `penalties` (`id`, `client_id`, `amount`, `penalty_date`, `paid_date`, `status`) VALUES
(1, 48, '600.00', '2025-06-14 01:59:10', NULL, 'unpaid'),
(2, 47, '1360.00', '2025-06-14 03:05:45', NULL, 'unpaid'),
(3, 51, '321.45', '2025-06-14 20:25:24', NULL, 'unpaid'),
(4, 47, '1360.00', '2025-06-15 13:45:36', NULL, 'unpaid'),
(5, 48, '600.00', '2025-06-15 21:47:45', NULL, 'unpaid'),
(6, 51, '321.45', '2025-06-15 21:59:23', NULL, 'unpaid'),
(7, 49, '3600.00', '2025-06-15 22:15:03', NULL, 'unpaid'),
(8, 51, '771.48', '2025-07-07 01:40:42', NULL, 'unpaid'),
(9, 49, '7800.00', '2025-07-07 01:47:36', NULL, 'unpaid'),
(11, 50, '1060.00', '2025-07-07 01:50:40', NULL, 'unpaid'),
(12, 53, '3552.57', '2025-07-07 01:52:26', NULL, 'unpaid'),
(13, 64, '5115.60', '2025-07-07 01:57:14', NULL, 'unpaid'),
(15, 49, '9000.00', '2025-07-14 01:12:16', NULL, 'unpaid'),
(16, 65, '126.90', '2025-07-14 01:16:04', NULL, 'unpaid'),
(17, 51, '900.06', '2025-07-14 01:17:43', NULL, 'unpaid'),
(18, 49, '9000.00', '2025-07-15 23:57:29', NULL, 'unpaid'),
(19, 49, '9000.00', '2025-07-16 00:02:08', NULL, 'unpaid'),
(20, 51, '921.49', '2025-07-16 01:30:36', NULL, 'unpaid'),
(21, 65, '152.28', '2025-07-16 03:56:10', NULL, 'unpaid'),
(22, 69, '812.00', '2025-07-22 11:35:39', NULL, 'unpaid');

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
(27, 12, '188007', '2025-08-10 14:09:29');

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
(2, 47, 'Dear Alex Chalamila,\r\n\r\nThis is a reminder that your loan payment is overdue by 2 days. The outstanding amount is TSH 16,000.00. Please make your payment as soon as possible to avoid any penalties.\r\n\r\nIf you have already made the payment, please ignore this message.\r\n\r\nThank you.', '2025-05-14 02:06:27'),
(3, 49, 'Dear Godfrey Boniface,\r\n\r\nThis is a reminder that your loan payment is overdue by 18 days. The outstanding amount is TSH 360,000.00. Please make your payment as soon as possible to avoid any penalties.\r\n\r\nIf you have already made the payment, please ignore this message.\r\n\r\nThank you.', '2025-06-14 19:18:01'),
(4, 49, 'Dear Godfrey Boniface,\r\n\r\nThis is a reminder that your loan payment is overdue by 19 days. The outstanding amount is TSH 380,000.00. Please make your payment as soon as possible to avoid any penalties.\r\n\r\nIf you have already made the payment, please ignore this message.\r\n\r\nThank you.', '2025-06-15 14:03:08'),
(5, 49, 'Dear Godfrey Boniface,\r\n\r\nThis is a reminder that your loan payment is overdue by 19 days. The outstanding amount is TSH 380,000.00. Please make your payment as soon as possible to avoid any penalties.\r\n\r\nIf you have already made the payment, please ignore this message.\r\n\r\nThank you.', '2025-06-15 14:08:48'),
(6, 51, 'Dear Jackline Matemu,\r\n\r\nThis is a reminder that your loan payment is overdue by 16 days. The outstanding amount is TSH 34,288.00. Please make your payment as soon as possible to avoid any penalties.\r\n\r\nIf you have already made the payment, please ignore this message.\r\n\r\nThank you.', '2025-06-15 19:06:11'),
(7, 53, 'Dear Noel Mwansembo,\n\nThis is a reminder that your loan payment is overdue by 2 days. The outstanding amount is TSH 50,750.00. Please make your payment as soon as possible to avoid any penalties.\n\nIf you have already made the payment, please ignore this message.\n\nThank you.', '2025-07-07 01:25:11'),
(8, 65, 'Dear Charity Nyahi,\n\nThis is a reminder that your loan payment is overdue by 1 days. The outstanding amount is TSH 2,538.00. Please make your payment as soon as possible to avoid any penalties.\n\nIf you have already made the payment, please ignore this message.\n\nThank you.', '2025-07-07 01:30:54'),
(9, 65, 'Dear Charity Nyahi,\n\nThis is a reminder that your loan payment is overdue by 1 days. The outstanding amount is TSH 4,614.00. Please make your payment as soon as possible to avoid any penalties.\n\nIf you have already made the payment, please ignore this message.\n\nThank you.', '2025-07-16 03:57:22'),
(10, 68, 'Dear Huruma Mwasembo,\n\nThis is a reminder that your loan payment is overdue by 5 days. The outstanding amount is TSH 898,500.00. Please make your payment as soon as possible to avoid any penalties.\n\nIf you have already made the payment, please ignore this message.\n\nThank you.', '2025-07-22 11:42:30');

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
(1, 53, 'Rejected', 'You ere not qualified, due to age limit', 'godfreyboniface11@gmail.com', '2025-05-31 18:18:21'),
(2, 69, 'Approved', 'Good ', 'godfreyboniface11@gmail.com', '2025-07-22 08:30:31');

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
(12, 'Godfrey', 'Boniface', 'godfreyboniface11@gmail.com', '$2y$10$6OCCL./7FOVCaAmbyd10cuSHRpuswr7rF6XAggPEWuodetD/JVuPC', 'Admin'),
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
(6, 'Peter Mkumbo', 'uploads/team/1745191383_peter mkumbo.png', 'Chairman'),
(10, 'David Sane', 'uploads/team/1752445381_HAMISI PASSPORT.jpg', 'IT maneger');

-- --------------------------------------------------------

--
-- Table structure for table `verification_codes`
--

CREATE TABLE `verification_codes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `code` varchar(6) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `verification_codes`
--

INSERT INTO `verification_codes` (`id`, `user_id`, `code`, `created_at`) VALUES
(33, 10, '837142', '2025-08-12 18:07:26');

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
  ADD PRIMARY KEY (`client_id`),
  ADD UNIQUE KEY `control_number` (`control_number`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `payment_confirmations`
--
ALTER TABLE `payment_confirmations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `penalties`
--
ALTER TABLE `penalties`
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
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `clients2`
--
ALTER TABLE `clients2`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `collateral`
--
ALTER TABLE `collateral`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `filled_applications`
--
ALTER TABLE `filled_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `guarantor`
--
ALTER TABLE `guarantor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `loan_applications`
--
ALTER TABLE `loan_applications`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT for table `payment_confirmations`
--
ALTER TABLE `payment_confirmations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `penalties`
--
ALTER TABLE `penalties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `reset_codes`
--
ALTER TABLE `reset_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `sms_logs`
--
ALTER TABLE `sms_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `staffs`
--
ALTER TABLE `staffs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `status_history`
--
ALTER TABLE `status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `team_members`
--
ALTER TABLE `team_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `team_members_about`
--
ALTER TABLE `team_members_about`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `verification_codes`
--
ALTER TABLE `verification_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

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
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`) ON DELETE SET NULL;

--
-- Constraints for table `payment_confirmations`
--
ALTER TABLE `payment_confirmations`
  ADD CONSTRAINT `payment_confirmations_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`),
  ADD CONSTRAINT `payment_confirmations_ibfk_2` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);

--
-- Constraints for table `penalties`
--
ALTER TABLE `penalties`
  ADD CONSTRAINT `penalties_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`Id`) ON DELETE CASCADE;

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
