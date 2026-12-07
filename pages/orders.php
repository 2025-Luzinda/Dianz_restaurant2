<?php
require_once '../includes/config.php';
require_login();

$me = (int)$_SESSION['user_id'];
$statuses = ['Pending', 'Preparing', 'Served', 'Cancelled'];
$errors = [];
$edit = ['id' => 0, 'user_id' => $me, 'food_id' => (int)($_GET['food'] ?? 0), 'quantity' => 1, 'table_no' => '', 'status' => 'Pending'];

// Staff can touch any order; customers only their own Pending orders
function can_change($o) {
    if (is_staff()) return true;
    return (int)$o['user_id'] === (int)$_SESSION['user_id'] && $o['status'] === 'Pending';
}
function load_order($conn, $id) {
    $s = $conn->prepare('SELECT * FROM orders WHERE id = ?');
    $s->bind_param('i', $id);
    $s->execute();
    return $s->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {          // POST: create / update / delete
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $o = load_order($conn, $id);
        if ($o && can_change($o)) {
            $s = $conn->prepare('DELETE FROM orders WHERE id = ?');              // DELETE
            $s->bind_param('i', $id);
            $s->execute();
            flash('success', 'Order deleted.');
        } else {
            flash('error', 'You cannot delete that order.');
        }
        header('Location: orders.php'); exit;
    }

    $food = (int)($_POST['food_id'] ?? 0);
    $qty  = (int)($_POST['quantity'] ?? 0);
    $table = trim($_POST['table_no'] ?? '');
    $uid  = is_staff() ? (int)($_POST['user_id'] ?? 0) : $me;
    $status = is_staff() ? ($_POST['status'] ?? 'Pending') : 'Pending';
    $edit = ['id' => $id, 'user_id' => $uid, 'food_id' => $food, 'quantity' => $qty, 'table_no' => $table, 'status' => $status];

    if ($food <= 0) $errors[] = 'Choose a food item.';
    if ($qty < 1 || $qty > 100) $errors[] = 'Quantity must be between 1 and 100.';
    if ($table === '') $errors[] = 'Enter a table number or "Takeaway".';
    if ($uid <= 0) $errors[] = 'Choose a customer.';
    if (!in_array($status, $statuses, true)) $errors[] = 'Invalid status.';

    $price = null;
    if (!$errors) {
        $s = $conn->prepare('SELECT price FROM food_items WHERE id = ?');
        $s->bind_param('i', $food);
        $s->execute();
        $p = $s->get_result()->fetch_assoc();
        if (!$p) $errors[] = 'That food item does not exist.'; else $price = $p['price'];
    }

    if (!$errors) {
        $total = $price * $qty;
        if ($action === 'update' && $id > 0) {
            $o = load_order($conn, $id);
            if (!$o || !can_change($o)) { flash('error', 'You cannot edit that order.'); header('Location: orders.php'); exit; }
            if (is_staff()) {
                $s = $conn->prepare('UPDATE orders SET user_id=?, food_id=?, quantity=?, total=?, table_no=?, status=? WHERE id=?');   // UPDATE
                $s->bind_param('iiidssi', $uid, $food, $qty, $total, $table, $status, $id);
            } else {
                $s = $conn->prepare('UPDATE orders SET food_id=?, quantity=?, total=?, table_no=? WHERE id=?');
                $s->bind_param('iidsi', $food, $qty, $total, $table, $id);
            }
            $s->execute();
            flash('success', 'Order updated.');
        } else {
            $s = $conn->prepare('INSERT INTO orders (user_id, food_id, quantity, total, table_no, status) VALUES (?,?,?,?,?,?)');   // INSERT
            $s->bind_param('iiidss', $uid, $food, $qty, $total, $table, $status);
            $s->execute();
            flash('success', 'Order placed. Total: ' . money($total));
        }
        header('Location: orders.php'); exit;
    }
} elseif (isset($_GET['edit'])) {                      // GET: load order into form
    $o = load_order($conn, (int)$_GET['edit']);
    if ($o && can_change($o)) $edit = $o;
}

// Dropdown data
$foodList = $conn->query('SELECT id, name, price, available FROM food_items WHERE available=1 OR id=' . (int)$edit['food_id'] . ' ORDER BY name');
$customers = is_staff() ? $conn->query("SELECT id, full_name FROM users WHERE role='customer' ORDER BY full_name") : null;

// READ + search (GET)
$sql = 'SELECT o.*, u.full_name, f.name AS food_name FROM orders o
        JOIN users u ON u.id = o.user_id JOIN food_items f ON f.id = o.food_id';
$where = []; $types = ''; $params = [];
if (!is_staff()) { $where[] = 'o.user_id = ?'; $types .= 'i'; $params[] = $me; }
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $where[] = '(u.full_name LIKE ? OR f.name LIKE ? OR o.status LIKE ? OR o.table_no LIKE ? OR o.id = ?)';
    $like = "%$q%";
    $types .= 'ssssi'; array_push($params, $like, $like, $like, $like, (int)$q);
}
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY o.created_at DESC, o.id DESC';
$s = $conn->prepare($sql);
if ($params) $s->bind_param($types, ...$params);
$s->execute();
$orders = $s->get_result();

$title = 'Orders';
require '../includes/header.php';
?>
<h1>Orders</h1>
<p class="sub"><?= is_staff() ? 'All customer orders.' : 'Your orders.' ?></p>

<div class="card" id="form">
  <h2><?= $edit['id'] ? 'Edit order #' . (int)$edit['id'] : 'Add new order' ?></h2>
  <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" action="orders.php" onsubmit="return checkOrder(this)">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $edit['id'] ? 'update' : 'create' ?>">
    <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="form-grid">
      <?php if (is_staff()): ?>
      <div class="input-group"><label>Customer</label>
        <select name="user_id" required><option value="">Select customer</option>
        <?php while ($c = $customers->fetch_assoc()): ?>
          <option value="<?= (int)$c['id'] ?>" <?= (int)$edit['user_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['full_name']) ?></option>
        <?php endwhile; ?></select></div>
      <?php endif; ?>
      <div class="input-group"><label>Food item</label>
        <select name="food_id" required><option value="">Select food</option>
        <?php while ($f = $foodList->fetch_assoc()): ?>
          <option value="<?= (int)$f['id'] ?>" <?= (int)$edit['food_id'] === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['name']) ?> - <?= money($f['price']) ?></option>
        <?php endwhile; ?></select></div>
      <div class="input-group"><label>Quantity</label><input type="number" name="quantity" min="1" max="100" value="<?= (int)$edit['quantity'] ?>" required></div>
      <div class="input-group"><label>Table / Takeaway</label><input type="text" name="table_no" value="<?= e($edit['table_no']) ?>" placeholder="e.g. Table or Takeaway" required></div>
      <?php if (is_staff()): ?>
      <div class="input-group"><label>Status</label>
        <select name="status"><?php foreach ($statuses as $st): ?>
          <option <?= $edit['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select></div>
      <?php endif; ?>
    </div>
    <p style="margin-top:16px">
      <button class="btn" type="submit"><?= $edit['id'] ? 'Save changes' : 'Place order' ?></button>
      <?php if ($edit['id']): ?><a class="btn alt" href="orders.php">Cancel</a><?php endif; ?>
    </p>
  </form>
</div>

<div class="card">
  <form method="get" action="orders.php" class="searchbar">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search by customer, food, table, status or order number">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn alt" href="orders.php">Clear</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table>
    <tr><th>#</th><th>Customer</th><th>Food</th><th>Qty</th><th>Total</th><th>Mode <br>(Table/Takeaway)<br></th><th>Status</th><th>Time and Date <br>Placed<br></th><th>Actions</th></tr>
    <?php if ($orders->num_rows === 0): ?><tr><td colspan="9" class="empty">No orders yet. Use the form above to add one.</td></tr><?php endif; ?>
    <?php while ($o = $orders->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$o['id'] ?></td>
      <td><?= e($o['full_name']) ?></td>
      <td><?= e($o['food_name']) ?></td>
      <td><?= (int)$o['quantity'] ?></td>
      <td><?= money($o['total']) ?></td>
      <td><?= e($o['table_no']) ?></td>
      <td><span class="badge <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td>
      <td><?= e(date('d M Y H:i', strtotime($o['created_at']))) ?></td>
      <td class="act">
        <?php if (can_change($o)): ?>
          <a class="btn small alt" href="orders.php?edit=<?= (int)$o['id'] ?>#form">Edit</a>
          <form method="post" action="orders.php" onsubmit="return confirm('Delete this order?')">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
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
function checkOrder(f) {
  if (!f.food_id.value || !(parseInt(f.quantity.value) >= 1) || !f.table_no.value.trim()) {
    alert('Please choose a food item, a quantity of at least 1, and a table or Takeaway.'); return false;
  }
  return true;
}
</script>
<?php require '../includes/footer.php'; ?>
