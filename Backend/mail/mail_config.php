<?php
/* ===== Email settings - EDIT THESE ===== */
define('MAIL_ENABLED', true);          // set false to switch emails off
define('MAIL_METHOD',  'emailjs');     // 'emailjs' | 'phpmailer' | 'mail'

/* ---- EmailJS (emailjs.com) - copy these from your EmailJS dashboard ---- */
define('EMAILJS_SERVICE_ID',  'service_bbqo0kn');   // Email Services -> your service
define('EMAILJS_TEMPLATE_ID', 'template_uhx8eld');  // Email Templates -> the ONE template (see instructions)
define('EMAILJS_PUBLIC_KEY',  'tZG5nJqjcExCVhkDC');  // Account -> General -> Public Key
define('EMAILJS_PRIVATE_KEY', '52aV6IP369jBqhRoQGnCN'); // Account -> Security -> Private Key (keep secret!)

/* ---- only used for the other two methods ---- */
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USER', 'yourgmail@gmail.com');
define('MAIL_PASS', 'xxxx xxxx xxxx xxxx');
define('MAIL_FROM', 'yourgmail@gmail.com');
define('MAIL_FROM_NAME', 'Savouré');

// Link shown in the "declined" email
define('APP_URL', 'http://localhost/Software-project/Frontend/customer/Reservation.php');
