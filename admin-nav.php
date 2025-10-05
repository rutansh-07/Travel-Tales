<?php
// Admin navigation helper
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAdmin() {
    return isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function isLoggedIn() {
    return isset($_SESSION['user']);
}

function getUserRole() {
    return $_SESSION['user']['role'] ?? 'guest';
}

function getUserName() {
    return $_SESSION['user']['name'] ?? 'Guest';
}
?>
<script>
(function() {
  function buildAdminNav(userSignedIn, userRole, userName) {
    var wrapper = document.createElement('div');
    wrapper.className = 'site-navbar';
    
    var adminLink = '';
    if (userRole === 'admin') {
      adminLink = '<li><a href="admin.php">👑 Admin</a></li>';
    }
    
    wrapper.innerHTML = '\n      <div class="site-nav-container">\n        <a class="site-brand" href="Index.php">\n          <span class="logo">🌍</span>\n          <span>Travel Tales</span>\n        </a>\n        <ul class="site-nav-list">\n          <li><a href="Index.php">Home</a></li>\n          <li><a href="About.html">About</a></li>\n          <li><a href="Flights.html">Flights</a></li>\n          <li><a href="Hotel.html">Hotel</a></li>\n          <li><a href="Forex.html">Forex</a></li>\n          <li><a href="Insurance.html">Insurance</a></li>\n          <li><a href="Blog.html">Blog</a></li>\n          <li><a href="Social Media.html">Social</a></li>\n          <li><a href="FAQ.html">FAQ</a></li>\n          <li><a href="events.php">Events</a></li>\n          <li><a href="dashboard.php">Profile</a></li>\n          ' + adminLink + '\n        </ul>\n        ' + (userSignedIn
          ? '<a class="site-cta" href="login.php?action=logout">Logout (' + userName + ')</a>'
          : '<a class="site-cta" href="Login.html">Login</a> <a class="site-cta" href="register.php" style="margin-left:8px;">Register</a>') + '\n      </div>\n    ';
    return wrapper;
  }

  function detectLoginFromCookie() {
    try {
      return document.cookie.indexOf('remember_email=') !== -1;
    } catch (e) { return false; }
  }

  function removeExistingNavs() {
    var navs = document.querySelectorAll('.site-navbar');
    navs.forEach(function(n){ n.parentNode && n.parentNode.removeChild(n); });
  }

  function injectAdminNav() {
    removeExistingNavs();
    var isLoggedIn = detectLoginFromCookie();
    
    // Get user info from PHP session (passed via data attributes)
    var userRole = document.body.getAttribute('data-user-role') || 'guest';
    var userName = document.body.getAttribute('data-user-name') || 'Guest';
    
    var nav = buildAdminNav(isLoggedIn, userRole, userName);
    var body = document.body;
    if (body.firstChild) {
      body.insertBefore(nav, body.firstChild);
    } else {
      body.appendChild(nav);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', injectAdminNav);
  } else {
    injectAdminNav();
  }
})();
</script>
