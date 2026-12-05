<?php
/**
 * Plan Your Visit — legacy endpoint.
 *
 * The visit form on plan-your-visit.php posts to contact-form-handler.php.
 * This file used to keep its own copy of that logic, which only sent an email:
 * a visit request was lost whenever mail delivery failed and never appeared in
 * the admin inbox. It now hands the submission to the one shared handler so a
 * visit request is always stored in contact_messages as well as emailed.
 */
$_POST['form'] = 'visit';
require __DIR__ . '/contact-form-handler.php';
