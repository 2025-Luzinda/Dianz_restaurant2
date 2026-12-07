<?php $page = basename($_SERVER['PHP_SELF']); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'Dashboard') ?> - DIANZ RESTAURANT</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="app">
<nav class="topbar">
  <div class="brand"><img src="../assets/images/Restaurant Logo.png" alt="" onerror="this.style.display='none'"> DIANZ RESTAURANT</div>
  <div class="links">
    <a href="../pages/dashboard.php" class="<?= $page==='includes/dashboard.php'?'on':'' ?>">Dashboard</a>
     <a href="../pages/menu.php" class="<?= $page==='pages/menu.php'?'on':'' ?>">Menu</a>
    <a href="../pages/foods.php" class="<?= $page==='pages/foods.php'?'on':'' ?>">Food items</a>
    <a href="../pages/orders.php" class="<?= $page==='pages/orders.php'?'on':'' ?>">Orders</a>
  </div>
  <div class="who"><?= e($_SESSION['full_name']) ?> (<?= e($_SESSION['role']) ?>)
    <a class="logout" href="../logout.php">Logout</a></div>
</nav>
<main class="wrap">
<?php show_flash(); ?>
