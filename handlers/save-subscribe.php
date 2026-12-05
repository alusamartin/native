<?php
/**
 * Newsletter signup — double opt-in.
 *
 * A new address is stored as 'pending' and gets one confirmation email; only
 * pressing the link on newsletter-confirm.php sets it to 'active', which is the
 * status campaigns read. Existing active addresses are not mailed again, and a
 * pending address gets one reminder at most every 15 minutes.
 */
include __DIR__ . '/../includes/connect.php';
include __DIR__ . '/../includes/church-functions.php';
include __DIR__ . '/../includes/newsletter.php';
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: ../index.php'); exit;
}
$email = trim($_POST['email'] ?? '');
$name = trim($_POST['name'] ?? '');
$back = trim($_POST['back'] ?? 'index.php');
// Only allow local .php redirects (no open-redirect)
if (!preg_match('/^[a-z0-9\-_]+\.php$/i', $back)) $back = 'index.php';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../' . $back . '?subscribed=invalid'); exit;
}
$name = mb_substr($name, 0, 120);

try {
    $stmt = $db->prepare("SELECT id, email, name, status, token, confirm_token, confirm_sent_at
        FROM newsletter_subscribers WHERE email=:e LIMIT 1");
    $stmt->execute([':e' => $email]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && strtolower((string) $row['status']) === 'active') {
        // Already on the list: no mail, and no clue about who is subscribed.
        header('Location: ../' . $back . '?subscribed=already'); exit;
    }

    if ($row) {
        // A pending signup: resend only when the last request is old enough,
        // so submitting the form repeatedly cannot flood the inbox.
        $lastSent = strtotime((string) ($row['confirm_sent_at'] ?? ''));
        $due = $lastSent === false || $lastSent <= time() - 900;
        if ($due) {
            $row['name'] = $name !== '' ? $name : (string) $row['name'];
            if (!newsletter_send_pending_confirmation($db, $row)) {
                header('Location: ../' . $back . '?subscribed=failed'); exit;
            }
        }
        header('Location: ../' . $back . '?subscribed=pending'); exit;
    }

    // A new address: pending with both its private unsubscribe token and the
    // confirmation token, which are separate so one cannot act as the other.
    // confirm_sent_at stays null until the mail is accepted, so a failed
    // first send can be retried immediately.
    $token = bin2hex(random_bytes(32));
    $q = $db->prepare("INSERT INTO newsletter_subscribers
        (email, name, status, token, confirm_token)
        VALUES (:e, :n, 'pending', :u, :c)");
    $q->execute([
        ':e' => $email,
        ':n' => $name,
        ':u' => bin2hex(random_bytes(16)),
        ':c' => $token,
    ]);
    $row = [
        'id' => (int) $db->lastInsertId(),
        'email' => $email,
        'name' => $name,
        'confirm_token' => $token,
    ];
    if (!newsletter_send_pending_confirmation($db, $row)) {
        header('Location: ../' . $back . '?subscribed=failed'); exit;
    }
    header('Location: ../' . $back . '?subscribed=pending');
} catch (Exception $e) {
    header('Location: ../' . $back . '?subscribed=failed');
}
exit;
