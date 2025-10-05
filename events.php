<?php
// DB config
$host = '127.0.0.1';
$db   = 'traveltales';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    exit('DB Connection failed');
}
// Add location column if not exists
$pdo->exec("CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    event_date DATE NOT NULL,
    location VARCHAR(100) DEFAULT NULL,
    description TEXT,
    status ENUM('open','closed') DEFAULT 'open',
    poster VARCHAR(255) DEFAULT NULL
)");
// Add location column if missing (for upgrades)
$cols = $pdo->query("SHOW COLUMNS FROM events LIKE 'location'")->fetch();
if (!$cols) {
    $pdo->exec("ALTER TABLE events ADD COLUMN location VARCHAR(100) DEFAULT NULL");
}
// Add status column if missing (for upgrades)
$cols = $pdo->query("SHOW COLUMNS FROM events LIKE 'status'")->fetch();
if (!$cols) {
    $pdo->exec("ALTER TABLE events ADD COLUMN status ENUM('open','closed') DEFAULT 'open'");
}
// Add poster column if missing (for upgrades)
$cols = $pdo->query("SHOW COLUMNS FROM events LIKE 'poster'")->fetch();
if (!$cols) {
    $pdo->exec("ALTER TABLE events ADD COLUMN poster VARCHAR(255) DEFAULT NULL");
}
$msg = '';
// Handle Add
if (isset($_POST['add'])) {
    $title = trim($_POST['title'] ?? '');
    $date = $_POST['event_date'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'open';
    $poster = NULL;
    if (!empty($_FILES['poster']['name'])) {
        $ext = pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
        $fname = 'poster_' . time() . rand(100,999) . '.' . $ext;
        if (move_uploaded_file($_FILES['poster']['tmp_name'], $fname)) {
            $poster = $fname;
        }
    }
    if ($title && $date && $location) {
        $stmt = $pdo->prepare("INSERT INTO events (title, event_date, location, description, status, poster) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $date, $location, $desc, $status, $poster]);
        $msg = 'Travel event added!';
    } else {
        $msg = 'All fields required.';
    }
}
// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("SELECT poster FROM events WHERE id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row && $row['poster'] && file_exists($row['poster'])) unlink($row['poster']);
    $pdo->prepare("DELETE FROM events WHERE id=?")->execute([$id]);
    $msg = 'Event deleted.';
}
// Handle Edit
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id=?");
    $stmt->execute([$id]);
    $edit = $stmt->fetch();
}
// Handle Update
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $title = trim($_POST['title'] ?? '');
    $date = $_POST['event_date'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'open';
    $poster = $_POST['old_poster'] ?? NULL;
    if (!empty($_FILES['poster']['name'])) {
        $ext = pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
        $fname = 'poster_' . time() . rand(100,999) . '.' . $ext;
        if (move_uploaded_file($_FILES['poster']['tmp_name'], $fname)) {
            if ($poster && file_exists($poster)) unlink($poster);
            $poster = $fname;
        }
    }
    if ($title && $date && $location) {
        $stmt = $pdo->prepare("UPDATE events SET title=?, event_date=?, location=?, description=?, status=?, poster=? WHERE id=?");
        $stmt->execute([$title, $date, $location, $desc, $status, $poster, $id]);
        $msg = 'Travel event updated!';
    } else {
        $msg = 'All fields required.';
    }
}
// Search functionality
$search = $_GET['search'] ?? '';
$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE title LIKE ? OR location LIKE ? OR description LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Sort functionality
$sort = $_GET['sort'] ?? 'id';
$order = $_GET['order'] ?? 'DESC';
$allowedSorts = ['id', 'title', 'event_date', 'location', 'status'];
$sort = in_array($sort, $allowedSorts) ? $sort : 'id';
$order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

// Build query
$query = "SELECT * FROM events $whereClause ORDER BY $sort $order";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Travel Event Manager</title>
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
    max-width: 1200px; 
    margin: 40px auto; 
    background: #fff; 
    border-radius: 15px; 
    box-shadow: 0 8px 32px rgba(0,0,0,0.1); 
    padding: 30px;
    backdrop-filter: blur(10px);
}
h2 { 
    margin-top: 0; 
    color: #333;
    text-align: center;
    font-size: 2.5em;
    margin-bottom: 30px;
    background: linear-gradient(45deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.form-container {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
    border: 2px solid #e9ecef;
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
input, textarea, select { 
    margin-bottom: 15px;
    padding: 12px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    width: 100%;
    font-size: 14px;
    transition: border-color 0.3s ease;
}
input:focus, textarea:focus, select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}
textarea {
    min-height: 100px;
    resize: vertical;
}
img { 
    max-width: 100px; 
    max-height: 80px;
    border-radius: 8px;
    object-fit: cover;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.btn {
    background: linear-gradient(45deg, #667eea, #764ba2);
    color: white;
    padding: 12px 25px;
    border: none;
    border-radius: 25px;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    margin: 5px;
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
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 15px;
}
.action-buttons {
    display: flex;
    gap: 10px;
    align-items: center;
}
.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 600;
    text-transform: uppercase;
}
.status-open {
    background: #d4edda;
    color: #155724;
}
.status-closed {
    background: #f8d7da;
    color: #721c24;
}
@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    .container {
        margin: 20px;
        padding: 20px;
    }
    .action-buttons {
        flex-direction: column;
        align-items: stretch;
    }
    table {
        font-size: 0.9em;
    }
    th, td {
        padding: 10px 8px;
    }
}
</style>
</head>
<body>
<script src="nav.js"></script>
<div class="container">
<h2>🌍 Travel Event Manager</h2>
<?php if ($msg) echo '<div class="msg">' . htmlspecialchars($msg) . '</div>'; ?>

<?php if (!empty($edit)): ?>
<div class="form-container">
    <h3 style="margin-top: 0; color: #667eea;">✏️ Edit Event</h3>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $edit['id'] ?>">
        <input type="hidden" name="old_poster" value="<?= htmlspecialchars($edit['poster']) ?>">
        
        <div class="form-row">
            <div>
                <label><strong>Event Name:</strong></label>
                <input name="title" value="<?= htmlspecialchars($edit['title']) ?>" required>
            </div>
            <div>
                <label><strong>Date:</strong></label>
                <input name="event_date" type="date" value="<?= $edit['event_date'] ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div>
                <label><strong>Location:</strong></label>
                <input name="location" value="<?= htmlspecialchars($edit['location']) ?>" required>
            </div>
            <div>
                <label><strong>Status:</strong></label>
                <select name="status">
                    <option value="open"<?= $edit['status']==='open'?' selected':'' ?>>🟢 Open</option>
                    <option value="closed"<?= $edit['status']==='closed'?' selected':'' ?>>🔴 Closed</option>
                </select>
            </div>
        </div>
        
        <label><strong>Description:</strong></label>
        <textarea name="description" placeholder="Enter event description..."><?= htmlspecialchars($edit['description']) ?></textarea>
        
        <label><strong>Poster Image:</strong></label>
        <input type="file" name="poster" accept="image/*">
        <?php if ($edit['poster']): ?>
            <div style="margin-top: 10px;">
                <strong>Current Poster:</strong><br>
                <img src="<?= htmlspecialchars($edit['poster']) ?>" alt="Current poster">
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 20px;">
            <button type="submit" name="update" class="btn">💾 Update Event</button>
            <a href="events.php" class="btn" style="background: #6c757d;">❌ Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="form-container">
    <h3 style="margin-top: 0; color: #667eea;">➕ Add New Event</h3>
    <form method="post" enctype="multipart/form-data">
        <div class="form-row">
            <div>
                <label><strong>Event Name:</strong></label>
                <input name="title" placeholder="Enter event name..." required>
            </div>
            <div>
                <label><strong>Date:</strong></label>
                <input name="event_date" type="date" required>
            </div>
        </div>
        
        <div class="form-row">
            <div>
                <label><strong>Location:</strong></label>
                <input name="location" placeholder="Enter location..." required>
            </div>
            <div>
                <label><strong>Status:</strong></label>
                <select name="status">
                    <option value="open">🟢 Open</option>
                    <option value="closed">🔴 Closed</option>
                </select>
            </div>
        </div>
        
        <label><strong>Description:</strong></label>
        <textarea name="description" placeholder="Enter event description..."></textarea>
        
        <label><strong>Poster Image:</strong></label>
        <input type="file" name="poster" accept="image/*">
        
        <div style="margin-top: 20px;">
            <button type="submit" name="add" class="btn">➕ Add Travel Event</button>
        </div>
    </form>
</div>
<?php endif; ?>
<div style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
        <h3 style="color: #667eea; margin: 0;">📋 Event List (<?= count($rows) ?> events)</h3>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <form method="GET" style="display: flex; gap: 10px; align-items: center; margin: 0;">
                <input type="text" name="search" placeholder="🔍 Search events..." value="<?= htmlspecialchars($search) ?>" style="width: 200px; margin: 0;">
                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                <input type="hidden" name="order" value="<?= htmlspecialchars($order) ?>">
                <button type="submit" class="btn" style="margin: 0; padding: 8px 15px;">Search</button>
                <?php if (!empty($search)): ?>
                    <a href="events.php" class="btn" style="background: #6c757d; margin: 0; padding: 8px 15px;">Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th>
                    <a href="?sort=id&order=<?= $sort === 'id' && $order === 'ASC' ? 'DESC' : 'ASC' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" style="color: white; text-decoration: none;">
                        ID <?= $sort === 'id' ? ($order === 'ASC' ? '↑' : '↓') : '' ?>
                    </a>
                </th>
                <th>
                    <a href="?sort=title&order=<?= $sort === 'title' && $order === 'ASC' ? 'DESC' : 'ASC' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" style="color: white; text-decoration: none;">
                        📅 Event Name <?= $sort === 'title' ? ($order === 'ASC' ? '↑' : '↓') : '' ?>
                    </a>
                </th>
                <th>
                    <a href="?sort=event_date&order=<?= $sort === 'event_date' && $order === 'ASC' ? 'DESC' : 'ASC' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" style="color: white; text-decoration: none;">
                        🗓️ Date <?= $sort === 'event_date' ? ($order === 'ASC' ? '↑' : '↓') : '' ?>
                    </a>
                </th>
                <th>
                    <a href="?sort=location&order=<?= $sort === 'location' && $order === 'ASC' ? 'DESC' : 'ASC' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" style="color: white; text-decoration: none;">
                        📍 Location <?= $sort === 'location' ? ($order === 'ASC' ? '↑' : '↓') : '' ?>
                    </a>
                </th>
                <th>
                    <a href="?sort=status&order=<?= $sort === 'status' && $order === 'ASC' ? 'DESC' : 'ASC' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" style="color: white; text-decoration: none;">
                        📊 Status <?= $sort === 'status' ? ($order === 'ASC' ? '↑' : '↓') : '' ?>
                    </a>
                </th>
                <th>🖼️ Poster</th>
                <th>⚙️ Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><strong>#<?= $r['id'] ?></strong></td>
                <td>
                    <strong><?= htmlspecialchars($r['title']) ?></strong>
                    <?php if ($r['description']): ?>
                        <br><small style="color: #666;"><?= htmlspecialchars(substr($r['description'], 0, 50)) ?><?= strlen($r['description']) > 50 ? '...' : '' ?></small>
                    <?php endif; ?>
                </td>
                <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                <td>📍 <?= htmlspecialchars($r['location']) ?></td>
                <td>
                    <span class="status-badge status-<?= $r['status'] ?>">
                        <?= $r['status'] === 'open' ? '🟢 Open' : '🔴 Closed' ?>
                    </span>
                </td>
                <td>
                    <?php if ($r['poster']): ?>
                        <img src="<?= htmlspecialchars($r['poster']) ?>" alt="Event poster">
                    <?php else: ?>
                        <span style="color: #999;">No image</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="action-buttons">
                        <a href="?edit=<?= $r['id'] ?>" class="btn btn-warning">✏️ Edit</a>
                        <a href="?delete=<?= $r['id'] ?>" 
                           class="btn btn-danger" 
                           onclick="return confirm('⚠️ Are you sure you want to delete this event?\n\nEvent: <?= htmlspecialchars($r['title']) ?>\nDate: <?= $r['event_date'] ?>\n\nThis action cannot be undone!')">
                           🗑️ Delete
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
            <tr>
                <td colspan="7" style="text-align:center; color:#888; padding: 40px; font-style: italic;">
                    📭 No travel events found. Create your first event above!
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</div>
</body>
</html>


