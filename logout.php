<?php

require_once __DIR__ . '/includes/auth.php';

startSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isCsrfValid()) {
    redirect('index.php');
}

logoutUser();
redirect('login.php');
