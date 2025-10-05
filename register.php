<?php
session_start();
require_once __DIR__ . '/db.php';
$msg = '';
$captcha_answer = rand(10,99);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = htmlspecialchars(trim($_POST['name'] ?? ''));
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $mobile = htmlspecialchars(trim($_POST['mobile'] ?? ''));
    $password = $_POST['password'] ?? '';
    $captcha = $_POST['captcha'] ?? '';
    $captcha_expected = $_POST['captcha_expected'] ?? '';
    // Validate
    if ($name === '' || $email === '' || $password === '' || $mobile === '') {
        $msg = 'All fields required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Invalid email format.';
    } elseif (strlen($password) < 6) {
        $msg = 'Password must be at least 6 characters.';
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
        $stmt = $db->prepare("INSERT INTO users (name, email, mobile, password) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), mobile=VALUES(mobile), password=VALUES(password)");
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt->bind_param('ssss', $name, $email, $mobile, $hash);
        if ($stmt->execute()) {
            $msg = 'Registration successful!';
        } else {
            $msg = 'Registration failed.';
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
<title>Register</title>
</head>
<body>
<h2>Register</h2>
<?php if ($msg) echo '<div style="color:green;">' . htmlspecialchars($msg) . '</div>'; ?>
<form method="post">
    Name: <input name="name" required><br>
    Email: <input name="email" type="email" required><br>
    Mobile: <input name="mobile" required><br>
    Password: <input name="password" type="password" required><br>
    CAPTCHA: What is <?php echo $captcha_answer; ?>? <input name="captcha" required style="width:40px;"> <input type="hidden" name="captcha_expected" value="<?php echo $captcha_answer; ?>"><br>
    <button type="submit">Register</button>
</form>
</body>
</html>
