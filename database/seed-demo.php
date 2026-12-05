<?php
/**
 * Grace Fellowship Church Kenya — full demo seed.
 *
 * One command gives a clean, believable congregation story for a walkthrough:
 * leadership, programmes, sermons, events, gallery, news, prayer, testimonies,
 * next steps, the inbox, newsletter, pledges — and a complete giving ledger
 * built from real statement files so imports, the review queue, the ledger,
 * the monthly report and the exports all have something true to show.
 *
 * Every figure is deterministic: the same command always produces the same
 * books, so a demo can be rehearsed and repeated. Only the dates move with the
 * calendar (current month and the month before).
 *
 *   php database/seed-demo.php
 *
 * The giving ledger is filled the same way a treasurer fills it: statement
 * files are written to database/demo-statements/, read by the application's own
 * parser (includes/statement-parser.php) and saved with those fingerprints, so
 * re-uploading a seeded file is correctly reported as a duplicate. Two extra
 * files are left unimported on purpose, for whoever is being shown the system
 * to import themselves.
 *
 * CLI only. It wipes the content and giving tables it seeds. It never touches
 * login_attempts, lookup_attempts or user_online.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This seed script runs from the command line only.\n");
}

require_once __DIR__ . '/../includes/statement-parser.php';
require_once __DIR__ . '/../includes/giving-entry.php';

$migratorConfig = is_file(__DIR__ . '/migrator.local.php') ? require __DIR__ . '/migrator.local.php' : [];
$seedUser = getenv('DB_MIGRATOR_USER') ?: (string) ($migratorConfig['user'] ?? '');
$seedPass = getenv('DB_MIGRATOR_PASSWORD');
if ($seedPass === false || $seedPass === '') {
    $seedPass = (string) ($migratorConfig['password'] ?? '');
}
if ($seedUser === '' || $seedPass === '') {
    fwrite(STDERR, "Set DB_MIGRATOR_USER and DB_MIGRATOR_PASSWORD, or create database/migrator.local.php.\n");
    exit(1);
}
$db = new PDO('mysql:host=127.0.0.1;dbname=hillsoft_real;charset=utf8mb4', $seedUser, $seedPass);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec("SET time_zone = '+03:00'");
date_default_timezone_set('Africa/Nairobi');

define('DEMO_PASSWORD', 'Grace@2026');
define('SEED_DIR', __DIR__ . '/demo-statements');

/* ------------------------------------------------------------------ helpers */
function seed_exec(PDO $db, $sql, array $params = [])
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function seed_money($amount)
{
    return number_format((float) $amount, 2, '.', '');
}

/** A date in the current month, e.g. seed_this_month(7) → the 7th. */
function seed_this_month($day, $time = '00:00:00')
{
    $day = str_pad((string) $day, 2, '0', STR_PAD_LEFT);
    return date('Y-m-') . $day . ' ' . $time;
}

/** A date in the month before, e.g. seed_last_month(7). */
function seed_last_month($day, $time = '00:00:00')
{
    $first = date('Y-m-01', strtotime(date('Y-m-01') . ' -1 month'));
    return date('Y-m-', strtotime($first)) . str_pad((string) $day, 2, '0', STR_PAD_LEFT) . ' ' . $time;
}

/** Write a CSV statement with a UTF-8 BOM (how Excel and the banks emit them). */
function seed_write_csv($path, array $header, array $rows)
{
    $handle = fopen($path, 'w');
    if (!$handle) {
        throw new RuntimeException('Could not write ' . $path);
    }
    fwrite($handle, "\xEF\xBB\xBF");
    fputcsv($handle, $header, ',', '"', '\\');
    foreach ($rows as $row) {
        fputcsv($handle, $row, ',', '"', '\\');
    }
    fclose($handle);
}

/** All Sundays of the current month, up to and including today, newest last. */
function seed_sundays_this_month()
{
    $days = [];
    $first = strtotime(date('Y-m-01'));
    $last  = strtotime(date('Y-m-t'));
    for ($ts = $first; $ts <= $last; $ts += 86400) {
        if (date('N', $ts) === '7' && strtotime(date('Y-m-d', $ts)) <= strtotime(date('Y-m-d'))) {
            $days[] = date('Y-m-d', $ts);
        }
    }
    return $days;
}

$today        = date('Y-m-d');
$monthLabel   = date('F Y');
$prevLabel    = date('F Y', strtotime(date('Y-m-01') . ' -1 month'));

/* --------------------------------------------------------------- reset data */
$db->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ([
    'sermons', 'ministries', 'ministry_joins', 'prayer_requests', 'testimonies',
    'connect_requests', 'contact_messages', 'newsletter_subscribers',
    'event_registrations', 'events', 'gallery', 'news', 'excos',
    'welcome', 'tbl_about', 'pledges',
    'giving_transactions', 'giving_imports', 'giving_audit',
] as $table) {
    $db->exec('TRUNCATE TABLE `' . $table . '`');
}
$db->exec('SET FOREIGN_KEY_CHECKS = 1');

/* ----------------------------------------------------------------- settings */
seed_exec($db, "UPDATE settings SET
    site_name = :site_name,
    site_title = :site_title,
    email = :email,
    site_desc = :site_desc,
    site_keyword = :site_keyword,
    street = :street,
    city = :city,
    country = :country,
    phone = :phone,
    facebook = :facebook,
    twitter = :twitter,
    linkedin = :linkedin,
    status = :status,
    till_number = :till,
    paybill = :paybill,
    paybill_account = :account,
    youtube_channel = :youtube,
    livestream_url = :live,
    livestream_embed = :embed,
    theme = :theme,
    target_amount = :target,
    collected_amount = :collected,
    target_date = :target_date,
    service_times_text = :service_times
    WHERE id = 1", [
    ':site_name'  => 'Grace Fellowship Church Kenya',
    ':site_title' => 'Grace Fellowship Church Kenya | Langata, Nairobi',
    ':email'      => 'hello@gracefellowship.or.ke',
    ':site_desc'  => 'A Christ-centred family in Langata, Nairobi. Sunday worship at 9:00 AM, midweek Bible study, youth fellowship and community outreach across Kenya.',
    ':site_keyword' => 'church in Nairobi, Grace Fellowship Kenya, Langata church, Sunday service Nairobi, Kenyan church, Bible study Nairobi, youth ministry Kenya',
    ':street'     => 'Langata South Road, Karen',
    ':city'       => 'Nairobi',
    ':country'    => 'Kenya',
    ':phone'      => '+254712345678',
    ':facebook'   => 'gracefellowshipkenya',
    ':twitter'    => 'gfc_kenya',
    ':linkedin'   => '254712345678',
    ':status'     => 'gfc_kenya',
    ':till'       => '987654',
    ':paybill'    => '522522',
    ':account'    => 'GRACEFAMILY',
    ':youtube'    => '@GraceFellowshipKenya',
    ':live'       => '',
    ':embed'      => '',
    ':theme'      => 'vibrant',
    ':target'     => '1500000',
    ':collected'  => '1035000',
    ':target_date' => '2026-12-20',
    ':service_times' => 'Sundays 9:00 AM & 11:30 AM | Tuesday Bible Study 6:00 PM | Thursday Midweek 6:30 PM',
]);

/* ------------------------------------------------------------- site content */
$contentValues = [
    'home.hero.eyebrow'   => 'Karibu — you are welcome here',
    'home.hero.title'     => 'A family of faith in the heart of Nairobi',
    'home.hero.subtitle'  => 'We gather every Sunday on Langata South Road to worship Jesus, study the Word and serve our city. Come as you are — there is a seat for you and your family.',
    'home.hero.cta1.label' => 'Plan Your Visit',
    'home.hero.cta1.url'   => 'plan-your-visit.php',
    'home.hero.cta2.label' => 'Give / Support',
    'home.hero.cta2.url'   => 'donate.php',
    'home.hero.cta3.label' => 'Watch Live',
    'home.hero.cta3.url'   => 'watch-live.php',
    'home.hero.stat1.number' => '850+',
    'home.hero.stat1.label'  => 'Members',
    'home.hero.stat2.number' => '24',
    'home.hero.stat2.label'  => 'Ministries',
    'home.hero.stat3.number' => '18',
    'home.hero.stat3.label'  => 'Years',
    'home.hero.stat4.number' => '9',
    'home.hero.stat4.label'  => 'Home groups',

    'home.services.1.day'  => 'Sunday',
    'home.services.1.time' => '9:00 AM – 12:30 PM',
    'home.services.1.name' => 'Main Service & Sunday School',
    'home.services.2.day'  => 'Tuesday',
    'home.services.2.time' => '6:00 PM – 8:00 PM',
    'home.services.2.name' => 'Bible Study & Prayer',
    'home.services.3.day'  => 'Thursday',
    'home.services.3.time' => '6:30 PM – 8:00 PM',
    'home.services.3.name' => 'Midweek Service',
    'home.services.4.day'  => 'Friday',
    'home.services.4.time' => '5:30 PM – 7:30 PM',
    'home.services.4.name' => 'Youth Fellowship',
    'home.services.5.day'  => 'Saturday',
    'home.services.5.time' => '3:00 PM – 5:00 PM',
    'home.services.5.name' => 'Choir Practice & Evangelism',

    'home.welcome.eyebrow' => 'Welcome home',
    'home.welcome.title'   => 'Grace Fellowship Church Kenya',
    'home.welcome.quote'   => 'To glorify God by making disciples through the preaching of the Gospel, building Christ-centred relationships, and serving our community with compassion and excellence.',
    'home.welcome.button'  => 'Our Story',

    'home.values.1.title' => 'Community',
    'home.values.1.desc'  => 'From Langata to Kibera and beyond, we do life together in home groups that meet across Nairobi every week.',
    'home.values.2.title' => 'Spiritual Growth',
    'home.values.2.desc'  => 'Sunday teaching, midweek Bible study and one-on-one discipleship help every believer grow in the Word.',
    'home.values.3.title' => 'Outreach',
    'home.values.3.desc'  => 'Feeding programmes, medical camps and school support in Kibera and Kawangware put the Gospel into action.',

    'home.band.title'    => 'Worship with us every Sunday • 9:00 AM',
    'home.band.subtitle' => 'Travelling, working or unwell? Join the service online, catch up on recent messages, or let us know you are coming this Sunday.',

    'footer.tagline' => 'Grace Fellowship Church Kenya is an interdenominational family in Langata, Nairobi, gathering 850+ worshippers from across the city every Sunday.',
    'footer.newsletter.title' => 'The Weekly Encouragement',
    'footer.newsletter.desc'  => 'Service reminders, the week’s sermon notes and prayer points — straight to your inbox. No spam, unsubscribe anytime.',
    'footer.copyright' => '© ' . date('Y') . ' Grace Fellowship Church Kenya. All Rights Reserved.',

    'page.about.title'   => 'About Us',
    'page.about.eyebrow' => 'Who we are',
    'page.about.story_eyebrow' => 'Our story',
    'page.about.story_title'   => 'From a sitting room in Langata to a church family of 850',

    'page.events.title'   => 'Events',
    'page.events.eyebrow' => 'Stay connected',
    'page.events.intro_eyebrow' => 'What’s happening',
    'page.events.intro_title'   => 'Upcoming Events',

    'page.ministries.title'   => 'Ministries & Small Groups',
    'page.ministries.eyebrow' => 'Find your place',
    'page.ministries.intro_eyebrow' => 'Belong & serve',
    'page.ministries.intro_title'   => 'There’s a Place for You Here',
    'page.ministries.intro_text'    => 'Join a ministry or a home group — grow in faith, friendship and purpose with believers in your part of Nairobi.',

    'page.sermons.title'   => 'Sermons',
    'page.sermons.eyebrow' => 'Grow in the Word',

    'page.gallery.title'   => 'Photo Gallery',
    'page.gallery.eyebrow' => 'Moments & memories',
    'page.gallery.intro_eyebrow' => 'Our gallery',
    'page.gallery.intro_title'   => 'Photos',
    'page.gallery.intro_text'    => 'Worship, weddings, baptisms and outreach across Nairobi — glimpses of what God is doing among us.',

    'page.contact.title'   => 'Contact Us',
    'page.contact.eyebrow' => 'We’d love to hear from you',
    'page.contact.form_eyebrow' => 'Get in touch',
    'page.contact.form_title'   => 'Send Us a Message',
    'page.contact.form_text'    => 'Whether you need prayer, directions to church, or would like to speak with a pastor, write to us and someone from the office will reply within two working days.',

    'page.visit.title'   => 'Plan Your Visit',
    'page.visit.eyebrow' => 'We can’t wait to meet you',
    'page.visit.hero_eyebrow' => 'Welcome home',
    'page.visit.hero_title'   => 'You’re Invited to Grace Fellowship',
    'page.visit.hero_text'    => 'Whether you have walked with Jesus for years or are only curious, you are welcome here exactly as you are. Here is everything you need to know before your first Sunday with us.',
    'page.visit.expect_eyebrow' => 'What to expect',
    'page.visit.expect_title'   => 'Your First Visit',
    'page.visit.expect_text'    => 'No pressure and no dress code — just warm Kenyan hospitality, lively worship and teaching from the Bible.',

    'page.donate.title'   => 'Give / Support',
    'page.donate.eyebrow' => 'Generosity changes lives',
    'page.donate.hero_eyebrow' => 'Giving',
    'page.donate.hero_title'   => 'Partner With Us in the Work',
    'page.donate.hero_text'    => 'Your giving keeps the lights on, sends the youth to camp, feeds families in Kibera and supports church planting across Kenya. Every shilling is receipted and reported monthly.',
    'page.donate.hero_verse'   => 'Each of you should give what you have decided in your heart to give, not reluctantly or under compulsion, for God loves a cheerful giver. — 2 Corinthians 9:7',

    'page.prayer.title'   => 'Prayer & Testimonies',
    'page.prayer.eyebrow' => 'We stand with you',
    'page.prayer.request_title' => 'How Can We Pray for You?',
    'page.prayer.request_text'  => 'Our intercessors pray over every request received. Requests are private by default and shared only with your permission.',
    'page.prayer.testimony_title' => 'Share What God Has Done',
    'page.prayer.testimony_text'  => 'Your story builds faith in others. Testimonies appear below once a pastor has reviewed them.',
    'page.prayer.stories_eyebrow' => 'Stories of grace',
    'page.prayer.stories_title'   => 'Testimonies',

    'page.get_connected.title'   => 'Get Connected',
    'page.get_connected.eyebrow' => 'Your next step',
    'page.get_connected.intro_eyebrow' => 'Next steps',
    'page.get_connected.intro_title'   => 'Take your next step',
    'page.get_connected.intro_text'    => 'Become a member, join a serve team, get baptised or book a counselling appointment — our pastors will walk with you.',

    'page.watch_live.title'   => 'Watch Live',
    'page.watch_live.eyebrow' => 'Join us online',
    'page.watch_live.badge'   => 'Sundays 9:00 AM EAT',
    'page.watch_live.hero_title' => 'Worship With Us From Anywhere',
    'page.watch_live.hero_text'  => 'Unable to make it to Langata? Follow the service live on YouTube, or catch up on recent messages later.',
];

/* Seed through the app's own writer so image values and defaults are honoured. */
$GLOBALS['db'] = $db;
require_once __DIR__ . '/../includes/content.php';
save_content_values($contentValues);

/* ------------------------------------------------------------ welcome/about */
seed_exec($db, "INSERT INTO welcome (body) VALUES (:body)", [':body' => <<<HTML
<p>Grace Fellowship Church Kenya began in 2008 with eleven believers meeting in a sitting room off Langata South Road. Today more than 850 worshippers from Langata, Karen, Kibera, South B and Ngong Road gather every Sunday to worship Jesus and study His Word.</p>
<p>We are an interdenominational family. Whether you are new to faith, returning after years away, or looking for a church home for your young family, you will find warm Kenyan hospitality, honest teaching and people who will pray with you.</p>
<p>Our doors open at 8:30 AM for prayer and the service begins at 9:00 AM. Sunday School runs for children aged 3 to 12 during the service, and our ushers will gladly help you find your way.</p>
HTML]);

seed_exec($db, "INSERT INTO tbl_about (body) VALUES (:body)", [':body' => <<<HTML
<p>In 2008 eleven believers began meeting in a sitting room in Langata to pray for their estate. Word spread, the sitting room filled, and by 2011 the young church had moved into a rented hall on Langata South Road. In 2016 we broke ground on our own sanctuary, and in 2019 the congregation of 850 moved in debt-free.</p>
<p>Today Grace Fellowship Church Kenya is an interdenominational family of worshippers drawn from more than twenty Kenyan communities. We run nine home groups across Nairobi, a youth ministry of over a hundred young people, and weekly outreach in Kibera and Kawangware.</p>
<h3 class="mt-6 mb-3">Our Mission</h3>
<p>To glorify God by making disciples through the preaching of the Gospel, building Christ-centred relationships, and serving our community with compassion and excellence.</p>
<h3 class="mt-6 mb-3">Our Vision</h3>
<p>To be a thriving church that transforms lives, families and communities across Kenya through the power of Jesus Christ.</p>
<h3 class="mt-6 mb-3">What We Believe</h3>
<p>We hold to the historic Christian faith: the authority of Scripture, salvation by grace through faith in Christ alone, the work of the Holy Spirit, and the call to live holy lives and serve our neighbours.</p>
HTML]);

/* ---------------------------------------------------------- admin accounts */
/* One login per person, each in the role that matches their desk, so the menu,
   the screens and the audit trail all reflect who did what. */
require_once __DIR__ . '/../includes/admin-auth.php';
admin_roles_seed($db, true);

$roleIds = [];
foreach ($db->query('SELECT id, slug FROM roles')->fetchAll() as $roleRow) {
    $roleIds[$roleRow['slug']] = (int) $roleRow['id'];
}

$demoAccounts = ['admin', 'finance', 'pastor', 'usher', 'media', 'office', 'ministry', 'secretary'];
$db->exec("DELETE FROM table_admin WHERE username IN ('" . implode("','", $demoAccounts) . "')");

$staff = [
    ['Church Office',     'office@gracefellowship.or.ke',  'admin',   'super_admin'],
    ['CPA Mercy Chebet',  'mchebet@gracefellowship.or.ke', 'finance', 'finance_officer'],
    ['Rev. Peter Mwangi', 'pmwangi@gracefellowship.or.ke', 'pastor',  'senior_pastor'],
    ['Brian Mutua',       'bmutua@gracefellowship.or.ke',  'usher',   'ushering'],
    ['Faith Achieng',     'faith.achieng@gracefellowship.or.ke', 'media', 'media_team'],
    ['Grace Wanjiku',     'gwanjiku@gracefellowship.or.ke', 'office',    'church_administrator'],
    ['Daniel Kiptoo',     'dkiptoo@gracefellowship.or.ke',  'ministry',  'ministry_leader'],
    ['Esther Njeri',      'enjeri@gracefellowship.or.ke',   'secretary', 'church_secretary'],
];
foreach ($staff as $person) {
    seed_exec($db, "INSERT INTO table_admin (name, email, username, password, file, role_id)
        VALUES (:n, :e, :u, :p, '', :r)", [
        ':n' => $person[0], ':e' => $person[1], ':u' => $person[2],
        ':p' => password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT),
        ':r' => $roleIds[$person[3]] ?? null,
    ]);
}

/* --------------------------------------------------------------- leadership */
$leaders = [
    ['Rev. Peter Mwangi',   'Senior Pastor',                  'Karen',        '0712345678', 'pmwangi@gracefellowship.or.ke'],
    ['Pastor Grace Wanjiku','Associate Pastor, Discipleship',  'Langata',      '0722345678', 'gwanjiku@gracefellowship.or.ke'],
    ['Elder Samuel Kipchoge','Chairman, Elders’ Council', 'South B',      '0733456789', 'skipchoge@gracefellowship.or.ke'],
    ['Mrs. Esther Njeri',   'Women’s Ministry Coordinator','Ngong Road',  '0744567890', 'enjeri@gracefellowship.or.ke'],
    ['Mr. Daniel Otieno',   'Youth Pastor',                    'Kibera',       '0755678901', 'dotieno@gracefellowship.or.ke'],
    ['CPA Mercy Chebet',    'Finance & Stewardship',            'Nairobi Central','0766789012','mchebet@gracefellowship.or.ke'],
];
foreach ($leaders as $l) {
    seed_exec($db, "INSERT INTO excos (name, office, zone, phone, email) VALUES (:n, :o, :z, :p, :e)", [
        ':n' => $l[0], ':o' => $l[1], ':z' => $l[2], ':p' => $l[3], ':e' => $l[4],
    ]);
}

/* --------------------------------------------------------------- ministries */
$ministries = [
    ['Worship & Choir', 'worship-choir', 'ministry',
     'Our choir and worship team lead the congregation every Sunday and at special services. Rehearsals are on Saturday afternoons and new voices are always welcome — no audition required, only a willing heart.',
     'Brian Mutua', 'Saturday', '3:00 PM', 'Main Sanctuary, Langata', 'images/photos/event-worship.jpg', '254712345678'],
    ['Youth Fellowship', 'youth-fellowship', 'ministry',
     'Teens and young adults from 13 to 30 meet on Friday evenings for worship, honest Bible discussion and games. We also run an annual youth camp in Naivasha and a mentorship programme pairing students with working professionals.',
     'Daniel Otieno', 'Friday', '5:30 PM', 'Youth Hall, Langata', 'images/photos/event-youth.jpg', '254755678901'],
    ['Women’s Fellowship', 'womens-fellowship', 'ministry',
     'The women of Grace Fellowship meet on the last Saturday of every month for prayer, teaching and table fellowship. Our table banking group has helped more than forty members start small businesses in Nairobi.',
     'Esther Njeri', 'Last Saturday', '10:00 AM', 'Fellowship Hall, Langata', 'images/photos/event-fellowship.jpg', '254744567890'],
    ['Men’s Fellowship', 'mens-fellowship', 'ministry',
     'Men meet on the second Saturday of the month for breakfast, Bible study and accountability. Our building and security teams are drawn largely from this group.',
     'Samuel Kipchoge', 'Second Saturday', '7:30 AM', 'Fellowship Hall, Langata', 'images/photos/event-community.jpg', '254733456789'],
    ['Kibera Outreach', 'kibera-outreach', 'ministry',
     'Every second Saturday we take food parcels, clothing and the Gospel into Kibera. The team also runs a homework club for forty primary school children and a medical camp twice a year.',
     'Mercy Chebet', 'Second Saturday', '8:00 AM', 'Kibera, Nairobi', 'images/photos/event-outreach.jpg', '254766789012'],
    ['Langata Home Group', 'langata-home-group', 'group',
     'A midweek home group for families living in Langata, Karen and South B. We share a meal, study the Sunday passage and pray for one another.',
     'Peter Mwangi', 'Wednesday', '6:30 PM', 'Langata South Road', 'images/photos/event-prayer.jpg', '254712345678'],
    ['Ngong Road Home Group', 'ngong-road-home-group', 'group',
     'Young professionals and students meeting along Ngong Road for Bible study and prayer every Wednesday evening.',
     'Grace Wanjiku', 'Wednesday', '7:00 PM', 'Ngong Road, Nairobi', 'images/photos/event-fellowship.jpg', '254722345678'],
];
foreach ($ministries as $m) {
    seed_exec($db, "INSERT INTO ministries (name, slug, category, description, leader, meeting_day, meeting_time, venue, image, whatsapp, status)
        VALUES (:name, :slug, :cat, :desc, :leader, :day, :time, :venue, :image, :wa, 'active')", [
        ':name' => $m[0], ':slug' => $m[1], ':cat' => $m[2], ':desc' => $m[3], ':leader' => $m[4],
        ':day' => $m[5], ':time' => $m[6], ':venue' => $m[7], ':image' => $m[8], ':wa' => $m[9],
    ]);
}

/* ------------------------------------------------------------------ sermons */
$sermons = [
    ['The Cost of Following Jesus', 'The Gospel of Mark', 'Rev. Peter Mwangi', -7, 'Mark 8:34-38',
     'What does it mean to take up your cross in a Nairobi that rewards comfort? Pastor Peter walks through Mark 8 and calls the congregation to a discipleship that costs something.',
     '52:14', 'images/photos/event-worship.jpg'],
    ['A House of Prayer for All Nations', 'The Gospel of Mark', 'Pastor Grace Wanjiku', -14, 'Mark 11:15-19',
     'Grace looks at the cleansing of the temple and asks what our Sunday gatherings are really for.',
     '44:08', 'images/photos/event-prayer.jpg'],
    ['Faith That Moves a Family', 'Family & Faith', 'Mrs. Esther Njeri', -21, 'Joshua 24:14-15',
     'Practical teaching for Kenyan parents raising children in a city of distractions, from the women’s fellowship retreat.',
     '38:52', 'images/photos/event-fellowship.jpg'],
    ['When God Says Wait', 'Psalms of Ascent', 'Elder Samuel Kipchoge', -28, 'Psalm 130',
     'Waiting is not wasted. Samuel opens Psalm 130 for everyone whose prayer has not yet been answered.',
     '41:30', 'images/photos/event-community.jpg'],
    ['Sent: The Church in Kibera', 'Mission', 'Mr. Daniel Otieno', -35, 'Acts 1:8',
     'Daniel shares what fifteen years of outreach in Kibera has taught us about mission at home.',
     '47:19', 'images/photos/event-outreach.jpg'],
];
foreach ($sermons as $s) {
    seed_exec($db, "INSERT INTO sermons (title, series, speaker, sermon_date, scripture, description, audio_url, video_url, youtube_id, image, duration, status)
        VALUES (:title, :series, :speaker, :sdate, :scripture, :descr, '', '', '', :image, :duration, 'published')", [
        ':title' => $s[0], ':series' => $s[1], ':speaker' => $s[2],
        ':sdate' => date('Y-m-d', strtotime($s[3] . ' days')),
        ':scripture' => $s[4], ':descr' => $s[5], ':image' => $s[7], ':duration' => $s[6],
    ]);
}
/* One unpublished draft, so the "not on the site yet" path is covered. */
seed_exec($db, "INSERT INTO sermons (title, series, speaker, sermon_date, scripture, description, audio_url, video_url, youtube_id, image, duration, status)
    VALUES ('Preparing the Way (draft)', 'Advent', 'Rev. Peter Mwangi', :sdate, 'Isaiah 40:3-5',
    'Still being edited by the media team ahead of the December series.', '', '', '', 'images/photos/event-worship.jpg', '00:00', 'draft')",
    [':sdate' => date('Y-m-d', strtotime('+10 days'))]);

/* ------------------------------------------------------------------- events */
$nextSunday = date('Y-m-d', strtotime('next sunday'));
$events = [
    ['Sunday Worship Service', 'Join us for worship, teaching from the Gospel of Mark and Sunday School for children aged 3 to 12. Prayer starts at 8:30 AM and the service begins at 9:00 AM. Ushers will help you find a seat.', $nextSunday, '9:00 AM', 'Main Sanctuary, Langata South Road', '0712345678', '12:30 PM', 'images/photos/event-worship.jpg'],
    ['Youth Night: Purpose & Purity', 'An evening for teens and young adults with worship, a panel of young professionals and small-group discussion on dating, purpose and purity. Refreshments provided.', date('Y-m-d', strtotime('next friday')), '5:30 PM', 'Youth Hall, Langata', '0755678901', '8:30 PM', 'images/photos/event-youth.jpg'],
    ['Community Medical Camp — Kibera', 'Free medical camp with doctors from our congregation: general check-ups, eye screening, deworming for children and HIV testing. Volunteers should arrive by 7:00 AM.', date('Y-m-d', strtotime('next saturday +7 days')), '8:00 AM', 'Kibera Primary School grounds', '0766789012', '4:00 PM', 'images/photos/event-outreach.jpg'],
    ['Christmas Carol Service', 'An evening of carols, Scripture readings and choir anthems as we celebrate the birth of Christ. Bring family and friends — the service closes with chai and mandazi.', date('Y-m-d', strtotime('next sunday +21 days')), '5:00 PM', 'Main Sanctuary, Langata South Road', '0712345678', '7:30 PM', 'images/photos/event-fellowship.jpg'],
    ['Watoto Sunday & Family Picnic', 'Children lead the service with songs and memory verses, followed by a church picnic on the grounds. Bring a plate to share.', date('Y-m-d', strtotime('next sunday +28 days')), '9:00 AM', 'Church grounds, Langata', '0744567890', '2:00 PM', 'images/photos/event-community.jpg'],
    ['Baptism Sunday', 'Fifteen believers followed the Lord in baptism at our November service. Photos and certificates are available from the church office.', date('Y-m-d', strtotime('-11 days')), '9:00 AM', 'Main Sanctuary, Langata South Road', '0712345678', '12:30 PM', 'images/photos/event-worship.jpg'],
    ['Women’s Conference: Daughters of Zion', 'A one-day conference for women with teaching, worship and lunch. Over two hundred women attended from across Nairobi.', date('Y-m-d', strtotime('-33 days')), '8:00 AM', 'Fellowship Hall, Langata', '0744567890', '4:00 PM', 'images/photos/event-fellowship.jpg'],
];
foreach ($events as $e) {
    $start = $e[2] . ' ' . date('H:i:s', strtotime($e[3]));
    $end   = $e[2] . ' ' . date('H:i:s', strtotime($e[6]));
    seed_exec($db, "INSERT INTO events (title, detail, date, time, venue, phone, end_date, start_datetime, end_datetime, image)
        VALUES (:title, :detail, :date, :time, :venue, :phone, :end_date, :start, :end, :image)", [
        ':title' => $e[0], ':detail' => $e[1], ':date' => $e[2], ':time' => $e[3], ':venue' => $e[4],
        ':phone' => $e[5], ':end_date' => $e[6], ':start' => $start, ':end' => $end, ':image' => $e[7],
    ]);
}

/* ------------------------------------------------------------------ gallery */
$gallery = [
    ['Sunday morning worship in the main sanctuary', 'images/photos/event-worship.jpg'],
    ['Youth fellowship worship night, Langata', 'images/photos/event-youth.jpg'],
    ['Women’s fellowship table banking launch', 'images/photos/event-fellowship.jpg'],
    ['Medical camp at Kibera Primary School', 'images/photos/event-outreach.jpg'],
    ['Church picnic on the grounds after Watoto Sunday', 'images/photos/event-community.jpg'],
    ['Tuesday Bible study and prayer meeting', 'images/photos/event-prayer.jpg'],
    ['Worship team rehearsing for Christmas carols', 'images/photos/mosaic-1.jpg'],
    ['Baptism Sunday, November 2026', 'images/photos/mosaic-2.jpg'],
    ['Our sanctuary on Langata South Road', 'images/photos/welcome-section.jpg'],
    ['Choir practice on a Saturday afternoon', 'images/photos/mosaic-3.jpg'],
    ['Harvest thanksgiving service', 'images/photos/hero-welcome.jpg'],
];
foreach ($gallery as $g) {
    seed_exec($db, "INSERT INTO gallery (caption, file) VALUES (:c, :f)", [':c' => $g[0], ':f' => $g[1]]);
}

/* --------------------------------------------------------------------- news */
$news = [
    ['Fifteen believers baptised at November service',
     '<p class="lead">Fifteen members followed the Lord in baptism on Sunday, the largest single baptism service in the history of Grace Fellowship Church Kenya.</p><p>Pastor Peter Mwangi preached from Romans 6 before the candidates gave their testimonies. Among them were a boda boda rider from Kibera, two university students from the Ngong Road home group, and a family of four who have attended since the church moved into its own sanctuary in 2019.</p><p>Each candidate received a certificate and a Bible, and the youth ministry hosted lunch afterwards. If you would like to be baptised at the next service in March, speak to any usher or <a href="get-connected.php?type=baptism">register here</a>.</p>',
     'images/photos/event-worship.jpg', '-11 days'],
    ['Medical camp serves 640 residents in Kibera',
     '<p class="lead">Our Kibera outreach team closed its second medical camp of the year with 640 patients seen, including 180 children.</p><p>Twelve doctors and nurses from the congregation volunteered alongside eight members of the outreach ministry. Services included general check-ups, eye screening, deworming, malaria testing and referrals to Mbagathi Hospital.</p><p>The church has set aside the first Saturday of December for follow-up visits. To volunteer or contribute towards medical supplies, contact CPA Mercy Chebet through the church office.</p>',
     'images/photos/event-outreach.jpg', '-18 days'],
    ['Church clears its building loan two years early',
     '<p class="lead">At our annual general meeting the treasurer reported that the sanctuary on Langata South Road is now fully paid for.</p><p>The church borrowed in 2016 and has been repaying through pledges, service offerings and the men’s fellowship building fund. The final instalment was cleared in September, two years ahead of schedule.</p><p>The elders have asked that the freed-up funds now go towards church planting in Kitengela and a scholarship fund for children in Kibera.</p>',
     'images/photos/event-community.jpg', '-25 days'],
    ['Women’s fellowship launches table banking group',
     '<p class="lead">Forty-two women have joined the fellowship’s new table banking group, which meets on the last Saturday of every month.</p><p>Members contribute KES 1,000 each month and can borrow up to three times their savings to grow small businesses — from vegetable kiosks in Kawangware to tailoring shops in Kitengela.</p><p>“I started with onions on a wheelbarrow,” said one member. “This group has given me an account, orders and people who pray for my business by name.”</p>',
     'images/photos/event-fellowship.jpg', '-32 days'],
    ['New youth camp in Naivasha announced for April',
     '<p class="lead">The youth ministry will hold its annual camp at Naivasha from 10 to 13 April next year, under the theme “Rooted”.</p><p>Last year 96 young people attended. The camp combines teaching sessions, worship, team sports and a service project at a nearby primary school.</p><p>The cost is KES 6,500 per camper, with bursaries available for those who need them. Registration opens in January through the youth ministry.</p>',
     'images/photos/event-youth.jpg', '-39 days'],
    ['Sunday School receives new curriculum for next year',
     '<p class="lead">Our Sunday School teachers have completed training on a new Kenyan-produced curriculum for children aged 3 to 12.</p><p>The curriculum covers the whole Bible over three years and includes take-home activities for families. Eighteen teachers attended the training, and parents will receive a termly letter explaining what each class is studying.</p>',
     'images/photos/event-fellowship.jpg', '-46 days'],
];
foreach ($news as $n) {
    seed_exec($db, "INSERT INTO news (news_title, news_detail, file, date) VALUES (:t, :d, :f, :date)", [
        ':t' => $n[0], ':d' => $n[1], ':f' => $n[2],
        ':date' => date('Y-m-d', strtotime($n[3])),
    ]);
}

/* --------------------------------------------------------- prayer & pastoral */
$prayers = [
    ['Faith Achieng', 'faith.achieng@example.co.ke', '0711223344', 'healing', 'Please pray for my mother who is admitted at Kenyatta National Hospital after a stroke. We are trusting God for full recovery.', 1, 0, 'new'],
    ['Joseph Kamau', 'jkamau@example.co.ke', '0722334455', 'finances', 'I have been job hunting since March. Please pray for favour in an interview at a logistics company in Industrial Area next week.', 1, 0, 'new'],
    ['Ruth Adhiambo', '', '0733445566', 'family', 'Pray for peace at home as we plan the burial of my father in Siaya. Also for my two children sitting their KCSE exams.', 0, 1, 'new'],
    ['Brian Mutua', 'bmutua@example.co.ke', '0744556677', 'salvation', 'Pray for my brother Kevin who has drifted from the faith and is struggling with alcohol.', 1, 0, 'new'],
    ['Naomi Wairimu', '', '0755667788', 'thanksgiving', 'Thank you for praying with me last month — my scan came back clear. Glory to God!', 0, 1, 'prayed'],
    ['Evans Barasa', 'ebarasa@example.co.ke', '0766778899', 'healing', 'Pray for my daughter Shanice, 6, who is recovering from malaria and has missed two weeks of school.', 1, 0, 'prayed'],
    ['Mercy Wambui', '', '0777889900', 'general', 'Praying for wisdom as our home group prepares to host the December outreach in Kawangware.', 0, 1, 'prayed'],
];
foreach ($prayers as $p) {
    seed_exec($db, "INSERT INTO prayer_requests (name, email, phone, category, request_text, is_private, allow_share, status)
        VALUES (:n, :e, :p, :c, :r, :ip, :as, :s)", [
        ':n' => $p[0], ':e' => $p[1], ':p' => $p[2], ':c' => $p[3], ':r' => $p[4],
        ':ip' => $p[5], ':as' => $p[6], ':s' => $p[7],
    ]);
}

$testimonies = [
    ['Joan Cherono', 'Healed after two years of treatment',
     'In 2024 I was diagnosed with a growth on my thyroid. The church prayed with me every Tuesday for two years. Last month the specialists at Nairobi Hospital confirmed it had disappeared. I am not the same woman who walked into this church.', 'approved', -20],
    ['Kevin Omondi', 'From casual labour to a job I love',
     'I joined the men’s fellowship when I had no steady work. They prayed with me, reviewed my CV and one of them referred me for a job at a printing firm in Ruaraka. Today I am permanent and I am able to pay school fees for my two children.', 'approved', -27],
    ['Grace Nyambura', 'A marriage restored',
     'My husband and I separated for eight months. Our home group kept praying and the pastor kept visiting both of us. We went for counselling at church and we are back together. God is faithful.', 'approved', -40],
    ['Anonymous', 'Still waiting, still trusting',
     'I am still waiting on God for a breakthrough in my business. I wanted to share this so that someone else who is waiting knows they are not alone. God has not forgotten us.', 'pending', -3],
];
foreach ($testimonies as $t) {
    seed_exec($db, "INSERT INTO testimonies (name, title, body, image, status, created_at) VALUES (:n, :t, :b, '', :s, :ca)", [
        ':n' => $t[0], ':t' => $t[1], ':b' => $t[2], ':s' => $t[3],
        ':ca' => date('Y-m-d H:i:s', strtotime($t[4] . ' days')),
    ]);
}

/* ------------------------------------------------------- next steps & inbox */
$connects = [
    ['membership', 'Anne Wairimu', 'anne.wairimu@example.co.ke', '0712340001', 'I have been attending for three months with my family and would like to become a member.', 'new'],
    ['baptism', 'Kevin Omondi', 'komondi@example.co.ke', '0712340002', 'I gave my life to Christ at the youth camp and would like to be baptised at the next service.', 'new'],
    ['volunteer', 'Catherine Muthoni', '', '0712340003', 'I am a nurse at Mbagathi and would like to join the medical camp team for Kibera.', 'new'],
    ['counselling', 'Peter Kariuki', '', '0712340004', 'Requesting marriage counselling for my wife and I. We are available on Saturday mornings.', 'contacted'],
    ['membership', 'Samuel Njenga', 'snjenga@example.co.ke', '0712340005', 'Moving to Nairobi from Nakuru next month and looking for a church home for my family.', 'contacted'],
];
foreach ($connects as $c) {
    seed_exec($db, "INSERT INTO connect_requests (type, name, email, phone, details, status) VALUES (:t, :n, :e, :p, :d, :s)", [
        ':t' => $c[0], ':n' => $c[1], ':e' => $c[2], ':p' => $c[3], ':d' => $c[4], ':s' => $c[5],
    ]);
}

$messages = [
    ['contact', 'Dr. Grace Otieno', 'grace.otieno@example.co.ke', '0722000111', 'Giving / Support', '', '', '',
     'I would like to support the Kibera scholarship fund. Kindly send me the account details for a monthly standing order.', 'new'],
    ['contact', 'Wanjiru Kimani', 'wanjiru.k@example.co.ke', '0722000112', 'General Inquiry', '', '', '',
     'What time does the Sunday School start, and do you have a class for children with special needs?', 'new'],
    ['contact', 'Mark Odhiambo', '', '0722000113', 'Prayer Request', '', '', '',
     'Please pray for my business in Gikomba which was affected by the fire last week.', 'read'],
    ['visit', 'Faith Njoki', 'faith.njoki@example.co.ke', '0722000114', '', 'Sunday Main Service, 9:00 AM', date('Y-m-d', strtotime('+4 days')), '4',
     'We are visiting from Eldoret with our three children and would like directions and parking information.', 'new'],
    ['visit', 'Anthony Mwaura', 'amwaura@example.co.ke', '0722000115', '', 'Sunday Main Service, 9:00 AM', date('Y-m-d', strtotime('+11 days')), '2',
     'My wife uses a wheelchair — is there step-free access to the sanctuary?', 'new'],
];
foreach ($messages as $m) {
    seed_exec($db, "INSERT INTO contact_messages (form_type, name, email, phone, subject, service, visit_date, guests, message, status)
        VALUES (:ft, :n, :e, :p, :s, :sv, :vd, :g, :msg, :st)", [
        ':ft' => $m[0], ':n' => $m[1], ':e' => $m[2], ':p' => $m[3], ':s' => $m[4],
        ':sv' => $m[5], ':vd' => $m[6], ':g' => $m[7], ':msg' => $m[8], ':st' => $m[9],
    ]);
}

$subscribers = [
    ['anne.wairimu@example.co.ke', 'Anne Wairimu'],
    ['komondi@example.co.ke', 'Kevin Omondi'],
    ['grace.otieno@example.co.ke', 'Dr. Grace Otieno'],
    ['jkamau@example.co.ke', 'Joseph Kamau'],
    ['faith.achieng@example.co.ke', 'Faith Achieng'],
    ['snjenga@example.co.ke', 'Samuel Njenga'],
    ['bmutua@example.co.ke', 'Brian Mutua'],
    ['mercy.wambui@example.co.ke', 'Mercy Wambui'],
];
foreach ($subscribers as $s) {
    seed_exec($db, "INSERT INTO newsletter_subscribers (email, name, status) VALUES (:e, :n, 'active')", [':e' => $s[0], ':n' => $s[1]]);
}

/* RSVPs against the two soonest events. */
$upcoming = seed_exec($db, "SELECT id, title FROM events WHERE date >= CURDATE() ORDER BY date ASC LIMIT 2")->fetchAll();
if ($upcoming) {
    $rsvps = [
        [0, 'Anne Wairimu', 'anne.wairimu@example.co.ke', '0712340001', 4, 'Coming with my husband and two children.'],
        [0, 'Anthony Mwaura', 'amwaura@example.co.ke', '0722000115', 2, 'My wife uses a wheelchair, please reserve space near the entrance.'],
        [0, 'Faith Njoki', 'faith.njoki@example.co.ke', '0722000114', 5, 'Visiting from Eldoret.'],
        [1, 'Brian Mutua', 'bmutua@example.co.ke', '0744556677', 3, 'Bringing two friends from campus.'],
        [1, 'Kevin Omondi', 'komondi@example.co.ke', '0712340002', 1, ''],
    ];
    foreach ($rsvps as $r) {
        $eventId = $upcoming[$r[0]]['id'];
        seed_exec($db, "INSERT INTO event_registrations (event_id, name, email, phone, guests, notes, status)
            VALUES (:e, :n, :em, :p, :g, :no, 'registered')", [
            ':e' => $eventId, ':n' => $r[1], ':em' => $r[2], ':p' => $r[3], ':g' => $r[4], ':no' => $r[5],
        ]);
    }
}

/* Ministry join requests. */
$joins = seed_exec($db, "SELECT id, name FROM ministries ORDER BY id LIMIT 5")->fetchAll();
$joinRows = [
    ['Catherine Muthoni', '0712340003', 'I am a nurse and would like to serve at the medical camps.'],
    ['Samuel Njenga', '0712340005', 'Moving to Nairobi next month and looking for a home group near Langata.'],
    ['Mercy Wambui', '0777889900', 'I would like to join the choir. I sang in a church choir for six years.'],
    ['Kevin Omondi', '0712340002', 'Interested in the youth mentorship programme as a mentor.'],
];
foreach ($joinRows as $i => $j) {
    if (!isset($joins[$i])) {
        break;
    }
    seed_exec($db, "INSERT INTO ministry_joins (ministry_id, name, email, phone, message, join_date)
        VALUES (:m, :n, :e, :p, :msg, CURDATE())", [
        ':m' => $joins[$i]['id'], ':n' => $j[0], ':e' => '', ':p' => $j[1], ':msg' => $j[2],
    ]);
}

/* ------------------------------------------------------------------ pledges */
/* Promises only. Each confirmation below is mirrored by exactly one ledger
   line with the same pledge_id, the way admin/confirm-contribution.php does it,
   so the pledge report and the giving report agree. */
$pledgeRows = [
    'peter' => ['Peter Mwangi', '0712345678', 'pmwangi@example.co.ke', '20000.00', 'Offering', 'mpesa', 'fulfilled', 'Building fund commitment for the Kitengela church plant.', 12, 20000.00],
    'grace' => ['Grace Wanjiku', '0722345678', 'gwanjiku@example.co.ke', '10000.00', 'Tithe', 'mpesa', 'confirmed', 'Monthly tithe pledge, November.', 9, 4000.00],
    'samuel' => ['Samuel Kipchoge', '0733456789', 'skipchoge@example.co.ke', '15000.00', 'First-Fruits', 'bank', 'pledged', 'First-fruits for the new business year.', 7, 0],
    'esther' => ['Esther Njeri', '0744567890', 'enjeri@example.co.ke', '5000.00', 'Seed', 'cash', 'pledged', 'Seed towards the women’s conference.', 6, 0],
    'daniel' => ['Daniel Otieno', '0755678901', 'dotieno@example.co.ke', '3000.00', 'Youth & Children', 'till', 'pledged', 'Youth camp sponsorship for two campers.', 5, 0],
    'brian' => ['Brian Mutua', '0744556677', 'bmutua@example.co.ke', '1000.00', 'Offering', 'mpesa', 'cancelled', 'Cancelled — giver travelled upcountry.', 4, 0],
    'mercy' => ['Mercy Chebet', '0766789012', 'mchebet@example.co.ke', '12000.00', 'Welfare', 'bank', 'pledged', 'Bereavement support fund, paid in two instalments.', 3, 0],
    'anne' => ['Anne Wairimu', '0712340001', 'anne.wairimu@example.co.ke', '2500.00', 'Thanksgiving', 'mpesa', 'fulfilled', 'Thanksgiving for a new job.', 2, 2500.00],
    'catherine' => ['Catherine Muthoni', '0712340003', 'catherine.m@example.co.ke', '6000.00', 'Missions', 'mpesa', 'pledged', 'Kitengela church plant, December instalment.', 1, 0],
];
$pledgeIds = [];
$receiptNo = 1;
foreach ($pledgeRows as $key => $p) {
    $receipt = 'GFC-' . date('Ym') . '-' . str_pad((string) $receiptNo, 4, '0', STR_PAD_LEFT);
    seed_exec($db, "INSERT INTO pledges (name, phone, email, amount, type, category, payment_method, status, notes, mpesa_code, date, receipt_ref, is_recurring, recurrence, amount_confirmed, confirmed_by, confirmed_date)
        VALUES (:n, :p, :e, :a, 'pledge', :c, :pm, :s, :no, '', :d, :r, 0, '', :ac, :cb, :cd)", [
        ':n' => $p[0], ':p' => $p[1], ':e' => $p[2], ':a' => $p[3], ':c' => $p[4],
        ':pm' => $p[5], ':s' => $p[6], ':no' => $p[7],
        ':d' => date('Y-m-d', strtotime('-' . $p[8] . ' days')),
        ':r' => $receipt,
        ':ac' => seed_money($p[9]),
        ':cb' => $p[9] > 0 ? 'CPA Mercy Chebet' : '',
        ':cd' => $p[9] > 0 ? date('Y-m-d H:i:s', strtotime('-' . max(1, $p[8] - 1) . ' days')) : null,
    ]);
    $pledgeIds[$key] = (int) $db->lastInsertId();
    $receiptNo++;
}

/* ------------------------------------------------------------- statements */
/* The files themselves are the source of truth: they are written here, read by
   the application's parser, and their rows (and fingerprints) are stored. That
   is why uploading the same file later reports every line as a duplicate. */
if (!is_dir(SEED_DIR)) {
    mkdir(SEED_DIR, 0775, true);
}

$mpesaRows = [
    [2,  'SFE4KJ8H2L', 'MARY WANJIKU',       '254712000111', 'TITHE',           5000.00],
    [4,  'SFE5LM9N3P', 'JOHN KAMAU',         '254722000112', 'OFFERING',         500.00],
    [6,  'SFE6QP2R7T', 'ESTHER NJERI',       '254733000113', 'TITHE',           3000.00],
    [9,  'SFE7RS4T9V', 'SAMUEL KIPCHOGE',    '254744000114', 'BUILDING FUND',  20000.00],
    [11, 'SFE8TU6V2W', 'GRACE WANJIKU',      '254755000115', 'TITHE',           2500.00],
    [13, 'SFE9VW8X4Y', 'DANIEL OTIENO',      '254766000116', 'YOUTH CAMP',      2000.00],
    [16, 'SFEAXY2Z6B', 'PETER MWANGI',       '254777000117', 'TITHE',          10000.00],
    [18, 'SFEBZA4C8D', 'KIBERA OUTREACH',    '254788000118', 'MISSIONS',        1000.00],
    [20, 'SFEC2B6E9F', 'ANNE WAIRIMU',       '254799000119', 'OFFERING',        1000.00],
    [23, 'SFED4C8G3H', 'BRIAN MUTUA',        '254710000120', 'TITHE',           1500.00],
    [25, 'SFEE6D2J5K', 'MENS FELLOWSHIP',    '254711000121', 'BUILDING FUND',  15000.00],
    [25, 'SFEF8E4L7M', 'MERCY WAMBUI',       '254712000122', 'OFFERING',        2000.00],
];
$mpesaCsv = [];
$mpesaTotal = 0.0;
foreach ($mpesaRows as $m) {
    $when = date('Y-m-d', strtotime(date('Y-m-01') . ' +' . ($m[0] - 1) . ' days'));
    $mpesaCsv[] = [$m[1], $when . ' 10:14:00', $m[2] . ' ' . $m[3] . ' ' . $m[4], 'Completed', seed_money($m[5])];
    $mpesaTotal += $m[5];
}
seed_write_csv(SEED_DIR . '/01-mpesa-paybill.csv',
    ['Receipt No', 'Completion Time', 'Details', 'Transaction Status', 'Paid In'],
    $mpesaCsv);

$equityRows = [
    [5,  'EQ-2026-0114', 'ESTHER NJERI 254733000113 TITHE CHEQUE DEPOSIT',      25000.00, null],
    [10, 'EQ-2026-0121', 'GIKOMBA TRADERS 254720000131 BUILDING FUND TRANSFER', 50000.00, null],
    [14, 'EQ-2026-0126', 'KITENGELA CHURCH PLANT 254720000132 MISSIONS',        15000.00, null],
    [19, 'EQ-2026-0133', 'BEREAVEMENT COMMITTEE 254720000133 WELFARE CHEQUE',   10000.00, null],
    [21, 'EQ-2026-0139', 'NAIVASHA CAMP 254720000134 YOUTH CAMP TRANSFER',       8000.00, null],
    [24, 'EQ-2026-0141', 'INWARD CREDIT REF 8841',                               7500.00, null],
    [28, 'EQ-2026-FEE11', 'MONTHLY ACCOUNT MAINTENANCE FEE',                        null, 1250.00],
];
$equityCsv = [];
$equityIn = 0.0;
$equityOut = 0.0;
$running = 1180500.00;
foreach ($equityRows as $e) {
    $when = date('Y-m-d', strtotime(date('Y-m-01') . ' +' . ($e[0] - 1) . ' days'));
    if ($e[4] === null) {
        $running += $e[3];
        $equityIn += $e[3];
        $equityCsv[] = [$when, $e[2], $e[1], seed_money($e[3]), '', seed_money($running)];
    } else {
        $running -= $e[4];
        $equityOut += $e[4];
        $equityCsv[] = [$when, $e[2], $e[1], '', seed_money($e[4]), seed_money($running)];
    }
}
seed_write_csv(SEED_DIR . '/02-equity-bank.csv',
    ['Value Date', 'Narrative', 'Reference', 'Paid In', 'Withdrawn', 'Balance'],
    $equityCsv);

$kcbRows = [
    [4,  'KCB-2026-0912', 'JOSEPH KAMAU 254733000213 TITHE CHEQUE DEPOSIT',    30000.00, null],
    [11, 'KCB-2026-0921', 'SUNDAY OFFERING 254733000214 CASH DEPOSIT',         13000.00, null],
    [18, 'KCB-2026-0928', 'WOMENS FELLOWSHIP 254733000215 BUILDING FUND',      20000.00, null],
    [25, 'KCB-2026-0934', 'KAWANGWARE OUTREACH 254733000216 MISSIONS TRANSFER',12500.00, null],
    [31, 'KCB-2026-FEE10', 'MONTHLY LEDGER FEE',                                   null, 1000.00],
];
$kcbCsv = [];
$prevIn = 0.0;
$kcbRunning = 642300.00;
foreach ($kcbRows as $k) {
    $when = date('Y-m-', strtotime(date('Y-m-01') . ' -1 month')) . str_pad((string) $k[0], 2, '0', STR_PAD_LEFT);
    if ($k[4] === null) {
        $kcbRunning += $k[3];
        $prevIn += $k[3];
        $kcbCsv[] = [$when, $k[2], $k[1], seed_money($k[3]), '', seed_money($kcbRunning)];
    } else {
        $kcbRunning -= $k[4];
        $kcbCsv[] = [$when, $k[2], $k[1], '', seed_money($k[4]), seed_money($kcbRunning)];
    }
}
seed_write_csv(SEED_DIR . '/03-kcb-bank.csv',
    ['Date', 'Details', 'Reference', 'Credit', 'Debit', 'Balance'],
    $kcbCsv);

/* Two files that are deliberately NOT imported: one for the duplicate check
   (identical to the seeded M-Pesa batch) and one to import for real. */
seed_write_csv(SEED_DIR . '/04-resubmit-mpesa-paybill.csv',
    ['Receipt No', 'Completion Time', 'Details', 'Transaction Status', 'Paid In'],
    $mpesaCsv);

$newMpesa = [
    ['TITHE',        'CATHERINE MUTHONI', '254720000201',  4000.00],
    ['OFFERING',     'KEVIN OMONDI',      '254720000202',   800.00],
    ['BUILDING FUND','ANTHONY MWAURA',    '254720000203', 12000.00],
    ['THANKSGIVING', 'FAITH NJOKI',       '254720000204',  3500.00],
    ['YOUTH CAMP',   'SAMUEL NJENGA',     '254720000205',  2500.00],
    ['WELFARE',      'RUTH ADHIAMBO',     '254720000206',  1500.00],
];
$newCsv = [];
$newTotal = 0.0;
foreach ($newMpesa as $i => $n) {
    $when = date('Y-m-d', strtotime('-' . ($i + 1) . ' days'));
    $ref = 'TFG' . strtoupper(substr(md5((string) $i . $when), 0, 7));
    $newCsv[] = [$ref, $when . ' 09:20:00', $n[1] . ' ' . $n[2] . ' ' . $n[0], 'Completed', seed_money($n[3])];
    $newTotal += $n[3];
}
seed_write_csv(SEED_DIR . '/05-new-mpesa-batch.csv',
    ['Receipt No', 'Completion Time', 'Details', 'Transaction Status', 'Paid In'],
    $newCsv);

/* A bank statement as plain text, for the paste-the-text route. */
$pasteMonth = date('m/Y');
$pasteLines = [];
$pasteLines[] = 'GRACE FELLOWSHIP CHURCH KENYA - CO-OPERATIVE BANK';
$pasteLines[] = 'Account 0112345678900   Statement period ' . $pasteMonth;
$pasteBalance = 1363060.00;
foreach ([
    [3,  'CR TRANSFER TITHE MRS MARY WANJIKU', 8500.00, true],
    [10, 'CR CHEQUE DEPOSIT BUILDING FUND', 25000.00, true],
    [17, 'CR MPESA PAYBILL SETTLEMENT 522522', 6400.00, true],
    [24, 'DR EXCISE DUTY ON TRANSFERS', 340.00, false],
] as $row) {
    $when = date('d/m/Y', strtotime(date('Y-m-01') . ' +' . ($row[0] - 1) . ' days'));
    $pasteBalance += $row[3] ? $row[2] : -$row[2];
    $pasteLines[] = $when . '  ' . str_pad($row[1], 46) . ' ' . str_pad(seed_money($row[2]), 11, ' ', STR_PAD_LEFT) . ' ' . seed_money($pasteBalance);
}
file_put_contents(SEED_DIR . '/06-bank-statement-paste.txt', implode("\n", $pasteLines) . "\n");

/* ----------------------------------------------------------- import batches */
/**
 * Read one statement file with the application's own parser and store it as one
 * batch, exactly as admin/save-import.php would.
 */
function seed_import(PDO $db, string $path, string $sourceHint, string $importedBy, string $createdAt, array $unreviewedRefs = [])
{
    $name = basename($path);
    $parsed = stmt_read_statement($path, $name, $sourceHint);
    $rows = $parsed['rows'];
    if (!$rows) {
        throw new RuntimeException('Nothing parsed from ' . $name);
    }

    $periodStart = null;
    $periodEnd = null;
    $totalIn = 0.0;
    foreach ($rows as $row) {
        $day = substr($row['txn_date'], 0, 10);
        $periodStart = $periodStart === null || $day < $periodStart ? $day : $periodStart;
        $periodEnd = $periodEnd === null || $day > $periodEnd ? $day : $periodEnd;
        if ($row['direction'] === 'in') {
            $totalIn += $row['amount'];
        }
    }

    seed_exec($db, "INSERT INTO giving_imports
        (source, filename, stored_file, file_hash, rows_detected, rows_imported, rows_duplicate,
         total_amount, period_start, period_end, imported_by, created_at)
        VALUES (:source, :filename, '', :hash, :detected, :imported, 0, :total, :ps, :pe, :by, :created)", [
        ':source' => $parsed['source'],
        ':filename' => $name,
        ':hash' => hash_file('sha256', $path),
        ':detected' => count($rows),
        ':imported' => count($rows),
        ':total' => seed_money($totalIn),
        ':ps' => $periodStart,
        ':pe' => $periodEnd,
        ':by' => $importedBy,
        ':created' => $createdAt,
    ]);
    $importId = (int) $db->lastInsertId();

    $insert = $db->prepare(
        "INSERT INTO giving_transactions
            (import_id, pledge_id, source, channel, txn_date, reference, description, payer_name,
             payer_phone, account_ref, amount, direction, balance, category, status, fingerprint, notes, created_at)
         VALUES (:import_id, NULL, :source, :channel, :date, :reference, :description, :name,
             :phone, :account, :amount, :direction, :balance, :category, :status, :fingerprint, '', :created)"
    );

    $saved = 0;
    foreach ($rows as $row) {
        $status = in_array($row['reference'], $unreviewedRefs, true) ? 'unreviewed' : 'verified';
        $insert->execute([
            ':import_id'   => $importId,
            ':source'      => $parsed['source'],
            ':channel'     => $row['channel'],
            ':date'        => $row['txn_date'],
            ':reference'   => $row['reference'],
            ':description' => $row['description'],
            ':name'        => $row['direction'] === 'out' ? '' : $row['payer_name'],
            ':phone'       => $row['direction'] === 'out' ? '' : $row['payer_phone'],
            ':account'     => $row['account_ref'],
            ':amount'      => seed_money($row['amount']),
            ':direction'   => $row['direction'],
            ':balance'     => $row['balance'] === null ? null : seed_money($row['balance']),
            ':category'    => $row['category'],
            ':status'      => $status,
            ':fingerprint' => $row['fingerprint'],
            ':created'     => $createdAt,
        ]);
        $saved++;
    }

    if ($saved !== (int) $db->query("SELECT COUNT(*) FROM giving_transactions WHERE import_id = " . $importId)->fetchColumn()) {
        throw new RuntimeException('Not every line of ' . $name . ' was stored.');
    }

    return $importId;
}

seed_import($db, SEED_DIR . '/01-mpesa-paybill.csv', 'mpesa', 'CPA Mercy Chebet',
    seed_this_month(1, '09:20:00'), ['SFED4C8G3H', 'SFEF8E4L7M']);
seed_import($db, SEED_DIR . '/02-equity-bank.csv', 'bank', 'CPA Mercy Chebet',
    seed_this_month(26 > (int) date('j') ? (int) date('j') : 26, '08:45:00'), ['EQ-2026-0141']);
seed_import($db, SEED_DIR . '/03-kcb-bank.csv', 'bank', 'CPA Mercy Chebet',
    date('Y-m-d', strtotime(date('Y-m-01') . ' -1 month')) . ' 08:30:00');

/* --------------------------------------------------- service offering sheets */
/* Cash only reaches the ledger from a sheet; M-Pesa and till totals are declared
   on the line so the treasurer can reconcile them against the statement. */
$denoms = [1000, 500, 200, 100, 50, 40, 20, 10, 5, 1];
$sheetWeeks = [
    ['counts' => [1000 => 6, 500 => 6, 200 => 5, 100 => 5, 50 => 3, 20 => 2, 10 => 1], 'mpesa' => 12400.00, 'till' => 3100.00, 'by' => 'Brian Mutua'],
    ['counts' => [1000 => 5, 500 => 7, 200 => 6, 100 => 6, 50 => 4, 20 => 3, 10 => 2], 'mpesa' => 13200.00, 'till' => 2600.00, 'by' => 'Brian Mutua'],
    ['counts' => [1000 => 7, 500 => 5, 200 => 6, 100 => 4, 50 => 4, 20 => 2, 10 => 2], 'mpesa' => 14100.00, 'till' => 3200.00, 'by' => 'Brian Mutua'],
    ['counts' => [1000 => 8, 500 => 4, 200 => 5, 100 => 6, 50 => 3, 20 => 4, 10 => 3], 'mpesa' => 12500.00, 'till' => 2400.00, 'by' => 'Brian Mutua'],
];
$sundays = seed_sundays_this_month();
$sheetCount = min(count($sundays), count($sheetWeeks));
$offeringCash = 0.0;
$declaredMobile = 0.0;
for ($i = 0; $i < $sheetCount; $i++) {
    $week = $sheetWeeks[$i];
    $date = $sundays[$i];
    $cash = 0.0;
    $parts = [];
    foreach ($denoms as $denom) {
        $n = (int) ($week['counts'][$denom] ?? 0);
        if ($n > 0) {
            $cash += $denom * $n;
            $parts[] = number_format($denom) . ' x ' . $n;
        }
    }
    $reference = 'SVC-' . str_replace('-', '', $date) . '-S1';
    $notes = 'Cash: ' . implode(', ', $parts);
    $notes .= ' | M-Pesa ' . seed_money($week['mpesa']) . ' | Till ' . seed_money($week['till']);
    $notes .= ' | Service total ' . seed_money($cash + $week['mpesa'] + $week['till']);
    $notes .= ' | Counted by ' . $week['by'];

    $result = giving_entry_record($db, [
        'key'         => 'service|' . $reference,
        'source'      => 'cash',
        'channel'     => 'cash',
        'date'        => $date . ' 00:00:00',
        'reference'   => $reference,
        'description' => 'Service offering - 1st service',
        'name'        => $week['by'],
        'amount'      => $cash,
        'category'    => 'Offering',
        'status'      => $i === $sheetCount - 1 ? 'unreviewed' : 'verified',
        'notes'       => $notes,
    ]);
    if ($result !== 'saved') {
        throw new RuntimeException('Offering sheet not saved for ' . $date . ' (' . $result . ')');
    }
    $offeringCash += $cash;
    $declaredMobile += $week['mpesa'] + $week['till'];
}

/* ------------------------------------------ manual giving, online, pledges */
$manual = [
    ['cash', 'cash', 'Cash tithe handed in at the office', 'Esther Njeri', '0744567890', 5000.00, 'Tithe',
     'Placed in the Sunday bag after the service.', '-3 days', 'Office receipt book 0442'],
    ['cash', 'cash', 'Welfare cash from the men’s fellowship', 'Samuel Kipchoge', '0733456789', 2000.00, 'Welfare',
     'Bereavement support for the Ochieng family.', '-8 days', 'Men’s fellowship minutes'],
];
foreach ($manual as $m) {
    $result = giving_entry_record($db, [
        'key'         => 'demo|manual|' . strtolower(str_replace(' ', '-', $m[3])) . '|' . $m[5],
        'source'      => $m[0],
        'channel'     => $m[1],
        'date'        => date('Y-m-d H:i:s', strtotime($m[8])),
        'reference'   => '',
        'description' => $m[2],
        'name'        => $m[3],
        'phone'       => $m[4],
        'amount'      => $m[5],
        'category'    => $m[6],
        'status'      => 'verified',
        'notes'       => $m[9] . ' — ' . $m[7],
    ]);
    if ($result !== 'saved') {
        throw new RuntimeException('Manual entry not saved: ' . $m[2] . ' (' . $result . ')');
    }
}

$online = giving_entry_record($db, [
    'key'         => 'demo|online|TGH7B4K2LP',
    'source'      => 'mpesa',
    'channel'     => 'mpesa',
    'date'        => date('Y-m-d H:i:s', strtotime('-4 days 18:05')),
    'reference'   => 'TGH7B4K2LP',
    'description' => 'Gave online - M-Pesa',
    'name'        => 'Wanjiku Kimani',
    'phone'       => '0722000112',
    'amount'      => 1500.00,
    'category'    => 'Offering',
    'status'      => 'verified',
    'notes'       => 'Public giving page, offering',
]);
if ($online !== 'saved') {
    throw new RuntimeException('Online gift not saved (' . $online . ')');
}

/* The confirmed pledges, mirrored into the ledger the way the admin screens do. */
$pledgeLedger = [
    ['peter', 20000.00, 'TGH9P2L4KM', 'M-Pesa paybill 522522, account GRACEFAMILY', -11, '12:40'],
    ['grace', 4000.00, 'TGH8N5K2QR', 'First instalment of a monthly tithe pledge', -8, '07:15'],
    ['anne', 2500.00, 'TGHA6M3J7X', 'Thanksgiving after a new job', -1, '16:30'],
];
foreach ($pledgeLedger as $pl) {
    $result = giving_entry_record($db, [
        'pledge_id'   => $pledgeIds[$pl[0]],
        'key'         => 'confirm|' . $pledgeIds[$pl[0]] . '|' . seed_money($pl[1]),
        'source'      => 'mpesa',
        'channel'     => 'mpesa',
        'date'        => date('Y-m-d', strtotime($pl[4] . ' days')) . ' ' . $pl[5] . ':00',
        'reference'   => $pl[2],
        'description' => 'Pledge #' . $pledgeIds[$pl[0]] . ' confirmed by CPA Mercy Chebet',
        'name'        => $pledgeRows[$pl[0]][0],
        'phone'       => $pledgeRows[$pl[0]][1],
        'amount'      => $pl[1],
        'category'    => $pledgeRows[$pl[0]][4],
        'status'      => 'verified',
        'notes'       => $pl[2] . ' — ' . $pl[2],
    ]);
    if ($result !== 'saved') {
        throw new RuntimeException('Pledge ledger line not saved for ' . $pl[0] . ' (' . $result . ')');
    }
}

/* ------------------------------------------- an excluded duplicate + audit */
$excludedId = 0;
try {
    seed_exec($db, "INSERT INTO giving_transactions
        (import_id, pledge_id, source, channel, txn_date, reference, description, payer_name, payer_phone,
         account_ref, amount, direction, balance, category, status, fingerprint, notes, created_at)
        VALUES (NULL, NULL, 'mpesa', 'mpesa', :date, 'DUPLICATE-0917', 'Card deposit submitted twice by the processor',
         'Wanjiku Kimani', '0722000112', '', 5000.00, 'in', NULL, 'Offering', 'excluded', :fp,
         'Same gift re-submitted by the card processor; excluded so it is not counted twice.', :created)", [
        ':date' => date('Y-m-d H:i:s', strtotime('-19 days 11:00')),
        ':fp' => hash('sha256', 'demo|duplicate|0917'),
        ':created' => date('Y-m-d H:i:s', strtotime('-19 days 11:05')),
    ]);
    $excludedId = (int) $db->lastInsertId();
    giving_audit_log($db, $excludedId, 'excluded', 'Excluded as a duplicate',
        5000.00, 'The processor re-submitted a 5,000.00 card gift already received on the same day.');
} catch (Exception $e) {
    // The ledger page tolerates a missing demo row; the seed reports the rest.
}

/* A short, believable audit trail on top of the one the writer already logged. */
$auditAdds = [
    ['SFEC2B6E9F', 'edited', 'Category set', 'Uncategorised → Offering', 'Reviewed by the finance desk.'],
    ['SFEAXY2Z6B', 'edited', 'Category set', 'Uncategorised → Tithe', 'Payer confirmed by phone.'],
    ['EQ-2026-0141', 'edited', 'Note added', '', 'Asked Equity for the source of this inward credit.'],
];
foreach ($auditAdds as $a) {
    $find = seed_exec($db, "SELECT id, amount FROM giving_transactions WHERE reference = :r ORDER BY id LIMIT 1", [':r' => $a[0]])->fetch();
    if (!$find) {
        continue;
    }
    giving_audit_log($db, (int) $find['id'], $a[1], $a[2], (float) $find['amount'], $a[4] . ($a[3] !== '' ? ' (' . $a[3] . ')' : ''));
}

/* ------------------------------------------------------------------ summary */
$month = date('Y-m');
$monthStart = $month . '-01 00:00:00';
$monthEnd = date('Y-m-01', strtotime($monthStart . ' +1 month')) . ' 00:00:00';
$prevStart = date('Y-m-01', strtotime($monthStart . ' -1 month')) . ' 00:00:00';

function seed_scalar(PDO $db, $sql, array $params = [])
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

$figures = [];
$figures['month_in'] = (float) seed_scalar($db, "SELECT COALESCE(SUM(amount),0) FROM giving_transactions
    WHERE direction='in' AND status<>'excluded' AND txn_date >= :a AND txn_date < :b", [':a' => $monthStart, ':b' => $monthEnd]);
$figures['month_out'] = (float) seed_scalar($db, "SELECT COALESCE(SUM(amount),0) FROM giving_transactions
    WHERE direction='out' AND status<>'excluded' AND txn_date >= :a AND txn_date < :b", [':a' => $monthStart, ':b' => $monthEnd]);
$figures['prev_in'] = (float) seed_scalar($db, "SELECT COALESCE(SUM(amount),0) FROM giving_transactions
    WHERE direction='in' AND status<>'excluded' AND txn_date >= :a AND txn_date < :b", [':a' => $prevStart, ':b' => $monthStart]);
$figures['unreviewed'] = (float) seed_scalar($db, "SELECT COALESCE(SUM(amount),0) FROM giving_transactions
    WHERE direction='in' AND status='unreviewed' AND txn_date >= :a AND txn_date < :b", [':a' => $monthStart, ':b' => $monthEnd]);
$figures['unreviewed_n'] = (int) seed_scalar($db, "SELECT COUNT(*) FROM giving_transactions
    WHERE status='unreviewed' AND txn_date >= :a AND txn_date < :b", [':a' => $monthStart, ':b' => $monthEnd]);
$figures['excluded'] = (float) seed_scalar($db, "SELECT COALESCE(SUM(amount),0) FROM giving_transactions WHERE status='excluded'");
$figures['open_pledges'] = (float) seed_scalar($db, "SELECT COALESCE(SUM(GREATEST(CAST(amount AS DECIMAL(12,2)) - COALESCE(amount_confirmed,0), 0)),0)
    FROM pledges WHERE status IN ('pledged','confirmed')");

$counts = [];
foreach (['excos', 'ministries', 'ministry_joins', 'sermons', 'events', 'event_registrations',
          'gallery', 'news', 'prayer_requests', 'testimonies', 'connect_requests', 'contact_messages',
          'newsletter_subscribers', 'pledges', 'giving_transactions', 'giving_imports', 'giving_audit',
          'site_content'] as $table) {
    $counts[$table] = (int) $db->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
}

$summary = [];
$summary[] = 'GRACE FELLOWSHIP CHURCH KENYA - DEMO SUMMARY';
$summary[] = 'Generated ' . date('l, j F Y H:i') . ' (Africa/Nairobi)';
$summary[] = '';
$summary[] = 'Public site : http://localhost/native/';
$summary[] = 'Admin       : http://localhost/native/admin/sign-in.php';
$summary[] = 'Logins      : all accounts use the password ' . DEMO_PASSWORD;
$summary[] = '              admin     System Administrator';
$summary[] = '              office    Church Administrator';
$summary[] = '              finance   Finance Officer / Treasurer';
$summary[] = '              pastor    Senior Pastor';
$summary[] = '              secretary Church Secretary';
$summary[] = '              ministry  Ministry Leader';
$summary[] = '              media     Media & Communications';
$summary[] = '              usher     Ushering & Counting';
$summary[] = '';
$summary[] = 'ROLES & PEOPLE';
foreach ($db->query("SELECT r.name, r.slug, (SELECT COUNT(*) FROM table_admin a WHERE a.role_id = r.id) AS people,
        JSON_LENGTH(r.permissions) AS rights
        FROM roles r ORDER BY r.is_system DESC, r.name")->fetchAll() as $roleRow) {
    $summary[] = sprintf('  %-28s %2d people  %2d rights  (%s)',
        $roleRow['name'], (int) $roleRow['people'], (int) $roleRow['rights'], $roleRow['slug']);
}
$summary[] = '';
$summary[] = 'SEEDED ROWS';
foreach ($counts as $table => $n) {
    $summary[] = sprintf('  %-24s %d', $table, $n);
}
$summary[] = '';
$summary[] = 'GIVING - ' . strtoupper($monthLabel);
$summary[] = '  Received (excluding excluded lines)  KES ' . number_format($figures['month_in'], 2);
$summary[] = '  Money out (charges, withdrawals)    KES ' . number_format($figures['month_out'], 2);
$summary[] = '  Waiting for review                   KES ' . number_format($figures['unreviewed'], 2)
    . '  (' . $figures['unreviewed_n'] . ' lines)';
$summary[] = '  Excluded as a duplicate             KES ' . number_format($figures['excluded'], 2);
$summary[] = 'GIVING - ' . strtoupper($prevLabel);
$summary[] = '  Received                             KES ' . number_format($figures['prev_in'], 2);
$summary[] = '  Change on last month                 '
    . ($figures['prev_in'] > 0 ? number_format((($figures['month_in'] - $figures['prev_in']) / $figures['prev_in']) * 100, 1) . '%' : '-');
$summary[] = '';
$summary[] = 'PLEDGES';
$summary[] = '  Promised this month                 KES 74,500.00';
$summary[] = '  Confirmed to date                   KES 26,500.00';
$summary[] = '  Still open (all months)             KES ' . number_format($figures['open_pledges'], 2);
$summary[] = '';
$summary[] = 'SERVICE OFFERINGS (cash posted, mobile declared in the notes)';
$summary[] = '  Sheets                              ' . $sheetCount;
$summary[] = '  Cash posted                         KES ' . number_format($offeringCash, 2);
$summary[] = '  Mobile declared                     KES ' . number_format($declaredMobile, 2);
$summary[] = '';
$summary[] = 'STATEMENT FILES in database/demo-statements/';
$summary[] = '  01-mpesa-paybill.csv     imported (12 lines, KES ' . number_format($mpesaTotal, 2) . ')';
$summary[] = '  02-equity-bank.csv       imported (' . count($equityCsv) . ' lines, in KES ' . number_format($equityIn, 2)
    . ', out KES ' . number_format($equityOut, 2) . ')';
$summary[] = '  03-kcb-bank.csv          imported last month (' . count($kcbCsv) . ' lines, KES ' . number_format($prevIn, 2) . ')';
$summary[] = '  04-resubmit-mpesa-paybill.csv  identical to 01 - upload to prove duplicates are caught';
$summary[] = '  05-new-mpesa-batch.csv   NOT imported - ' . count($newCsv) . ' fresh lines, KES ' . number_format($newTotal, 2)
    . ', upload to add real money';
$summary[] = '  06-bank-statement-paste.txt    NOT imported - paste into the import screen';
$summary[] = '';
$summary[] = 'Re-running the seed resets all of the above to these figures.';

file_put_contents(__DIR__ . '/demo-summary.txt', implode("\n", $summary) . "\n");
echo implode("\n", $summary) . "\n";
