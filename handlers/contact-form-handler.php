<?php
/**
 * Contact / visit form handler.
 * CSRF-protected, validated, stores every submission in contact_messages so a
 * message is never lost when @mail() is unavailable, then redirects with a
 * normal header() instead of a JavaScript alert.
 */
include __DIR__ . '/../includes/connect.php';
include_once __DIR__ . '/../includes/church-functions.php'; // ensures contact_messages exists

$formType = (isset($_POST['form']) && $_POST['form'] === 'visit') ? 'visit' : 'contact';
$redirectUrl = ($formType === 'visit') ? '../plan-your-visit.php' : '../contact.php';

/** Redirect back with ?success=1 or ?error=1 and stop. */
function contact_form_redirect($url, $status)
{
    header('Location: ' . $url . '?' . $status . '=1');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    contact_form_redirect($redirectUrl, 'error');
}

$name      = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
$emailAddr = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 150);
$message   = mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 5000);
$phone     = mb_substr(trim((string) ($_POST['phone'] ?? '')), 0, 40);
$service   = mb_substr(trim((string) ($_POST['service'] ?? '')), 0, 100);
$visitDate = mb_substr(trim((string) ($_POST['visit_date'] ?? '')), 0, 20);
$howMany   = mb_substr(trim((string) ($_POST['how_many'] ?? '')), 0, 20);

$subjectLabels = [
    'general' => 'General Inquiry',
    'prayer'  => 'Prayer Request',
    'visit'   => 'Plan a Visit',
    'giving'  => 'Giving / Support',
    'other'   => 'Other',
];
$subjectKey = trim((string) ($_POST['subject'] ?? ''));
if ($formType === 'visit') {
    $subjectLabel = 'Plan a Visit';
} else {
    $subjectLabel = $subjectLabels[$subjectKey] ?? 'General Inquiry';
}

$errors = [];
if ($name === '' || $emailAddr === '' || $message === '') {
    $errors[] = 'All required fields must be filled in.';
}
if (!filter_var($emailAddr, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

if ($errors) {
    contact_form_redirect($redirectUrl, 'error');
}

// Settings for the notification email.
$myemail  = 'info@gracefellowship.co.ke';
$siteName = 'Grace Fellowship Church Kenya';
try {
    $settingsStmt = $db->prepare("SELECT email, site_name FROM settings LIMIT 1");
    $settingsStmt->execute();
    if ($settings = $settingsStmt->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($settings['email'])) {
            $myemail = $settings['email'];
        }
        if (!empty($settings['site_name'])) {
            $siteName = $settings['site_name'];
        }
    }
} catch (Exception $e) {
    // Defaults above are fine.
}

// 1. Persist first — the inbox is the source of truth.
$stored = false;
try {
    $insert = $db->prepare("INSERT INTO contact_messages
        (form_type, name, email, phone, subject, service, visit_date, guests, message, status)
        VALUES (:form_type, :name, :email, :phone, :subject, :service, :visit_date, :guests, :message, 'new')");
    $insert->execute([
        ':form_type'  => $formType,
        ':name'       => $name,
        ':email'      => $emailAddr,
        ':phone'      => $phone,
        ':subject'    => $subjectLabel,
        ':service'    => $service,
        ':visit_date' => $visitDate,
        ':guests'     => $howMany,
        ':message'    => $message,
    ]);
    $stored = true;
} catch (Exception $e) {
    // Fall through to email; the visitor still gets a success message if it goes out.
}

// 2. Email a copy to the church office.
$safeEmail = filter_var($emailAddr, FILTER_SANITIZE_EMAIL);
$safeName  = str_replace(["\r", "\n"], ' ', $name);
$mailSubject = ($formType === 'visit')
    ? "New visit request: $safeName"
    : "Contact form submission: $safeName";

$body = "You have received a new message from $siteName.\n\n"
    . "Name: $name\n"
    . "Email: $emailAddr\n"
    . "Phone: $phone\n"
    . "Subject: $subjectLabel\n";
if ($formType === 'visit') {
    $body .= "Preferred Service: " . ($service !== '' ? $service : 'Not specified') . "\n"
        . "Preferred Date: " . ($visitDate !== '' ? $visitDate : 'Not specified') . "\n"
        . "Number Visiting: " . ($howMany !== '' ? $howMany : 'Not specified') . "\n";
}
$body .= "\nMessage:\n$message";

$headers = "From: " . $safeEmail . "\r\n";
$headers .= "Reply-To: " . $safeEmail . "\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$mailed = false;
try {
    $mailed = @mail($myemail, $mailSubject, $body, $headers);
} catch (Exception $e) {
    $mailed = false;
}

// Success if the message reached at least one destination.
contact_form_redirect($redirectUrl, ($stored || $mailed) ? 'success' : 'error');
