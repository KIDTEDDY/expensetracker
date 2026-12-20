<?php

require_once __DIR__ . '/../app/config/config.php';

if (!empty($_SESSION['user_id'])) {
    redirect(BASE_URL . '/dashboard/index.php');
}

redirect(BASE_URL . '/auth/login.php');
