<?php
session_start();

// Auto-login from remember cookies if session missing
if (!isset($_SESSION['user']) && isset($_COOKIE['remember_email']) && isset($_COOKIE['remember_name'])) {
  $_SESSION['user'] = array(
    'name' => htmlspecialchars($_COOKIE['remember_name'], ENT_QUOTES, 'UTF-8'),
    'email' => $_COOKIE['remember_email'],
    'mobile' => ''
  );
}

$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Travel Tales</title>
  <link rel="stylesheet" href="index.css" />
  <link rel="stylesheet" href="nav.css" />
</head>
<body>
  <script src="nav.js"></script>
  <div class="overlay">
    <div class="container">
      <h1>🌍 Travel Tales</h1>
      <p>Explore the world through stories, guides, and visuals that inspire your next adventure.</p>
      <?php if ($user): ?>
        <p>Signed in as <strong><?php echo $user['name']; ?></strong> (<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>)</p>
        <a href="About.html" class="explore-btn">Explore</a>
        <a href="login.php?action=logout" class="explore-btn" style="margin-left:12px;">Logout</a>
      <?php else: ?>
        <a href="Login.html" class="explore-btn">Login</a>
        <a href="About.html" class="explore-btn" style="margin-left:12px;">Explore</a>
      <?php endif; ?>
    </div>
  </div>

  <footer>
    <h2>Why Travel Tales?</h2>
    <p>
      We believe in inspiring wanderlust through immersive stories, visuals, and curated travel guides. 
      Whether you're planning a trip or simply dreaming, Travel Tales is your passport to adventure.
    </p>
    <div style="margin-top:24px; text-align:left; max-width:800px; margin-inline:auto;">
      <h3>Latest Events</h3>
      <ul id="latest-events" style="list-style:disc; padding-left:18px;"></ul>
    </div>
  </footer>
  <script>
  (function(){
    fetch('events.php').then(function(r){ return r.json(); }).then(function(rows){
      var ul = document.getElementById('latest-events');
      if (!Array.isArray(rows) || rows.length === 0) { ul.innerHTML = '<li>No events yet.</li>'; return; }
      ul.innerHTML = rows.map(function(ev){ return '<li>' + ev.title + ' — ' + ev.event_date + '</li>'; }).join('');
    }).catch(function(){ /* ignore */ });
  })();
  </script>
</body>
</html>


