<?php
session_start();
require_once 'config.php';

// DB Connection
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Security headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");

// Flash messages
$messages = [];
$current_section = $_SESSION['current_section'] ?? 'login';

// **FIX 1: Generate CAPTCHA AFTER POST processing**
if (!isset($_SESSION['captcha_code']) || empty($_SESSION['captcha_code'])) {
    $_SESSION['captcha_code'] = strtoupper(substr(md5(microtime() . rand(0, 999999)), 0, 5));
}

// Clear previous reset session ONLY when NOT in reset
if ($current_section !== 'reset') {
    unset($_SESSION['reset_email']);
    unset($_SESSION['reset_birthday']);
}

// -------------------- SIGNUP --------------------
if (isset($_POST['signup'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $birthday = $_POST['birthday'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $messages[] = ['type' => 'error', 'text' => '❌ Invalid email format'];
    } elseif (strlen($password) < 6) {
        $messages[] = ['type' => 'error', 'text' => '❌ Password must be 6+ characters'];
    } elseif (strtotime($birthday) > strtotime('-13 years')) {
        $messages[] = ['type' => 'error', 'text' => '❌ Must be 13+ years old'];
    } else {
        $stmt = $conn->prepare("SELECT id FROM ken WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO ken (email, password, birthday, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("sss", $email, $hashed_password, $birthday);
            
            if ($stmt->execute()) {
                $messages[] = ['type' => 'success', 'text' => '✅ Account created successfully!'];
                $_SESSION['current_section'] = 'login';
                unset($_SESSION['captcha_code']); // Clear after success
            } else {
                $messages[] = ['type' => 'error', 'text' => '❌ Signup failed. Try again.'];
            }
        } else {
            $messages[] = ['type' => 'error', 'text' => '❌ Email already registered'];
        }
    }
}

// -------------------- LOGIN --------------------
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM ken WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = $user['email'];
        $_SESSION['user_id'] = $user['id'];
        header("Location: dashboard.php");
        exit();
    } else {
        $messages[] = ['type' => 'error', 'text' => '❌ Invalid email or password'];
    }
}

// -------------------- CAPTCHA + EMAIL VERIFICATION --------------------
if (isset($_POST['reset_init'])) {
    $email = trim($_POST['email']);
    $captcha = strtoupper(trim($_POST['captcha']));
    
    // **FIX 2: Check CAPTCHA exists first**
    if (!isset($_SESSION['captcha_code']) || empty($_SESSION['captcha_code'])) {
        $messages[] = ['type' => 'error', 'text' => '❌ CAPTCHA expired. Try again.'];
    } elseif ($captcha !== $_SESSION['captcha_code']) {
        $messages[] = ['type' => 'error', 'text' => '❌ CAPTCHA INCORRECT!'];
        // **KEEP CAPTCHA for retry**
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $messages[] = ['type' => 'error', 'text' => '❌ INVALID EMAIL FORMAT'];
        // **KEEP CAPTCHA for retry**
    } else {
        // CHECK IF EMAIL REGISTERED
        $stmt = $conn->prepare("SELECT id, birthday FROM ken WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // ✅ EMAIL + CAPTCHA VALID - REDIRECT TO RESET.PHP
            $user = $result->fetch_assoc();
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_birthday'] = $user['birthday'];
            unset($_SESSION['captcha_code']); // Clear after success
            unset($_SESSION['current_section']); // Clear section
            
            // **REDIRECT TO ACTUAL RESET PAGE**
            header("Location: reset.php");
            exit();
        } else {
            // ❌ EMAIL NOT REGISTERED - KEEP CAPTCHA
            $messages[] = ['type' => 'error', 'text' => '❌ EMAIL NOT REGISTERED! Cannot reset.'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Auth System - Email Required Reset</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
<style>
* {margin:0;padding:0;box-sizing:border-box;font-family:'Poppins', sans-serif;}
body {display:flex;min-height:100vh;background:#f8f9ff;}
.left {
  width:50%;background:linear-gradient(135deg,#1a1aff 0%,#4d4dff 50%,#667eea 100%);
  color:white;display:flex;flex-direction:column;justify-content:center;padding:80px;
}
.left h1 {font-size:48px;font-weight:900;margin-bottom:20px;text-shadow:2px 2px 4px rgba(0,0,0,0.3);}
.left p {font-size:18px;opacity:0.95;line-height:1.6;font-weight:500;}
.right {
  width:50%;display:flex;justify-content:center;align-items:center;background:#fff;box-shadow:-10px 0 50px rgba(0,0,0,0.1);
}
.box {width:100%;max-width:400px;padding:50px;}
h2 {color:#333;font-size:30px;font-weight:800;margin-bottom:25px;text-align:center;text-shadow:1px 1px 2px rgba(0,0,0,0.1);}
input {
  width:100%;padding:18px 25px;margin:12px 0;border:3px solid #e1e5e9;border-radius:15px;
  background:#f8f9ff;font-size:17px;transition:all 0.3s;outline:none;font-weight:600;
}
input:focus {border-color:#1a1aff;box-shadow:0 0 0 4px rgba(26,26,255,0.15);transform:translateY(-2px);}
input.error {border-color:#dc3545 !important;animation:shake 0.5s;}
@keyframes shake {0%,100%{transform:translateX(0);}25%{transform:translateX(-5px);}75%{transform:translateX(5px);}}
.captcha-input {text-transform:uppercase;letter-spacing:5px;font-size:19px;font-weight:900;}
.captcha-box {
  display:flex;gap:15px;align-items:center;margin:25px 0;
  background:linear-gradient(135deg,#f8f9ff,#e9ecef);padding:25px;border-radius:20px;
  border:4px solid #1a1aff;box-shadow:0 10px 30px rgba(26,26,255,0.15);
}
.captcha-img {
  background:linear-gradient(135deg,#ff4757,#ff3838);
  color:#fff;font-size:32px;font-weight:900;padding:22px 30px;
  border-radius:15px;min-width:150px;height:80px;display:flex;align-items:center;
  justify-content:center;letter-spacing:6px;text-shadow:3px 3px 6px rgba(0,0,0,0.5);
  box-shadow:0 12px 35px rgba(255,71,87,0.4);transform:rotate(-3deg);
}
button {
  width:100%;padding:20px;background:linear-gradient(135deg,#1a1aff,#4d4dff);
  color:white;border:none;border-radius:15px;font-size:18px;font-weight:800;
  cursor:pointer;transition:all 0.4s;margin:20px 0;letter-spacing:1px;
  box-shadow:0 8px 25px rgba(26,26,255,0.3);text-transform:uppercase;
}
button:hover {transform:translateY(-4px);box-shadow:0 15px 40px rgba(26,26,255,0.45);}
section {display:none;}
.active {display:block;animation:fadeInUp 0.6s ease-out;}
@keyframes fadeInUp {
  from{opacity:0;transform:translateY(40px);}
  to{opacity:1;transform:translateY(0);}
}
.links {text-align:center;margin-top:30px;}
.links span {
  color:#1a1aff;cursor:pointer;font-weight:700;transition:all 0.3s;
  margin:0 20px;display:inline-block;font-size:17px;
}
.links span:hover {color:#4d4dff;transform:scale(1.05);text-shadow:0 2px 8px rgba(26,26,255,0.3);}
.message {
  padding:20px 25px;border-radius:15px;margin-bottom:25px;font-weight:700;
  animation:slideIn 0.6s;box-shadow:0 8px 25px rgba(0,0,0,0.15);
}
.success {background:linear-gradient(135deg,#d4edda,#c3e6cb);color:#155724;border:3px solid #28a745;}
.error {background:linear-gradient(135deg,#f8d7da,#f5c6cb);color:#721c24;border:3px solid #dc3545;}
@media (max-width:768px) {
  body {flex-direction:column;}
  .left,.right {width:100%;}
  .left {padding:50px 25px;text-align:center;}
  .captcha-box {flex-direction:column;text-align:center;}
  .captcha-img {transform:none;}
}
</style>
</head>
<body>

<div class="left">
  <h1>🔐 Secure Reset</h1>
  <p>Enter REGISTERED email + solve CAPTCHA → Go to reset password!</p>
</div>

<div class="right">
  <div class="box">
    
    <!-- Messages -->
    <?php foreach ($messages as $msg): ?>
      <div class="message <?= $msg['type'] ?>"><?= $msg['text'] ?></div>
    <?php endforeach; ?>

    <!-- LOGIN -->
    <section id="login" class="<?= ($current_section === 'login') ? 'active' : '' ?>">
      <h2>👋 Login</h2>
      <form method="POST">
        <input name="email" type="email" placeholder="📧 Email" required autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        <input name="password" type="password" placeholder="🔑 Password" required autocomplete="current-password">
        <button name="login">🚀 Login</button>
      </form>
      <div class="links">
        <span onclick="showSection('signup')">➕ Signup</span> | 
        <span onclick="showSection('reset')">🔄 Reset Password</span>
      </div>
    </section>

    <!-- SIGNUP -->
    <section id="signup" class="<?= $current_section === 'signup' ? 'active' : '' ?>">
      <h2>➕ Create Account</h2>
      <form method="POST">
        <input name="email" type="email" placeholder="📧 Email Address" required autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        <input name="password" type="password" placeholder="🔑 Password (6+ chars)" required autocomplete="new-password" minlength="6">
        <input name="birthday" type="date" required max="<?= date('Y-m-d', strtotime('-13 years')) ?>" value="<?= htmlspecialchars($_POST['birthday'] ?? '') ?>">
        <button name="signup">✅ Create Account</button>
      </form>
      <div class="links">
        <span onclick="showSection('login')">← Login</span>
      </div>
    </section>

    <!-- RESET - ALWAYS REQUIRES EMAIL + CAPTCHA -->
    <section id="reset" class="<?= $current_section === 'reset' ? 'active' : '' ?>">
      <h2>🔄 Reset Password</h2>
      <div style="background:linear-gradient(135deg,#fff3cd,#ffeaa7);padding:20px;border-radius:15px;margin-bottom:25px;border-left:6px solid #ffc107;">
        <strong>⚠️ IMPORTANT:</strong><br>
        <small>Enter your <strong>REGISTERED EMAIL</strong> + solve CAPTCHA below 👇</small>
      </div>
      
      <form method="POST">
        <input name="email" type="email" placeholder="📧 REGISTERED Email (Required)" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        
        <div class="captcha-box">
          <div class="captcha-img"><?= $_SESSION['captcha_code'] ?></div>
          <input name="captcha" class="captcha-input" type="text" placeholder="Enter CAPTCHA above" maxlength="5" required autocomplete="off" value="<?= htmlspecialchars($_POST['captcha'] ?? '') ?>">
        </div>
        
        <button name="reset_init">✅ VERIFY & CONTINUE →</button>
      </form>
      
      <div class="links">
        <span onclick="showSection('login')">🏠 Back to Login</span>
      </div>
    </section>

  </div>
</div>

<script>
function showSection(id) {
  document.querySelectorAll("section").forEach(s => s.classList.remove("active"));
  document.getElementById(id).classList.add("active");
  
  // Auto-focus first input
  setTimeout(() => {
    const input = document.querySelector('.active input[type="email"], .active input[type="text"]');
    input?.focus();
  }, 300);
}

// Enter key submits form
document.addEventListener('DOMContentLoaded', () => {
  document.querySelector('.active input')?.focus();
  
  document.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
      e.target.closest('form')?.submit();
    }
  });
});
</script>

</body>
</html>