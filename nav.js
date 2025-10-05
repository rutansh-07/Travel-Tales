(function() {
  function ensureSimpleNav() {
    if (document.querySelector('.site-navbar')) return; // already present

    var bar = document.createElement('div');
    bar.className = 'site-navbar';
    bar.innerHTML = '\n      <div class="site-nav-container">\n        <a class="site-brand" href="Index.php">\n          <span class="logo">🌍</span>\n          <span>Travel Tales</span>\n        </a>\n        <ul class="site-nav-list">\n          <li><a href="Index.php">Home</a></li>\n          <li><a href="About.html">About</a></li>\n          <li><a href="Flights.html">Flights</a></li>\n          <li><a href="Hotel.html">Hotel</a></li>\n          <li><a href="Forex.html">Forex</a></li>\n          <li><a href="FAQ.html">FAQ</a></li>\n          <li><a href="events.php">Events</a></li>\n          <li><a href="dashboard.php" title="Profile"><span style="font-size:18px;vertical-align:middle;">👤</span></a></li>\n          <li><a href="dashboard.php">Profile</a></li>\n          <li><a href="Login.html">Login</a></li>\n        </ul>\n      </div>\n    ';
    document.body.insertBefore(bar, document.body.firstChild || null);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', ensureSimpleNav);
  } else {
    ensureSimpleNav();
  }
})();
(function() {
  function buildNav(userSignedIn) {
    var wrapper = document.createElement('div');
    wrapper.className = 'site-navbar';
    wrapper.innerHTML = '\n      <div class="site-nav-container">\n        <a class="site-brand" href="Index.php">\n          <span class="logo">🌍</span>\n          <span>Travel Tales</span>\n        </a>\n        <ul class="site-nav-list">\n          <li><a href="Index.php">Home</a></li>\n          <li><a href="About.html">About</a></li>\n          <li><a href="Flights.html">Flights</a></li>\n          <li><a href="Hotel.html">Hotel</a></li>\n          <li><a href="Forex.html">Forex</a></li>\n          <li><a href="Insurance.html">Insurance</a></li>\n          <li><a href="Blog.html">Blog</a></li>\n          <li><a href="Social Media.html">Social</a></li>\n          <li><a href="FAQ.html">FAQ</a></li>\n          <li><a href="events.php">Events</a></li>\n          <li><a href="dashboard.php">Profile</a></li>\n        </ul>\n        ' + (userSignedIn
          ? '<a class="site-cta" href="login.php?action=logout">Logout</a>'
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

  function injectNav() {
    removeExistingNavs();
    var isLoggedIn = detectLoginFromCookie();
    var nav = buildNav(isLoggedIn);
    var body = document.body;
    if (body.firstChild) {
      body.insertBefore(nav, body.firstChild);
    } else {
      body.appendChild(nav);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', injectNav);
  } else {
    injectNav();
  }
})();


