-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 22, 2026 at 11:08 PM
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
-- Database: `gjej_sherbim`
--
CREATE DATABASE IF NOT EXISTS `gjej_sherbim` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gjej_sherbim`;

-- --------------------------------------------------------

--
-- Table structure for table `blocked_emails`
--

CREATE TABLE `blocked_emails` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(8, 'DENTIST'),
(9, 'KUJDES PËR FËMIJË'),
(10, 'ORGANIZIM EVENTESH'),
(11, 'HIDRAULIK'),
(12, 'MEKANIK'),
(13, 'RIPARIM KOMPJUTERESH'),
(14, 'MËSIM PRIVAT PËR FËMIJË'),
(15, 'FITNES DHE TRAJNER PERSONAL'),
(16, 'VETERINAR'),
(17, 'FOTOGRAF'),
(18, 'DYER DHE DRITARE'),
(19, 'PASTRIM MAKINASH'),
(20, 'PARUKERI'),
(21, 'AUTOSHKOLLË');

-- --------------------------------------------------------

--
-- Table structure for table `login_activity`
--

CREATE TABLE `login_activity` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` enum('Lexuar','I palexuar') DEFAULT 'I palexuar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sender_id` int(11) DEFAULT NULL,
  `receiver_id` int(11) DEFAULT NULL,
  `receiver_type` varchar(20) NOT NULL DEFAULT 'admin',
  `service_title` varchar(150) DEFAULT NULL,
  `provider_name` varchar(150) DEFAULT NULL,
  `deleted_by_sender` tinyint(1) NOT NULL DEFAULT 0,
  `deleted_by_receiver` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `user_id`, `email`, `message`, `status`, `created_at`, `sender_id`, `receiver_id`, `receiver_type`, `service_title`, `provider_name`, `deleted_by_sender`, `deleted_by_receiver`) VALUES
(3, 2, 'erona@gmail.com', 'Nje sherbim te ri', 'Lexuar', '2026-12-08 09:53:52', 4, 2, 'admin', NULL, NULL, 0, 0),
(4, NULL, 'erona@gmail.com', 'Sherbim per te henen\n\nEmri: Erona Jerliu | Telefoni: +38344444444', 'Lexuar', '2026-12-08 09:54:20', 4, 3, 'ofrues', 'Riparim kompjuteresh', 'Eronë', 0, 1),
(5, NULL, 'Eronaa@gmail.com', 'Nuk kemi vende te lira per te henen', 'Lexuar', '2026-12-09 13:01:50', 3, 4, 'klient', NULL, NULL, 1, 0),
(6, NULL, 'erona@gmail.com', 'Pershendetje', 'Lexuar', '2026-12-09 13:16:52', 4, 3, 'ofrues', NULL, NULL, 0, 1),
(7, NULL, 'Eronaa@gmail.com', 'Pershendetje', 'Lexuar', '2026-12-09 13:17:24', 3, 4, 'klient', NULL, NULL, 1, 0),
(12, 10, 'lejla@gmail.com', 'Pershendetje \r\nA mundemi te komunikojm per nje oferte per vendosjen e 3 dritareve per nje shtepi', 'Lexuar', '2026-12-21 13:50:31', 14, 10, 'ofrues', 'Prodhimi dhe Montimi i Dyerve dhe Dritareve', 'Anisa Jerliu', 0, 0),
(13, 14, 'anisa@gmail.com', 'Po ne rregull', 'Lexuar', '2026-12-21 13:51:10', 10, 14, 'klient', NULL, NULL, 0, 0),
(14, 10, 'lejla@gmail.com', 'Pershendetje', 'Lexuar', '2026-12-21 13:59:24', 14, 10, 'ofrues', 'Prodhimi dhe Montimi i Dyerve dhe Dritareve', 'Anisa Jerliu', 0, 0),
(15, 10, 'lejla@gmail.com', 'Pershendetje', 'Lexuar', '2026-12-22 13:53:26', 14, 10, 'ofrues', 'Prodhimi dhe Montimi i Dyerve dhe Dritareve', 'Anisa Jerliu', 0, 0),
(16, 14, 'anisa@gmail.com', 'pershendetje', 'Lexuar', '2026-12-22 13:54:38', 10, 14, 'klient', NULL, NULL, 0, 0),
(22, 9, 'lejla@gmail.com', 'Pershendetje', 'Lexuar', '2026-12-22 14:50:30', 14, 9, 'ofrues', 'TechFix Computer Service', 'Erona Jerliu', 0, 0),
(23, 10, 'lejla@gmail.com', 'Pershendetje', 'Lexuar', '2026-12-22 15:51:07', 14, 10, 'ofrues', 'Prodhimi dhe Montimi i Dyerve dhe Dritareve', 'Anisa Jerliu', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 'Shërbim i ri', 'Eronë shtoi shërbimin “Riparim kompjuteresh”.', 1, '2026-12-07 18:12:50'),
(2, 'Shërbim i ri', 'Eronë shtoi shërbimin “FRESKIA”.', 1, '2026-12-07 19:44:51'),
(3, 'Ofrues i ri', 'Lejla Ahmeti kërkon të pranohet si ofrues.', 1, '2026-12-08 09:41:54'),
(4, 'Shërbim i ri', 'Eronë shtoi shërbimin “Riparim kompjuteresh”.', 1, '2026-12-08 09:45:29'),
(5, 'Shërbim i ri', 'Eronë shtoi shërbimin “Organizim Eventesh”.', 1, '2026-12-09 13:30:48'),
(6, 'Ofrues i ri', 'Erona Jerliu kërkon të pranohet si ofrues.', 1, '2026-12-15 19:27:24'),
(7, 'Ofrues i ri', 'Anisa Jerliu kërkon të pranohet si ofrues.', 1, '2026-12-15 19:28:30'),
(8, 'Ofrues i ri', 'Erma Ramizi kërkon të pranohet si ofrues.', 1, '2026-12-15 19:29:36'),
(9, 'Ofrues i ri', 'Liza Hasani kërkon të pranohet si ofrues.', 1, '2026-12-15 19:30:25'),
(10, 'Ofrues i ri', 'Dineta Sylejmani kërkon të pranohet si ofrues.', 1, '2026-12-15 19:31:32'),
(11, 'Shërbim i ri', 'Erona Jerliu shtoi shërbimin “ORGANIZIM EVENTESH”.', 1, '2026-12-15 19:40:03'),
(12, 'Shërbim i ndryshuar', 'Erona Jerliu ndryshoi shërbimin “ORGANIZIM EVENTESH” dhe pret aprovim.', 1, '2026-12-15 20:03:59'),
(13, 'Shërbim i ri', 'Liza Hasani shtoi shërbimin “Salloni Elegance”.', 1, '2026-12-15 20:13:00'),
(14, 'Shërbim i ri', 'Erma Ramizi shtoi shërbimin “Animal Health”.', 1, '2026-12-15 20:17:15'),
(15, 'Shërbim i ri', 'Anisa Jerliu shtoi shërbimin “SmileCare Dental Clinic”.', 1, '2026-12-15 20:20:13'),
(16, 'Shërbim i ri', 'Dineta Sylejmani shtoi shërbimin “DriveSafe Auto School”.', 1, '2026-12-15 20:23:03'),
(17, 'Shërbim i ri', 'Erona Jerliu shtoi shërbimin “TechFix Computer Service”.', 1, '2026-12-16 11:35:21'),
(18, 'Shërbim i ri', 'Erona Jerliu shtoi shërbimin “SmartKids Academy”.', 1, '2026-12-16 11:38:21'),
(19, 'Shërbim i ri', 'Dineta Sylejmani shtoi shërbimin “Fitness Center”.', 1, '2026-12-16 11:42:04'),
(20, 'Shërbim i ri', 'Dineta Sylejmani shtoi shërbimin “AquaFix Plumbing”.', 1, '2026-12-16 11:47:00'),
(21, 'Shërbim i ri', 'Liza Hasani shtoi shërbimin “PixelPro Photography”.', 1, '2026-12-16 11:54:52'),
(22, 'Shërbim i ndryshuar', 'Liza Hasani ndryshoi shërbimin “PixelPro Photography” dhe pret aprovim.', 1, '2026-12-16 11:55:10'),
(23, 'Shërbim i ri', 'Anisa Jerliu shtoi shërbimin “Prodhimi dhe Montimi i Dyerve dhe Dritareve”.', 1, '2026-12-16 12:00:12');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Në pritje','Aprovuar','Refuzuar') DEFAULT 'Në pritje',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `location` varchar(120) DEFAULT NULL,
  `availability` varchar(150) DEFAULT NULL,
  `experience` tinyint(3) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `user_id`, `category_id`, `name`, `description`, `status`, `created_at`, `image`, `price`, `location`, `availability`, `experience`) VALUES
(5, 9, 10, 'ORGANIZIM EVENTESH', 'Organizoj dasma, ditëlindje, festa dhe evente të tjera nga fillimi në fund. Kujdesem për dekorin, muzikën dhe të gjitha detajet, që ju të shijoni ditën tuaj pa stres.', 'Aprovuar', '2026-12-15 19:40:03', 'uploads/services/c2a2fc798c069be68a8c3cef980b2843.jpg', 50.00, 'Prizren', 'E Hënë - E Shtunë 8:00-17:00', 4),
(6, 12, 20, 'Salloni Elegance', 'Mirë se vini në sallonin tonë të bukurisë! \r\n\r\nNe ofrojmë shërbime profesionale për kujdesin dhe bukurinë tuaj, duke kombinuar cilësinë, kreativitetin dhe përkushtimin ndaj çdo klienteje.\r\n\r\nShërbimet tona përfshijnë:\r\n- Prerje dhe stilim të flokëve\r\n- Ngjyrosje dhe trajtime të flokëve\r\n- Grim profesional (Makeup)\r\n- Manikyr dhe pedikyr\r\n- Thonj me xhel dhe dizajne moderne\r\n- Trajtime dhe kujdes për fytyrën\r\n- Depilim dhe kujdes estetik\r\n\r\nQëllimi ynë është t\'ju ofrojmë një përvojë të këndshme, rezultate cilësore dhe bukuri që reflekton personalitetin tuaj.\r\n\r\n📍 Ju mirëpresim në sallonin tonë!', 'Aprovuar', '2026-12-15 20:13:00', 'uploads/services/aa180c6f8c86cd5a736f6a100d94ce47.jpg', 25.00, 'Gjilan', 'E Hënë - E Shtunë 8:00-17:00', 0),
(7, 11, 16, 'Animal Health', 'Animal Health – Ordinancë Veterinare🐾\r\n\r\nAnimal Health ofron shërbime profesionale veterinare për kujdesin dhe shëndetin e kafshëve shtëpiake dhe atyre të fermës. Me përkushtim, profesionalizëm dhe dashuri për kafshët, kujdesemi që çdo kafshë të marrë trajtimin e duhur.\r\n\r\n**Shërbimet tona përfshijnë:**\r\n- Kontrollime dhe ekzaminime veterinare\r\n- Vaksinime dhe imunizim\r\n- Diagnostikim dhe trajtim të sëmundjeve\r\n- Trajtime dhe këshillime shëndetësore\r\n- Kontroll të parazitëve\r\n- Këshillim për ushqyerjen dhe kujdesin ndaj kafshëve\r\n- Kujdes urgjent veterinar\r\n\r\n🐶🐱 Shëndeti i kafshëve është prioriteti ynë!', 'Aprovuar', '2026-12-15 20:17:15', 'uploads/services/b702fc7170c7d65531c5dbba2c69aee9.jpg', 30.00, 'Gjilan', 'E Hënë - E Shtunë 8:00-17:00', 10),
(8, 10, 8, 'SmileCare Dental Clinic', '**SmileCare – Ordinancë Stomatologjike** 🦷\r\n\r\nSmileCare ofron shërbime profesionale stomatologjike, duke u kujdesur për shëndetin dhe estetikën e buzëqeshjes suaj. Me pajisje moderne, përkushtim dhe profesionalizëm, synojmë t\'u ofrojmë pacientëve trajtim cilësor dhe përvojë sa më të rehatshme.\r\n\r\n**Shërbimet tona përfshijnë:**\r\n- Kontrollime stomatologjike\r\n- Pastrim dhe zbardhim të dhëmbëve\r\n- Mbushje të dhëmbëve\r\n- Trajtim të kanalit të rrënjës\r\n- Heqje të dhëmbëve\r\n- Proteza dentare\r\n- Ortodonci (rregullim i dhëmbëve)\r\n- Trajtime estetike dentare\r\n\r\n😁 Buzëqeshja juaj është prioriteti ynë!', 'Aprovuar', '2026-12-15 20:20:13', 'uploads/services/936a06521bbbede59cbafa7765cb00ef.jpg', 25.00, 'Prishtinë', 'E Hënë - E Shtunë 8:00-17:00', 5),
(9, 13, 21, 'DriveSafe Auto School', '**DriveSafe – Autoshkollë** 🚘\r\n\r\nDriveSafe është autoshkollë që ofron përgatitje profesionale për kandidatët që dëshirojnë të pajisen me patentë shofer. Me instruktorë të kualifikuar, mësim teorik dhe praktik, synojmë të përgatisim shoferë të sigurt, të përgjegjshëm dhe të aftë për pjesëmarrje në trafik.\r\n\r\n**Shërbimet tona përfshijnë:**\r\n- Ligjërata teorike për rregullat e trafikut\r\n- Trajnime praktike të vozitjes\r\n- Përgatitje për testin teorik\r\n- Përgatitje për provimin praktik\r\n- Trajnime për kategorinë B\r\n- Këshillime për sigurinë në trafik\r\n- Ushtrime praktike në situata të ndryshme rrugore\r\n\r\n🚦 Qëllimi ynë është të krijojmë shoferë të sigurt dhe të përgjegjshëm!', 'Aprovuar', '2026-12-15 20:23:03', 'uploads/services/b16346458c6fd12c1bcf9caec5811804.webp', 400.00, 'Prishtinë', 'E Hënë - E Shtunë 8:00-17:00', 7),
(10, 9, 13, 'TechFix Computer Service', 'TechFix – Riparim dhe Mirëmbajtje Kompjuterësh💻\r\n\r\nTechFix ofron shërbime profesionale për riparimin, mirëmbajtjen dhe optimizimin e kompjuterëve dhe laptopëve. Me përkushtim dhe njohuri teknike, ndihmojmë klientët të zgjidhin problemet teknologjike dhe të përfitojnë performancë më të mirë nga pajisjet e tyre.\r\n\r\n**Shërbimet tona përfshijnë:**\r\n- Riparimin e kompjuterëve dhe laptopëve\r\n- Instalimin dhe riinstalimin e Windows\r\n- Instalimin e programeve dhe aplikacioneve\r\n- Heqjen e viruseve dhe programeve të dëmshme\r\n- Zëvendësimin e pjesëve të dëmtuara\r\n- Pastrimin dhe mirëmbajtjen e pajisjeve\r\n- Përmirësimin e performancës së kompjuterëve\r\n- Rikuperimin e të dhënave\r\n\r\n🔧 TechFix – Teknologjia juaj në duar të sigurta!', 'Aprovuar', '2026-12-16 11:35:21', 'uploads/services/b88c8fcb5a349233a3be4730c37be32f.jpg', 20.00, 'Gjilan', 'E Hënë - E Shtunë 8:00-17:00', 3),
(11, 9, 14, 'SmartKids Academy', 'SmartKids Academy – Mësim Privat për Fëmijë🎓\r\n\r\nSmartKids Academy ofron mësim privat dhe mbështetje edukative për fëmijët e moshave të ndryshme. Me metoda bashkëkohore të mësimdhënies dhe përkushtim individual, ndihmojmë çdo fëmijë të zhvillojë njohuritë, aftësitë dhe vetëbesimin në mësim.\r\n\r\n**Shërbimet tona përfshijnë:**\r\n- Ndihmë në detyrat e shtëpisë\r\n- Mësim plotësues për lëndët shkollore\r\n- Përgatitje për teste dhe provime\r\n- Mësim të gjuhës shqipe\r\n- Mësim të matematikës\r\n- Mësim të gjuhës angleze\r\n- Zhvillim të aftësive të leximit dhe shkrimit\r\n- Përgatitje për klasën e parë\r\n\r\n🌟 Çdo fëmijë ka potencialin të shkëlqejë. Ne e ndihmojmë ta zbulojë atë!', 'Në pritje', '2026-12-16 11:38:21', 'uploads/services/b73cfe8b4f294a37462020103e32d94f.webp', 20.00, 'Prishtinë', 'E Hënë - E Shtunë 8:00-17:00', 4),
(12, 13, 15, 'Fitness Center', '**FitPro – Fitness Center & Personal Training** 🏋️\r\n\r\nFitPro ofron shërbime profesionale të fitnesit dhe trajnimit personal për të gjithë ata që dëshirojnë të përmirësojnë formën fizike, shëndetin dhe mirëqenien e tyre. Me trajnerë profesionalë dhe programe të përshtatura sipas nevojave individuale, ju ndihmojmë të arrini objektivat tuaja fizike.\r\n\r\n**Shërbimet tona përfshijnë:**\r\n- Trajnime individuale me trajner personal\r\n- Programe për humbje peshe\r\n- Programe për shtim të masës muskulore\r\n- Ushtrime për forcë dhe qëndrueshmëri\r\n- Trajnime për tonifikimin e trupit\r\n- Këshillime për ushqyerje të shëndetshme\r\n- Programe të personalizuara të fitnesit\r\n- Trajnime në grupe\r\n\r\n🔥 FitPro – Forca, disiplina dhe rezultatet fillojnë këtu!', 'Aprovuar', '2026-12-16 11:42:04', 'uploads/services/13e925ba3450370f46d487c35f8f75a9.webp', 50.00, 'Prizren', 'E Hënë - E Shtunë 8:00-17:00', 2),
(13, 13, 11, 'AquaFix Plumbing', 'Shërbime Hidraulike 🚰\r\n\r\nShërbime Hidraulike ofron shërbime profesionale hidraulike për shtëpi, banesa dhe biznese. Me përvojë dhe përkushtim, realizojmë instalime, riparime dhe mirëmbajtje të sistemeve të ujësjellësit dhe kanalizimit, duke garantuar punë cilësore dhe zgjidhje të shpejta.\r\n\r\n**Shërbimet tona përfshijnë:**\r\n- Instalimin e gypave të ujit\r\n- Riparimin e rrjedhjeve të ujit\r\n- Montimin e rubinetave dhe lavamanëve\r\n- Instalimin e pajisjeve sanitare\r\n- Riparimin e WC-ve dhe rezervuarëve\r\n- Zhbllokimin e kanalizimeve\r\n- Instalimin e bojlerëve\r\n- Mirëmbajtjen e sistemeve hidraulike\r\n- Ndërhyrje urgjente për defekte\r\n\r\n🔧 Zgjidhje të sigurta dhe cilësore për çdo problem hidraulik!', 'Aprovuar', '2026-12-16 11:47:00', 'uploads/services/bd28a1cc56cf1adb4a3eb56c2d1e7ba5.jpg', 30.00, 'Prishtinë', 'E Hënë - E Shtunë 8:00-17:00', 5),
(14, 12, 17, 'PixelPro Photography', 'PixelPro – Shërbime Profesionale Fotografie 📷\r\n\r\nPixelPro ofron shërbime profesionale të fotografisë për momente të veçanta, evente dhe sesione fotografike. Me kreativitet, pajisje moderne dhe përkushtim ndaj detajeve, synojmë të kapim momentet më të bukura dhe t\'i kthejmë ato në kujtime të paharrueshme.\r\n\r\n**Shërbimet tona përfshijnë:**\r\n- Fotografi për dasma dhe fejesa\r\n- Fotografi për ditëlindje\r\n- Fotografi për diplomime\r\n- Sesione fotografike individuale\r\n- Fotografi familjare\r\n- Fotografi për çifte\r\n- Fotografi për biznese dhe produkte\r\n- Video dhe fotografi për evente\r\n\r\n📸 PixelPro – Çdo moment meriton të ruhet përgjithmonë!', 'Aprovuar', '2026-12-16 11:54:52', 'uploads/services/025564b256c9917b7859e6e274d3412d.png', 60.00, 'Prizren', 'E Hënë - E Shtunë 8:00-17:00', 6),
(15, 10, 18, 'Prodhimi dhe Montimi i Dyerve dhe Dritareve', 'Ofrim profesional i shërbimeve për montimin, riparimin dhe mirëmbajtjen e dyerve dhe dritareve PVC dhe ALU. Përfshin matjen, vendosjen, ndërrimin e pjesëve, rregullimin e mekanizmave dhe izolimin për siguri dhe efikasitet më të mirë.', 'Aprovuar', '2026-12-16 12:00:12', 'uploads/services/61855748b23df4d856150f3007fa7afa.jpg', 200.00, 'Gjilan', 'E Hënë - E Shtunë 8:00-17:00', 10);

-- --------------------------------------------------------

--
-- Table structure for table `service_offers`
--

CREATE TABLE `service_offers` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `service_title` varchar(150) NOT NULL,
  `details` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `service_date` date NOT NULL,
  `service_time` time NOT NULL,
  `status` enum('Ne pritje','Pranuar','Refuzuar','Ndryshim kerkuar','Perfunduar') NOT NULL DEFAULT 'Ne pritje',
  `response_note` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `review_state` varchar(20) NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_offers`
--

INSERT INTO `service_offers` (`id`, `client_id`, `provider_id`, `service_title`, `details`, `price`, `service_date`, `service_time`, `status`, `response_note`, `created_at`, `updated_at`, `review_state`) VALUES
(1, 14, 12, 'Photoshoot', 'Foto per ditelindje', 50.00, '2026-12-31', '12:00:00', 'Perfunduar', NULL, '2026-12-22 14:22:04', '2026-12-22 19:12:25', 'reviewed'),
(2, 14, 9, 'Riparim kompjuteri', 'Rregullimin e llaptopit', 20.00, '2026-12-23', '18:52:00', 'Perfunduar', NULL, '2026-12-22 14:52:54', '2026-12-22 19:12:33', 'reviewed'),
(3, 14, 10, 'Riparim kompjuteri', 'Rregullim kompjuteri', 20.00, '2026-12-23', '19:51:00', 'Perfunduar', NULL, '2026-12-22 15:52:07', '2026-12-22 19:12:38', 'reviewed');

-- --------------------------------------------------------

--
-- Table structure for table `service_offer_reviews`
--

CREATE TABLE `service_offer_reviews` (
  `id` int(11) NOT NULL,
  `offer_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `stars` tinyint(4) NOT NULL,
  `comment` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_offer_reviews`
--

INSERT INTO `service_offer_reviews` (`id`, `offer_id`, `client_id`, `provider_id`, `stars`, `comment`, `created_at`) VALUES
(1, 1, 14, 12, 5, NULL, '2026-12-22 19:12:25'),
(2, 2, 14, 9, 5, NULL, '2026-12-22 19:12:33'),
(3, 3, 14, 10, 5, NULL, '2026-12-22 19:12:38');

-- --------------------------------------------------------

--
-- Table structure for table `service_requests`
--

CREATE TABLE `service_requests` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `details` text DEFAULT NULL,
  `scheduled_date` date DEFAULT NULL,
  `status` enum('Ne pritje','Pranuar','Perfunduar nga ofruesi','Konfirmuar') NOT NULL DEFAULT 'Ne pritje',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_requests`
--

INSERT INTO `service_requests` (`id`, `service_id`, `client_id`, `provider_id`, `details`, `scheduled_date`, `status`, `created_at`, `completed_at`, `confirmed_at`) VALUES
(1, 15, 14, 10, 'Pershendetje', '2026-12-23', 'Pranuar', '2026-12-22 13:53:26', NULL, NULL),
(2, 14, 14, 12, 'Pershendetje', NULL, 'Ne pritje', '2026-12-22 13:58:43', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `service_reviews`
--

CREATE TABLE `service_reviews` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `stars` tinyint(4) NOT NULL,
  `comment` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','klient','ofrues') DEFAULT 'klient',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(40) DEFAULT NULL,
  `location` varchar(120) DEFAULT NULL,
  `offered_service` varchar(150) DEFAULT NULL,
  `account_status` varchar(20) NOT NULL DEFAULT 'approved'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`, `phone`, `location`, `offered_service`, `account_status`) VALUES
(2, 'Admin', 'admin@gjejsherbim.com', '$2y$10$PG4id2WUG44D3AUP97iMHeYMx2Pr7XgImF0c1RAyS23IIzlXHogN.', 'admin', '2026-12-07 14:22:22', NULL, NULL, NULL, 'approved'),
(9, 'Erona Jerliu', 'erona@gmail.com', '$2y$10$DzjC8FAol1c2Ld0iT96YNu7vgsHK0dELZ0GGouSrHBF9VT7i/eFnu', 'ofrues', '2026-12-15 19:27:24', '+383 45444555', 'Prizren', 'Organizim eventesh', 'approved'),
(10, 'Anisa Jerliu', 'anisa@gmail.com', '$2y$10$xCUuopSdnZBn6PiNtXrQCesByMRE3UIIY30VHf6JYQlIalO8oy7VW', 'ofrues', '2026-12-15 19:28:30', '+383 44222333', 'Prishtinë', 'Dentiste', 'approved'),
(11, 'Erma Ramizi', 'erma@gmail.com', '$2y$10$/YSky5WNNKA13uJMMetkcODKPeGzC6Mt9s.t8Uys9QietzMmapMa2', 'ofrues', '2026-12-15 19:29:36', '+383 44666777', 'Gjilan', 'Veterinare', 'approved'),
(12, 'Liza Hasani', 'liza@gmail.com', '$2y$10$staSdE0ZV1iU0g3n0yt6Kee51Jq0IzvfmlUArvOGr8LOzRr2jB7.O', 'ofrues', '2026-12-15 19:30:25', '+383 45555444', 'Gjilan', 'Parukeri', 'approved'),
(13, 'Dineta Sylejmani', 'dineta@gmail.com', '$2y$10$bhyV3rB/594u0FfkducPaujfcYRqHQtErj2vuzaN5Mxw2rANFOFFi', 'ofrues', '2026-12-15 19:31:32', '+383 44111222', 'Prishtinë', 'Autoshkollë', 'approved'),
(14, 'Lejla Ahmeti', 'lejla@gmail.com', '$2y$10$GLz2UY8i2LQNErBO7Yuc1etGqpZMsafydTfB6q8Eg57bTmjOgRYAK', 'klient', '2026-12-15 19:51:28', NULL, NULL, NULL, 'approved');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blocked_emails`
--
ALTER TABLE `blocked_emails`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_activity`
--
ALTER TABLE `login_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `service_offers`
--
ALTER TABLE `service_offers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `provider_id` (`provider_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `service_offer_reviews`
--
ALTER TABLE `service_offer_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `offer_id` (`offer_id`),
  ADD KEY `provider_id` (`provider_id`),
  ADD KEY `fk_offer_review_client` (`client_id`);

--
-- Indexes for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `service_reviews`
--
ALTER TABLE `service_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `fk_review_client` (`client_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blocked_emails`
--
ALTER TABLE `blocked_emails`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `login_activity`
--
ALTER TABLE `login_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `service_offers`
--
ALTER TABLE `service_offers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `service_offer_reviews`
--
ALTER TABLE `service_offer_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `service_requests`
--
ALTER TABLE `service_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `service_reviews`
--
ALTER TABLE `service_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `login_activity`
--
ALTER TABLE `login_activity`
  ADD CONSTRAINT `login_activity_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `services_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `service_offers`
--
ALTER TABLE `service_offers`
  ADD CONSTRAINT `fk_offer_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_offer_provider` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_offer_reviews`
--
ALTER TABLE `service_offer_reviews`
  ADD CONSTRAINT `fk_offer_review_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_offer_review_offer` FOREIGN KEY (`offer_id`) REFERENCES `service_offers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_offer_review_provider` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD CONSTRAINT `fk_req_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_req_provider` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_req_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_reviews`
--
ALTER TABLE `service_reviews`
  ADD CONSTRAINT `fk_review_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_review_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_review_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
