<?php
// Simple handler to accept POST and append to a text file
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo 'Method Not Allowed';
  exit;
}

function sanitize_line($value) {
  $value = trim($value ?? '');
  $value = str_replace(["\r", "\n"], ' ', $value); // keep one line
  return $value;
}

$name = sanitize_line($_POST['name'] ?? '');
$email = sanitize_line($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $message === '') {
  http_response_code(400);
  echo 'Missing required fields';
  exit;
}

// Basic email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(400);
  echo 'Invalid email';
  exit;
}

$timestamp = date('Y-m-d H:i:s');
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

$record = "[{$timestamp}] {$name} <{$email}> ({$ip})\n" .
          "Message: " . str_replace(["\r\n", "\r", "\n"], ' ', $message) . "\n" .
          str_repeat('-', 60) . "\n";

$file = __DIR__ . DIRECTORY_SEPARATOR . 'submissions.txt';
file_put_contents($file, $record, FILE_APPEND | LOCK_EX);

// Redirect back with success flag
header('Location: demo.html?submitted=1');
exit;
?>

