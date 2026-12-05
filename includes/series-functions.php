<?php
/**
 * Sermon series helpers — link, list and lookup.
 *
 * Separate from church-functions.php on purpose: that file runs the schema
 * bootstrap (CREATE TABLE / ALTER checks) as soon as it is included, and the
 * per-page SEO block needs these helpers from <head>, before the page renders.
 * This file only defines functions; a query runs when a caller asks for a list.
 *
 * church-functions.php requires this file, so existing callers of
 * church_series_* are unaffected.
 */

if (!function_exists('church_series_url')) {
    /**
     * Link to the sermon list filtered by one series.
     *
     * The filter compares the stored name, so the address carries that exact
     * spelling. The Series & archive screen exists to keep one name per series
     * and to repair a misspelling everywhere at once.
     */
    function church_series_url($name) {
        $name = trim((string) $name);
        return $name === '' ? 'sermons.php' : 'sermons.php?series=' . rawurlencode($name);
    }
}

if (!function_exists('church_series_list')) {
    /**
     * Every sermon series with the facts a series needs, newest first.
     *
     * One entry per name: the column's collation ignores case, so "Faith
     * Foundations" and "faith foundations" are the same series, which is
     * exactly what the archive should show and what the admin screen repairs.
     *
     * @param bool $publishedOnly false on the admin screens, where a series
     *                            that exists only as drafts must still appear.
     * @return array<int, array{name:string,count:int,first:string,last:string,speakers:string}>
     */
    function church_series_list($db, $publishedOnly = true) {
        static $cache = [];
        if (!$db instanceof PDO) {
            return [];
        }
        // The <head> SEO block and the page body both ask on a series view;
        // one query per request keeps the two answers identical.
        $cacheKey = ($publishedOnly ? 'published' : 'all') . ':' . spl_object_id($db);
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }
        $where = $publishedOnly ? "WHERE status='published' AND series<>''" : "WHERE series<>''";
        try {
            $rows = $db->query(
                "SELECT series AS name,
                        COUNT(*) AS message_count,
                        MIN(sermon_date) AS first_date,
                        MAX(sermon_date) AS last_date,
                        GROUP_CONCAT(DISTINCT speaker ORDER BY speaker SEPARATOR '||') AS speakers
                 FROM sermons $where
                 GROUP BY series
                 ORDER BY last_date DESC, series ASC"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            $name = trim((string) $row['name']);
            if ($name === '') {
                continue;
            }
            $speakers = [];
            foreach (explode('||', (string) ($row['speakers'] ?? '')) as $speaker) {
                $speaker = trim($speaker);
                if ($speaker !== '') {
                    $speakers[] = $speaker;
                }
            }
            $out[] = [
                'name'     => $name,
                'count'    => (int) $row['message_count'],
                'first'    => trim((string) ($row['first_date'] ?? '')),
                'last'     => trim((string) ($row['last_date'] ?? '')),
                'speakers' => implode(', ', $speakers),
            ];
        }
        return $cache[$cacheKey] = $out;
    }
}

if (!function_exists('church_series_details')) {
    /**
     * Cover image and short description for one stored series name.
     *
     * A series works before it is given artwork, so a missing row simply
     * answers with empty strings.
     *
     * @return array{description:string,image:string}
     */
    function church_series_details($db, $name) {
        $empty = ['description' => '', 'image' => ''];
        $name = trim((string) $name);
        if ($name === '' || !($db instanceof PDO)) {
            return $empty;
        }
        try {
            $stmt = $db->prepare("SELECT description, image FROM sermon_series WHERE name=:n LIMIT 1");
            $stmt->execute([':n' => $name]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return $empty;
        }
        if (!$row) {
            return $empty;
        }
        return [
            'description' => trim((string) $row['description']),
            'image'       => trim((string) $row['image']),
        ];
    }
}

if (!function_exists('church_series_details_map')) {
    /**
     * Details for many series in one query (the chips on the sermon list).
     *
     * @param array<int,string> $names
     * @return array<string, array{description:string,image:string}>
     */
    function church_series_details_map($db, $names) {
        $out = [];
        if (!($db instanceof PDO) || !is_array($names)) {
            return $out;
        }
        $names = array_values(array_filter(array_map(function ($n) {
            return trim((string) $n);
        }, $names), 'strlen'));
        if (!$names) {
            return $out;
        }
        $marks = implode(',', array_fill(0, count($names), '?'));
        try {
            $stmt = $db->prepare("SELECT name, description, image FROM sermon_series WHERE name IN ($marks)");
            $stmt->execute($names);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $out[(string) $row['name']] = [
                    'description' => trim((string) $row['description']),
                    'image'       => trim((string) $row['image']),
                ];
            }
        } catch (Exception $e) {}
        return $out;
    }
}

if (!function_exists('church_series_find')) {
    /**
     * The row for one requested name, matched the way the chips match.
     *
     * A series link is typed by hand or shared, so any capitalisation finds
     * the stored spelling, and callers print that name instead of whatever
     * was in the address. Callers that already hold the list pay no query.
     *
     * @param array<int, array{name:string,count:int,first:string,last:string,speakers:string}> $seriesList
     * @return array{name:string,count:int,first:string,last:string,speakers:string}|null
     */
    function church_series_find($seriesList, $name) {
        $name = trim((string) $name);
        if ($name === '' || !is_array($seriesList)) {
            return null;
        }
        foreach ($seriesList as $seriesRow) {
            if (strcasecmp($seriesRow['name'], $name) === 0) {
                return $seriesRow;
            }
        }
        return null;
    }
}
