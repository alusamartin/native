<?php
/**
 * Per-page SEO metadata.
 *
 * Public pages set $pageTitle *after* header.php has already run, so the
 * <head> block builds its own map from the script name. Detail pages get a
 * richer title/description/image from their database row.
 *
 * Usage (inside <head>):  $meta = site_page_meta();
 */

require_once __DIR__ . '/site-url.php';

// Only the sermon list's head block resolves a series. Load the helpers there
// and nowhere else; church-functions.php is never loaded here, because it runs
// the schema bootstrap (CREATE TABLE checks) in <head> before the page renders.
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'sermons.php') {
    require_once __DIR__ . '/series-functions.php';
}

if (!function_exists('site_page_meta')) {
    /**
     * @return array{title:string,description:string,image:string,url:string,type:string,noindex:bool}
     */
    function site_page_meta()
    {
        static $meta = null;
        if ($meta !== null) {
            return $meta;
        }

        $db       = $GLOBALS['db'] ?? null;
        $settings = $GLOBALS['siteSettings'] ?? null;
        $script   = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $id       = (int) ($_GET['id'] ?? 0);

        $churchName = ($settings && !empty($settings['site_name']))
            ? trim(strip_tags($settings['site_name']))
            : 'Grace Fellowship Church Kenya';
        $siteDesc = ($settings && !empty($settings['site_desc']))
            ? trim(strip_tags($settings['site_desc']))
            : 'A place of worship, community, and spiritual growth in Nairobi, Kenya.';

        // Absolute base URL for canonical and social URLs. Settings → Website
        // address wins, so rendering from localhost or behind a proxy cannot
        // put that host in a canonical tag; blank falls back to the request.
        $base = site_base_url();

        $url = $base !== '' ? $base . '/' . $script : '';
        if ($id > 0) {
            $url .= '?id=' . $id;
        }

        // Static pages: [title, description, content key or null, noindex]
        $pages = [
            'index.php'         => [null, $siteDesc, null, false],
            'about.php'         => ['About Us', 'Meet the people and story behind ' . $churchName . ' — our mission, values and the community we serve in Nairobi.', 'about', false],
            'events.php'        => ['Events', 'Upcoming services, gatherings and community events at ' . $churchName . '. Find the next event and plan to join us.', 'events', false],
            'ministries.php'    => ['Ministries & Small Groups', 'Find your place at ' . $churchName . ' — worship, youth, outreach and small groups where you can belong and serve.', 'ministries', false],
            'sermons.php'       => ['Sermons', 'Listen to recent Bible teaching and messages from ' . $churchName . '. Grow in the Word wherever you are.', 'sermons', false],
            'gallery.php'       => ['Photo Gallery', 'Moments of worship, fellowship and celebration from ' . $churchName . '.', 'gallery', false],
            'news-updates.php'  => ['News & Updates', 'The latest news, announcements and stories from ' . $churchName . '.', null, false],
            'contact.php'       => ['Contact Us', 'Get in touch with ' . $churchName . ' — send a message, ask a question, or request prayer. We would love to hear from you.', 'contact', false],
            'plan-your-visit.php' => ['Plan Your Visit', 'Everything you need to know before your first visit to ' . $churchName . ' — service times, location and what to expect.', 'visit', false],
            'donate.php'        => ['Give / Support', 'Support the ministry of ' . $churchName . ' through M-Pesa or a direct contribution. Every gift helps us serve our community.', 'donate', false],
            'prayer.php'        => ['Prayer & Testimonies', 'Share a prayer request or read stories of God at work through ' . $churchName . '.', 'prayer', false],
            'get-connected.php' => ['Get Connected', 'Take your next step at ' . $churchName . ' — membership, baptism, serve teams and counselling.', 'get_connected', false],
            'watch-live.php'    => ['Watch Live', 'Join ' . $churchName . ' online. Stream our Sunday service live or catch up on recent messages.', 'watch_live', false],
            'our-excos.php'     => ['Church Leadership', 'Meet the leadership team serving ' . $churchName . '.', null, false],
            'programmes.php'    => ['Our Programmes', 'Weekly services, Bible study and fellowship programmes at ' . $churchName . '.', null, false],
            'my-giving.php'     => ['My Giving', 'View your giving history at ' . $churchName . '.', null, true],
            'unsubscribe.php'   => ['Unsubscribe', 'Manage your email subscription from ' . $churchName . '.', null, true],
            'sms-opt-out.php'   => ['SMS opt-out', 'Stop church SMS broadcasts to your phone number.', null, true],
        ];

        if (isset($pages[$script])) {
            [$title, $description, $contentKey, $noindex] = $pages[$script];

            if ($title === null) {
                $title = ($settings && !empty($settings['site_title']))
                    ? trim(strip_tags($settings['site_title']))
                    : 'Welcome | ' . $churchName;
                $fullTitle = $title;
            } else {
                // Keep the visible banner and the browser title in sync when
                // the page title was edited in the admin panel.
                if ($contentKey !== null && function_exists('content')) {
                    $edited = trim((string) content('page.' . $contentKey . '.title', ''));
                    if ($edited !== '') {
                        $title = $edited;
                    }
                }
                $fullTitle = $title . ' | ' . $churchName;
            }

            $meta = [
                'title'       => $fullTitle,
                'description' => $description,
                'image'       => ($base !== '' ? $base : '') . '/images/brand/logo.svg',
                'url'         => $url,
                'type'        => 'website',
                'noindex'     => (bool) $noindex,
            ];
        } else {
            $meta = [
                'title'       => $churchName,
                'description' => $siteDesc,
                'image'       => ($base !== '' ? $base : '') . '/images/brand/logo.svg',
                'url'         => $url,
                'type'        => 'website',
                'noindex'     => false,
            ];
        }

        // Detail pages: build a richer card from the actual row.
        if ($id > 0 && $db instanceof PDO) {
            try {
                if ($script === 'sermon-detail.php') {
                    $q = $db->prepare("SELECT title, series, speaker, description, youtube_id, image, video_poster FROM sermons WHERE id=:id AND status='published' LIMIT 1");
                    $q->execute([':id' => $id]);
                    if ($r = $q->fetch(PDO::FETCH_ASSOC)) {
                        $meta['title'] = trim(strip_tags($r['title'])) . ' | ' . $churchName;
                        $meta['description'] = mb_substr(trim(
                            ($r['series'] ? $r['series'] . ' — ' : '')
                            . ($r['speaker'] ? $r['speaker'] . '. ' : '')
                            . strip_tags((string) $r['description'])
                        ), 0, 200);
                        if (!empty($r['youtube_id'])) {
                            $meta['image'] = 'https://i.ytimg.com/vi/' . rawurlencode($r['youtube_id']) . '/hqdefault.jpg';
                        } elseif ($base !== '' && function_exists('media_url')) {
                            // No video thumbnail: share the message's own artwork.
                            $source = trim((string) ($r['video_poster'] ?? '')) !== ''
                                ? trim((string) $r['video_poster'])
                                : trim((string) ($r['image'] ?? ''));
                            $imagePath = $source !== '' ? media_url($source, '') : '';
                            if ($imagePath !== '') {
                                $meta['image'] = $base . '/' . ltrim($imagePath, '/');
                            }
                        }
                        $meta['type'] = 'article';
                    }
                } elseif ($script === 'news_post.php') {
                    $q = $db->prepare("SELECT news_title, news_detail, file FROM news WHERE id=:id LIMIT 1");
                    $q->execute([':id' => $id]);
                    if ($r = $q->fetch(PDO::FETCH_ASSOC)) {
                        $meta['title'] = trim(strip_tags($r['news_title'])) . ' | ' . $churchName;
                        $meta['description'] = mb_substr(trim(strip_tags((string) $r['news_detail'])), 0, 200);
                        if (!empty($r['file']) && $base !== '' && function_exists('media_url')) {
                            $meta['image'] = $base . '/' . media_url($r['file'], 'images/brand/logo.svg');
                        }
                        $meta['type'] = 'article';
                    }
                } elseif ($script === 'event-detail.php') {
                    $q = $db->prepare("SELECT title, detail, venue, image FROM events WHERE id=:id LIMIT 1");
                    $q->execute([':id' => $id]);
                    if ($r = $q->fetch(PDO::FETCH_ASSOC)) {
                        $meta['title'] = trim(strip_tags($r['title'])) . ' | ' . $churchName;
                        $meta['description'] = mb_substr(trim(
                            ($r['venue'] ? $r['venue'] . '. ' : '') . strip_tags((string) $r['detail'])
                        ), 0, 200);
                        if (!empty($r['image']) && $base !== '' && function_exists('media_url')) {
                            $imagePath = media_url($r['image'], '');
                            if ($imagePath !== '') {
                                $meta['image'] = $base . '/' . ltrim($imagePath, '/');
                            }
                        }
                        $meta['type'] = 'article';
                    }
                } elseif ($script === 'ministry-detail.php') {
                    $q = $db->prepare("SELECT name, description FROM ministries WHERE id=:id LIMIT 1");
                    $q->execute([':id' => $id]);
                    if ($r = $q->fetch(PDO::FETCH_ASSOC)) {
                        $meta['title'] = trim(strip_tags($r['name'])) . ' | ' . $churchName;
                        $meta['description'] = mb_substr(trim(strip_tags((string) $r['description'])), 0, 200);
                    }
                }
            } catch (Exception $e) {
                // Keep the static page metadata.
            }
        }

        // A series view of the sermon list gets its own title, description and
        // canonical, so each series can be found instead of being buried as a
        // duplicate of the archive it was filtered from.
        if ($script === 'sermons.php' && $db instanceof PDO) {
            $seriesQuery = trim((string) ($_GET['series'] ?? ''));
            $searchQuery = trim((string) ($_GET['q'] ?? ''));

            if ($base !== '') {
                $meta['url'] = $base . '/sermons.php';
                if ($seriesQuery !== '') {
                    $meta['url'] .= '?series=' . rawurlencode($seriesQuery);
                }
            }

            if ($seriesQuery !== '') {
                // Same helper and same per-request list as the page body, so
                // the head and the visible series title always agree.
                $seriesRow = church_series_find(church_series_list($db), $seriesQuery);
                $seriesName = $seriesRow !== null ? $seriesRow['name'] : $seriesQuery;
                $seriesCount = $seriesRow !== null ? $seriesRow['count'] : 0;
                $meta['title'] = $seriesName . ' — Sermon Series | ' . $churchName;
                $meta['description'] = $seriesCount > 0
                    ? $seriesCount . ' message' . ($seriesCount === 1 ? '' : 's') . ' in the ' . $seriesName
                        . ' series at ' . $churchName . '. Listen online, or catch up on a Sunday you missed.'
                    : 'Messages in the ' . $seriesName . ' series at ' . $churchName . '.';
                // The series' own cover and short description win, so a shared
                // link previews the artwork the church chose.
                $seriesDetails = function_exists('church_series_details')
                    ? church_series_details($db, $seriesName)
                    : ['description' => '', 'image' => ''];
                if ($seriesDetails['description'] !== '') {
                    $meta['description'] = $seriesDetails['description'];
                }
                if ($seriesDetails['image'] !== '' && function_exists('media_url')) {
                    $imagePath = media_url($seriesDetails['image']);
                    $meta['image'] = ($base !== '' ? $base . '/' : '') . ltrim($imagePath, '/');
                }
            } elseif ($searchQuery !== '') {
                // A search result page is thin content: keep it out of the index.
                $meta['noindex'] = true;
            }
        }

        if (trim($meta['description']) === '') {
            $meta['description'] = $siteDesc;
        }

        return $meta;
    }
}
