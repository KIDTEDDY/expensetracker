
<?php

require_once __DIR__ . '/../config/config.php';

// Check whether user is authenticated
function requireLogin()
{
    if (empty($_SESSION['user_id'])) {
        redirect(BASE_URL . '/auth/login.php');
    }
}

// Prevent logged-in users from opening guest pages
function guestOnly()
{
    if (!empty($_SESSION['user_id'])) {
        redirect(BASE_URL . '/dashboard/index.php');
    }
}
