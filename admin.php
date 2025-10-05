<?php
session_start();
require_once __DIR__ . '/db.php';
// Only allow admin
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admins only.');
}
$db = db_get_connection();
db_ensure_schema($db);
// Add role/status columns if missing
$col = $db->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($col->num_rows == 0) {
    $db->query("ALTER TABLE users ADD COLUMN role VARCHAR(20) DEFAULT 'user'");
}
$col = $db->query("SHOW COLUMNS FROM users LIKE 'status'");
if ($col->num_rows == 0) {
    $db->query("ALTER TABLE users ADD COLUMN status ENUM('active','inactive') DEFAULT 'active'");
}
$msg = '';
// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $db->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $msg = 'User deleted.';
}
// Handle status toggle
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $db->prepare("SELECT status FROM users WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $newStatus = ($res['status'] === 'active') ? 'inactive' : 'active';
    $stmt = $db->prepare("UPDATE users SET status=? WHERE id=?");
    $stmt->bind_param('si', $newStatus, $id);
    $stmt->execute();
    $msg = 'Status updated.';
}
// Handle update (name, email, mobile, role)
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $name = htmlspecialchars(trim($_POST['name']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $mobile = htmlspecialchars(trim($_POST['mobile']));
    $role = $_POST['role'] === 'admin' ? 'admin' : 'user';
    $stmt = $db->prepare("UPDATE users SET name=?, email=?, mobile=?, role=? WHERE id=?");
    $stmt->bind_param('ssssi', $name, $email, $mobile, $role, $id);
    $stmt->execute();
    $msg = 'User updated.';
}
// Search functionality
$search = $_GET['search'] ?? '';
$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE name LIKE ? OR email LIKE ? OR mobile LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Get user statistics
$totalUsers = $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$activeUsers = $db->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'];
$adminUsers = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
$inactiveUsers = $db->query("SELECT COUNT(*) as count FROM users WHERE status = 'inactive'")->fetch_assoc()['count'];

// List users with search
if (!empty($search)) {
    $stmt = $db->prepare("SELECT id, name, email, mobile, role, status, created_at FROM users $whereClause ORDER BY id DESC");
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $users = $result->fetch_all(MYSQLI_ASSOC);
} else {
    $res = $db->query("SELECT id, name, email, mobile, role, status, created_at FROM users ORDER BY id DESC");
    $users = $res->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard - User Management</title>
<link rel="stylesheet" href="nav.css" />
<style>
body { 
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    margin: 0;
    padding: 0;
    min-height: 100vh;
}
.container { 
    max-width: 1400px; 
    margin: 40px auto; 
    background: #fff; 
    border-radius: 15px; 
    box-shadow: 0 8px 32px rgba(0,0,0,0.1); 
    padding: 30px;
    backdrop-filter: blur(10px);
}
.header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #e9ecef;
}
h2 { 
    margin-top: 0; 
    color: #333;
    font-size: 2.5em;
    background: linear-gradient(45deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.stat-card {
    background: linear-gradient(45deg, #667eea, #764ba2);
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.stat-number {
    font-size: 2em;
    font-weight: bold;
    margin-bottom: 5px;
}
.stat-label {
    font-size: 0.9em;
    opacity: 0.9;
}
.search-bar {
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}
.search-bar input {
    flex: 1;
    min-width: 200px;
    padding: 12px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 14px;
}
.search-bar button {
    padding: 12px 20px;
    background: linear-gradient(45deg, #667eea, #764ba2);
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
}
table { 
    width: 100%; 
    border-collapse: collapse; 
    margin-top: 20px;
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(0,0,0,0.1);
}
th, td { 
    padding: 15px 12px; 
    border-bottom: 1px solid #eee; 
    text-align: left; 
}
th { 
    background: linear-gradient(45deg, #667eea, #764ba2);
    color: white;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.9em;
    letter-spacing: 0.5px;
}
tr:hover {
    background: #f8f9fa;
}
.msg { 
    color: #28a745;
    margin-bottom: 15px;
    padding: 12px;
    background: #d4edda;
    border: 1px solid #c3e6cb;
    border-radius: 5px;
    font-weight: 500;
}
input, select { 
    padding: 8px 12px;
    border: 2px solid #e9ecef;
    border-radius: 6px;
    font-size: 14px;
    transition: border-color 0.3s ease;
    width: 100%;
}
input:focus, select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}
.btn {
    background: linear-gradient(45deg, #667eea, #764ba2);
    color: white;
    padding: 8px 16px;
    border: none;
    border-radius: 20px;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    margin: 2px;
    font-size: 0.9em;
}
.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}
.btn-danger {
    background: linear-gradient(45deg, #ff6b6b, #ee5a24);
}
.btn-danger:hover {
    box-shadow: 0 4px 12px rgba(255, 107, 107, 0.3);
}
.btn-warning {
    background: linear-gradient(45deg, #ffa726, #ff9800);
}
.btn-warning:hover {
    box-shadow: 0 4px 12px rgba(255, 167, 38, 0.3);
}
.btn-success {
    background: linear-gradient(45deg, #4caf50, #45a049);
}
.btn-success:hover {
    box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
}
.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 600;
    text-transform: uppercase;
}
.status-active {
    background: #d4edda;
    color: #155724;
}
.status-inactive {
    background: #f8d7da;
    color: #721c24;
}
.role-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 600;
    text-transform: uppercase;
}
.role-admin {
    background: #fff3cd;
    color: #856404;
}
.role-user {
    background: #d1ecf1;
    color: #0c5460;
}
.user-row {
    background: #fff;
    border-radius: 8px;
    margin-bottom: 10px;
    padding: 15px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.user-info {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 1fr 1fr auto;
    gap: 15px;
    align-items: center;
}
@media (max-width: 768px) {
    .user-info {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .container {
        margin: 20px;
        padding: 20px;
    }
    .stats {
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body data-user-role="<?= $_SESSION['user']['role'] ?? 'guest' ?>" data-user-name="<?= htmlspecialchars($_SESSION['user']['name'] ?? 'Guest') ?>">
<?php include 'admin-nav.php'; ?>
<div class="container">
    <div class="header">
        <h2>👑 Admin Dashboard - User Management</h2>
        <p style="color: #666; margin-top: 10px;">Manage users, roles, and permissions</p>
    </div>

    <?php if ($msg) echo '<div class="msg">' . htmlspecialchars($msg) . '</div>'; ?>

    <!-- Statistics Cards -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-number"><?= $totalUsers ?></div>
            <div class="stat-label">👥 Total Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $activeUsers ?></div>
            <div class="stat-label">✅ Active Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $adminUsers ?></div>
            <div class="stat-label">👑 Admin Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $inactiveUsers ?></div>
            <div class="stat-label">❌ Inactive Users</div>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="search-bar">
        <form method="GET" style="display: flex; gap: 10px; align-items: center; width: 100%;">
            <input type="text" name="search" placeholder="🔍 Search users by name, email, or mobile..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit">Search</button>
            <?php if (!empty($search)): ?>
                <a href="admin.php" class="btn" style="background: #6c757d;">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Users List -->
    <div style="margin-top: 20px;">
        <h3 style="color: #667eea; margin-bottom: 20px;">
            📋 Users List (<?= count($users) ?> users)
            <?php if (!empty($search)): ?>
                <small style="color: #666;">- Search results for "<?= htmlspecialchars($search) ?>"</small>
            <?php endif; ?>
        </h3>

        <?php if (empty($users)): ?>
            <div style="text-align: center; padding: 40px; color: #888; font-style: italic;">
                📭 No users found. 
                <?php if (!empty($search)): ?>
                    Try a different search term.
                <?php else: ?>
                    No users have been registered yet.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>🆔 ID</th>
                        <th>👤 Name</th>
                        <th>📧 Email</th>
                        <th>📱 Mobile</th>
                        <th>🎭 Role</th>
                        <th>📊 Status</th>
                        <th>📅 Created</th>
                        <th>⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <form method="post" style="display: contents;">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <td><strong>#<?= $u['id'] ?></strong></td>
                            <td>
                                <input name="name" value="<?= htmlspecialchars($u['name']) ?>" required 
                                       style="border: none; background: transparent; font-weight: 600; padding: 4px;">
                            </td>
                            <td>
                                <input name="email" value="<?= htmlspecialchars($u['email']) ?>" required 
                                       style="border: none; background: transparent; padding: 4px;">
                            </td>
                            <td>
                                <input name="mobile" value="<?= htmlspecialchars($u['mobile']) ?>" 
                                       style="border: none; background: transparent; padding: 4px;">
                            </td>
                            <td>
                                <select name="role" style="border: none; background: transparent; padding: 4px;">
                                    <option value="user"<?= $u['role']==='user'?' selected':'' ?>>👤 User</option>
                                    <option value="admin"<?= $u['role']==='admin'?' selected':'' ?>>👑 Admin</option>
                                </select>
                            </td>
                            <td>
                                <span class="status-badge status-<?= $u['status'] ?>">
                                    <?= $u['status'] === 'active' ? '✅ Active' : '❌ Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <small style="color: #666;">
                                    <?= date('M d, Y', strtotime($u['created_at'])) ?>
                                </small>
                            </td>
                            <td>
                                <button type="submit" name="update" class="btn btn-success">💾 Update</button>
                                <a href="?toggle=1&id=<?= $u['id'] ?>" 
                                   class="btn btn-warning" 
                                   onclick="return confirm('Toggle status for <?= htmlspecialchars($u['name']) ?>?')">
                                    🔄 Toggle Status
                                </a>
                                <a href="?delete=<?= $u['id'] ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('⚠️ Are you sure you want to delete user <?= htmlspecialchars($u['name']) ?>?\n\nThis action cannot be undone!')">
                                    🗑️ Delete
                                </a>
                            </td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
