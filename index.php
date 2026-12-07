<?php
require_once 'includes/config.php';
if (!empty($_SESSION['user_id'])) { header('Location: pages/dashboard.php'); exit; }
$tab = $_SESSION['tab'] ?? 'login';
$old = $_SESSION['old'] ?? ['full_name' => '', 'email' => '', 'role' => ''];
unset($_SESSION['tab']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DIANZ RESTAURANT - Login and Register</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', system-ui, sans-serif;
    }

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #2c1810 0%, #4a1c1c 50%, #1a0f0a 100%);
      padding: 20px;
    }

    .container {
      width: 100%;
      max-width: 420px;
      background: #fffaf5;
      border-radius: 16px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
      overflow: hidden;
      border: 1px solid #e8d5c4;
    }

    .header {
      background: linear-gradient(to right, #7a1f1f, #a52a2a);
      color: #f9e8d0;
      text-align: center;
      padding: 28px 20px 22px;
    }

    .header h1 {
      font-size: 1.7rem;
      font-weight: 600;
      letter-spacing: 0.5px;
    }

    .header p {
      font-size: 0.9rem;
      opacity: 0.9;
      margin-top: 6px;
    }

    .tabs {
      display: flex;
      background: #f5ebe0;
    }

    .tab {
      flex: 1;
      padding: 14px;
      text-align: center;
      font-weight: 600;
      font-size: 1rem;
      color: #5c3a2e;
      cursor: pointer;
      transition: all 0.3s ease;
      border-bottom: 3px solid transparent;
    }

    .tab:hover {
      background: #efe0d0;
      color: #7a1f1f;
    }

    .tab.active {
      background: #fffaf5;
      color: #7a1f1f;
      border-bottom: 3px solid #c9a227;
    }

    .form-container {
      padding: 30px 28px 35px;
    }

    .form {
      display: none;
    }

    .form.active {
      display: block;
      animation: fadeIn 0.35s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .input-group {
      margin-bottom: 18px;
      position: relative;
    }

    .input-group label {
      display: block;
      font-size: 0.85rem;
      font-weight: 600;
      color: #5c3a2e;
      margin-bottom: 6px;
    }

    .input-group input,
    .input-group select {
      width: 100%;
      padding: 12px 14px;
      border: 1.5px solid #e0cbb8;
      border-radius: 8px;
      font-size: 0.95rem;
      background: #fff;
      color: #2c1810;
      transition: all 0.25s ease;
    }

    .input-group input:focus,
    .input-group select:focus {
      outline: none;
      border-color: #a52a2a;
      box-shadow: 0 0 0 3px rgba(165, 42, 42, 0.15);
    }

    .input-group input:hover,
    .input-group select:hover {
      border-color: #c9a227;
    }

    .btn {
      width: 100%;
      padding: 13px;
      margin-top: 8px;
      background: linear-gradient(to right, #7a1f1f, #a52a2a);
      color: #f9e8d0;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      letter-spacing: 0.3px;
    }

    .btn:hover {
      background: linear-gradient(to right, #8b2525, #b83232);
      transform: translateY(-2px);
      box-shadow: 0 6px 18px rgba(122, 31, 31, 0.35);
    }

    .btn:active {
      transform: translateY(0);
    }

    .extra {
      text-align: center;
      margin-top: 18px;
      font-size: 0.88rem;
      color: #6b4c3b;
    }

    .extra a {
      color: #a52a2a;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.2s;
    }

    .extra a:hover {
      color: #7a1f1f;
      text-decoration: underline;
    }

    .alert { padding: 11px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 0.88rem; }
    .alert.success { background: #d9f2dc; color: #1e6b2c; }
    .alert.error { background: #f8d7d4; color: #9a1f17; }
    #staffCodeBox { display: none; }
    .role-note {
      font-size: 0.8rem;
      color: #8a6a55;
      margin-top: -8px;
      margin-bottom: 16px;
    }
    /* LOGO - Spinning + Nice Look */
.logo-spin {
    width: 130px;
    height: 130px;
    object-fit: cover;
    border-radius: 50%; /* makes it round/circle */
    border: 4px solid white;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
    background: white;
    padding: 5px;

    /* SPINNING PART */
    animation: spin 6s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

/* Stop spinning when you hover it */
.logo-spin:hover {
    animation-play-state: paused;
    transform: scale(1.1);
    cursor: pointer;
}
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <img src="assets/images/Restaurant Logo.png" class="logo-spin" alt="DIANZ RESTAURANT logo" width="100" height="100">
      <h1>DIANZ RESTAURANT</h1>
      <p>Login and Register</p>
    </div>

    <div class="tabs">
      <div class="tab <?= $tab === 'login' ? 'active' : '' ?>" onclick="showForm('login')">Login</div>
      <div class="tab <?= $tab === 'register' ? 'active' : '' ?>" onclick="showForm('register')">Register</div>
    </div>

    <div class="form-container">
      <?php show_flash(); ?>

      <!-- LOGIN FORM -->
      <form class="form <?= $tab === 'login' ? 'active' : '' ?>" id="loginForm" method="post" action="auth/auth.php">
        <input type="hidden" name="action" value="login">
        <div class="input-group">
          <label for="loginEmail">Email</label>
          <input type="email" id="loginEmail" name="email" placeholder="luzinda@gmail.com" required>
        </div>
        <div class="input-group">
          <label for="loginPassword">Password</label>
          <input type="password" id="loginPassword" name="password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
        </div>
        <button type="submit" class="btn">Sign In</button>
      </form>

      <!-- REGISTER FORM -->
      <form class="form <?= $tab === 'register' ? 'active' : '' ?>" id="registerForm" method="post" action="auth/auth.php">
        <input type="hidden" name="action" value="register">
        <div class="input-group">
          <label for="fullName">Full Name</label>
          <input type="text" id="fullName" name="full_name" placeholder="Luzinda Adrian" value="<?= e($old['full_name']) ?>" required>
        </div>
        <div class="input-group">
          <label for="regEmail">Email</label>
          <input type="email" id="regEmail" name="email" placeholder="luzinda@gmail.com" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="input-group">
          <label for="role">I am......</label>
          <select id="role" name="role" required onchange="toggleStaffCode()">
            <option value="" disabled <?= $old['role'] === '' ? 'selected' : '' ?>>Select</option>
            <option value="staff" <?= $old['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
            <option value="customer" <?= $old['role'] === 'customer' ? 'selected' : '' ?>>Customer</option>
          </select>
        </div>
        <p class="role-note">Select whether you are part of staff or customer.</p>
        <div class="input-group" id="staffCodeBox">
          <label for="staffCode">Staff access code</label>
          <input type="password" id="staffCode" name="staff_code" placeholder="Ask the manager for the code">
        </div>
        <div class="input-group">
          <label for="regPassword">Password</label>
          <input type="password" id="regPassword" name="password" placeholder="At least 6 characters" required minlength="6">
        </div>
        <div class="input-group">
          <label for="confirmPassword">Confirm Password</label>
          <input type="password" id="confirmPassword" name="confirm_password" placeholder="Repeat password" required>
        </div>
        <button type="submit" class="btn">Create Account</button>
        <div class="extra">
          Already have an account? <a href="#" onclick="showForm('login'); return false;">Login</a>
        </div>
      </form>
    </div>
  </div>

  <script>
    function showForm(name) {
      document.querySelectorAll('.form').forEach(f => f.classList.remove('active'));
      document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
      document.getElementById(name + 'Form').classList.add('active');
      document.querySelectorAll('.tab')[name === 'login' ? 0 : 1].classList.add('active');
    }
    function toggleStaffCode() {
      document.getElementById('staffCodeBox').style.display =
        document.getElementById('role').value === 'staff' ? 'block' : 'none';
    }
    toggleStaffCode();

    // Client-side validation (the server checks again)
    document.getElementById('registerForm').addEventListener('submit', e => {
      const f = e.target;
      if (f.password.value !== f.confirm_password.value) {
        e.preventDefault(); alert('Passwords do not match.');
      } else if (f.role.value === 'staff' && !f.staff_code.value.trim()) {
        e.preventDefault(); alert('Enter the staff access code.');
      }
    });
  </script>
</body>
</html>
