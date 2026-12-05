<?php
/**
 * Site Content — editable text for the parts of the website that are not
 * already stored in news / events / sermons / ministries etc.
 *
 * Every block has a default below, so the site renders exactly as before
 * until somebody saves a change from the admin panel. Values live in the
 * `site_content` table and are loaded once per request.
 */

if (!function_exists('content_fields')) {
    /**
     * Field registry: groups => fields.
     * Each field is [key, label, type, hint, default].
     * `type` is one of text, textarea, url, image.
     */
    function content_fields()
    {
        static $groups = null;
        if ($groups !== null) {
            return $groups;
        }

        $groups = [];

        $groups['hero'] = [
            'title'  => 'Home page — hero banner',
            'short'  => 'Hero banner',
            'desc'   => 'The first thing a visitor reads. Keep the headline short and friendly.',
            'icon'   => 'lnr-home',
            'fields' => [
                ['home.hero.eyebrow', 'Small line above the headline', 'text', 'Leave blank to show your church name and city automatically.', ''],
                ['home.hero.title', 'Main headline', 'text', 'e.g. Welcome Home', 'Welcome Home'],
                ['home.hero.subtitle', 'Opening paragraph', 'textarea', 'One or two warm sentences about who you are.', 'A place of worship, community, and spiritual growth in the heart of Kenya. Come as you are — you are always welcome here.'],
                ['home.hero.cta1.label', 'Button 1 — text', 'text', '', 'Plan Your Visit'],
                ['home.hero.cta1.url', 'Button 1 — links to', 'url', 'e.g. plan-your-visit.php', 'plan-your-visit.php'],
                ['home.hero.cta2.label', 'Button 2 — text', 'text', '', 'Give / Support'],
                ['home.hero.cta2.url', 'Button 2 — links to', 'url', '', 'donate.php'],
                ['home.hero.cta3.label', 'Button 3 — text', 'text', '', 'Watch Live'],
                ['home.hero.cta3.url', 'Button 3 — links to', 'url', '', 'watch-live.php'],
                ['home.hero.stat1.number', 'Fact 1 — number', 'text', 'e.g. 500+', '500+'],
                ['home.hero.stat1.label', 'Fact 1 — caption', 'text', 'e.g. Members', 'Members'],
                ['home.hero.stat2.number', 'Fact 2 — number', 'text', '', '15+'],
                ['home.hero.stat2.label', 'Fact 2 — caption', 'text', '', 'Ministries'],
                ['home.hero.stat3.number', 'Fact 3 — number', 'text', '', '20+'],
                ['home.hero.stat3.label', 'Fact 3 — caption', 'text', '', 'Years'],
                ['home.hero.stat4.number', 'Fact 4 — number', 'text', '', '100%'],
                ['home.hero.stat4.label', 'Fact 4 — caption', 'text', '', 'Welcome'],
            ],
        ];

        $services = [
            1 => ['Sunday', '9:00 AM – 12:00 PM', 'Main Service & Sunday School'],
            2 => ['Tuesday', '6:00 PM – 8:00 PM', 'Bible Study & Prayer'],
            3 => ['Thursday', '6:00 PM – 8:00 PM', 'Midweek Service'],
            4 => ['Friday', '5:00 PM – 7:00 PM', 'Youth Fellowship'],
            5 => ['Saturday', '2:00 PM – 5:00 PM', ''],
        ];
        $svc = [];
        foreach ($services as $i => $s) {
            $svc[] = ["home.services.$i.day", "Service $i — day", 'text', 'The first four drive the home, visit and give cards; all five appear in the footer, Plan a Visit menu and Programmes page.', $s[0]];
            $svc[] = ["home.services.$i.time", "Service $i — time", 'text', 'e.g. 9:00 AM – 12:00 PM', $s[1]];
            $svc[] = ["home.services.$i.name", "Service $i — what it is", 'text', 'Leave blank on the footer-only slot if you prefer.', $s[2]];
        }
        $groups['services'] = [
            'title'  => 'Weekly service times',
            'short'  => 'Service times',
            'desc'   => 'Shown on the home page, footer, Programmes, Plan a Visit and Give pages. Editing here keeps them all in sync.',
            'icon'   => 'lnr-clock',
            'fields' => $svc,
        ];

        $groups['welcome'] = [
            'title'  => 'Welcome section',
            'short'  => 'Welcome',
            'desc'   => 'Sits beside the welcome picture on the home page.',
            'icon'   => 'lnr-enter',
            'fields' => [
                ['home.welcome.eyebrow', 'Small label', 'text', '', 'Welcome'],
                ['home.welcome.title', 'Heading', 'text', '', 'Grace Fellowship Church Kenya'],
                ['home.welcome.quote', 'Mission statement (quoted)', 'textarea', '', 'To glorify God by making disciples through the preaching of the Gospel, building Christ-centered relationships, and serving our community with compassion and excellence.'],
                ['home.welcome.button', 'Button text', 'text', 'Links to the About page.', 'Our Story'],
            ],
        ];

        $values = [
            1 => ['Community', 'Join our vibrant community of believers growing together in faith, love, and fellowship across Kenya.'],
            2 => ['Spiritual Growth', "Deepen your understanding of God's Word through our weekly Bible study groups and midweek services."],
            3 => ['Outreach', 'Be part of our mission to serve and transform our community with compassion and excellence.'],
        ];
        $valFields = [];
        foreach ($values as $i => $v) {
            $valFields[] = ["home.values.$i.title", "Card $i — title", 'text', '', $v[0]];
            $valFields[] = ["home.values.$i.desc", "Card $i — description", 'textarea', '', $v[1]];
        }
        $groups['values'] = [
            'title'  => '“What we’re about” cards',
            'short'  => 'Values',
            'desc'   => 'Three short pillars of your church life.',
            'icon'   => 'lnr-layers',
            'fields' => $valFields,
        ];

        $groups['band'] = [
            'title'  => 'Watch-online banner',
            'short'  => 'Watch online',
            'desc'   => 'The dark band that invites people to join online.',
            'icon'   => 'lnr-camera-video',
            'fields' => [
                ['home.band.title', 'Banner headline', 'text', '', 'Watch Live Every Sunday • 9:00 AM'],
                ['home.band.subtitle', 'Banner paragraph', 'textarea', '', "Can't make it to the building? Stream the service, catch up on messages, or plan your first visit — we'd love to meet you."],
            ],
        ];

        $groups['footer'] = [
            'title'  => 'Footer & newsletter',
            'short'  => 'Footer',
            'desc'   => 'The bottom of every page. Contact details and social links live in Settings.',
            'icon'   => 'lnr-license',
            'fields' => [
                ['footer.tagline', 'Short church description', 'textarea', 'Leave blank to use your Welcome note automatically.', ''],
                ['footer.newsletter.title', 'Newsletter heading', 'text', '', 'Stay Encouraged Every Week'],
                ['footer.newsletter.desc', 'Newsletter description', 'textarea', '', 'Service reminders, new sermons and stories — straight to your inbox. No spam, unsubscribe anytime.'],
                ['footer.copyright', 'Copyright line', 'text', 'Leave blank to show “© year Church Name. All Rights Reserved.”', ''],
            ],
        ];

        /* --------------------------------------------------------------
         * Public pages — banner plus the intro copy under each banner.
         * -------------------------------------------------------------- */
        $pageDefs = [
            'about' => [
                'label'  => 'About us',
                'desc'   => 'The banner and story heading on the About page. The story body itself is edited under About us in the menu.',
                'eyebrow' => 'Who we are',
                'title'   => 'About Us',
                'bg'      => 'images/photos/banner-about.jpg',
                'extra'   => [
                    ['page.about.story_eyebrow', 'Story section — small label', 'text', '', 'Our story'],
                    ['page.about.story_title', 'Story section — heading', 'text', '', 'Grace Fellowship Church Kenya'],
                ],
            ],
            'events' => [
                'label'  => 'Events',
                'desc'   => 'The events listing page. Individual events are managed under Events.',
                'eyebrow' => 'Stay connected',
                'title'   => 'Events',
                'bg'      => 'images/photos/banner-events.jpg',
                'extra'   => [
                    ['page.events.intro_eyebrow', 'Intro — small label', 'text', '', "What's happening"],
                    ['page.events.intro_title', 'Intro — heading', 'text', '', 'Upcoming Events'],
                ],
            ],
            'event_detail' => [
                'label'  => 'Event details',
                'dynamic' => true,
                'desc'   => 'Banner that wraps every single-event page. The title comes from the event itself.',
                'eyebrow' => 'Event details',
                'title'   => 'Events',
                'bg'      => 'images/photos/banner-default.jpg',
            ],
            'ministries' => [
                'label'  => 'Ministries',
                'desc'   => 'The banner and intro above the ministry cards.',
                'eyebrow' => 'Find your place',
                'title'   => 'Ministries & Small Groups',
                'bg'      => 'images/photos/banner-default.jpg',
                'extra'   => [
                    ['page.ministries.intro_eyebrow', 'Intro — small label', 'text', '', 'Belong & serve'],
                    ['page.ministries.intro_title', 'Intro — heading', 'text', '', "There's a Place for You Here"],
                    ['page.ministries.intro_text', 'Intro — description', 'textarea', '', 'Join a ministry or a midweek small group — grow in faith, friendship and purpose.'],
                ],
            ],
            'sermons' => [
                'label'  => 'Sermons',
                'desc'   => 'The banner on the sermons library page.',
                'eyebrow' => 'Grow in the Word',
                'title'   => 'Sermons',
                'bg'      => 'images/photos/banner-default.jpg',
            ],
            'gallery' => [
                'label'  => 'Gallery',
                'desc'   => 'The banner and intro above the photo grid.',
                'eyebrow' => 'Moments & memories',
                'title'   => 'Photo Gallery',
                'bg'      => 'images/photos/banner-gallery.jpg',
                'extra'   => [
                    ['page.gallery.intro_eyebrow', 'Intro — small label', 'text', '', 'Our gallery'],
                    ['page.gallery.intro_title', 'Intro — heading', 'text', '', 'Photos'],
                    ['page.gallery.intro_text', 'Intro — description', 'textarea', '', 'A glimpse of worship, fellowship, and celebration at Grace Fellowship Church.'],
                ],
            ],
            'contact' => [
                'label'  => 'Contact',
                'desc'   => 'The banner and the heading beside the contact form.',
                'eyebrow' => "We'd love to hear from you",
                'title'   => 'Contact Us',
                'bg'      => 'images/photos/banner-contact.jpg',
                'extra'   => [
                    ['page.contact.form_eyebrow', 'Form — small label', 'text', '', 'Get in touch'],
                    ['page.contact.form_title', 'Form — heading', 'text', '', 'Send Us a Message'],
                    ['page.contact.form_text', 'Form — introduction', 'textarea', '', 'We would love to hear from you! Whether you have questions, prayer requests, or just want to say hello, feel free to reach out to us.'],
                ],
            ],
            'visit' => [
                'label'  => 'Plan your visit',
                'desc'   => 'The banner and the welcome copy for first-time visitors.',
                'eyebrow' => "We can't wait to meet you",
                'title'   => 'Plan Your Visit',
                'bg'      => 'images/photos/banner-visit.jpg',
                'extra'   => [
                    ['page.visit.hero_eyebrow', 'Welcome — small label', 'text', '', 'Welcome home'],
                    ['page.visit.hero_title', 'Welcome — heading', 'text', '', "You're Invited to Grace Fellowship"],
                    ['page.visit.hero_text', 'Welcome — paragraph', 'textarea', '', "Whether you've been to church your whole life or are just starting to explore faith, you are welcome here — exactly as you are. Here's everything you need to know before your first visit."],
                    ['page.visit.expect_eyebrow', '“What to expect” — small label', 'text', '', 'What to expect'],
                    ['page.visit.expect_title', '“What to expect” — heading', 'text', '', 'Your First Visit'],
                    ['page.visit.expect_text', '“What to expect” — description', 'textarea', '', 'No pressure, no pretence — just a warm welcome and a chance to connect with God and others.'],
                ],
            ],
            'donate' => [
                'label'  => 'Give / Support',
                'desc'   => 'The banner and the giving invitation. Payment numbers live in Site settings.',
                'eyebrow' => 'Generosity changes lives',
                'title'   => 'Give / Support',
                'bg'      => 'images/photos/banner-giving.jpg',
                'extra'   => [
                    ['page.donate.hero_eyebrow', 'Giving — small label', 'text', '', 'Giving'],
                    ['page.donate.hero_title', 'Giving — heading', 'text', '', 'Support Our Ministry'],
                    ['page.donate.hero_text', 'Giving — paragraph', 'textarea', '', 'Your generous contributions help us spread the Gospel, support outreach, maintain facilities, help the vulnerable, and train future leaders.'],
                    ['page.donate.hero_verse', 'Giving — Bible verse', 'textarea', '', 'Each of you should give what you have decided in your heart to give, not reluctantly or under compulsion, for God loves a cheerful giver. — 2 Corinthians 9:7'],
                ],
            ],
            'prayer' => [
                'label'  => 'Prayer & testimonies',
                'desc'   => 'The banner and both card introductions on the prayer page.',
                'eyebrow' => 'We stand with you',
                'title'   => 'Prayer & Testimonies',
                'bg'      => 'images/photos/banner-default.jpg',
                'extra'   => [
                    ['page.prayer.request_title', 'Prayer card — heading', 'text', '', 'How Can We Pray for You?'],
                    ['page.prayer.request_text', 'Prayer card — introduction', 'textarea', '', 'Our prayer team prays over every request. Private by default — shared only with your permission.'],
                    ['page.prayer.testimony_title', 'Testimony card — heading', 'text', '', 'Share What God Has Done'],
                    ['page.prayer.testimony_text', 'Testimony card — introduction', 'textarea', '', 'Your story builds faith. Approved testimonies appear below.'],
                    ['page.prayer.stories_eyebrow', 'Testimonies — small label', 'text', '', 'Stories of grace'],
                    ['page.prayer.stories_title', 'Testimonies — heading', 'text', '', 'Testimonies'],
                ],
            ],
            'get_connected' => [
                'label'  => 'Get connected',
                'desc'   => 'The banner and the intro above the next-step options.',
                'eyebrow' => 'Your next step',
                'title'   => 'Get Connected',
                'bg'      => 'images/photos/banner-visit.jpg',
                'extra'   => [
                    ['page.get_connected.intro_eyebrow', 'Intro — small label', 'text', '', 'Next steps'],
                    ['page.get_connected.intro_title', 'Intro — heading', 'text', '', 'Take your next step'],
                    ['page.get_connected.intro_text', 'Intro — description', 'textarea', '', "Become a member, join a serve team, get baptised, or talk to a counsellor — we're with you."],
                ],
            ],
            'watch_live' => [
                'label'  => 'Watch live',
                'desc'   => 'The banner and the welcome copy around the live player. The stream link lives in Site settings.',
                'eyebrow' => 'Join us online',
                'title'   => 'Watch Live',
                'bg'      => 'images/photos/banner-default.jpg',
                'extra'   => [
                    ['page.watch_live.badge', 'Schedule badge', 'text', 'Shown when the stream is offline.', 'Sundays 9:00 AM'],
                    ['page.watch_live.hero_title', 'Hero — heading', 'text', '', 'Worship with Us from Anywhere'],
                    ['page.watch_live.hero_text', 'Hero — paragraph', 'textarea', '', "Can't make it in person? Stream the service live, or catch up on recent messages."],
                ],
            ],
        ];

        foreach ($pageDefs as $slug => $def) {
            $fields = [
                ["page.$slug.title", 'Banner — page title', 'text', 'The large heading on the banner.', $def['title']],
                ["page.$slug.eyebrow", 'Banner — small label above the title', 'text', '', $def['eyebrow']],
                ["page.$slug.bg", 'Banner background image', 'image', 'Pick a picture from your media library. Clear it to use the original.', $def['bg']],
            ];
            if (!empty($def['dynamic'])) {
                array_shift($fields); // the event title comes from the event itself
            }
            if (!empty($def['extra'])) {
                $fields = array_merge($fields, $def['extra']);
            }
            $groups['page_' . $slug] = [
                'title'  => $def['label'],
                'short'  => $def['label'],
                'desc'   => $def['desc'],
                'icon'   => 'lnr-picture',
                'page'   => true,
                'fields' => $fields,
            ];
        }

        return $groups;
    }
}

if (!function_exists('content_schema')) {
    /**
     * Flat lookup of every known key: its default value and input type.
     * Built once from the field registry.
     */
    function content_schema()
    {
        static $schema = null;
        if ($schema === null) {
            $schema = ['defaults' => [], 'types' => []];
            foreach (content_fields() as $group) {
                foreach ($group['fields'] as $f) {
                    $schema['defaults'][$f[0]] = $f[4];
                    $schema['types'][$f[0]] = $f[2];
                }
            }
        }
        return $schema;
    }
}

if (!function_exists('content_defaults')) {
    function content_defaults()
    {
        return content_schema()['defaults'];
    }
}

if (!function_exists('content_image_options')) {
    /**
     * Images a member can pick as a banner: the bundled banners plus every
     * upload. Returned as site-relative paths, which is what CSS url() needs.
     */
    function content_image_options()
    {
        static $options = null;
        if ($options !== null) {
            return $options;
        }
        $options = [];
        foreach (['images/photos', 'uploads', 'images'] as $dir) {
            $full = dirname(__DIR__) . '/' . $dir;
            if (!is_dir($full)) {
                continue;
            }
            foreach (scandir($full) ?: [] as $file) {
                if ($file === '' || $file[0] === '.') {
                    continue;
                }
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
                    continue;
                }
                $options[] = $dir . '/' . $file;
            }
        }
        sort($options);
        return $options;
    }
}

if (!function_exists('content_store')) {
    /**
     * Load every saved value once per request. The table is created on first
     * use, so a fresh copy of the site works without a manual migration.
     */
    function content_store()
    {
        static $rows = null;
        if ($rows !== null) {
            return $rows;
        }
        $rows = [];
        $db = $GLOBALS['db'] ?? null;
        if (!($db instanceof PDO)) {
            return $rows;
        }
        try {
            foreach ($db->query('SELECT content_key, content_value FROM site_content') as $r) {
                $rows[$r['content_key']] = $r['content_value'];
            }
        } catch (Exception $e) {
            try {
                $db->exec('CREATE TABLE IF NOT EXISTS site_content (
                    content_key VARCHAR(120) NOT NULL PRIMARY KEY,
                    content_value MEDIUMTEXT NOT NULL,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            } catch (Exception $e2) {
                // Read-only database: fall back to the defaults below.
            }
        }
        return $rows;
    }
}

if (!function_exists('content')) {
    /**
     * Editable block value. Empty saved values fall back to the default so a
     * member who clears a field never leaves a blank section on the site.
     */
    function content($key, $default = null)
    {
        $rows = content_store();
        if (array_key_exists($key, $rows) && trim((string) $rows[$key]) !== '') {
            return $rows[$key];
        }
        if ($default !== null) {
            return $default;
        }
        $defaults = content_defaults();
        return $defaults[$key] ?? '';
    }
}

if (!function_exists('save_content_values')) {
    /**
     * Persist a map of key => value. Only known keys are accepted.
     * Returns the number of blocks that changed.
     */
    function save_content_values(array $values)
    {
        $db = $GLOBALS['db'] ?? null;
        if (!($db instanceof PDO)) {
            return 0;
        }
        $schema = content_schema();
        $defaults = $schema['defaults'];
        $imageOptions = content_image_options();
        $stmt = $db->prepare('INSERT INTO site_content (content_key, content_value)
            VALUES (:k, :v)
            ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)');
        $current = content_store();
        $changed = 0;
        foreach ($defaults as $key => $defaultValue) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            $value = trim((string) $values[$key]);
            // Clearing a field restores the default rather than leaving a hole.
            if ($value === '') {
                $value = $defaultValue;
            }
            // Banner images must be a file that actually exists on disk.
            if (($schema['types'][$key] ?? '') === 'image' && !in_array($value, $imageOptions, true)) {
                $value = $defaultValue;
            }
            if (($current[$key] ?? null) === $value) {
                continue;
            }
            $stmt->execute([':k' => $key, ':v' => $value]);
            $changed++;
        }
        return $changed;
    }
}
