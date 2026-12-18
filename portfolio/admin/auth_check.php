<?php
require_once __DIR__ . '/../includes/db.php';
if (empty($_SESSION[PORTFOLIO_ADMIN_KEY])) {
    header('Location: login.php');
    exit;
}
