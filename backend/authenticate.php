<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/logger.php';
app_start_session();

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: login.php?error=1");
    exit();
}

$stmt = $conn->prepare("SELECT UserID, Username, Password, Role FROM Users WHERE Username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $stored = (string)($row['Password'] ?? '');
    $valid = password_verify($password, $stored) || hash_equals($stored, $password);
    if ($valid) {
        $_SESSION['user_id']  = $row['UserID'];
        $_SESSION['username'] = $row['Username'];
        $_SESSION['role']     = $row['Role'];
        app_save_session();

        logActivity($conn, 'User logged in', 'Auth', 'User', (string)$row['UserID'], 'Successful login', 200);
        header("Location: index.php");
        exit();
    }
}

$_SESSION['username'] = $username ?: 'Anonymous';
$_SESSION['role']     = 'Guest';
logActivity($conn, 'Failed login', 'Security', null, null, "Invalid credentials for username: $username", 401);
unset($_SESSION['username'], $_SESSION['role']);
app_save_session();

header("Location: login.php?error=1");
exit();
