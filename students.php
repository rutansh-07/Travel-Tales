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
$pdo->exec("CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    age INT NOT NULL
)");
// Insert
if (!empty($_POST['name']) && !empty($_POST['email']) && !empty($_POST['age'])) {
    $stmt = $pdo->prepare("INSERT INTO students (name, email, age) VALUES (?, ?, ?)");
    $stmt->execute([$_POST['name'], $_POST['email'], $_POST['age']]);
}
// Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
}
// Select all
$students = $pdo->query("SELECT * FROM students ORDER BY id DESC")->fetchAll();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Students</title>
</head>
<body>
<h2>Add Student</h2>
<form method="post">
    Name: <input name="name" required>
    Email: <input name="email" type="email" required>
    Age: <input name="age" type="number" min="1" required>
    <button type="submit">Add</button>
</form>
<h2>Student List</h2>
<table border="1" cellpadding="6">
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Age</th><th>Delete</th></tr>
    <?php foreach ($students as $stu): ?>
    <tr>
        <td><?= $stu['id'] ?></td>
        <td><?= htmlspecialchars($stu['name']) ?></td>
        <td><?= htmlspecialchars($stu['email']) ?></td>
        <td><?= $stu['age'] ?></td>
        <td><a href="?delete=<?= $stu['id'] ?>" onclick="return confirm('Delete?')">Delete</a></td>
    </tr>
    <?php endforeach; ?>
</table>
</body>
</html>
