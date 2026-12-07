<?php
require_once '../includes/config.php';
require_login();


$errors = [];
$edit = ['id' => 0, 'name' => '', 'category' => '', 'price' => '', 'description' => '', 'available' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {          // POST: create / update / delete
    require_staff();
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        try {
            $s = $conn->prepare('DELETE FROM food_items WHERE id = ?');          // DELETE
            $s->bind_param('i', $id);
            $s->execute();
            flash('success', 'Food item deleted.');
        } catch (mysqli_sql_exception $ex) {
            flash('error', 'This item is used by existing orders, so it cannot be deleted. Mark it unavailable instead.');
        }
        header('Location: foods.php'); exit;
    }

    $name  = trim($_POST['name'] ?? '');
    $cat   = trim($_POST['category'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $avail = isset($_POST['available']) ? 1 : 0;
    $edit = ['id' => $id, 'name' => $name, 'category' => $cat, 'price' => $price, 'description' => $desc, 'available' => $avail];

    if ($name === '') $errors[] = 'Name is required.';
    if ($cat === '') $errors[] = 'Category is required.';
    if ($price === '' || !is_numeric($price) || $price <= 0) $errors[] = 'Enter a price greater than 0.';

    if (!$errors) {
        if ($action === 'update' && $id > 0) {
            $s = $conn->prepare('UPDATE food_items SET name=?, category=?, price=?, description=?, available=? WHERE id=?');   // UPDATE
            $s->bind_param('ssdsii', $name, $cat, $price, $desc, $avail, $id);
            $s->execute();
            flash('success', 'Food item updated.');
        } else {
            $s = $conn->prepare('INSERT INTO food_items (name, category, price, description, available) VALUES (?,?,?,?,?)'); // INSERT
            $s->bind_param('ssdsi', $name, $cat, $price, $desc, $avail);
            $s->execute();
            flash('success', 'Food item added.');
        }
        header('Location: foods.php'); exit;
    }
} elseif (is_staff() && isset($_GET['edit'])) {        // GET: load a record into the form
    $s = $conn->prepare('SELECT * FROM food_items WHERE id = ?');
    $s->bind_param('i', $_GET['edit']);
    $s->execute();
    if ($row = $s->get_result()->fetch_assoc()) $edit = $row;
}

// READ + search (GET)
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = "%$q%";
    $s = $conn->prepare('SELECT * FROM food_items WHERE name LIKE ? OR category LIKE ? OR description LIKE ? ORDER BY category, name');
    $s->bind_param('sss', $like, $like, $like);
    $s->execute();
    $items = $s->get_result();
} else {
    $items = $conn->query('SELECT * FROM food_items ORDER BY category, name');
}

$title = 'Food items';
require '../includes/header.php';
?>
<h1>Food items</h1>
<p class="sub"><b>Menu items and their prices.</b></p>
<style>
  
/* Container using Flexbox */
.cards-container {
  display: flex;
  flex-wrap: wrap;
  gap: 24px;
  justify-content: center;
  padding: 20px;
}

/* css cards*/ 
.card1 {
  position: relative;
  width: 300px;
  height: 200px;
  background-color: #f2f2f2;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  perspective: 1000px;
  box-shadow: 0 0 0 5px #ffffff80;
  transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.card1 svg {
  width: 48px;
  fill: #333;
  transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.card1:hover {
  transform: scale(1.05);
  box-shadow: 0 8px 16px rgba(255, 255, 255, 0.2);
}

.card__content {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  padding: 20px;
  box-sizing: border-box;
  background-color: #f2f2f2;
  transform: rotateX(-90deg);
  transform-origin: bottom;
  transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.card1:hover .card__content {
  transform: rotateX(0deg);
}

.card__title {
  margin: 0;
  font-size: 24px;
  color: #333;
  font-weight: 700;
}

.card1:hover svg {
  scale: 0;
}

.card__description {
  margin: 10px 0 0;
  font-size: 14px;
  color: #777;
  line-height: 1.4;
}

</style>
<h1>DIANZ RESTAURANT</h1>
<p class="sub"><b>Welcome, </b><?= e($_SESSION['full_name']) ?>. <?= is_staff() ?'Manage the menu and keep orders moving for the smooth run of DIANZ RESTAURANT' :'Good to see you. Take a look at today’s dishes and place your order whenever you’re ready.' ?></p>

<div class="cards-container">
 
<div class="card1">
    <img src="../assets/images/dianz11.jpg" class="d-block w-100" alt="Food Image">
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M20 5H4V19L13.2923 9.70649C13.6828 9.31595 14.3159 9.31591 14.7065 9.70641L20 15.0104V5ZM2 3.9934C2 3.44476 2.45531 3 2.9918 3H21.0082C21.556 3 22 3.44495 22 3.9934V20.0066C22 20.5552 21.5447 21 21.0082 21H2.9918C2.44405 21 2 20.5551 2 20.0066V3.9934ZM8 11C6.89543 11 6 10.1046 6 9C6 7.89543 6.89543 7 8 7C9.10457 7 10 7.89543 10 9C10 10.1046 9.10457 11 8 11Z"></path></svg>
  <div class="card__content">
     <h2 class="card__description">DIANZ RESTAURANT</h2>
    <p class="card__description"><b>We can offer you all kinds of Creamy Scoop for you to enjoy yourself</b></p>
  </div>
</div>

<div class="card1">
    <img src="../assets/images/dianz7.jpg" class="d-block w-100" alt="Food Image">
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M20 5H4V19L13.2923 9.70649C13.6828 9.31595 14.3159 9.31591 14.7065 9.70641L20 15.0104V5ZM2 3.9934C2 3.44476 2.45531 3 2.9918 3H21.0082C21.556 3 22 3.44495 22 3.9934V20.0066C22 20.5552 21.5447 21 21.0082 21H2.9918C2.44405 21 2 20.5551 2 20.0066V3.9934ZM8 11C6.89543 11 6 10.1046 6 9C6 7.89543 6.89543 7 8 7C9.10457 7 10 7.89543 10 9C10 10.1046 9.10457 11 8 11Z"></path></svg>
  <div class="card__content">
    <h2 class="card__description">DIANZ RESTAURANT</h2>
    <p class="card__description"><b>We can offer you all kinds of food foreign and local for you to enjoy yourself</b></p>
  </div>
</div>

<div class="card1">
    <img src="../assets/images/dianz9.jpg" class="d-block w-100" alt="Food Image">
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M20 5H4V19L13.2923 9.70649C13.6828 9.31595 14.3159 9.31591 14.7065 9.70641L20 15.0104V5ZM2 3.9934C2 3.44476 2.45531 3 2.9918 3H21.0082C21.556 3 22 3.44495 22 3.9934V20.0066C22 20.5552 21.5447 21 21.0082 21H2.9918C2.44405 21 2 20.5551 2 20.0066V3.9934ZM8 11C6.89543 11 6 10.1046 6 9C6 7.89543 6.89543 7 8 7C9.10457 7 10 7.89543 10 9C10 10.1046 9.10457 11 8 11Z"></path></svg>
  <div class="card__content">
     <h2 class="card__description">DIANZ RESTAURANT</h2>
    <p class="card__description"><b>We can offer you all kinds of refreshments for you to enjoy yourself</b></p>
  </div>
</div>


</div>

<?php if (is_staff()): ?>
<div class="card" id="form">
  <h2><?= $edit['id'] ? 'Edit food item' : 'Add new food item' ?></h2>
  <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" action="foods.php" onsubmit="return checkFood(this)">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $edit['id'] ? 'update' : 'create' ?>">
    <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="form-grid">
      <div class="input-group"><label>Name</label><input type="text" name="name" value="<?= e($edit['name']) ?>" required></div>
      <div class="input-group"><label>Category</label><input type="text" name="category" list="cats" value="<?= e($edit['category']) ?>" required>
        <datalist id="cats"><option>Main</option><option>Snacks</option><option>Drinks</option><option>Dessert</option></datalist></div>
      <div class="input-group"><label>Price (UGX)</label><input type="number" name="price" min="1" step="any" value="<?= e($edit['price']) ?>" required></div>
      <div class="input-group"><label>Description</label><input type="text" name="description" value="<?= e($edit['description']) ?>"></div>
      <label class="check"><input type="checkbox" name="available" <?= $edit['available'] ? 'checked' : '' ?>> Available today</label>
    </div>
    <p style="margin-top:16px">
      <button class="btn" type="submit"><?= $edit['id'] ? 'Save changes' : 'Add food item' ?></button>
      <?php if ($edit['id']): ?><a class="btn alt" href="foods.php">Cancel</a><?php endif; ?>
    </p>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <form method="get" action="foods.php" class="searchbar">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search food items">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn alt" href="foods.php">Clear</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table>
    <tr><th>#</th><th>Name</th><th>Category</th><th>Price</th><th>Description</th><th>Status</th><th>Actions</th></tr>
    <?php if ($items->num_rows === 0): ?><tr><td colspan="7" class="empty">No food items found.</td></tr><?php endif; ?>
    <?php while ($f = $items->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$f['id'] ?></td>
      <td><?= e($f['name']) ?></td>
      <td><?= e($f['category']) ?></td>
      <td><?= money($f['price']) ?></td>
      <td><?= e($f['description']) ?></td>
      <td><span class="badge"><?= $f['available'] ? 'Available' : 'Unavailable' ?></span></td>
      <td class="act">
        <?php if ($f['available']): ?><a class="btn small" href="orders.php?food=<?= (int)$f['id'] ?>#form">Order</a><?php endif; ?>
        <?php if (is_staff()): ?>
          <a class="btn small alt" href="foods.php?edit=<?= (int)$f['id'] ?>#form">Edit</a>
          <form method="post" action="foods.php" onsubmit="return confirm('Delete this food item?')">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
            <button class="btn small danger" type="submit">Delete</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>
  </div>
</div>
<script>
function checkFood(f) {
  if (!f.name.value.trim() || !f.category.value.trim() || !(parseFloat(f.price.value) > 0)) {
    alert('Please enter a name, category and a price greater than 0.'); return false;
  }
  return true;
}
</script>
<?php require '../includes/footer.php'; ?>
