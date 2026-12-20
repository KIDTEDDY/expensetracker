
<?php

// Start secure session configuration

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/expensetracker/',
        'secure' => false, // Local HTTP development
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}
