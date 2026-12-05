<?php
/**
 * robots.txt, served for /robots.txt by the .htaccess rewrite.
 *
 * The Sitemap line uses Settings → Website address when it is set, so the file
 * points at the real host even when it was generated from localhost or behind
 * a proxy. With that setting blank it falls back to the request's own host.
 */
include __DIR__ . '/includes/connect.php';

$base = site_base_url();

header('Content-Type: text/plain; charset=UTF-8');
echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /admin/\n";
echo "Disallow: /save-\n";
echo "Disallow: /handlers/\n";
echo "Disallow: /uploads/*.php\n";
if ($base !== '') {
    echo "\nSitemap: " . $base . "/sitemap.php\n";
}
