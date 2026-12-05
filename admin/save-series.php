<?php
/**
 * Admin: rename, merge and file sermon series.
 *
 * A series exists only as the text in sermons.series, so every action here is
 * one UPDATE that moves rows from one name to another. The public list filters
 * on the stored name, which is why a rename repairs every old link instead of
 * leaving them on a name that no message carries.
 */
include '../includes/connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header("location: series.php");
    exit;
}
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: series.php?done=csrf");
    exit;
}
if (!admin_can('sermons.manage', $db)) {
    header("location: series.php?done=denied");
    exit;
}

$action = (string) ($_POST['action'] ?? '');
$from = trim((string) ($_POST['from'] ?? ''));
$to = trim((string) ($_POST['to'] ?? ''));
$id = (int) ($_POST['id'] ?? 0);

/** Send the form back with what happened, never a silent redirect. */
function series_back($done, $moved = 0, $to = '')
{
    $args = ['done' => $done];
    if ($moved > 0) {
        $args['n'] = (int) $moved;
    }
    if ($to !== '') {
        $args['to'] = $to;
    }
    header('location: series.php?' . http_build_query($args));
    exit;
}

// Rename, merge and file all name a destination series; the details form
// (cover image and description) names the series in "name" instead.
if ($action !== 'details') {
    if ($to === '') {
        series_back('empty');
    }
    if (mb_strlen($to) > 150) {
        series_back('toolong');
    }
}

try {
    if ($action === 'file') {
        if ($id <= 0) {
            series_back('missing');
        }
        $step = $db->prepare("UPDATE sermons SET series=:to WHERE id=:id");
        $step->execute([':to' => $to, ':id' => $id]);
        if ($step->rowCount() < 1) {
            series_back('none', 0, $to);
        }
        series_back('filed', 1, $to);
    }

    if ($action === 'details') {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            series_back('missing');
        }
        $description = trim((string) ($_POST['description'] ?? ''));
        $image = trim((string) ($_POST['image'] ?? ''));
        if (mb_strlen($description) > 300 || mb_strlen($image) > 255) {
            series_back('toolong');
        }
        // Only a picture the media library can serve, never a remote address.
        if ($image !== '' && (strpos($image, '..') !== false || preg_match('#^(https?:)?//|:#i', $image))) {
            series_back('badimage');
        }
        // Accept any capitalisation, then store the spelling the rows use.
        $findSeries = $db->prepare("SELECT series FROM sermons WHERE series=:n LIMIT 1");
        $findSeries->execute([':n' => $name]);
        $storedName = trim((string) $findSeries->fetchColumn());
        if ($storedName !== '') {
            $name = $storedName;
        }
        $save = $db->prepare("INSERT INTO sermon_series (name, description, image) VALUES (:n, :d, :i)
            ON DUPLICATE KEY UPDATE description=VALUES(description), image=VALUES(image)");
        $save->execute([':n' => $name, ':d' => $description, ':i' => $image]);
        series_back('saved');
    }

    if (($action !== 'rename' && $action !== 'merge') || $from === '') {
        series_back('missing');
    }

    // Match the stored spelling, so a name typed in lower case still works.
    $find = $db->prepare("SELECT series FROM sermons WHERE series=:from LIMIT 1");
    $find->execute([':from' => $from]);
    $stored = trim((string) $find->fetchColumn());
    if ($stored === '') {
        series_back('missing');
    }

    if ($action === 'merge') {
        $exists = $db->prepare("SELECT COUNT(*) FROM sermons WHERE series=:to");
        $exists->execute([':to' => $to]);
        if ((int) $exists->fetchColumn() < 1) {
            series_back('missing', 0, $to);
        }
    }

    if ($stored === $to) {
        series_back('same', 0, $to);
    }

    // The column compares without case, but MySQL still stores the spelling
    // that was typed (measured: rowCount 1, value changed), so a capitalisation
    // fix is the same single UPDATE as any other rename.
    $step = $db->prepare("UPDATE sermons SET series=:v WHERE series=:from");
    $step->execute([':v' => $to, ':from' => $stored]);
    $moved = $step->rowCount();

    if ($moved < 1) {
        series_back('none', 0, $to);
    }
    // The cover and description follow a rename; a merge keeps the target's
    // artwork and drops the source's, so the site never shows a stale cover.
    try {
        if ($action === 'merge') {
            $db->prepare("DELETE FROM sermon_series WHERE name=:n")->execute([':n' => $stored]);
        } else {
            try {
                $db->prepare("UPDATE sermon_series SET name=:to WHERE name=:from")->execute([':to' => $to, ':from' => $stored]);
            } catch (Exception $inner) {
                $db->prepare("DELETE FROM sermon_series WHERE name=:n")->execute([':n' => $stored]);
            }
        }
    } catch (Exception $e) {}
    series_back($action === 'merge' ? 'merged' : 'renamed', $moved, $to);
} catch (Exception $e) {
    series_back('failed', 0, $to);
}
