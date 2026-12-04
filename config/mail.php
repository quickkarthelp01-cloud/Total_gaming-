<?php
// config/mail.php – PHPMailer SMTP Configuration
// Install PHPMailer: composer require phpmailer/phpmailer

define('MAIL_HOST', 'smtp.gmail.com');        // SMTP server
define('MAIL_PORT', 587);                      // 587 for TLS, 465 for SSL
define('MAIL_SECURE', 'tls');                  // 'tls' or 'ssl'
define('MAIL_USERNAME', 'your@gmail.com');     // Replace with your email
define('MAIL_PASSWORD', 'your_app_password');  // Replace with your app password
define('MAIL_FROM', 'noreply@totalgamingesports.com');
define('MAIL_FROM_NAME', 'Total Gaming Esports');
define('MAIL_REPLY_TO', 'contact@totalgamingesports.com');
define('MAIL_ADMIN', 'admin@totalgamingesports.com'); // Where contact form emails go
define('MAIL_DEBUG', 0); // 0=off, 2=debug
