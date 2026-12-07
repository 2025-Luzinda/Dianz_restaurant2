<?php
// Dashboard search box (GET) -> sends the query to the right list page
require_once '../includes/config.php';
require_login();
$q = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'foods';
header('Location: ' . ($type === 'orders' ? 'orders.php' : '../pages/foods.php') . '?q=' . urlencode($q));
