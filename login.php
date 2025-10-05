<?php
session_start();
require_once __DIR__ . '/db.php';
$msg = '';
$captcha_answer = rand(10,99);
// Handle logout via query: login.php?action=logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $cookieOptsClear = array(
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    );
    setcookie('remember_name', '', $cookieOptsClear);
    setcookie('remember_email', '', $cookieOptsClear);
    header('Location: Login.html');
    exit;
}
// Handle login via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $captcha = $_POST['captcha'] ?? '';
    $captcha_expected = $_POST['captcha_expected'] ?? '';
    if ($email === '' || $password === '') {
        $msg = 'Email and password required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Invalid email format.';
    } elseif ($captcha != $captcha_expected) {
        $msg = 'CAPTCHA incorrect.';
    } else {
        $db = db_get_connection();
        db_ensure_schema($db);
        // Add password column if missing
        $col = $db->query("SHOW COLUMNS FROM users LIKE 'password'");
        if ($col->num_rows == 0) {
            $db->query("ALTER TABLE users ADD COLUMN password VARCHAR(255) DEFAULT NULL");
        }
        // Add role column if missing
        $col = $db->query("SHOW COLUMNS FROM users LIKE 'role'");
        if ($col->num_rows == 0) {
            $db->query("ALTER TABLE users ADD COLUMN role VARCHAR(20) DEFAULT 'user'");
        }
        // Add status column if missing
        $col = $db->query("SHOW COLUMNS FROM users LIKE 'status'");
        if ($col->num_rows == 0) {
            $db->query("ALTER TABLE users ADD COLUMN status ENUM('active','inactive') DEFAULT 'active'");
        }
        
        $stmt = $db->prepare("SELECT id, name, email, mobile, password, role, status FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        if ($user && password_verify($password, $user['password'])) {
            // Check if user is active
            if ($user['status'] === 'inactive') {
                $msg = 'Account is inactive. Contact administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = array(
                    'id' => $user['id'],
                    'name' => htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'),
                    'email' => $user['email'],
                    'mobile' => htmlspecialchars($user['mobile'], ENT_QUOTES, 'UTF-8'),
                    'role' => $user['role'],
                    'status' => $user['status']
                );
                $_SESSION['last_activity'] = time();
                $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
                $cookieOpts = array(
                    'expires' => time() + (30 * 24 * 60 * 60),
                    'path' => '/',
                    'secure' => $isHttps,
                    'httponly' => true,
                    'samesite' => 'Lax'
                );
                setcookie('remember_name', $_SESSION['user']['name'], $cookieOpts);
                setcookie('remember_email', $_SESSION['user']['email'], $cookieOpts);
                @$db->close();
                header('Location: dashboard.php');
                exit;
            }
        } else {
            $msg = 'Invalid credentials.';
        }
        $stmt->close();
        @$db->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login</title>
</head>
<body>
<h2>Login</h2>
<?php if ($msg) echo '<div style="color:red;">' . htmlspecialchars($msg) . '</div>'; ?>
<form method="post">
    Email: <input name="email" type="email" required><br>
    Password: <input name="password" type="password" required><br>
    CAPTCHA: What is <?php echo $captcha_answer; ?>? <input name="captcha" required style="width:40px;"> <input type="hidden" name="captcha_expected" value="<?php echo $captcha_answer; ?>"><br>
    <button type="submit">Login</button>
</form>
</body>
</html>