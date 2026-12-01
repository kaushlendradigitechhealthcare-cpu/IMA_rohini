-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 27, 2026 at 07:07 AM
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
-- Database: `doctor_hub`
--

-- --------------------------------------------------------

--
-- Table structure for table `about_sections`
--

CREATE TABLE `about_sections` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_type` enum('value','why','milestone') NOT NULL DEFAULT 'value',
  `title` varchar(190) NOT NULL,
  `content` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `about_sections`
--

INSERT INTO `about_sections` (`id`, `section_type`, `title`, `content`, `image`, `sort_order`, `is_active`) VALUES
(1, 'value', 'Compassion', 'We treat every patient with empathy, dignity and respect.', NULL, 1, 1),
(2, 'value', 'Excellence', 'We pursue the highest clinical standards and continuous learning.', NULL, 2, 1),
(3, 'value', 'Integrity', 'Honest advice, transparent pricing and ethical practice always.', NULL, 3, 1),
(4, 'value', 'Innovation', 'We adopt proven new technology that improves outcomes.', NULL, 4, 1),
(5, 'why', 'Multi-speciality expertise', '50+ specialities under one roof so you never have to search for the right doctor.', NULL, 1, 1),
(6, 'why', '24x7 emergency care', 'Round-the-clock emergency, ICU and ambulance services.', NULL, 2, 1),
(7, 'why', 'Advanced technology', 'Robotic surgery, advanced imaging and a fully digital hospital.', NULL, 3, 1),
(8, 'why', 'Patient-first process', 'Easy online booking, cashless insurance support and clear communication.', NULL, 4, 1),
(9, 'milestone', '1999', 'Founded as a 50-bed community hospital.', NULL, 1, 1),
(10, 'milestone', '2008', 'Opened the first dedicated cancer institute.', NULL, 2, 1),
(11, 'milestone', '2016', 'Launched robotic surgery and the kidney transplant programme.', NULL, 3, 1),
(12, 'milestone', '2024', 'Crossed 2000 empanelled specialist doctors.', NULL, 4, 1);

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super','staff') NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `role`, `is_active`, `last_login`, `created_at`) VALUES
(1, 'Administrator', 'admin@123.com', '$2y$10$2SPU.9zVnwes3FIhpQ7NcOSHVyERXIUM5rWZ5TjL.PMYi7fgfJJJ2', 'super', 1, '2026-10-27 11:30:40', '2026-10-21 05:33:17');

-- --------------------------------------------------------

--
-- Table structure for table `admin_permissions`
--

CREATE TABLE `admin_permissions` (
  `admin_id` int(10) UNSIGNED NOT NULL,
  `page` varchar(60) NOT NULL,
  `can_view` tinyint(1) NOT NULL DEFAULT 0,
  `can_add` tinyint(1) NOT NULL DEFAULT 0,
  `can_edit` tinyint(1) NOT NULL DEFAULT 0,
  `can_delete` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_permissions`
--

INSERT INTO `admin_permissions` (`admin_id`, `page`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
(2, 'members', 1, 1, 1, 0),
(2, 'banners', 1, 0, 0, 0),
(2, 'doctors', 1, 1, 1, 0),
(2, 'gallery', 1, 0, 0, 0),
(2, 'videos', 1, 0, 0, 0),
(2, 'events', 1, 1, 1, 1),
(2, 'popups', 1, 0, 0, 0),
(2, 'appointments', 1, 0, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `ads`
--

CREATE TABLE `ads` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(190) NOT NULL,
  `image` varchar(255) NOT NULL,
  `alt` varchar(255) DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `button_text` varchar(60) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ads`
--

INSERT INTO `ads` (`id`, `title`, `image`, `alt`, `link`, `button_text`, `sort_order`, `is_active`) VALUES
(1, 'Health checkup', 'demo/ad-1.svg', 'Master health checkup package', 'contact.php', 'Book a Checkup', 1, 1),
(2, 'test', 'ads/261021-6e277d7cf27d.png', NULL, 'http://localhost/labsite/index.php', NULL, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED DEFAULT NULL,
  `doctor_name` varchar(190) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `preferred_date` date DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('new','contacted','confirmed','cancelled') NOT NULL DEFAULT 'new',
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `banners`
--

CREATE TABLE `banners` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(190) NOT NULL,
  `image` varchar(255) NOT NULL,
  `alt` varchar(255) DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `button_text` varchar(60) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banners`
--

INSERT INTO `banners` (`id`, `title`, `image`, `alt`, `link`, `button_text`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Expert care', 'banners/261023-25b9552583a8.jpg', 'Expert doctors ready to help', 'doctors.php', 'Find a Doctor', 1, 1, '2026-10-21 05:33:17'),
(2, 'Cancer care', 'banners/261023-55df567f8d7c.jpg', 'Advanced cancer care institute', 'doctors.php?q=cancer', 'Explore Cancer Care', 2, 1, '2026-10-21 05:33:17'),
(3, 'Plain banner (no link)', 'banners/261023-7a6bd8144ff6.jpg', 'Hospital campus banner – no link, so no button is shown', NULL, NULL, 3, 1, '2026-10-21 05:33:17');

-- --------------------------------------------------------

--
-- Table structure for table `blogs`
--

CREATE TABLE `blogs` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(220) NOT NULL,
  `title` varchar(220) NOT NULL,
  `excerpt` varchar(400) DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `author` varchar(120) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blogs`
--

INSERT INTO `blogs` (`id`, `slug`, `title`, `excerpt`, `content`, `image`, `author`, `is_active`, `created_at`) VALUES
(1, '10-heart-healthy-habits', '10 heart-healthy habits you can start today', 'Small daily choices make a big difference to your cardiovascular health. Here is where to begin.', 'Heart disease remains a leading cause of death, but most risk factors are in your control.\n\nStart with regular movement, a balanced plate, enough sleep and annual health checks. Avoid tobacco and limit alcohol.\n\nIf you have a family history of heart disease, speak to a cardiologist about screening.', NULL, 'Dr. Anil Sharma', 1, '2026-10-01 04:30:00'),
(2, 'early-signs-of-cancer', 'Early signs of cancer you should never ignore', 'Detecting cancer early dramatically improves outcomes. Learn which symptoms need a prompt check-up.', 'Persistent cough, unexplained weight loss, lumps, non-healing sores or unusual bleeding should always be evaluated.\n\nRegular screening such as mammography, Pap smear and colonoscopy can find cancer before symptoms appear.', NULL, 'Dr. Meera Nair', 1, '2026-10-05 04:30:00'),
(3, 'kidney-care-tips', 'Kidney care: simple tips to protect your kidneys', 'Your kidneys work 24x7. Here is how to keep them healthy for life.', 'Stay hydrated, keep blood pressure and blood sugar under control, avoid over-the-counter painkillers and get a yearly kidney function test if you are at risk.', NULL, 'Dr. Sanjay Gupta', 1, '2026-10-09 04:30:00'),
(4, 'child-vaccination-guide', 'A parent\'s guide to child vaccinations', 'Which vaccines does your child need, and when? A simple schedule for parents.', 'Vaccines protect children from serious diseases. Follow the national immunisation schedule and keep your child\'s vaccination card updated.\n\nTalk to your paediatrician about optional vaccines.', NULL, 'Dr. Ananya Iyer', 1, '2026-10-12 04:30:00'),
(5, 'joint-pain-relief', 'When is joint pain a sign you need an orthopaedic consult?', 'Not all joint pain is normal ageing. Know the red flags.', 'Swelling, night pain, stiffness that lasts for more than an hour in the morning or reduced movement should be checked by an orthopaedic specialist.', NULL, 'Dr. Kavita Rao', 1, '2026-10-15 04:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `bot_faqs`
--

CREATE TABLE `bot_faqs` (
  `id` int(10) UNSIGNED NOT NULL,
  `keywords` varchar(300) NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bot_faqs`
--

INSERT INTO `bot_faqs` (`id`, `keywords`, `question`, `answer`, `is_active`) VALUES
(1, 'appointment, book, booking, consult', 'How do I book an appointment?', 'Open the <a href=\"doctors.php\">Our Doctors</a> page, choose a doctor and click <b>Book Appointment</b>. Your request will be sent to the doctor on WhatsApp.', 1),
(2, 'timing, hours, open, time', 'What are your timings?', 'OPD runs Mon - Sat, 8:00 AM - 8:00 PM. Emergency services are open 24x7.', 1),
(3, 'emergency, ambulance', 'Emergency / ambulance', 'For emergencies please call us immediately using the green call button on this page.', 1),
(4, 'address, location, where, direction', 'Where are you located?', 'You will find our address and map on the <a href=\"contact.php\">Contact</a> page.', 1),
(5, 'cancer, oncology', 'Cancer treatment', 'Search \"cancer\" on the <a href=\"doctors.php?q=cancer\">Our Doctors</a> page to see all oncology specialists.', 1),
(6, 'insurance, cashless, tpa', 'Do you accept insurance?', 'Yes, we support cashless treatment with most major insurers. Please contact our front desk for details.', 1);

-- --------------------------------------------------------

--
-- Table structure for table `designations`
--

CREATE TABLE `designations` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `tier` smallint(6) NOT NULL DEFAULT 10,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `designations`
--

INSERT INTO `designations` (`id`, `name`, `tier`, `sort_order`) VALUES
(1, 'Chairman', 1, 1),
(2, 'Co-Chairman', 2, 2),
(3, 'Director Advt.', 3, 3),
(4, 'Director Finance', 3, 4),
(5, 'Director Admn.', 3, 5),
(6, 'Patron', 4, 6),
(7, 'President', 5, 7);

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(190) NOT NULL,
  `name` varchar(190) NOT NULL,
  `designation` varchar(190) DEFAULT NULL,
  `experience_years` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `qualifications` varchar(500) DEFAULT NULL,
  `expertise` varchar(1000) DEFAULT NULL,
  `location` varchar(190) DEFAULT NULL,
  `dmc_reg_no` varchar(60) DEFAULT NULL,
  `address` varchar(500) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `photo_url` varchar(500) DEFAULT NULL,
  `spouse_name` varchar(190) DEFAULT NULL,
  `spouse_speciality` varchar(190) DEFAULT NULL,
  `spouse_dmc_reg_no` varchar(60) DEFAULT NULL,
  `spouse_phone` varchar(30) DEFAULT NULL,
  `spouse_address` varchar(500) DEFAULT NULL,
  `spouse_image` varchar(255) DEFAULT NULL,
  `spouse_photo_url` varchar(500) DEFAULT NULL,
  `show_spouse` tinyint(1) NOT NULL DEFAULT 0,
  `about` text DEFAULT NULL,
  `education` text DEFAULT NULL,
  `work_experience` text DEFAULT NULL,
  `treatments` text DEFAULT NULL,
  `awards` text DEFAULT NULL,
  `memberships` text DEFAULT NULL,
  `languages` varchar(255) DEFAULT NULL,
  `opd_timings` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `facebook` varchar(500) DEFAULT NULL,
  `instagram` varchar(500) DEFAULT NULL,
  `twitter` varchar(500) DEFAULT NULL,
  `linkedin` varchar(500) DEFAULT NULL,
  `youtube` varchar(500) DEFAULT NULL,
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `pin_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`id`, `slug`, `name`, `designation`, `experience_years`, `qualifications`, `expertise`, `location`, `image`, `about`, `education`, `work_experience`, `treatments`, `awards`, `memberships`, `languages`, `opd_timings`, `phone`, `whatsapp`, `email`, `facebook`, `instagram`, `twitter`, `linkedin`, `youtube`, `is_pinned`, `pin_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'dr-anil-sharma', 'Dr. Anil Sharma', 'Senior Consultant, Cardiology', 22, 'MBBS, MD (Medicine), DM (Cardiology)', 'Interventional Cardiology | Heart Failure | Coronary Angioplasty', 'CarePlus Hospital - Noida', NULL, 'Dr. Anil Sharma is a senior interventional cardiologist with over two decades of experience in complex angioplasty, structural heart procedures and preventive cardiology.\n\nHe has performed more than 8,000 cardiac procedures and is known for his patient-first, evidence-based approach.', 'MBBS - AIIMS, New Delhi\nMD (Medicine) - PGIMER, Chandigarh\nDM (Cardiology) - AIIMS, New Delhi', 'Senior Consultant, CarePlus Hospital (2012 - Present)\nConsultant Cardiologist, Max Healthcare (2005 - 2012)', 'Coronary Angioplasty\nBypass Surgery Evaluation\nPacemaker Implantation\nHeart Failure Management\nPreventive Cardiology', 'Best Interventional Cardiologist Award 2019\nFellow, European Society of Cardiology', 'Cardiological Society of India\nEuropean Society of Cardiology', 'English, Hindi', 'Mon - Fri : 10:00 AM - 2:00 PM\nSat : 10:00 AM - 12:00 PM', '+91 98765 00001', '919876500001', NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17'),
(2, 'dr-meera-nair', 'Dr. Meera Nair', 'Director, Medical Oncology', 18, 'MBBS, MD (Internal Medicine), DM (Medical Oncology)', 'Breast Cancer | Liver Cancer | Immunotherapy | Targeted Therapy', 'CarePlus Cancer Institute', NULL, 'Dr. Meera Nair leads the medical oncology programme and specialises in personalised cancer treatment using targeted therapy and immunotherapy.', 'MBBS - Kasturba Medical College\nMD - CMC Vellore\nDM (Medical Oncology) - Tata Memorial Centre', 'Director, CarePlus Cancer Institute (2016 - Present)\nConsultant, Tata Memorial Hospital (2008 - 2016)', 'Chemotherapy\nImmunotherapy\nTargeted Therapy\nBreast Cancer Treatment\nLiver Cancer Treatment', 'Oncology Excellence Award 2021', 'ESMO\nIndian Society of Medical and Paediatric Oncology', 'English, Hindi, Malayalam', 'Mon - Sat : 11:00 AM - 4:00 PM', '+91 98765 00002', '919876500002', NULL, NULL, NULL, NULL, NULL, NULL, 1, 2, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17'),
(3, 'dr-rohan-mehta', 'Dr. Rohan Mehta', 'Senior Consultant, Surgical Oncology', 15, 'MBBS, MS (General Surgery), MCh (Surgical Oncology)', 'Gastrointestinal Cancer Surgery | Liver Cancer Surgery | Robotic Oncosurgery', 'CarePlus Cancer Institute', NULL, 'Dr. Rohan Mehta is a surgical oncologist focused on minimally invasive and robotic surgery for gastrointestinal and hepatobiliary cancers.', 'MBBS - Grant Medical College\nMS - KEM Hospital\nMCh (Surgical Oncology) - Tata Memorial Centre', 'Senior Consultant, CarePlus Cancer Institute (2015 - Present)', 'Liver Cancer Surgery\nColorectal Cancer Surgery\nRobotic Surgery\nHIPEC', '', 'ASCO, ISO', 'English, Hindi, Marathi', 'Tue - Sat : 10:00 AM - 1:00 PM', '+91 98765 00003', '919876500003', NULL, NULL, NULL, NULL, NULL, NULL, 1, 3, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17'),
(4, 'dr-priya-kapoor', 'Dr. Priya Kapoor', 'Consultant, Radiation Oncology', 12, 'MBBS, MD (Radiotherapy)', 'Stereotactic Radiotherapy | IMRT | Head and Neck Cancer', 'CarePlus Cancer Institute', NULL, 'Dr. Priya Kapoor delivers precise radiation treatment using advanced IMRT, IGRT and stereotactic techniques.', 'MBBS - Lady Hardinge Medical College\nMD (Radiotherapy) - AIIMS', 'Consultant, CarePlus Cancer Institute (2018 - Present)', 'IMRT\nIGRT\nStereotactic Radiosurgery\nBrachytherapy', '', 'ESTRO, AROI', 'English, Hindi', 'Mon - Fri : 9:00 AM - 1:00 PM', '+91 98765 00004', '919876500004', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17'),
(5, 'dr-sanjay-gupta', 'Dr. Sanjay Gupta', 'Head of Nephrology', 20, 'MBBS, MD, DM (Nephrology)', 'Kidney Transplant | Dialysis | Chronic Kidney Disease', 'CarePlus Hospital - Noida', NULL, 'Dr. Sanjay Gupta heads the nephrology and kidney transplant unit with a focus on preserving kidney function and safe transplantation.', 'MBBS - MAMC Delhi\nMD - AIIMS\nDM (Nephrology) - SGPGI Lucknow', 'Head of Nephrology, CarePlus Hospital (2010 - Present)', 'Kidney Transplant\nHaemodialysis\nPeritoneal Dialysis\nCKD Clinic', 'Excellence in Transplantation 2018', 'Indian Society of Nephrology', 'English, Hindi', 'Mon - Sat : 9:00 AM - 12:00 PM', '+91 98765 00005', '919876500005', NULL, NULL, NULL, NULL, NULL, NULL, 1, 4, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17'),
(6, 'dr-kavita-rao', 'Dr. Kavita Rao', 'Senior Consultant, Orthopaedics', 17, 'MBBS, MS (Orthopaedics), Fellowship in Joint Replacement', 'Knee Replacement | Hip Replacement | Sports Injury', 'CarePlus Hospital - Noida', NULL, 'Dr. Kavita Rao is an orthopaedic surgeon specialising in robotic-assisted joint replacement and sports medicine.', 'MBBS - JIPMER\nMS (Orthopaedics) - AIIMS\nFellowship - Sydney, Australia', 'Senior Consultant, CarePlus Hospital (2014 - Present)', 'Total Knee Replacement\nHip Replacement\nArthroscopy\nSports Injury', '', 'Indian Orthopaedic Association', 'English, Hindi, Telugu', 'Mon - Fri : 2:00 PM - 6:00 PM', '+91 98765 00006', '919876500006', NULL, NULL, NULL, NULL, NULL, NULL, 1, 5, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17'),
(7, 'dr-vikram-singh', 'Dr. Vikram Singh', 'Consultant, Neurology', 14, 'MBBS, MD, DM (Neurology)', 'Stroke | Epilepsy | Headache & Migraine | Movement Disorders', 'CarePlus Hospital - Noida', NULL, 'Dr. Vikram Singh treats a wide range of neurological conditions with an emphasis on stroke care and epilepsy management.', 'MBBS - KGMU Lucknow\nMD - PGIMER\nDM (Neurology) - NIMHANS', 'Consultant Neurologist, CarePlus Hospital (2016 - Present)', 'Stroke Thrombolysis\nEpilepsy Management\nMigraine Clinic\nParkinson Disease', '', 'Indian Academy of Neurology', 'English, Hindi, Punjabi', 'Mon - Sat : 4:00 PM - 7:00 PM', '+91 98765 00007', '919876500007', NULL, NULL, NULL, NULL, NULL, NULL, 1, 6, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17'),
(8, 'dr-ananya-iyer', 'Dr. Ananya Iyer', 'Senior Consultant, Paediatrics', 16, 'MBBS, MD (Paediatrics), DCH', 'Newborn Care | Childhood Infections | Vaccination | Growth & Development', 'CarePlus Women & Child Centre', NULL, 'Dr. Ananya Iyer is a caring paediatrician who partners with parents to keep children healthy from birth through adolescence.', 'MBBS - Madras Medical College\r\nMD (Paediatrics) - AIIMS\r\nDCH - London', 'Senior Consultant, CarePlus (2013 - Present)', 'Vaccination\r\nNewborn Screening\r\nGrowth Monitoring\r\nPaediatric Asthma', NULL, 'Indian Academy of Paediatrics', 'English, Hindi, Tamil', 'Mon - Sat : 9:00 AM - 1:00 PM', '+91 98765 00008', '919876500008', NULL, NULL, NULL, NULL, NULL, NULL, 1, 7, 1, '2026-10-21 05:33:17', '2026-10-23 06:00:45'),
(9, 'dr-arjun-malhotra', 'Dr. Arjun Malhotra', 'Consultant, Urology', 13, 'MBBS, MS, MCh (Urology)', 'Kidney Stones | Prostate Cancer | Laser Urology | Andrology', 'CarePlus Hospital - Noida', NULL, 'Dr. Arjun Malhotra specialises in minimally invasive and laser procedures for stones, prostate disease and urological cancers.', 'MBBS - Maulana Azad Medical College\nMS - AIIMS\nMCh (Urology) - SGPGI', 'Consultant Urologist, CarePlus Hospital (2017 - Present)', 'RIRS & PCNL\nHoLEP Laser Prostate Surgery\nUrological Cancer Surgery', '', 'Urological Society of India', 'English, Hindi', 'Mon - Fri : 11:00 AM - 3:00 PM', '+91 98765 00009', '919876500009', NULL, NULL, NULL, NULL, NULL, NULL, 1, 0, 1, '2026-10-21 05:33:17', '2026-10-22 05:46:43'),
(10, 'dr-neha-verma', 'Dr. Neha Verma', 'Senior Consultant, Gastroenterology & Hepatology', 15, 'MBBS, MD, DM (Gastroenterology)', 'Liver Diseases | Endoscopy | Liver Transplant Hepatology | IBD', 'CarePlus Hospital - Noida', NULL, 'Dr. Neha Verma manages complex liver and digestive disorders and runs the advanced endoscopy suite.', 'MBBS - AIIMS\nMD - PGIMER\nDM (Gastroenterology) - AIIMS', 'Senior Consultant, CarePlus Hospital (2015 - Present)', 'Therapeutic Endoscopy\nHepatitis Management\nCirrhosis Care\nLiver Transplant Evaluation', '', 'Indian National Association for Study of the Liver', 'English, Hindi', 'Mon - Sat : 10:00 AM - 1:00 PM', '+91 98765 00010', '919876500010', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17'),
(11, 'dr-farhan-ali', 'Dr. Farhan Ali', 'Consultant, Haemato-Oncology', 11, 'MBBS, MD, DM (Clinical Haematology)', 'Leukaemia | Lymphoma | Bone Marrow Transplant', 'CarePlus Cancer Institute', NULL, 'Dr. Farhan Ali treats blood cancers and disorders and is part of the bone marrow transplant team.', 'MBBS - Aligarh Muslim University\nMD - AIIMS\nDM - CMC Vellore', 'Consultant, CarePlus Cancer Institute (2019 - Present)', 'Bone Marrow Transplant\nLeukaemia Treatment\nLymphoma Treatment', '', 'Indian Society of Haematology', 'English, Hindi, Urdu', 'Tue - Sat : 2:00 PM - 5:00 PM', '+91 98765 00011', '919876500011', NULL, NULL, NULL, NULL, NULL, NULL, 1, 0, 1, '2026-10-21 05:33:17', '2026-10-22 05:47:11'),
(12, 'dr-sunita-bose', 'Dr. Sunita Bose', 'Senior Consultant, Gynaecologic Oncology', 19, 'MBBS, MS (Obstetrics & Gynaecology), MCh (Gynaecologic Oncology)', 'Ovarian Cancer | Cervical Cancer | Uterine Cancer | Robotic Surgery', 'CarePlus Cancer Institute', NULL, 'Dr. Sunita Bose is a gynaecologic oncologist with extensive experience in surgical treatment of cancers of the female reproductive tract.', 'MBBS - Calcutta Medical College\nMS - AIIMS\nMCh - Tata Memorial Centre', 'Senior Consultant, CarePlus Cancer Institute (2014 - Present)', 'Cytoreductive Surgery\nRobotic Hysterectomy\nFertility-sparing Cancer Surgery', '', 'International Gynecologic Cancer Society', 'English, Hindi, Bengali', 'Mon - Fri : 10:00 AM - 2:00 PM', '+91 98765 00012', '919876500012', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 1, '2026-10-21 05:33:17', '2026-10-21 05:33:17');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_specialties`
--

CREATE TABLE `doctor_specialties` (
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `specialty_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor_specialties`
--

INSERT INTO `doctor_specialties` (`doctor_id`, `specialty_id`) VALUES
(1, 1),
(2, 6),
(2, 9),
(2, 15),
(2, 17),
(3, 6),
(3, 10),
(3, 15),
(4, 6),
(4, 11),
(4, 14),
(5, 2),
(6, 3),
(7, 4),
(7, 25),
(8, 7),
(9, 8),
(10, 5),
(10, 16),
(11, 6),
(11, 12),
(11, 24),
(12, 6),
(12, 13);

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(220) NOT NULL,
  `image` varchar(255) NOT NULL,
  `alt` varchar(255) DEFAULT NULL,
  `event_date` date DEFAULT NULL,
  `location` varchar(190) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `is_popup` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `image`, `alt`, `event_date`, `location`, `description`, `link`, `is_popup`, `is_active`, `created_at`) VALUES
(1, 'Free Heart Check-up Camp', 'demo/event-1.svg', 'Free heart check-up camp banner', '2026-11-10', 'CarePlus Hospital, Noida', 'Free ECG, BP and cardiology consultation for everyone. Registration is open.', NULL, 1, 1, '2026-10-21 05:33:17'),
(2, 'Cancer Awareness Walk', 'demo/event-2.svg', 'Cancer awareness walk banner', '2026-11-22', 'Sector 62 Park, Noida', 'Join our doctors and survivors for a walk to spread awareness about early detection.', NULL, 0, 1, '2026-10-21 05:33:17'),
(3, 'Diabetes Care Workshop', 'demo/event-3.svg', 'Diabetes care workshop banner', '2026-12-05', 'CarePlus Auditorium', 'Learn diet, exercise and medication tips from our endocrinologists.', NULL, 0, 1, '2026-10-21 05:33:17');

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(190) DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `alt` varchar(255) NOT NULL,
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery`
--

INSERT INTO `gallery` (`id`, `title`, `image`, `alt`, `is_pinned`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Reception', 'demo/gallery-1.svg', 'Hospital reception area', 1, 1, 1, '2026-10-21 05:33:17'),
(2, 'Operation theatre', 'demo/gallery-2.svg', 'Modern operation theatre', 1, 2, 1, '2026-10-21 05:33:17'),
(3, 'Patient room', 'demo/gallery-3.svg', 'Comfortable private patient room', 1, 3, 1, '2026-10-21 05:33:17'),
(4, 'Diagnostics lab', 'demo/gallery-4.svg', 'Advanced diagnostics laboratory', 1, 4, 1, '2026-10-21 05:33:17'),
(5, 'Pharmacy', 'demo/gallery-5.svg', 'In-house pharmacy', 1, 5, 1, '2026-10-21 05:33:17'),
(6, 'Cafeteria', 'demo/gallery-6.svg', 'Hospital cafeteria', 0, 6, 1, '2026-10-21 05:33:17');

-- --------------------------------------------------------

--
-- Table structure for table `home_sections`
--

CREATE TABLE `home_sections` (
  `id` int(10) UNSIGNED NOT NULL,
  `skey` varchar(40) NOT NULL,
  `label` varchar(80) NOT NULL,
  `eyebrow` varchar(80) DEFAULT NULL,
  `title` varchar(190) DEFAULT NULL,
  `subtitle` varchar(400) DEFAULT NULL,
  `btn_text` varchar(60) DEFAULT NULL,
  `btn_link` varchar(300) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `home_sections`
--

INSERT INTO `home_sections` (`id`, `skey`, `label`, `eyebrow`, `title`, `subtitle`, `btn_text`, `btn_link`, `sort_order`, `is_active`) VALUES
(1, 'hero', 'Hero banner slider', NULL, NULL, NULL, NULL, NULL, 1, 1),
(2, 'search', 'Quick doctor search', NULL, NULL, NULL, NULL, NULL, 2, 1),
(3, 'about', 'About section', 'About Us', NULL, NULL, 'Know More', 'about.php', 3, 1),
(4, 'doctors', 'Doctors slider (pinned doctors)', 'Our Specialists', 'Meet Our Doctors', 'Consult experienced specialists across every discipline.', 'View All Doctors', 'doctors.php', 4, 1),
(5, 'ads', 'Advertisement strip', NULL, NULL, NULL, NULL, NULL, 5, 1),
(6, 'gallery', 'Gallery slider (pinned photos)', 'Gallery', 'Inside Our Hospital', 'A glimpse of our facilities and community.', 'View Gallery', 'gallery.php', 6, 1),
(7, 'videos', 'Video slider (pinned videos)', 'Videos', 'Watch & Learn', 'Talks, awareness sessions and health tips.', 'All Videos', 'videos.php', 7, 1),
(8, 'committee', 'Committee members', 'Leadership', 'Our Committee', 'Meet the people who guide the association.', 'Full Committee', 'team/directory-committee', 8, 1),
(9, 'testimonials', 'Testimonials', 'Testimonials', 'What People Say', 'Kind words from the people we serve.', NULL, NULL, 9, 1),
(10, 'blogs', 'Latest blogs (4)', 'Health Blog', 'Latest From Our Blog', 'Health advice and news from our doctors.', 'All Articles', 'blog.php', 10, 1),
(11, 'cta', 'Call-to-action banner', NULL, NULL, NULL, NULL, NULL, 11, 1);

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
--

CREATE TABLE `inquiries` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `subject` varchar(190) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('new','contacted','closed') NOT NULL DEFAULT 'new',
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(190) NOT NULL,
  `name` varchar(190) NOT NULL,
  `qualification` varchar(255) DEFAULT NULL,
  `specialization` varchar(255) DEFAULT NULL,
  `organization` varchar(190) DEFAULT NULL,
  `city` varchar(120) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `message` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `facebook` varchar(500) DEFAULT NULL,
  `instagram` varchar(500) DEFAULT NULL,
  `twitter` varchar(500) DEFAULT NULL,
  `linkedin` varchar(500) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `slug`, `name`, `qualification`, `specialization`, `organization`, `city`, `bio`, `message`, `phone`, `email`, `whatsapp`, `facebook`, `instagram`, `twitter`, `linkedin`, `image`, `is_featured`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'manikant-singhal', 'Dr. Manikant Singhal', NULL, NULL, NULL, NULL, NULL, 'Dear friends\r\n\r\nIt\'s an honour for me to present this 2019 edition of the directory of Indian Medical Association Rohini zone. There was an acute need for updation of the last directory in view of fast expansion in last 2 years.\r\n\r\nIn the era of Google and easy availability of Internet, a print directory may seem to be a futile exercise. But this compendium gives us a feeling of belonging to an association.\r\n\r\nIt has been a \"task extra ordinary\" to compile all the data from all members and we have succeeded to do this to a large extent. However there might be some errors and omissions which could not be corrected. I request all members to communicate such errors to the office so that corrections can be taken care of. An eversion of the directory will be available to members soon.\r\n\r\nI am thankful to all my team of office bearers and Mr Alok Agrawal for their kind cooperation and support in bringing out this directory. I am also thankful to all members and advertisers who have given us funds to bring out this document in present shape.\r\n\r\nI hope this will serve the purpose of members for their day to day need.\r\n\r\nWith warm regards\r\n\r\nDr. M K Singhal\r\nChairman, Directory Committee', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/manikant-singhal.jpg', 1, 1, 1, '2026-10-21 05:33:28', '2026-10-21 07:35:03'),
(2, 'vikas-sharma', 'Dr. Vikas Sharma', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/vikas-sharma.jpg', 1, 2, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(3, 'rakesh-bindal', 'Dr. Rakesh Bindal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/rakesh-bindal.jpg', 1, 3, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(4, 'naveen-rana', 'Dr. Naveen Rana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/naveen-rana.jpg', 1, 4, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(5, 'ruchi-singhal', 'Dr. Ruchi Singhal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/ruchi-singhal.jpg', 1, 5, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(6, 'rupesh-sharma', 'Dr. Rupesh Sharma', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/rupesh-sharma.jpg', 1, 6, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(7, 'amardeep-sachdeva', 'Dr. Amardeep Sachdeva', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/amardeep-sachdeva.jpg', 1, 7, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(8, 'kd-tiwari', 'Dr. K. D. Tiwari', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/kd-tiwari.jpg', 1, 8, 1, '2026-10-21 05:33:28', '2026-10-22 05:48:00'),
(9, 'ajay-gambhir', 'Dr. Ajay Gambhir', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/ajay-gambhir.jpg', 1, 9, 1, '2026-10-21 05:33:28', '2026-10-22 05:48:13'),
(10, 'rakesh-gupta', 'Dr. Rakesh Gupta', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/rakesh-gupta.jpg', 1, 10, 1, '2026-10-21 05:33:28', '2026-10-22 05:48:19'),
(11, 'vp-thakral', 'Dr. V. P. Thakral', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/vp-thakral.jpg', 0, 11, 1, '2026-10-21 05:33:28', '2026-10-22 05:52:13'),
(12, 'vk-kohli', 'Dr. V. K. Kohli', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/vk-kohli.jpg', 0, 12, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(13, 'jk-khatri', 'Dr. J. K. Khatri', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/jk-khatri.jpg', 0, 13, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(14, 'rajiv-chawla', 'Dr. Rajiv Chawla', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/rajiv-chawla.jpg', 0, 14, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(15, 'arinjaya-jain', 'Dr. Arinjaya Jain', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/arinjaya-jain.jpg', 0, 15, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(16, 'ravi-gupta', 'Dr. Ravi Gupta', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/ravi-gupta.jpg', 0, 16, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(17, 'tarun-dubey', 'Dr. Tarun Dubey', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/tarun-dubey.jpg', 0, 17, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(18, 'amareshwar-narayan', 'Dr. Amareshwar Narayan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/amareshwar-narayan.jpg', 0, 18, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(19, 'atul-goel', 'Dr. Atul Goel', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/atul-goel.jpg', 0, 19, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(20, 'gp-cally', 'Dr. G. P. Cally', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/gp-cally.jpg', 0, 20, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(21, 'gp-kaushal', 'Dr. G. P. Kaushal', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/gp-kaushal.jpg', 0, 21, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28'),
(22, 'kuldeep-singh', 'Dr. Kuldeep Singh', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'members/kuldeep-singh.jpg', 0, 22, 1, '2026-10-21 05:33:28', '2026-10-21 05:33:28');

-- --------------------------------------------------------

--
-- Table structure for table `member_groups`
--

CREATE TABLE `member_groups` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(170) NOT NULL,
  `layout` enum('org','grid') NOT NULL DEFAULT 'grid',
  `show_term` tinyint(1) NOT NULL DEFAULT 0,
  `intro` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `member_groups`
--

INSERT INTO `member_groups` (`id`, `name`, `slug`, `layout`, `show_term`, `intro`, `sort_order`, `is_active`) VALUES
(1, 'Directory Committee', 'directory-committee', 'org', 0, 'The people who guide and govern our directory and association.', 1, 1),
(2, 'Patrons', 'patrons', 'grid', 0, 'Senior members whose guidance and support we gratefully acknowledge.', 2, 1),
(3, 'Past Presidents', 'past-presidents', 'grid', 1, 'Presidents who have led the association since 1994.', 3, 1);

-- --------------------------------------------------------

--
-- Table structure for table `member_roles`
--

CREATE TABLE `member_roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `member_id` int(10) UNSIGNED NOT NULL,
  `group_id` int(10) UNSIGNED NOT NULL,
  `designation_id` int(10) UNSIGNED DEFAULT NULL,
  `term` varchar(80) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `member_roles`
--

INSERT INTO `member_roles` (`id`, `member_id`, `group_id`, `designation_id`, `term`, `sort_order`) VALUES
(3, 3, 1, 2, NULL, 3),
(4, 4, 1, 3, NULL, 4),
(5, 5, 1, 4, NULL, 5),
(6, 6, 1, 5, NULL, 6),
(7, 7, 1, 4, NULL, 7),
(8, 8, 2, 6, NULL, 1),
(9, 9, 2, 6, NULL, 2),
(10, 10, 2, 6, NULL, 3),
(11, 11, 2, 6, NULL, 4),
(12, 12, 2, 6, NULL, 5),
(13, 8, 3, 7, '1994-1995 & 2014-2015', 1),
(14, 9, 3, 7, '1995-1996', 2),
(15, 13, 3, 7, '1996-1997 & 2001-2002', 3),
(16, 11, 3, 7, '1997-1998', 4),
(17, 12, 3, 7, '1998-1999 & 2004-2005', 5),
(18, 14, 3, 7, '1999-2000', 6),
(19, 15, 3, 7, '2000-2001', 7),
(20, 16, 3, 7, '2002-2003', 8),
(21, 17, 3, 7, '2003-2004', 9),
(22, 10, 3, 7, '2005-2006', 10),
(23, 18, 3, 7, '2006-2007', 11),
(25, 19, 3, 7, '2008-2009 & 2016-2017', 13),
(26, 20, 3, 7, '2009-2010', 14),
(27, 21, 3, 7, '2010-2012', 15),
(28, 5, 3, 7, NULL, 16),
(29, 7, 3, 7, NULL, 17),
(30, 22, 3, 7, '2015-2016', 18),
(32, 3, 3, 7, '2019-2020', 20),
(37, 1, 1, 1, NULL, 0),
(38, 1, 3, 7, '2007-2008', 1),
(39, 2, 1, 2, NULL, 0),
(40, 2, 3, 7, '2017-2019', 1);

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `location` enum('header','footer') NOT NULL DEFAULT 'header',
  `parent_id` int(10) UNSIGNED DEFAULT NULL,
  `label` varchar(80) NOT NULL,
  `url` varchar(300) NOT NULL,
  `open_new` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `location`, `parent_id`, `label`, `url`, `open_new`, `sort_order`, `is_active`) VALUES
(1, 'header', NULL, 'Home', '/', 0, 1, 1),
(2, 'header', NULL, 'About Us', 'about.php', 0, 2, 1),
(3, 'header', NULL, 'Our Doctors', 'doctors.php', 0, 3, 1),
(4, 'header', NULL, 'Our Team', 'team/directory-committee', 0, 4, 1),
(5, 'header', NULL, 'Media', 'gallery.php', 0, 5, 1),
(6, 'header', NULL, 'Blog', 'blog.php', 0, 6, 1),
(7, 'header', NULL, 'Contact Us', 'contact.php', 0, 7, 1),
(8, 'header', 4, 'Directory Committee', 'team/directory-committee', 0, 1, 1),
(9, 'header', 4, 'Patrons', 'team/patrons', 0, 2, 1),
(10, 'header', 4, 'Past Presidents', 'team/past-presidents', 0, 3, 1),
(11, 'header', 4, 'Chairman\'s Message', 'message.php', 0, 4, 1),
(12, 'header', 5, 'Photo Gallery', 'gallery.php', 0, 1, 1),
(13, 'header', 5, 'Videos', 'videos.php', 0, 2, 1),
(14, 'header', 5, 'Events', 'events.php', 0, 3, 1),
(15, 'footer', NULL, 'Home', '/', 0, 1, 1),
(16, 'footer', NULL, 'About Us', 'about.php', 0, 2, 1),
(17, 'footer', NULL, 'Our Doctors', 'doctors.php', 0, 3, 1),
(18, 'footer', NULL, 'Directory Committee', 'team/directory-committee', 0, 4, 1),
(19, 'footer', NULL, 'Gallery', 'gallery.php', 0, 5, 1),
(20, 'footer', NULL, 'Events', 'events.php', 0, 6, 1),
(21, 'footer', NULL, 'Blog', 'blog.php', 0, 7, 1),
(22, 'footer', NULL, 'Contact Us', 'contact.php', 0, 8, 1),
(23, 'footer', NULL, 'Privacy Policy', 'p/privacy-policy', 0, 9, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(190) NOT NULL,
  `title` varchar(190) NOT NULL,
  `subtitle` varchar(300) DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `meta_description` varchar(300) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pages`
--

INSERT INTO `pages` (`id`, `slug`, `title`, `subtitle`, `content`, `image`, `meta_description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'privacy-policy', 'Privacy Policy', 'How we handle the information you share with us', 'Your privacy matters to us. This page explains in plain language what information we collect through this website and how we use it.\n\nInformation we collect: details you submit in appointment requests and the contact form (name, phone, email, message). We use them only to respond to you.\n\nSharing: appointment details are shared only with the doctor you chose and our care team. We do not sell your information.\n\nContact us any time to correct or remove your details.', NULL, 'How this website collects and uses your information.', 1, '2026-10-21 05:33:29', '2026-10-21 05:33:29');

-- --------------------------------------------------------

--
-- Table structure for table `popups`
--

CREATE TABLE `popups` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(190) DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `link` varchar(500) DEFAULT NULL,
  `button_text` varchar(60) DEFAULT NULL,
  `delay_seconds` smallint(5) UNSIGNED NOT NULL DEFAULT 5,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `popups`
--

INSERT INTO `popups` (`id`, `title`, `description`, `image`, `link`, `button_text`, `delay_seconds`, `is_active`, `updated_at`) VALUES
(1, 'Master Health Checkup', 'Comprehensive packages starting at just ₹1,999.', 'demo/popup-1.svg', 'contact.php', 'Book Now', 6, 1, '2026-10-21 05:33:17');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `skey` varchar(100) NOT NULL,
  `svalue` mediumtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`skey`, `svalue`) VALUES
('about_points', 'Experienced and certified specialists\n24x7 emergency and critical care\nTransparent treatment plans and pricing\nModern diagnostics and operation theatres'),
('about_text', 'For over two decades our multi-speciality hospital has combined advanced medical technology with a deeply human approach to care.\n\nOur panel of 2000+ doctors across 50+ specialities works as one team, so every patient gets the right expert, the right diagnosis and the right treatment plan.'),
('about_title', 'A hospital that puts patients first'),
('accreditations', 'NABH Accredited\nNABL Certified Laboratory\nISO 9001:2015\nJCI Standards Followed'),
('address', '12, Health Avenue, Sector 62, Noida, Uttar Pradesh 201301'),
('cta_button', 'Book Appointment'),
('cta_text', 'Book an appointment in under a minute. Our care team will confirm your slot on call or WhatsApp.'),
('cta_title', 'Need to consult a specialist?'),
('email', 'info@careplus.example'),
('event_popup_delay', '4'),
('facebook', 'https://facebook.com/'),
('hero_interval', '5000'),
('instagram', 'https://instagram.com/'),
('linkedin', 'https://linkedin.com/'),
('map_embed', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3504.0!2d77.36!3d28.58!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2sYour+Hospital!5e0!3m2!1sen!2sin'),
('map_link', 'https://maps.app.goo.gl/yourShortCode'),
('meta_description', 'Find and book appointments with top specialist doctors. Search by name, speciality or hospital.'),
('mission', 'To deliver safe, ethical and affordable healthcare that is centred around the patient and delivered by compassionate professionals.'),
('phone', '+91 98765 43210'),
('show_chatbot', '1'),
('site_name', 'CarePlus Hospitals'),
('stat1_label', 'Expert Doctors'),
('stat1_num', '2000+'),
('stat2_label', 'Specialities'),
('stat2_num', '50+'),
('stat3_label', 'Years of Care'),
('stat3_num', '25+'),
('stat4_label', 'Happy Patients'),
('stat4_num', '1M+'),
('story', 'CarePlus began as a 50-bed community hospital with a simple promise: no patient should have to search for the right doctor. Today we are a network of hospitals and clinics with thousands of clinicians, advanced technology and a culture built on empathy.\n\nWe invest continuously in people, research and infrastructure so that world-class treatment is available close to home.'),
('tagline', 'Compassionate care. Trusted doctors.'),
('twitter', 'https://x.com/'),
('vision', 'To be the most trusted healthcare network, known for clinical excellence, innovation and human warmth.'),
('whatsapp', '919876543210'),
('working_hours', 'Mon - Sat: 8:00 AM - 8:00 PM | Emergency: 24x7'),
('youtube', 'https://youtube.com/');

-- --------------------------------------------------------

--
-- Table structure for table `specialties`
--

CREATE TABLE `specialties` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(170) NOT NULL,
  `keywords` varchar(600) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `specialties`
--

INSERT INTO `specialties` (`id`, `name`, `slug`, `keywords`, `image`, `is_featured`, `sort_order`) VALUES
(1, 'Cardiology', 'cardiology', 'heart, cardiac, cardiologist, bp, blood pressure, chest pain', NULL, 1, 1),
(2, 'Nephrology', 'nephrology', 'kidney, renal, dialysis, kidney failure', NULL, 1, 2),
(3, 'Orthopaedics', 'orthopaedics', 'bone, joint, knee, hip, spine, fracture, ortho, sports injury', NULL, 1, 3),
(4, 'Neurology', 'neurology', 'brain, nerve, stroke, epilepsy, migraine, neurologist', NULL, 1, 4),
(5, 'Gastro Sciences', 'gastro-sciences', 'stomach, digestion, gastro, intestine, acidity, endoscopy', NULL, 1, 5),
(6, 'Cancer Care', 'cancer-care', 'cancer, oncology, oncologist, tumor, tumour, chemotherapy, radiation', NULL, 1, 6),
(7, 'Paediatric Medicine', 'paediatric-medicine', 'child, children, kids, baby, pediatric, paediatrician', NULL, 1, 7),
(8, 'Urology', 'urology', 'kidney stone, prostate, urinary, bladder, prostate cancer, kidney cancer', NULL, 1, 8),
(9, 'Medical Oncology', 'medical-oncology', 'cancer, oncology, chemotherapy, immunotherapy, tumor, oncologist', NULL, 0, 10),
(10, 'Surgical Oncology', 'surgical-oncology', 'cancer, oncology, tumor surgery, cancer surgery, oncosurgeon', NULL, 0, 11),
(11, 'Radiation Oncology', 'radiation-oncology', 'cancer, oncology, radiotherapy, radiation therapy, tumor', NULL, 0, 12),
(12, 'Haemato-Oncology', 'haemato-oncology', 'blood cancer, leukemia, lymphoma, myeloma, cancer, bone marrow transplant', NULL, 0, 13),
(13, 'Gynaecologic Oncology', 'gynaecologic-oncology', 'cancer, ovarian cancer, cervical cancer, uterine cancer, breast cancer, oncology', NULL, 0, 14),
(14, 'Head And Neck Oncology', 'head-and-neck-oncology', 'cancer, oral cancer, throat cancer, thyroid cancer, oncology', NULL, 0, 15),
(15, 'Gastrointestinal Oncology', 'gastrointestinal-oncology', 'cancer, liver cancer, stomach cancer, colon cancer, pancreatic cancer, oncology', NULL, 0, 16),
(16, 'Hepatology & Liver Transplant Hepatology', 'hepatology-liver-transplant', 'liver, liver cancer, hepatitis, cirrhosis, liver transplant, cancer', NULL, 0, 17),
(17, 'Breast Oncology', 'breast-oncology', 'breast cancer, cancer, mammography, oncology', NULL, 0, 18),
(18, 'Neuro Oncology', 'neuro-oncology', 'brain tumor, brain cancer, cancer, oncology', NULL, 0, 19),
(19, 'General Medicine', 'general-medicine', 'fever, physician, diabetes, infection, general physician', NULL, 0, 20),
(20, 'General Surgery', 'general-surgery', 'surgery, hernia, appendix, gallbladder, laparoscopic', NULL, 0, 21),
(21, 'General & Gi Surgery', 'general-gi-surgery', 'surgery, gi surgery, hernia, gallbladder, intestine', NULL, 0, 22),
(22, 'Gynaecology', 'gynaecology', 'women, pregnancy, obstetrics, pcos, gynecology, maternity', NULL, 0, 23),
(23, 'Geriatric Medicine', 'geriatric-medicine', 'elderly, old age, senior citizen', NULL, 0, 24),
(24, 'Haematology', 'haematology', 'blood, anaemia, platelets, thalassemia, hemophilia', NULL, 0, 25),
(25, 'Headache & Facial Pain', 'headache-facial-pain', 'headache, migraine, facial pain, trigeminal neuralgia', NULL, 0, 26),
(26, 'Infectious Diseases', 'infectious-diseases', 'infection, fever, tuberculosis, hiv, dengue, malaria', NULL, 0, 27),
(27, 'Imaging & Nuclear Medicine', 'imaging-nuclear-medicine', 'mri, ct scan, pet scan, radiology, x-ray, nuclear medicine', NULL, 0, 28),
(28, 'Interventional & Endovascular Radiology', 'interventional-endovascular-radiology', 'embolisation, angioplasty, radiology, liver cancer treatment, tace', NULL, 0, 29),
(29, 'Anaesthesiology', 'anaesthesiology', 'anesthesia, anaesthetist, pain management, icu', NULL, 0, 30),
(30, 'Dermatology', 'dermatology', 'skin, hair, acne, allergy, cosmetology', NULL, 0, 31),
(31, 'ENT', 'ent', 'ear, nose, throat, hearing, sinus, tonsil', NULL, 0, 32),
(32, 'Ophthalmology', 'ophthalmology', 'eye, vision, cataract, lasik, retina', NULL, 0, 33),
(33, 'Psychiatry', 'psychiatry', 'mental health, depression, anxiety, psychiatrist, therapy', NULL, 0, 34),
(34, 'Pulmonology', 'pulmonology', 'lungs, asthma, copd, breathing, chest, lung cancer', NULL, 0, 35),
(35, 'Endocrinology', 'endocrinology', 'diabetes, thyroid, hormones, obesity', NULL, 0, 36),
(36, 'Neurosurgery', 'neurosurgery', 'brain surgery, spine surgery, brain tumor', NULL, 0, 37),
(37, 'Plastic & Reconstructive Surgery', 'plastic-reconstructive-surgery', 'cosmetic, burns, reconstruction, breast reconstruction', NULL, 0, 38),
(38, 'Dental Sciences', 'dental-sciences', 'teeth, dentist, oral, implants, orthodontics', NULL, 0, 39),
(39, 'Paediatric Critical Care Medicine', 'paediatric-critical-care', 'nicu, picu, child icu, newborn', NULL, 0, 40);

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `subtitle` varchar(190) DEFAULT NULL,
  `message` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `name`, `subtitle`, `message`, `image`, `rating`, `sort_order`, `is_active`) VALUES
(1, 'Rakesh Kumar', 'Cardiology patient', 'The entire team was caring and professional. My angioplasty was explained step by step and I was home in two days.', NULL, 5, 1, 1),
(2, 'Sunita Devi', 'Mother of a paediatric patient', 'Dr. Iyer was wonderfully patient with my daughter. Booking the appointment online was quick and easy.', NULL, 5, 2, 1),
(3, 'Mohammed Imran', 'Oncology patient family', 'From diagnosis to treatment the care team supported us at every step. We are grateful.', NULL, 5, 3, 1),
(4, 'Anjali Shah', 'Orthopaedics patient', 'My knee replacement was painless and recovery was faster than I expected. Highly recommended.', NULL, 4, 4, 1);

-- --------------------------------------------------------

--
-- Table structure for table `videos`
--

CREATE TABLE `videos` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(190) NOT NULL,
  `youtube_url` varchar(500) NOT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about_sections`
--
ALTER TABLE `about_sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type` (`section_type`,`is_active`,`sort_order`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `ads`
--
ALTER TABLE `ads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active_sort` (`is_active`,`sort_order`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status_date` (`status`,`created_at`),
  ADD KEY `idx_doctor` (`doctor_id`);

--
-- Indexes for table `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active_sort` (`is_active`,`sort_order`);

--
-- Indexes for table `blogs`
--
ALTER TABLE `blogs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_active_date` (`is_active`,`created_at`);

--
-- Indexes for table `bot_faqs`
--
ALTER TABLE `bot_faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `designations`
--
ALTER TABLE `designations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_active_name` (`is_active`,`name`),
  ADD KEY `idx_active_exp` (`is_active`,`experience_years`),
  ADD KEY `idx_pinned` (`is_pinned`,`is_active`,`pin_order`),
  ADD KEY `idx_location` (`location`);

--
-- Indexes for table `doctor_specialties`
--
ALTER TABLE `doctor_specialties`
  ADD PRIMARY KEY (`doctor_id`,`specialty_id`),
  ADD KEY `idx_spec_doctor` (`specialty_id`,`doctor_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active_date` (`is_active`,`event_date`),
  ADD KEY `idx_popup` (`is_popup`,`is_active`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pinned` (`is_pinned`,`is_active`,`sort_order`),
  ADD KEY `idx_active` (`is_active`,`id`);

--
-- Indexes for table `home_sections`
--
ALTER TABLE `home_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `skey` (`skey`);

--
-- Indexes for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status_date` (`status`,`created_at`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_active_sort` (`is_active`,`sort_order`),
  ADD KEY `idx_featured` (`is_featured`,`is_active`,`sort_order`);

--
-- Indexes for table `member_groups`
--
ALTER TABLE `member_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_active_sort` (`is_active`,`sort_order`);

--
-- Indexes for table `member_roles`
--
ALTER TABLE `member_roles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_group` (`group_id`,`sort_order`),
  ADD KEY `idx_member` (`member_id`),
  ADD KEY `fk_mr_des` (`designation_id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_loc` (`location`,`is_active`,`sort_order`),
  ADD KEY `fk_menu_parent` (`parent_id`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `popups`
--
ALTER TABLE `popups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`skey`);

--
-- Indexes for table `specialties`
--
ALTER TABLE `specialties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_featured` (`is_featured`,`sort_order`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active_sort` (`is_active`,`sort_order`);

--
-- Indexes for table `videos`
--
ALTER TABLE `videos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pinned` (`is_pinned`,`is_active`,`sort_order`),
  ADD KEY `idx_active` (`is_active`,`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `about_sections`
--
ALTER TABLE `about_sections`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ads`
--
ALTER TABLE `ads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `banners`
--
ALTER TABLE `banners`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `blogs`
--
ALTER TABLE `blogs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `bot_faqs`
--
ALTER TABLE `bot_faqs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `designations`
--
ALTER TABLE `designations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `home_sections`
--
ALTER TABLE `home_sections`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `inquiries`
--
ALTER TABLE `inquiries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `member_groups`
--
ALTER TABLE `member_groups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `member_roles`
--
ALTER TABLE `member_roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `popups`
--
ALTER TABLE `popups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `specialties`
--
ALTER TABLE `specialties`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `videos`
--
ALTER TABLE `videos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `doctor_specialties`
--
ALTER TABLE `doctor_specialties`
  ADD CONSTRAINT `fk_ds_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ds_spec` FOREIGN KEY (`specialty_id`) REFERENCES `specialties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `member_roles`
--
ALTER TABLE `member_roles`
  ADD CONSTRAINT `fk_mr_des` FOREIGN KEY (`designation_id`) REFERENCES `designations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_mr_group` FOREIGN KEY (`group_id`) REFERENCES `member_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mr_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD CONSTRAINT `fk_menu_parent` FOREIGN KEY (`parent_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
