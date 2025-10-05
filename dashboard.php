<?php
session_start();
// Session timeout: 5 seconds (for demo)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 5)) {
    session_unset();
    session_destroy();
    header('Location: Login.html?timeout=1');
    exit;
}
// Update last activity time
$_SESSION['last_activity'] = time();

// Allow auto-login from remember-me cookies
if (!isset($_SESSION['user']) && isset($_COOKIE['remember_email']) && isset($_COOKIE['remember_name'])) {
  $_SESSION['user'] = array(
    'name' => htmlspecialchars($_COOKIE['remember_name'], ENT_QUOTES, 'UTF-8'),
    'email' => $_COOKIE['remember_email'],
    'mobile' => ''
  );
}

$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
if (!$user) {
  header('Location: Login.html');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard | Travel Tales</title>
  <link rel="stylesheet" href="nav.css" />
  <style>
    body { margin:0; font-family: 'Segoe UI', sans-serif; background:#0e1621; color:#e8f0f7; }
    .wrap { max-width: 1000px; margin: 90px auto 40px auto; padding: 0 16px; }
    .card { background:#101a27; border:1px solid #1e2a3a; border-radius:16px; padding:20px; box-shadow:0 10px 24px rgba(0,0,0,0.35); }
    h1 { margin:0 0 10px 0; font-size: 28px; }
    p.muted { color:#9fb3c8; margin:0 0 14px 0; }
    .grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-top:16px; }
    .tile { background:#0f1722; border:1px solid #1b2838; border-radius:14px; padding:16px; }
    .tile h3 { margin:0 0 6px 0; font-size:16px; }
    .tile p { margin:0; color:#9fb3c8; font-size:14px; }
    a.btn { display:inline-block; margin-top:12px; background:#ff6f61; color:#fff; padding:10px 16px; border-radius:999px; text-decoration:none; }
    a.btn:hover { background:#ff3b2e; }
  </style>
</head>
<body data-user-role="<?= $_SESSION['user']['role'] ?? 'guest' ?>" data-user-name="<?= htmlspecialchars($_SESSION['user']['name'] ?? 'Guest') ?>">
<?php include 'admin-nav.php'; ?>

  <div class="wrap">
    <div class="card">
      <h1>Welcome, <?php echo $user['name']; ?> 👋</h1>
      <p class="muted">Email: <?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></p>
      <p class="muted">Role: <span style="color: <?= ($user['role'] ?? 'user') === 'admin' ? '#ffd700' : '#4caf50' ?>; font-weight: 600;">
        <?= ($user['role'] ?? 'user') === 'admin' ? '👑 Admin' : '👤 User' ?>
      </span></p>
      <p class="muted">Status: <span style="color: <?= ($user['status'] ?? 'active') === 'active' ? '#4caf50' : '#f44336' ?>; font-weight: 600;">
        <?= ($user['status'] ?? 'active') === 'active' ? '✅ Active' : '❌ Inactive' ?>
      </span></p>
      <a class="btn" href="login.php?action=logout">Logout</a>
    </div>

    <div class="grid">
      <div class="tile">
        <h3>Latest Events</h3>
        <div id="ev">
          <p class="muted">Loading...</p>
        </div>
      </div>
      <div class="tile">
        <h3>Your Next Steps</h3>
        <p>Explore destinations, book hotels, and manage forex all in one place.</p>
        <a class="btn" href="About.html">Explore</a>
      </div>
      <?php if (($user['role'] ?? 'user') === 'admin'): ?>
      <div class="tile">
        <h3>👑 Admin Panel</h3>
        <p>Manage users, roles, and system settings.</p>
        <a class="btn" href="admin.php" style="background: #ffd700; color: #000;">Admin Dashboard</a>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
  (function(){
    fetch('events.php').then(function(r){ return r.json(); }).then(function(rows){
      var c = document.getElementById('ev');
      if (!Array.isArray(rows) || rows.length === 0) { c.innerHTML = '<p class="muted">No events yet.</p>'; return; }
      c.innerHTML = '<ul style="padding-left:18px;">' + rows.map(function(ev){
        return '<li>' + ev.title + ' — ' + ev.event_date + '</li>';
      }).join('') + '</ul>';
    }).catch(function(){ document.getElementById('ev').innerHTML = '<p class="muted">Failed to load.</p>'; });
  })();
  </script>
</body>
</html>


