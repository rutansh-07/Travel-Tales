    <?php
    // Script to create test users and admin account
    session_start();
    require_once __DIR__ . '/db.php';

    $db = db_get_connection();
    db_ensure_schema($db);

    // Add role and status columns if missing
    $col = $db->query("SHOW COLUMNS FROM users LIKE 'role'");
    if ($col->num_rows == 0) {
        $db->query("ALTER TABLE users ADD COLUMN role VARCHAR(20) DEFAULT 'user'");
    }

    $col = $db->query("SHOW COLUMNS FROM users LIKE 'status'");
    if ($col->num_rows == 0) {
        $db->query("ALTER TABLE users ADD COLUMN status ENUM('active','inactive') DEFAULT 'active'");
    }

    $col = $db->query("SHOW COLUMNS FROM users LIKE 'password'");
    if ($col->num_rows == 0) {
        $db->query("ALTER TABLE users ADD COLUMN password VARCHAR(255) DEFAULT NULL");
    }

    // Create admin user
    $adminEmail = 'admin@traveltales.com';
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);

    $stmt = $db->prepare("INSERT INTO users (name, email, mobile, password, role, status) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), mobile=VALUES(mobile), password=VALUES(password), role=VALUES(role), status=VALUES(status)");
    $stmt->bind_param('ssssss', 'Admin User', $adminEmail, '1234567890', $adminPassword, 'admin', 'active');
    $stmt->execute();

    // Create test users
    $testUsers = [
        ['John Doe', 'john@example.com', '9876543210', 'user123', 'user', 'active'],
        ['Jane Smith', 'jane@example.com', '9876543211', 'user123', 'user', 'active'],
        ['Bob Johnson', 'bob@example.com', '9876543212', 'user123', 'user', 'inactive'],
        ['Alice Brown', 'alice@example.com', '9876543213', 'user123', 'admin', 'active'],
        ['Charlie Wilson', 'charlie@example.com', '9876543214', 'user123', 'user', 'active'],
        ['Diana Davis', 'diana@example.com', '9876543215', 'user123', 'user', 'active'],
        ['Eve Miller', 'eve@example.com', '9876543216', 'user123', 'user', 'inactive'],
        ['Frank Garcia', 'frank@example.com', '9876543217', 'user123', 'user', 'active']
    ];

    foreach ($testUsers as $user) {
        $name = $user[0];
        $email = $user[1];
        $mobile = $user[2];
        $password = password_hash($user[3], PASSWORD_DEFAULT);
        $role = $user[4];
        $status = $user[5];
        
        $stmt = $db->prepare("INSERT INTO users (name, email, mobile, password, role, status) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), mobile=VALUES(mobile), password=VALUES(password), role=VALUES(role), status=VALUES(status)");
        $stmt->bind_param('ssssss', $name, $email, $mobile, $password, $role, $status);
        $stmt->execute();
    }

    $db->close();

    echo "<h2>✅ Test Users Created Successfully!</h2>";
    echo "<h3>Admin Account:</h3>";
    echo "<p><strong>Email:</strong> admin@traveltales.com</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><strong>Role:</strong> Admin</p>";

    echo "<h3>Test User Accounts (all password: user123):</h3>";
    foreach ($testUsers as $user) {
        echo "<p><strong>{$user[0]}</strong> - {$user[1]} - Role: {$user[4]} - Status: {$user[5]}</p>";
    }

    echo "<p><a href='admin.php'>Go to Admin Dashboard</a></p>";
    echo "<p><a href='Login.html'>Go to Login Page</a></p>";
    ?>
