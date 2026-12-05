<?php
/**
 * Site navigation — the single source of truth for the desktop menu and the
 * mobile off-canvas panel. header.php renders both from $mainNav, so a link
 * only ever needs changing in one place.
 *
 * label    – menu text
 * href     – target; the active-link script compares the basename of this with
 *            the current page, so it must stay a plain page name
 * icon     – Font Awesome class for the mobile panel (the desktop row hides its
 *            icons by design, so only mobile needs them)
 * children – optional submenu: a hover dropdown on desktop, an expandable
 *            sub-list in the mobile panel
 */
$mainNav = [
    ['label' => 'Home', 'href' => 'index.php', 'icon' => 'fa-home'],
    [
        'label' => 'About Us', 'href' => 'about.php', 'icon' => 'fa-info-circle',
        'children' => [
            ['label' => 'Church Leadership', 'href' => 'our-excos.php'],
        ],
    ],
    [
        'label' => 'Sermons', 'href' => 'sermons.php', 'icon' => 'fa-microphone',
        'children' => [
            ['label' => 'All Messages', 'href' => 'sermons.php'],
            ['label' => 'Watch Live', 'href' => 'watch-live.php'],
        ],
    ],
    [
        'label' => 'Ministries', 'href' => 'ministries.php', 'icon' => 'fa-users',
        'children' => [
            ['label' => 'All Ministries', 'href' => 'ministries.php'],
            ['label' => 'Small Groups', 'href' => 'ministries.php?cat=group'],
            ['label' => 'Get Connected', 'href' => 'get-connected.php'],
            ['label' => 'Prayer & Testimonies', 'href' => 'prayer.php'],
        ],
    ],
    [
        'label' => "What's On", 'href' => 'events.php', 'icon' => 'fa-calendar-alt',
        'children' => [
            ['label' => 'Events', 'href' => 'events.php'],
            ['label' => 'Programmes', 'href' => 'programmes.php'],
        ],
    ],
    [
        'label' => 'More', 'href' => 'news-updates.php', 'icon' => 'fa-ellipsis-h',
        'children' => [
            ['label' => 'News', 'href' => 'news-updates.php'],
            ['label' => 'Gallery', 'href' => 'gallery.php'],
            ['label' => 'Contact', 'href' => 'contact.php'],
        ],
    ],
];

if (!function_exists('nav_e')) {
    function nav_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('nav_slug')) {
    function nav_slug($value)
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', (string) $value), '-'));
        return $slug !== '' ? $slug : 'menu';
    }
}

if (!function_exists('renderDesktopNav')) {
    /** Desktop row: plain links plus hover dropdowns. */
    function renderDesktopNav(array $items)
    {
        foreach ($items as $index => $item) {
            $children = $item['children'] ?? [];
            $isDropdown = !empty($children);
            $submenuId = 'desktop-submenu-' . nav_slug($item['label']);
            echo '<li role="none"' . ($isDropdown ? ' class="dropdown"' : '') . '>';
            echo '<a role="menuitem" tabindex="' . ($index === 0 ? '0' : '-1') . '" href="' . nav_e($item['href']) . '"';
            if ($isDropdown) {
                echo ' aria-haspopup="true" aria-expanded="false" aria-controls="' . nav_e($submenuId) . '"';
            }
            echo '>' . nav_e($item['label']);
            if ($isDropdown) {
                echo ' <i class="fa fa-chevron-down" aria-hidden="true"></i>';
            }
            echo '</a>';
            if ($isDropdown) {
                echo '<ul id="' . nav_e($submenuId) . '" class="dropdown-menu" role="menu" aria-label="' . nav_e($item['label']) . ' submenu">';
                foreach ($children as $child) {
                    echo '<li role="none"><a role="menuitem" href="' . nav_e($child['href']) . '">' . nav_e($child['label']) . '</a></li>';
                }
                echo '</ul>';
            }
            echo "</li>\n        ";
        }
    }
}

if (!function_exists('renderMobileNav')) {
    /** Mobile panel: every item is a full-width row, submenus collapse. */
    function renderMobileNav(array $items)
    {
        foreach ($items as $item) {
            $children = $item['children'] ?? [];
            $icon = !empty($item['icon']) ? '<i class="fa ' . nav_e($item['icon']) . '"></i> ' : '';
            $submenuId = 'mobile-submenu-' . nav_slug($item['label']);
            echo '<li>';
            if (empty($children)) {
                echo '<a href="' . nav_e($item['href']) . '">' . $icon . nav_e($item['label']) . '</a>';
            } else {
                echo '<div class="mobile-menu-parent">';
                echo '<a href="' . nav_e($item['href']) . '" class="mobile-menu-parent-link">' . $icon . nav_e($item['label']) . '</a>';
                echo '<button type="button" class="dropdown-toggle mobile-submenu-toggle" aria-haspopup="true" aria-expanded="false" aria-controls="' . nav_e($submenuId) . '" aria-label="Open ' . nav_e($item['label']) . ' submenu"><i class="fa fa-chevron-down" aria-hidden="true"></i></button>';
                echo '</div>';
                echo '<ul id="' . nav_e($submenuId) . '" class="mobile-submenu" aria-label="' . nav_e($item['label']) . ' submenu">';
                foreach ($children as $child) {
                    echo '<li><a href="' . nav_e($child['href']) . '">' . nav_e($child['label']) . '</a></li>';
                }
                echo '</ul>';
            }
            echo "</li>\n        ";
        }
    }
}
