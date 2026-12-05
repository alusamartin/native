-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: hillsoft_real
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `connect_requests`
--

DROP TABLE IF EXISTS `connect_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `connect_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(30) NOT NULL DEFAULT 'membership',
  `name` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `details` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `connect_requests`
--

LOCK TABLES `connect_requests` WRITE;
/*!40000 ALTER TABLE `connect_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `connect_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `form_type` varchar(20) NOT NULL DEFAULT 'contact',
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `subject` varchar(80) NOT NULL DEFAULT '',
  `service` varchar(100) NOT NULL DEFAULT '',
  `visit_date` varchar(20) NOT NULL DEFAULT '',
  `guests` varchar(20) NOT NULL DEFAULT '',
  `message` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registrations`
--

DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event_registrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `guests` int(11) NOT NULL DEFAULT 1,
  `notes` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'registered',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `event_id` (`event_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(60) NOT NULL,
  `detail` varchar(500) NOT NULL,
  `date` varchar(60) NOT NULL,
  `time` varchar(30) NOT NULL,
  `venue` varchar(120) NOT NULL,
  `phone` varchar(13) NOT NULL,
  `end_date` varchar(30) NOT NULL DEFAULT '',
  `start_datetime` datetime DEFAULT NULL,
  `end_datetime` datetime DEFAULT NULL,
  `image` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,'Advent Carol Service','A candlelit evening of carols, Scripture readings and the childrens choir. Come early for chai and mandazi in the courtyard, and bring a friend who needs a little hope this season.','Sunday, 6 December 2026','4:00 PM','Main Sanctuary, Mombasa Road','0712345678','','2026-12-06 16:00:00','2026-12-06 18:00:00','images/photos/event-worship.jpg'),(2,'Christmas Eve Candlelight Service','One hour of readings, carols and quiet reflection as we welcome the light of Christ. Families with young children are warmly welcome; the service ends with candles in the courtyard.','Thursday, 24 December 2026','7:00 PM','Main Sanctuary, Mombasa Road','0712345678','','2026-12-24 19:00:00','2026-12-24 20:30:00','images/photos/event-prayer.jpg'),(3,'Christmas Day Family Service','A joyful family celebration with the childrens choir, a short message and Holy Communion. No evening service. Bring the whole family and stay for lunch after the service.','Friday, 25 December 2026','9:00 AM','Main Sanctuary, Mombasa Road','0712345678','','2026-12-25 09:00:00','2026-12-25 11:30:00','images/photos/event-fellowship.jpg'),(4,'Watchnight Prayer & Thanksgiving','We close the year together in worship, testimony and prayer, and step into 2027 with thanksgiving. The service runs until a few minutes past midnight; children are welcome.','Thursday, 31 December 2026','9:00 PM','Main Sanctuary, Mombasa Road','0712345678','1 January 2027','2026-12-31 21:00:00','2027-01-01 00:30:00','images/photos/event-prayer.jpg'),(5,'21 Days of Prayer & Fasting','Three weeks of united prayer at 6:00 AM and 6:00 PM, with a daily reading plan for families and small groups. Join us in the sanctuary or on the prayer line from wherever you are.','Tuesday, 5 January 2027','6:00 AM & 6:00 PM','Main Sanctuary & online','0712345678','25 January 2027','2027-01-05 06:00:00','2027-01-25 19:00:00','images/photos/event-community.jpg'),(6,'Couples Breakfast: Built to Last','A relaxed Saturday morning for married and engaged couples, with breakfast, a practical talk on communication and money, and time to talk as a couple. Childcare provided on request.','Saturday, 13 February 2027','8:30 AM','Golden Tulip Hotel, Westlands','0722333444','','2027-02-13 08:30:00','2027-02-13 12:00:00','images/photos/event-fellowship.jpg');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `excos`
--

DROP TABLE IF EXISTS `excos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `excos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(75) NOT NULL,
  `office` varchar(75) NOT NULL,
  `zone` varchar(75) NOT NULL,
  `phone` varchar(12) NOT NULL,
  `email` varchar(75) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `excos`
--

LOCK TABLES `excos` WRITE;
/*!40000 ALTER TABLE `excos` DISABLE KEYS */;
INSERT INTO `excos` VALUES (1,'Pastor Daniel Mwangi','Lead Pastor','Nairobi Central','0712345678','daniel@gracefellowship.or.ke'),(2,'Rev. Mercy Wanjiku','Associate Pastor','South B','0722001122','mercy@gracefellowship.or.ke'),(3,'Elder James Otieno','Church Administrator','Embakasi','0733112233','james@gracefellowship.or.ke'),(4,'Grace Akinyi','Children Ministry Lead','Rongai','0744223344','grace@gracefellowship.or.ke'),(5,'Brian Kiptoo','Youth Pastor','Kitengela','0755334455','brian@gracefellowship.or.ke'),(6,'Sarah Njeri','Worship Director','Westlands','0766445566','sarah@gracefellowship.or.ke');
/*!40000 ALTER TABLE `excos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery`
--

DROP TABLE IF EXISTS `gallery`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `caption` varchar(225) NOT NULL,
  `file` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery`
--

LOCK TABLES `gallery` WRITE;
/*!40000 ALTER TABLE `gallery` DISABLE KEYS */;
INSERT INTO `gallery` VALUES (1,'Sunday morning worship in the main sanctuary','images/photos/event-worship.jpg'),(2,'Youth Ignite Friday fellowship','images/photos/event-youth.jpg'),(3,'Food distribution with our Kajiado partners','images/photos/event-community.jpg'),(4,'Welcome lunch for new members','images/photos/event-fellowship.jpg'),(5,'Prayer night at the altar','images/photos/event-prayer.jpg'),(6,'Baptism Sunday by the church garden','images/photos/banner-gallery.jpg'),(7,'Fellowship in the courtyard after service','images/photos/welcome-section.jpg'),(8,'Our church family gathering on a Sunday morning','images/photos/mosaic-1.jpg'),(9,'Worship team rehearsal on a Saturday afternoon','images/photos/mosaic-2.jpg'),(10,'First-time visitors at the welcome desk','images/photos/mosaic-3.jpg'),(11,'Children church Bible lesson','images/photos/banner-visit.jpg'),(12,'The sanctuary prepared for Sunday','images/photos/hero-welcome.jpg');
/*!40000 ALTER TABLE `gallery` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `giving_audit`
--

DROP TABLE IF EXISTS `giving_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `giving_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `txn_id` int(11) NOT NULL DEFAULT 0,
  `action` varchar(20) NOT NULL DEFAULT 'edited',
  `summary` varchar(255) NOT NULL DEFAULT '',
  `detail` text DEFAULT NULL,
  `amount` decimal(14,2) DEFAULT NULL,
  `actor` varchar(100) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `txn_id` (`txn_id`),
  KEY `action` (`action`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `giving_audit`
--

LOCK TABLES `giving_audit` WRITE;
/*!40000 ALTER TABLE `giving_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `giving_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `giving_imports`
--

DROP TABLE IF EXISTS `giving_imports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `giving_imports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `source` varchar(20) NOT NULL DEFAULT 'mpesa',
  `filename` varchar(191) NOT NULL DEFAULT '',
  `stored_file` varchar(191) NOT NULL DEFAULT '',
  `file_hash` char(64) NOT NULL DEFAULT '',
  `rows_detected` int(11) NOT NULL DEFAULT 0,
  `rows_imported` int(11) NOT NULL DEFAULT 0,
  `rows_duplicate` int(11) NOT NULL DEFAULT 0,
  `total_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `imported_by` varchar(100) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `source` (`source`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `giving_imports`
--

LOCK TABLES `giving_imports` WRITE;
/*!40000 ALTER TABLE `giving_imports` DISABLE KEYS */;
/*!40000 ALTER TABLE `giving_imports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `giving_transactions`
--

DROP TABLE IF EXISTS `giving_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `giving_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `import_id` int(11) DEFAULT NULL,
  `pledge_id` int(11) DEFAULT NULL,
  `source` varchar(20) NOT NULL DEFAULT 'mpesa',
  `channel` varchar(30) NOT NULL DEFAULT '',
  `txn_date` datetime NOT NULL,
  `reference` varchar(80) NOT NULL DEFAULT '',
  `description` varchar(255) NOT NULL DEFAULT '',
  `payer_name` varchar(120) NOT NULL DEFAULT '',
  `payer_phone` varchar(30) NOT NULL DEFAULT '',
  `account_ref` varchar(80) NOT NULL DEFAULT '',
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `direction` varchar(4) NOT NULL DEFAULT 'in',
  `balance` decimal(14,2) DEFAULT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'Uncategorised',
  `status` varchar(20) NOT NULL DEFAULT 'unreviewed',
  `fingerprint` char(64) NOT NULL,
  `notes` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `fingerprint` (`fingerprint`),
  KEY `txn_date` (`txn_date`),
  KEY `category` (`category`),
  KEY `source` (`source`),
  KEY `status` (`status`),
  KEY `import_id` (`import_id`),
  KEY `pledge_id` (`pledge_id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `giving_transactions`
--

LOCK TABLES `giving_transactions` WRITE;
/*!40000 ALTER TABLE `giving_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `giving_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `identifier` varchar(80) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `window_started` int(11) NOT NULL DEFAULT 0,
  `locked_until` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`identifier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lookup_attempts`
--

DROP TABLE IF EXISTS `lookup_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lookup_attempts` (
  `identifier` varchar(80) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `window_started` int(11) NOT NULL DEFAULT 0,
  `locked_until` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`identifier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lookup_attempts`
--

LOCK TABLES `lookup_attempts` WRITE;
/*!40000 ALTER TABLE `lookup_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `lookup_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ministries`
--

DROP TABLE IF EXISTS `ministries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ministries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL DEFAULT '',
  `category` varchar(60) NOT NULL DEFAULT 'ministry',
  `description` text NOT NULL,
  `leader` varchar(120) NOT NULL DEFAULT '',
  `meeting_day` varchar(60) NOT NULL DEFAULT '',
  `meeting_time` varchar(60) NOT NULL DEFAULT '',
  `venue` varchar(150) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL DEFAULT '',
  `whatsapp` varchar(60) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ministries`
--

LOCK TABLES `ministries` WRITE;
/*!40000 ALTER TABLE `ministries` DISABLE KEYS */;
INSERT INTO `ministries` VALUES (1,'Men of Grace','men-of-grace','ministry','Building godly men who lead at home, church and work through fellowship, discipleship and service.','Elder James Otieno','2nd Saturday','9:00 AM','Main Hall','images/photos/event-fellowship.jpg','254712345678','active','2026-09-16 12:37:29'),(2,'Women of Grace','women-of-grace','ministry','Empowering women to grow in faith, friendship and purpose. Monthly fellowship, Bible study and outreach.','Rev. Mercy Wanjiku','Last Saturday','9:00 AM','Main Hall','images/photos/welcome-section.jpg','254722001122','active','2026-09-16 12:37:29'),(3,'Youth & Young Adults','youth','ministry','Friday fellowship, worship nights, career mentorship and campus outreach for ages 13-35.','Brian Kiptoo','Friday','5:00 PM','Youth Hall','images/photos/event-youth.jpg','254755334455','active','2026-09-16 12:37:29'),(4,'Children Church','children','ministry','Safe, joyful Sunday classes where kids learn the Bible, memory verses and worship.','Grace Akinyi','Sunday','9:00 AM','Children Hall','images/photos/banner-visit.jpg','254744223344','active','2026-09-16 12:37:29'),(5,'Worship & Choir','worship-choir','ministry','Vocalists, instrumentalists and media team leading vibrant Sunday worship. Auditions termly.','Sarah Njeri','Saturday','2:00 PM','Main Hall','images/photos/event-worship.jpg','254766445566','active','2026-09-16 12:37:29'),(6,'Welfare & Outreach','welfare-outreach','ministry','Food, hospital visits, school support and community missions — compassion in action.','Pastor Daniel Mwangi','1st Saturday','8:00 AM','Church Office','images/photos/event-community.jpg','254712345678','active','2026-09-16 12:37:29');
/*!40000 ALTER TABLE `ministries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ministry_joins`
--

DROP TABLE IF EXISTS `ministry_joins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ministry_joins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ministry_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `message` text NOT NULL,
  `join_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ministry_joins`
--

LOCK TABLES `ministry_joins` WRITE;
/*!40000 ALTER TABLE `ministry_joins` DISABLE KEYS */;
/*!40000 ALTER TABLE `ministry_joins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news`
--

DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news` (
  `id` int(70) NOT NULL AUTO_INCREMENT,
  `news_title` varchar(200) NOT NULL,
  `news_detail` varchar(5000) NOT NULL,
  `file` varchar(150) NOT NULL,
  `date` date NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news`
--

LOCK TABLES `news` WRITE;
/*!40000 ALTER TABLE `news` DISABLE KEYS */;
INSERT INTO `news` VALUES (1,'Worship team auditions on 6 December','<p>Singers, instrumentalists, sound engineers and media volunteers are invited to audition after the second service on Sunday 6 December. No formal training is required — just a heart to serve and willingness to rehearse on Saturday afternoons.</p><p>Sign up with Sarah Njeri at the sound desk, or send a message to the church office. Successful applicants begin training in January.</p>','images/photos/event-worship.jpg','2026-10-26'),(2,'Kajiado outreach delivers 400 food packs','<p>Thank you to everyone who gave and served. On Saturday 31 October, 62 volunteers from Grace Fellowship joined local partners in Kajiado to distribute 400 food packs, run a free medical camp and hand out school supplies to 180 learners.</p><p>The next outreach is planned for the first term of 2027. To join the welfare team or give towards it, visit the giving page or speak to the church office.</p>','images/photos/event-community.jpg','2026-11-02'),(3,'New members class opens in January','<p>Our next New Members Class runs across four Sundays in January, 11:30 AM to 1:00 PM, in the Upper Room. It covers our story, what we believe, baptism, and how to find a ministry and a small group.</p><p>Sign up at the welcome desk or ask any of the pastors. Lunch is provided, and childcare is available with advance notice.</p>','images/photos/event-fellowship.jpg','2026-11-09'),(4,'Watchnight service: crossing over together','<p>We will close 2026 the way we opened it — in prayer. The Watchnight service starts at 9:00 PM on 31 December and runs just past midnight, with worship, short testimonies and thanksgiving for the year.</p><p>Bring a friend and a written testimony of what God has done for you this year. If you need transport home afterwards, let an usher know and we will arrange it.</p>','images/photos/event-prayer.jpg','2026-11-16'),(5,'Advent and Christmas at Grace Fellowship','<p>Our Advent season begins on Sunday 29 November with the first candle of hope, and runs through the carol service on 6 December. Christmas Eve is a candlelight service at 7:00 PM, and Christmas Day is one family service at 9:00 AM.</p><p>Invitation cards are available at the welcome desk, and the full calendar is on the events page. If you would like to help with the childrens nativity, speak to Grace Akinyi after the service.</p>','images/photos/banner-visit.jpg','2026-11-23');
/*!40000 ALTER TABLE `news` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `newsletter_subscribers`
--

DROP TABLE IF EXISTS `newsletter_subscribers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `name` varchar(120) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `newsletter_subscribers`
--

LOCK TABLES `newsletter_subscribers` WRITE;
/*!40000 ALTER TABLE `newsletter_subscribers` DISABLE KEYS */;
/*!40000 ALTER TABLE `newsletter_subscribers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pledges`
--

DROP TABLE IF EXISTS `pledges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pledges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(100) NOT NULL,
  `amount` varchar(20) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'pledge',
  `category` varchar(30) DEFAULT 'Other',
  `payment_method` varchar(20) DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'pledged',
  `amount_confirmed` decimal(12,2) DEFAULT 0.00,
  `confirmed_by` varchar(100) DEFAULT '',
  `confirmed_date` datetime DEFAULT NULL,
  `notes` text NOT NULL,
  `mpesa_code` varchar(50) DEFAULT '',
  `date` date NOT NULL,
  `receipt_ref` varchar(30) NOT NULL DEFAULT '',
  `is_recurring` tinyint(1) NOT NULL DEFAULT 0,
  `recurrence` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pledges`
--

LOCK TABLES `pledges` WRITE;
/*!40000 ALTER TABLE `pledges` DISABLE KEYS */;
/*!40000 ALTER TABLE `pledges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prayer_requests`
--

DROP TABLE IF EXISTS `prayer_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prayer_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `category` varchar(60) NOT NULL DEFAULT 'general',
  `request_text` text NOT NULL,
  `is_private` tinyint(1) NOT NULL DEFAULT 1,
  `allow_share` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prayer_requests`
--

LOCK TABLES `prayer_requests` WRITE;
/*!40000 ALTER TABLE `prayer_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `prayer_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quote`
--

DROP TABLE IF EXISTS `quote`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quote` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quote` varchar(300) NOT NULL,
  `quote_by` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quote`
--

LOCK TABLES `quote` WRITE;
/*!40000 ALTER TABLE `quote` DISABLE KEYS */;
INSERT INTO `quote` VALUES (1,'For God did not send his Son into the world to condemn the world, but to save the world through him.',' John 3:17');
/*!40000 ALTER TABLE `quote` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sermons`
--

DROP TABLE IF EXISTS `sermons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sermons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `series` varchar(150) NOT NULL DEFAULT '',
  `speaker` varchar(120) NOT NULL DEFAULT '',
  `sermon_date` date DEFAULT NULL,
  `scripture` varchar(150) NOT NULL DEFAULT '',
  `description` text NOT NULL,
  `audio_url` varchar(500) NOT NULL DEFAULT '',
  `video_url` varchar(500) NOT NULL DEFAULT '',
  `youtube_id` varchar(50) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL DEFAULT '',
  `duration` varchar(20) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sermons`
--

LOCK TABLES `sermons` WRITE;
/*!40000 ALTER TABLE `sermons` DISABLE KEYS */;
INSERT INTO `sermons` VALUES (1,'The God Who Keeps His Promise','Advent 2026','Pastor Daniel Mwangi','2026-11-22','Isaiah 9:1-7','Isaiah speaks into a people who had waited a long time in the dark. This message looks at the promise of a child born for us, and what it means to trust a God whose timing is rarely ours but whose word never fails.','','','','images/photos/banner-programmes.jpg','38 min','published','2026-11-24 09:10:58'),(2,'Grace That Sends Us','Faith That Works','Rev. Mercy Wanjiku','2026-11-15','James 2:14-26','James is not arguing that we earn salvation — he is asking whether our faith has hands and feet. A practical look at what grace produces in a follower of Jesus, and how small acts of mercy become evidence of a living faith.','','','','images/photos/event-community.jpg','34 min','published','2026-11-24 09:10:58'),(3,'Praying Like You Mean It','Faith That Works','Pastor Daniel Mwangi','2026-11-08','Luke 11:1-13','The disciples did not ask Jesus to teach them to preach; they asked him to teach them to pray. This message walks through the Lords Prayer as a pattern for honest, persistent, everyday conversation with God.','','','','images/photos/event-prayer.jpg','41 min','published','2026-11-24 09:10:58'),(4,'A Table for Everyone','Welcome Home','Brian Kiptoo','2026-11-01','Luke 14:12-24','Jesus tells a story about a banquet where the invited guests never show up and the streets are emptied instead. A message about the kind of welcome God gives us, and the kind of welcome he asks us to give.','','','','images/photos/event-fellowship.jpg','29 min','published','2026-11-24 09:10:58'),(5,'Stewarding the Little You Have','Faith That Works','Elder James Otieno','2026-10-25','Matthew 25:14-30','The parable of the talents is less about money than about trust. This message looks at how God entrusts ordinary people with ordinary resources, and what faithful stewardship looks like in a Nairobi household.','','','','images/photos/event-worship.jpg','36 min','published','2026-11-24 09:10:58');
/*!40000 ALTER TABLE `sermons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `site_name` varchar(45) NOT NULL,
  `site_title` varchar(60) NOT NULL,
  `email` varchar(60) NOT NULL,
  `site_desc` varchar(350) NOT NULL,
  `site_keyword` varchar(250) NOT NULL,
  `google_code` varchar(1000) NOT NULL,
  `street` varchar(100) NOT NULL,
  `city` varchar(60) NOT NULL,
  `country` varchar(50) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `facebook` varchar(45) NOT NULL,
  `twitter` varchar(34) NOT NULL,
  `linkedin` varchar(45) NOT NULL,
  `status` varchar(25) NOT NULL,
  `till_number` varchar(30) NOT NULL,
  `paybill` varchar(30) NOT NULL,
  `target_amount` varchar(20) NOT NULL DEFAULT '',
  `collected_amount` varchar(20) NOT NULL DEFAULT '',
  `target_date` varchar(30) NOT NULL DEFAULT '',
  `theme` varchar(50) NOT NULL DEFAULT 'classic',
  `paybill_account` varchar(30) NOT NULL DEFAULT '',
  `youtube_channel` varchar(200) NOT NULL DEFAULT '',
  `livestream_url` varchar(500) NOT NULL DEFAULT '',
  `livestream_embed` text NOT NULL,
  `service_times_text` varchar(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'Grace Fellowship Church Kenya','Grace Fellowship Church Kenya | Nairobi Worship Community','hello@gracefellowship.or.ke','A modern Nairobi church helping families encounter Jesus, grow in faith, and serve communities across Kenya.','church kenya, nairobi church, worship, bible study, youth ministry, mpesa giving','','Mombasa Road, Next to Bellevue','Nairobi','Kenya','+254712345678','GraceFellowshipKenya','GraceFellowKE','254712345678','gracefellowshipke','987654','522522','2500000','875000','31 December 2026','vibrant','GRACEFAMILY','','','','');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_content`
--

DROP TABLE IF EXISTS `site_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_content` (
  `content_key` varchar(120) NOT NULL,
  `content_value` mediumtext NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`content_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_content`
--

LOCK TABLES `site_content` WRITE;
/*!40000 ALTER TABLE `site_content` DISABLE KEYS */;
INSERT INTO `site_content` VALUES ('home.hero.title','Welcome Home','2026-11-23 14:49:26'),('home.services.1.name','Main Service & Sunday School','2026-11-23 12:57:59'),('page.about.bg','images/photos/banner-about.jpg','2026-11-24 07:33:33'),('page.about.eyebrow','Who we are','2026-11-23 13:15:06'),('page.about.title','About Us','2026-11-23 13:15:06');
/*!40000 ALTER TABLE `site_content` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `table_admin`
--

DROP TABLE IF EXISTS `table_admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `table_admin` (
  `id` int(20) NOT NULL AUTO_INCREMENT,
  `name` varchar(45) NOT NULL,
  `email` varchar(45) NOT NULL,
  `username` varchar(45) NOT NULL,
  `password` varchar(255) NOT NULL,
  `file` varchar(567) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `table_admin`
--

LOCK TABLES `table_admin` WRITE;
/*!40000 ALTER TABLE `table_admin` DISABLE KEYS */;
INSERT INTO `table_admin` VALUES (1,'Awolu Faith','awolu_faith@live.com','admin','$2y$10$LsM2wG2ug5Jf0DePrUM2Yu7mH9IBDkgPyAmDwvz.36omZjXXyqI12','');
/*!40000 ALTER TABLE `table_admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `table_ads`
--

DROP TABLE IF EXISTS `table_ads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `table_ads` (
  `id` int(20) NOT NULL AUTO_INCREMENT,
  `header_ads` varchar(500) NOT NULL,
  `side_ads` varchar(500) NOT NULL,
  `footer_ads` varchar(500) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `table_ads`
--

LOCK TABLES `table_ads` WRITE;
/*!40000 ALTER TABLE `table_ads` DISABLE KEYS */;
INSERT INTO `table_ads` VALUES (1,'<!-- Adtall - Ad Display Code -->\r\n<script type=\"text/javascript\" src=\"//www.adtall.com/display/js/ads.js?822&522&728&90&0\"></script>\r\n<!-- Adtall - Ad Display Code -->','<!-- Adtall - Ad Display Code -->\r\n<script type=\"text/javascript\" src=\"//www.adtall.com/display/js/ads.js?821&522&300&250&0\"></script>\r\n<!-- Adtall - Ad Display Code -->','Footer ads code here');
/*!40000 ALTER TABLE `table_ads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_about`
--

DROP TABLE IF EXISTS `tbl_about`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_about` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `body` varchar(2500) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_about`
--

LOCK TABLES `tbl_about` WRITE;
/*!40000 ALTER TABLE `tbl_about` DISABLE KEYS */;
INSERT INTO `tbl_about` VALUES (1,'<h2>Our Story</h2><p>Grace Fellowship Church Kenya began as a small prayer gathering in Nairobi and has grown into a diverse community committed to loving God and serving people. Our heart is to see families strengthened, young people mentored, and communities transformed by the Gospel.</p><h2>Our Mission</h2><p>To make disciples of Jesus Christ through worship, teaching, fellowship, compassion, and mission across Kenya and beyond.</p><h2>Our Vision</h2><p>To be a thriving, Spirit-led church that brings hope to homes, campuses, workplaces, and neighbourhoods.</p><h2>Our Values</h2><ul><li><strong>Worship:</strong> We honour God with joyful, authentic worship.</li><li><strong>Word:</strong> We teach the Bible clearly and practically.</li><li><strong>Family:</strong> We build a caring intergenerational community.</li><li><strong>Mission:</strong> We serve Nairobi and reach the nations.</li></ul>');
/*!40000 ALTER TABLE `tbl_about` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_resources`
--

DROP TABLE IF EXISTS `tbl_resources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_resources` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `body` varchar(2000) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_resources`
--

LOCK TABLES `tbl_resources` WRITE;
/*!40000 ALTER TABLE `tbl_resources` DISABLE KEYS */;
INSERT INTO `tbl_resources` VALUES (1,'<p>Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Maecenas feugiat consequat diam. Maecenas metus. Vivamus diam purus, cursus a, commodo non, facilisis vitae, nulla. Aenean dictum lacinia tortor. Nunc iaculis, nibh non iaculis aliquam, orci felis euismod neque, sed ornare massa mauris sed velit. Nulla pretium mi et risus. Fusce mi pede, tempor id, cursus ac, ullamcorper nec, enim. <a href=\"http://localhost/konblog/index.php\">Sed tortor.</a> Curabitur molestie. Duis velit augue, condimentum at, ultrices a, luctus ut, orci. Donec pellentesque egestas eros. Integer cursus, augue in cursus faucibus, eros pede bibendum sem, in tempus tellus justo quis ligula. Etiam eget tortor. Vestibulum rutrum, est ut placerat elementum, lectus nisl aliquam velit, tempor aliquam eros nunc nonummy metus. In eros metus, gravida a, gravida sed, lobortis id, turpis. Ut ultrices, ipsum at venenatis fringilla, sem nulla lacinia tellus, eget aliquet turpis mauris non enim. Nam turpis. Suspendisse lacinia. Curabitur ac tortor ut ipsum egestas elementum. Nunc imperdiet gravida mauris.</p>\r\n');
/*!40000 ALTER TABLE `tbl_resources` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `testimonies`
--

DROP TABLE IF EXISTS `testimonies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `testimonies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `title` varchar(200) NOT NULL DEFAULT '',
  `body` text NOT NULL,
  `image` varchar(255) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `testimonies`
--

LOCK TABLES `testimonies` WRITE;
/*!40000 ALTER TABLE `testimonies` DISABLE KEYS */;
/*!40000 ALTER TABLE `testimonies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_online`
--

DROP TABLE IF EXISTS `user_online`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_online` (
  `session` varchar(100) NOT NULL,
  `time` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_online`
--

LOCK TABLES `user_online` WRITE;
/*!40000 ALTER TABLE `user_online` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_online` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `welcome`
--

DROP TABLE IF EXISTS `welcome`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `welcome` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `body` varchar(2000) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `welcome`
--

LOCK TABLES `welcome` WRITE;
/*!40000 ALTER TABLE `welcome` DISABLE KEYS */;
INSERT INTO `welcome` VALUES (1,'<h2>Karibu Grace Fellowship Church Kenya</h2><p>We are a Christ-centred family in Nairobi where people from every generation can encounter God, find community, and discover purpose. Whether you are new to faith, new to the city, or looking for a church home, there is a place for you here.</p><p>Join us every Sunday for vibrant worship, practical Bible teaching, prayer, and warm Kenyan hospitality. We also meet during the week in small groups across Nairobi, Athi River, and Rongai.</p>');
/*!40000 ALTER TABLE `welcome` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-26 11:11:49
