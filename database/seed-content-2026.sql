-- ---------------------------------------------------------------------------
-- Grace Fellowship Church Kenya — content seed (November 2026)
--
-- Replaces the July/September demo rows with content that matches the current
-- calendar: Advent and Christmas 2026, the January fast, and Term 1 2027.
-- Safe to re-run: it clears the four content tables first, then re-inserts.
--
-- Run with:
--   mysql -u root hillsoft_real < database/seed-content-2026.sql
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;

-- Recurring detail (service times, banners, welcome notes) lives in
-- site_content / welcome / tbl_about and is not touched here.

DELETE FROM events;
ALTER TABLE events AUTO_INCREMENT = 1;

INSERT INTO events
    (title, detail, date, time, venue, phone, end_date, start_datetime, end_datetime, image)
VALUES
    ('Advent Carol Service',
     'A candlelit evening of carols, Scripture readings and the childrens choir. Come early for chai and mandazi in the courtyard, and bring a friend who needs a little hope this season.',
     'Sunday, 6 December 2026', '4:00 PM', 'Main Sanctuary, Mombasa Road', '0712345678', '',
     '2026-12-06 16:00:00', '2026-12-06 18:00:00', 'images/photos/event-worship.jpg'),

    ('Christmas Eve Candlelight Service',
     'One hour of readings, carols and quiet reflection as we welcome the light of Christ. Families with young children are warmly welcome; the service ends with candles in the courtyard.',
     'Thursday, 24 December 2026', '7:00 PM', 'Main Sanctuary, Mombasa Road', '0712345678', '',
     '2026-12-24 19:00:00', '2026-12-24 20:30:00', 'images/photos/event-prayer.jpg'),

    ('Christmas Day Family Service',
     'A joyful family celebration with the childrens choir, a short message and Holy Communion. No evening service. Bring the whole family and stay for lunch after the service.',
     'Friday, 25 December 2026', '9:00 AM', 'Main Sanctuary, Mombasa Road', '0712345678', '',
     '2026-12-25 09:00:00', '2026-12-25 11:30:00', 'images/photos/event-fellowship.jpg'),

    ('Watchnight Prayer & Thanksgiving',
     'We close the year together in worship, testimony and prayer, and step into 2027 with thanksgiving. The service runs until a few minutes past midnight; children are welcome.',
     'Thursday, 31 December 2026', '9:00 PM', 'Main Sanctuary, Mombasa Road', '0712345678', '1 January 2027',
     '2026-12-31 21:00:00', '2027-01-01 00:30:00', 'images/photos/event-prayer.jpg'),

    ('21 Days of Prayer & Fasting',
     'Three weeks of united prayer at 6:00 AM and 6:00 PM, with a daily reading plan for families and small groups. Join us in the sanctuary or on the prayer line from wherever you are.',
     'Tuesday, 5 January 2027', '6:00 AM & 6:00 PM', 'Main Sanctuary & online', '0712345678', '25 January 2027',
     '2027-01-05 06:00:00', '2027-01-25 19:00:00', 'images/photos/event-community.jpg'),

    ('Couples Breakfast: Built to Last',
     'A relaxed Saturday morning for married and engaged couples, with breakfast, a practical talk on communication and money, and time to talk as a couple. Childcare provided on request.',
     'Saturday, 13 February 2027', '8:30 AM', 'Golden Tulip Hotel, Westlands', '0722333444', '',
     '2027-02-13 08:30:00', '2027-02-13 12:00:00', 'images/photos/event-fellowship.jpg');


DELETE FROM news;
ALTER TABLE news AUTO_INCREMENT = 1;

-- Inserted oldest first: the site lists news by id DESC, so the highest id is
-- the story shown at the top.
INSERT INTO news (news_title, news_detail, file, date) VALUES
    ('Worship team auditions on 6 December',
     '<p>Singers, instrumentalists, sound engineers and media volunteers are invited to audition after the second service on Sunday 6 December. No formal training is required — just a heart to serve and willingness to rehearse on Saturday afternoons.</p><p>Sign up with Sarah Njeri at the sound desk, or send a message to the church office. Successful applicants begin training in January.</p>',
     'images/photos/event-worship.jpg', '2026-10-26'),

    ('Kajiado outreach delivers 400 food packs',
     '<p>Thank you to everyone who gave and served. On Saturday 31 October, 62 volunteers from Grace Fellowship joined local partners in Kajiado to distribute 400 food packs, run a free medical camp and hand out school supplies to 180 learners.</p><p>The next outreach is planned for the first term of 2027. To join the welfare team or give towards it, visit the giving page or speak to the church office.</p>',
     'images/photos/event-community.jpg', '2026-11-02'),

    ('New members class opens in January',
     '<p>Our next New Members Class runs across four Sundays in January, 11:30 AM to 1:00 PM, in the Upper Room. It covers our story, what we believe, baptism, and how to find a ministry and a small group.</p><p>Sign up at the welcome desk or ask any of the pastors. Lunch is provided, and childcare is available with advance notice.</p>',
     'images/photos/event-fellowship.jpg', '2026-11-09'),

    ('Watchnight service: crossing over together',
     '<p>We will close 2026 the way we opened it — in prayer. The Watchnight service starts at 9:00 PM on 31 December and runs just past midnight, with worship, short testimonies and thanksgiving for the year.</p><p>Bring a friend and a written testimony of what God has done for you this year. If you need transport home afterwards, let an usher know and we will arrange it.</p>',
     'images/photos/event-prayer.jpg', '2026-11-16'),

    ('Advent and Christmas at Grace Fellowship',
     '<p>Our Advent season begins on Sunday 29 November with the first candle of hope, and runs through the carol service on 6 December. Christmas Eve is a candlelight service at 7:00 PM, and Christmas Day is one family service at 9:00 AM.</p><p>Invitation cards are available at the welcome desk, and the full calendar is on the events page. If you would like to help with the childrens nativity, speak to Grace Akinyi after the service.</p>',
     'images/photos/banner-visit.jpg', '2026-11-23');


DELETE FROM sermons;
ALTER TABLE sermons AUTO_INCREMENT = 1;

INSERT INTO sermons
    (title, series, speaker, sermon_date, scripture, description, audio_url, video_url, youtube_id, image, duration, status)
VALUES
    ('The God Who Keeps His Promise', 'Advent 2026', 'Pastor Daniel Mwangi', '2026-11-22', 'Isaiah 9:1-7',
     'Isaiah speaks into a people who had waited a long time in the dark. This message looks at the promise of a child born for us, and what it means to trust a God whose timing is rarely ours but whose word never fails.',
     '', '', '', 'images/photos/banner-programmes.jpg', '38 min', 'published'),

    ('Grace That Sends Us', 'Faith That Works', 'Rev. Mercy Wanjiku', '2026-11-15', 'James 2:14-26',
     'James is not arguing that we earn salvation — he is asking whether our faith has hands and feet. A practical look at what grace produces in a follower of Jesus, and how small acts of mercy become evidence of a living faith.',
     '', '', '', 'images/photos/event-community.jpg', '34 min', 'published'),

    ('Praying Like You Mean It', 'Faith That Works', 'Pastor Daniel Mwangi', '2026-11-08', 'Luke 11:1-13',
     'The disciples did not ask Jesus to teach them to preach; they asked him to teach them to pray. This message walks through the Lords Prayer as a pattern for honest, persistent, everyday conversation with God.',
     '', '', '', 'images/photos/event-prayer.jpg', '41 min', 'published'),

    ('A Table for Everyone', 'Welcome Home', 'Brian Kiptoo', '2026-11-01', 'Luke 14:12-24',
     'Jesus tells a story about a banquet where the invited guests never show up and the streets are emptied instead. A message about the kind of welcome God gives us, and the kind of welcome he asks us to give.',
     '', '', '', 'images/photos/event-fellowship.jpg', '29 min', 'published'),

    ('Stewarding the Little You Have', 'Faith That Works', 'Elder James Otieno', '2026-10-25', 'Matthew 25:14-30',
     'The parable of the talents is less about money than about trust. This message looks at how God entrusts ordinary people with ordinary resources, and what faithful stewardship looks like in a Nairobi household.',
     '', '', '', 'images/photos/event-worship.jpg', '36 min', 'published');


DELETE FROM gallery;
ALTER TABLE gallery AUTO_INCREMENT = 1;

INSERT INTO gallery (caption, file) VALUES
    ('Sunday morning worship in the main sanctuary', 'images/photos/event-worship.jpg'),
    ('Youth Ignite Friday fellowship', 'images/photos/event-youth.jpg'),
    ('Food distribution with our Kajiado partners', 'images/photos/event-community.jpg'),
    ('Welcome lunch for new members', 'images/photos/event-fellowship.jpg'),
    ('Prayer night at the altar', 'images/photos/event-prayer.jpg'),
    ('Baptism Sunday by the church garden', 'images/photos/banner-gallery.jpg'),
    ('Fellowship in the courtyard after service', 'images/photos/welcome-section.jpg'),
    ('Our church family gathering on a Sunday morning', 'images/photos/mosaic-1.jpg'),
    ('Worship team rehearsal on a Saturday afternoon', 'images/photos/mosaic-2.jpg'),
    ('First-time visitors at the welcome desk', 'images/photos/mosaic-3.jpg'),
    ('Children church Bible lesson', 'images/photos/banner-visit.jpg'),
    ('The sanctuary prepared for Sunday', 'images/photos/hero-welcome.jpg');


-- Ministry contact details: leaders match the leadership page, and each team
-- gets a cover photo from the shared photo set.
UPDATE ministries SET leader = 'Elder James Otieno',  image = 'images/photos/event-fellowship.jpg', whatsapp = '254712345678' WHERE slug = 'men-of-grace';
UPDATE ministries SET leader = 'Rev. Mercy Wanjiku',   image = 'images/photos/welcome-section.jpg',   whatsapp = '254722001122' WHERE slug = 'women-of-grace';
UPDATE ministries SET leader = 'Brian Kiptoo',        image = 'images/photos/event-youth.jpg',      whatsapp = '254755334455' WHERE slug = 'youth';
UPDATE ministries SET leader = 'Grace Akinyi',        image = 'images/photos/banner-visit.jpg',     whatsapp = '254744223344' WHERE slug = 'children';
UPDATE ministries SET leader = 'Sarah Njeri',         image = 'images/photos/event-worship.jpg',    whatsapp = '254766445566' WHERE slug = 'worship-choir';
UPDATE ministries SET leader = 'Pastor Daniel Mwangi', image = 'images/photos/event-community.jpg', whatsapp = '254712345678' WHERE slug = 'welfare-outreach';
