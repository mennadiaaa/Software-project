<?php
/* http://localhost/Software-project/Backend/mail/test_mail.php?to=your@email.com
   DELETE this file when emails work. */
require_once __DIR__ . '/mailer.php';
header('Content-Type: text/plain; charset=utf-8');

$to = $_GET['to'] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { exit("Add ?to=your@email.com to the address\n"); }

[$ok, $msg] = mail_transport($to, 'Test', 'Savoure test email', '<h2>It works!</h2><p>Your email settings are correct.</p>');
echo $ok ? "SENT OK - check the inbox (and spam) of $to\n" : "FAILED: $msg\n";
