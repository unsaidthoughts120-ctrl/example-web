<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// DB CONNECTION
$conn = new mysqli("localhost", "root", "", "profile");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get user info
$email = $_SESSION['user'];
$stmt = $conn->prepare("SELECT * FROM ken WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Poppins;}
body{background:linear-gradient(135deg,#1a1aff,#4d4dff);min-height:100vh;color:white;}
.container{max-width:800px;margin:0 auto;padding:40px;}
.header{text-align:center;margin-bottom:40px;}
.header h1{font-size:48px;margin-bottom:10px;}
.profile-card{background:white;color:#333;padding:30px;border-radius:15px;box-shadow:0 15px 35px rgba(0,0,0,0.1);margin-bottom:30px;}
.profile-info{display:flex;align-items:center;gap:30px;}
.avatar{width:100px;height:100px;border-radius:50%;background:linear-gradient(135deg,#1a1aff,#4d4dff);display:flex;align-items:center;justify-content:center;font-size:36px;font-weight:bold;}
.user-info h3{font-size:28px;margin-bottom:10px;}
.user-info p{font-size:16px;color:#666;margin-bottom:5px;}
.stats{display:flex;gap:30px;margin-top:20px;}
.stat{flex:1;text-align:center;padding:20px;background:#f8f9fa;border-radius:10px;}
.stat h4{font-size:32px;color:#1a1aff;font-weight:bold;}
.stat p{color:#666;font-size:14px;}
.logout-form{display:inline;}
.logout-btn{background:#e74c3c;border:none;color:white;padding:12px 24px;border-radius:25px;cursor:pointer;font-size:16px;font-weight:600;transition:all 0.3s;}
.logout-btn:hover{background:#c0392b;transform:translateY(-2px);}
</style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($user['email']); ?>!</p>
    </div>

    <div class="profile-card">
        <div class="profile-info">
            <div class="avatar"><?php echo strtoupper(substr($user['email'], 0, 2)); ?></div>
            <div class="user-info">
                <h3><?php echo htmlspecialchars($user['email']); ?></h3>
                <p><strong>Date of Birth:</strong> <?php echo date('M d, Y', strtotime($user['birthday'])); ?></p>
                <p><strong>Member Since:</strong> <?php echo date('M d, Y', strtotime($user['created_at'] ?? 'now')); ?></p>
            </div>
        </div>
        
        <div class="stats">
            <div class="stat">
                <h4>ID: #<?php echo $user['id']; ?></h4>
                <p>User ID</p>
            </div>
            <div class="stat">
                <h4>Active</h4>
                <p>Account Status</p>
            </div>
            <div class="stat">
                <h4>1</h4>
                <p>Sessions</p>
            </div>
        </div>
    </div>

    <form method="POST" class="logout-form">
        <button type="submit" name="logout" class="logout-btn">Logout</button>
    </form>
</div>

</body>
</html>