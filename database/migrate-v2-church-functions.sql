-- ============================================================
-- Church Website v2 — International-standard modules
-- Run: mysql -u root hillsoft_real < migrate-v2-church-functions.sql
-- (PHP also self-creates these via church-functions.php)
-- ============================================================

CREATE TABLE IF NOT EXISTS sermons (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  series VARCHAR(150) NOT NULL DEFAULT '',
  speaker VARCHAR(120) NOT NULL DEFAULT '',
  sermon_date DATE NULL,
  scripture VARCHAR(150) NOT NULL DEFAULT '',
  description TEXT NOT NULL,
  audio_url VARCHAR(500) NOT NULL DEFAULT '',
  video_url VARCHAR(500) NOT NULL DEFAULT '',
  youtube_id VARCHAR(50) NOT NULL DEFAULT '',
  image VARCHAR(255) NOT NULL DEFAULT '',
  duration VARCHAR(20) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ministries (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(150) NOT NULL DEFAULT '',
  category VARCHAR(60) NOT NULL DEFAULT 'ministry',
  description TEXT NOT NULL,
  leader VARCHAR(120) NOT NULL DEFAULT '',
  meeting_day VARCHAR(60) NOT NULL DEFAULT '',
  meeting_time VARCHAR(60) NOT NULL DEFAULT '',
  venue VARCHAR(150) NOT NULL DEFAULT '',
  image VARCHAR(255) NOT NULL DEFAULT '',
  whatsapp VARCHAR(60) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ministry_joins (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ministry_id INT(11) NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  message TEXT NOT NULL,
  join_date DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (ministry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prayer_requests (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  category VARCHAR(60) NOT NULL DEFAULT 'general',
  request_text TEXT NOT NULL,
  is_private TINYINT(1) NOT NULL DEFAULT 1,
  allow_share TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS testimonies (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  title VARCHAR(200) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS connect_requests (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(30) NOT NULL DEFAULT 'membership',
  name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  details TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS event_registrations (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id INT(11) NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  guests INT(11) NOT NULL DEFAULT 1,
  notes TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'registered',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Events: machine-readable datetimes power Google Calendar + .ics download.
-- ALTER TABLE events ADD COLUMN start_datetime DATETIME NULL;
-- ALTER TABLE events ADD COLUMN end_datetime DATETIME NULL;

-- Giving: receipt refs + recurring flags (also auto-created by church-functions.php).
-- ALTER TABLE pledges ADD COLUMN receipt_ref VARCHAR(30) NOT NULL DEFAULT '';
-- ALTER TABLE pledges ADD COLUMN is_recurring TINYINT(1) NOT NULL DEFAULT 0;
-- ALTER TABLE pledges ADD COLUMN recurrence VARCHAR(20) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  name VARCHAR(120) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Livestream / media columns on settings (safe re-runnable)
-- MySQL 5.6 has no IF NOT EXISTS for ADD COLUMN, so guard in PHP;
-- for CLI, run each line separately and ignore "duplicate column" errors.
-- ALTER TABLE settings ADD COLUMN youtube_channel VARCHAR(200) NOT NULL DEFAULT '';
-- ALTER TABLE settings ADD COLUMN livestream_url VARCHAR(500) NOT NULL DEFAULT '';
-- ALTER TABLE settings ADD COLUMN livestream_embed TEXT NOT NULL;
-- ALTER TABLE settings ADD COLUMN service_times_text VARCHAR(500) NOT NULL DEFAULT '';

-- Seed: 6 core ministries (international-standard set)
INSERT IGNORE INTO ministries (id, name, slug, category, description, leader, meeting_day, meeting_time, venue, status) VALUES
(1, 'Men of Grace', 'men-of-grace', 'ministry', 'Building godly men who lead at home, church and work through fellowship, discipleship and service.', '', '2nd Saturday', '9:00 AM', 'Main Hall', 'active'),
(2, 'Women of Grace', 'women-of-grace', 'ministry', 'Empowering women to grow in faith, friendship and purpose. Monthly fellowship, Bible study and outreach.', '', 'Last Saturday', '9:00 AM', 'Main Hall', 'active'),
(3, 'Youth & Young Adults', 'youth', 'ministry', 'Friday fellowship, worship nights, career mentorship and campus outreach for ages 13-35.', '', 'Friday', '5:00 PM', 'Youth Hall', 'active'),
(4, 'Children Church', 'children', 'ministry', 'Safe, joyful Sunday classes where kids learn the Bible, memory verses and worship.', '', 'Sunday', '9:00 AM', 'Children Hall', 'active'),
(5, 'Worship & Choir', 'worship-choir', 'ministry', 'Vocalists, instrumentalists and media team leading vibrant Sunday worship. Auditions termly.', '', 'Saturday', '2:00 PM', 'Main Hall', 'active'),
(6, 'Welfare & Outreach', 'welfare-outreach', 'ministry', 'Food, hospital visits, school support and community missions — compassion in action.', '', '1st Saturday', '8:00 AM', 'Church Office', 'active');

-- Seed: 2 welcome sermons (admin can edit/delete)
INSERT IGNORE INTO sermons (id, title, series, speaker, sermon_date, scripture, description, youtube_id, status) VALUES
(1, 'Welcome Home: Come As You Are', 'Welcome Series', 'Senior Pastor', CURDATE(), 'Luke 15:11-32', 'Our welcome message — no matter your story, there is a place for you here.', '', 'published'),
(2, 'Walking in Grace', 'Faith Foundations', 'Senior Pastor', CURDATE(), 'Ephesians 2:8-10', 'What grace means for everyday life: forgiveness, freedom and purpose.', '', 'published');
