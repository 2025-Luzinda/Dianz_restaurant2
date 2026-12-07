<?php
require_once '../includes/config.php';
require_login();
$title = 'Dashboard';

$foods = $conn->query('SELECT COUNT(*) c FROM food_items')->fetch_assoc()['c'];
if (is_staff()) {
    $orders  = $conn->query('SELECT COUNT(*) c FROM orders')->fetch_assoc()['c'];
    $pending = $conn->query("SELECT COUNT(*) c FROM orders WHERE status='Pending'")->fetch_assoc()['c'];
    $revenue = $conn->query("SELECT COALESCE(SUM(total),0) c FROM orders WHERE status<>'Cancelled'")->fetch_assoc()['c'];
} else {
    $s = $conn->prepare('SELECT COUNT(*) c, COALESCE(SUM(CASE WHEN status="Pending" THEN 1 ELSE 0 END),0) p FROM orders WHERE user_id=?');
    $s->bind_param('i', $_SESSION['user_id']);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $orders = $r['c']; $pending = $r['p'];
}
require '../includes/header.php';
?>

<h1>DIANZ RESTAURANT</h1>
<p class="sub"><b>Welcome, </b><?= e($_SESSION['full_name']) ?>. <?= is_staff() ? 'Manage the menu and keep orders moving for the smooth run of DIANZ RESTAURANT' : 'Good to see you. Take a look at today’s dishes and place your order whenever you’re ready.' ?></p>

<div class="stats">
  <div class="stat"><b><?= (int)$foods ?></b><span>Food items on the menu</span></div>
  <div class="stat"><b><?= (int)$orders ?></b><span><?= is_staff() ? 'Total orders' : 'Your orders' ?></span></div>
  <div class="stat"><b><?= (int)$pending ?></b><span>Pending orders</span></div>
  <?php if (is_staff()): ?><div class="stat"><b><?= money($revenue) ?></b><span>Amount</span></div><?php endif; ?>
</div>

<div class="card">
  <h2>Search records</h2>
  <form method="get" action="/search.php" class="searchbar">
    <input type="text" name="q" placeholder="Search by name, category, customer or status" required>
    <select name="type"><option value="foods">Food items</option><option value="orders">Orders</option></select>
    <button class="btn" type="submit">Search</button>
  </form>
</div>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.1/dist/css/bootstrap.min.css" rel="stylesheet" 
integrity="sha384-B/GM4XqrwHnWXNOWMbloTmrYXZg10cakYGmpfsR/bbzQ6JAJI4ihuyADKLnBgrCe" crossorigin="anonymous">
<div id="carouselExampleInterval" class="carousel slide" data-bs-autoplay="true">
  <div class="carousel-inner rounded-5">
    <div class="carousel-item active" data-bs-interval="2000">
      <img src="../assets/images/dianz6.jpg" class="d-block w-100" alt="Food Image">
    </div>
    <div class="carousel-item" data-bs-interval="4000">
    <img src="../assets/images/dianz.jpg" class="d-block w-100" alt="Food Image">
    </div>
    <div class="carousel-item" data-bs-interval="4000">
      <img src="../assets/images/dianz2.jpg" class="d-block w-100" alt="Food Image">
    </div>
    <div class="carousel-item" data-bs-interval="4000">
    <img src="../assets/images/dianz11.jpg" class="d-block w-100" alt="Food Image">
    </div>
    <div class="carousel-item" data-bs-interval="4000">
      <img src="../assets/images/dianz8.jpg" class="d-block w-100" alt="Food Image">
    </div>
    <div class="carousel-item" data-bs-interval="4000">
    <img src="../assets/images/dianz7.jpg" class="d-block w-100" alt="Food Image">
    </div>
    <div class="carousel-item" data-bs-interval="6000">
    <img src="../assets/images/dianz5.jpg" class="d-block w-100" alt="Food Image">
    </div>
  </div>
  <div class="d-flex justify-content-between align-items-center mt-3">
    <div class="carousel-indicators">
      <button type="button" data-bs-target="#carouselExampleInterval" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
      <button type="button" data-bs-target="#carouselExampleInterval" data-bs-slide-to="1" aria-label="Slide 2"></button>
      <button type="button" data-bs-target="#carouselExampleInterval" data-bs-slide-to="2" aria-label="Slide 3"></button>
    </div>
    <button class="btn-icon btn-sm carousel-control-play-pause" type="button" data-bs-target="#carouselExampleInterval" aria-label="Pause" data-bs-pause-label="Pause" data-bs-play-label="Play">
      <span class="carousel-icon-pause" aria-hidden="true"></span>
      <span class="carousel-icon-play" aria-hidden="true"></span>
    </button>
  </div>
</div>
<script type="module" src="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.1/dist/js/bootstrap.bundle.min.js" 
integrity="sha384-1a/pXj49ZQ1aHEmrJ+gMw1otqoVsYwlEnlD8mIfY2TV03r20Y0CN7uqx1tQogjPL" crossorigin="anonymous"></script>

<div class="card">
  <h2>What would you like to do?</h2>
  <div class="actions">
    <?php if (is_staff()): ?><a class="action" href="foods.php#form"><b>Add new food item</b><small>Create a menu record with a price</small></a><?php endif; ?>
    <a class="action" href="foods.php"><b>View all food items</b><small>See the full menu</small></a>
    <a class="action" href="orders.php#form"><b>Add new order</b><small>Record an order</small></a>
    <a class="action" href="orders.php"><b>View all orders</b><small><?= is_staff() ? 'Update status or remove orders' : 'Track your orders' ?></small></a>
  </div>
</div>
<?php require '../includes/footer.php'; ?>
