<?php
/**
 * Copy this file to config/config.local.php for local Gmail SMTP or custom MySQL credentials.
 * config/config.local.php is gitignored so your credentials are never pushed to GitHub.
 */

define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-gmail@gmail.com');
define('SMTP_PASSWORD', 'your-16-char-google-app-password');
define('SMTP_FROM_EMAIL', 'your-gmail@gmail.com');
define('SMTP_FROM_NAME', 'Esprutingkle Beach Cafe');
define('DEV_MAIL_PREVIEW', false);
