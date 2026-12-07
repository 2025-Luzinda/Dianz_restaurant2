<?php
require_once '../includes/config.php';
require_login();

$errors  = [];
$success = '';

// Handle quick order from the menu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    csrf_check();

    $food_id  = (int)($_POST['food_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    $table_no = trim($_POST['table_no'] ?? '');
    $uid      = (int)$_SESSION['user_id'];

    if ($food_id <= 0) {
        $errors[] = 'Please select a valid food item.';
    }
    if ($quantity < 1 || $quantity > 100) {
        $errors[] = 'Quantity must be between 1 and 100.';
    }
    if ($table_no === '') {
        $errors[] = 'Enter a table number or "Takeaway".';
    }

    if (!$errors) {
        $stmt = $conn->prepare('SELECT id, name, price, available FROM food_items WHERE id = ?');
        $stmt->bind_param('i', $food_id);
        $stmt->execute();
        $food = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$food) {
            $errors[] = 'Food item not found.';
        } elseif (!(int)$food['available']) {
            $errors[] = 'This item is currently unavailable.';
        } else {
            $total = $food['price'] * $quantity;

            $stmt = $conn->prepare(
                'INSERT INTO orders (user_id, food_id, quantity, total, table_no, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $status = 'Pending';
            $stmt->bind_param('iiidss', $uid, $food_id, $quantity, $total, $table_no, $status);

            if ($stmt->execute()) {
                flash('success', 'Order placed for "' . $food['name'] . '". Total: ' . money($total));
                header('Location: menu.php');
                exit;
            } else {
                $errors[] = 'Failed to place order. Please try again.';
            }
            $stmt->close();
        }
    }
}

// Filters
$cat = trim($_GET['cat'] ?? '');
$q   = trim($_GET['q'] ?? '');

// Categories for the chip filters
$cats_result = $conn->query('SELECT DISTINCT category FROM food_items WHERE available = 1 ORDER BY category');

// Build the dish list
$sql    = 'SELECT * FROM food_items WHERE available = 1';
$types  = '';
$params = [];

if ($cat !== '') {
    $sql   .= ' AND category = ?';
    $types .= 's';
    $params[] = $cat;
}
if ($q !== '') {
    $sql   .= ' AND (name LIKE ? OR description LIKE ? OR category LIKE ?)';
    $types .= 'sss';
    $like   = "%$q%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY category, name';

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$dishes = $stmt->get_result();

$title = 'Menu';
require '../includes/header.php';
?>

<style>
  /* Menu-specific styles – works with the shared site CSS */
  .chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 20px;
  }
  .chip {
    display: inline-block;
    padding: 8px 16px;
    background: #f5ebe0;
    color: #5c3a2e;
    border-radius: 20px;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.2s;
    border: 1px solid #e0cbb8;
  }
  .chip:hover,
  .chip.on {
    background: #a52a2a;
    color: #f9e8d0;
    border-color: #a52a2a;
  }
  .menu-search {
    display: flex;
    gap: 10px;
    margin-bottom: 24px;
    flex-wrap: wrap;
  }
  .menu-search input[type="text"] {
    flex: 1;
    min-width: 200px;
    padding: 11px 14px;
    border: 1.5px solid #e0cbb8;
    border-radius: 8px;
    font-size: 0.95rem;
  }
  .menu-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
  }
  .dish {
    background: #fffaf5;
    border: 1px solid #e8d5c4;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    transition: transform 0.2s, box-shadow 0.2s;
    display: flex;
    flex-direction: column;
  }
  .dish:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.12);
  }
  .dish .pic {
    width: 100%;
    height: 180px;
    object-fit: cover;
    display: block;
    background: #f5ebe0;
  }
  .dish .nopic {
    width: 100%;
    height: 180px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #f5ebe0, #e8d5c4);
    font-size: 3.5rem;
  }
  .dish .body {
    padding: 16px;
    flex: 1;
    display: flex;
    flex-direction: column;
  }
  .dish .cat {
    font-size: 0.75rem;
    font-weight: 600;
    color: #a52a2a;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
  }
  .dish h3 {
    font-size: 1.15rem;
    color: #2c1810;
    margin: 0 0 6px;
  }
  .dish .desc {
    font-size: 0.88rem;
    color: #6b4c3b;
    margin-bottom: 10px;
    flex: 1;
  }
  .dish .price {
    font-size: 1.2rem;
    font-weight: 700;
    color: #7a1f1f;
    margin-bottom: 12px;
  }
  .orderbox {
    background: #fdf8f3;
    border: 1px solid #e8d5c4;
    border-radius: 8px;
    padding: 12px;
    margin-top: 8px;
  }
  .orderbox label {
    display: block;
    font-size: 0.8rem;
    font-weight: 600;
    color: #5c3a2e;
    margin-bottom: 4px;
  }
  .orderbox input {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #e0cbb8;
    border-radius: 6px;
    margin-bottom: 10px;
    font-size: 0.9rem;
    box-sizing: border-box;
  }
  details summary {
    list-style: none;
    cursor: pointer;
  }
  details summary::-webkit-details-marker { display: none; }
</style>

<h1>Our Menu</h1>
<p class="sub">
  <?= is_staff()
    ? 'This is what customers see. Manage items from the Food items page.'
    : 'You can look into our menu and place your order directly from here.' ?>
</p>

<?php foreach ($errors as $er): ?>
  <div class="alert error"><?= e($er) ?></div>
<?php endforeach; ?>

<!-- Category chips -->
<div class="chips">
  <a class="chip <?= $cat === '' ? 'on' : '' ?>"
     href="menu.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">All</a>
  <?php while ($c = $cats_result->fetch_assoc()): ?>
    <a class="chip <?= $cat === $c['category'] ? 'on' : '' ?>"
       href="menu.php?cat=<?= urlencode($c['category']) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">
      <?= e($c['category']) ?>
    </a>
  <?php endwhile; ?>
</div>

<!-- Search -->
<form method="get" action="menu.php" class="menu-search">
  <?php if ($cat !== ''): ?>
    <input type="hidden" name="cat" value="<?= e($cat) ?>">
  <?php endif; ?>
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search your favourite dish">
  <button class="btn" type="submit">Search</button>
  <?php if ($q !== '' || $cat !== ''): ?>
    <a class="btn alt" href="menu.php">Clear</a>
  <?php endif; ?>
  <?php if (is_staff()): ?>
    <a class="btn alt" href="foods.php#form">+ Add Food</a>
  <?php endif; ?>
</form>
<?php
$images = [
    'Passion Fruit Juice' => 'juice.jpg',
    'Rolex'          => 'rolex.jpg',
    'Chicken Luwombo'      => 'chicken.jpg',
    'Matooke & Beef Stew'      => 'matooke.jpg',
    'Chips & Chicken'      => 'chips.jpg',
    'Tea'      => 'tea.jpg',
    'Burger'      => 'buger.jpg',
    'Icecream'      => 'icecream.jpg',
    'Fried Fish'      => 'fried fish.jpg',

    // add more lines like this, one per dish
];
?>

<!-- Menu Grid -->
<div class="menu-grid">
  <?php if ($dishes->num_rows === 0): ?>
    <div style="grid-column:1/-1; text-align:center; padding:40px; color:#6b4c3b;">
      <div style="font-size:3rem; margin-bottom:12px;">🍽️</div>
      <p>No dishes found.</p>
    </div>
  <?php endif; ?>

  <?php while ($d = $dishes->fetch_assoc()): ?>
    <div class="dish">
                <?php $pic = $images[$d['name']] ?? ''; ?>
      <?php if ($pic !== ''): ?>
      <img class="pic" src="../assets/images/<?= e($pic) ?>"
       alt="<?= e($d['name']) ?>" loading="lazy">
      <?php else: ?>
    <div class="nopic">🍽️</div>
        <?php endif; ?>

      <div class="body">
        <span class="cat"><?= e($d['category']) ?></span>
        <h3><?= e($d['name']) ?></h3>
        <p class="desc"><?= e($d['description'] ?? '') ?></p>
        <span class="price"><?= money($d['price']) ?></span>

        <?php if (is_staff()): ?>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn small alt" href="foods.php?edit=<?= (int)$d['id'] ?>#form">Edit</a>
            <a class="btn small" href="orders.php?food=<?= (int)$d['id'] ?>#form">Take Order</a>
          </div>
        <?php else: ?>
          <!-- Customer order form -->
          <details>
            <summary class="btn small" style="width:100%; text-align:center;">Order this</summary>
            <form class="orderbox" method="post" action="menu.php">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="place_order" value="1">
              <input type="hidden" name="food_id" value="<?= (int)$d['id'] ?>">

              <label>Quantity</label>
              <input type="number" name="quantity" min="1" max="100" value="1" required>

              <label>Table / Takeaway</label>
              <input type="text" name="table_no" placeholder="e.g. Table  or Takeaway" required>

              <button class="btn small" type="submit" style="width:100%; margin-top:4px;">
                Place Order
              </button>
            </form>
          </details>
        <?php endif; ?>
      </div>
    </div>
  <?php endwhile; ?>
</div>

<?php require '../includes/footer.php'; ?>