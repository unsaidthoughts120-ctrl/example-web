<?php
session_start();
require_once 'config.php';

// DB Connection
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// CRITICAL: Check if email session exists
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['reset_birthday'])) {
    header('Location: index.php');
    exit('Email verification required');
}

$email = $_SESSION['reset_email'];
$birthday = $_SESSION['reset_birthday'];

// Reset Password - NO CAPTCHA
$error = '';
$password_changed = false;

// ONLY SHOW SUCCESS AFTER PASSWORD IS CHANGED
if ($_POST && isset($_POST['new_password'])) {
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // VALIDATION
    if (strlen($new_password) < 6) {
        $error = '❌ Password must be 6+ characters!';
    } elseif ($new_password !== $confirm_password) {
        $error = '❌ Passwords do not match!';
    } else {
        // FINAL DB CHECK + UPDATE
        $stmt = $conn->prepare("SELECT id FROM ken WHERE email = ? AND birthday = ?");
        $stmt->bind_param("ss", $email, $birthday);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 1) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE ken SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $hashed_password, $email);
            
            if ($stmt->execute()) {
                // SUCCESS - DESTROY SESSION
                session_destroy();
                $password_changed = true;
            } else {
                $error = '❌ Update failed. Try again.';
            }
        } else {
            $error = '❌ Invalid credentials.';
            session_destroy();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Enter New Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        * {margin:0;padding:0;box-sizing:border-box;font-family:'Poppins', sans-serif;}
        body { 
            display:flex; 
            min-height:100vh; 
            background:linear-gradient(135deg,#28a745 0%,#20c997 50%,#17a2b8 100%);
            justify-content:center;
            align-items:center;
            padding:20px;
        }
        .container {
            background:rgba(255,255,255,0.98);
            backdrop-filter:blur(25px);
            padding:60px 50px;
            border-radius:25px;
            box-shadow:0 30px 100px rgba(0,0,0,0.25);
            width:100%;
            max-width:480px;
            text-align:center;
            border:4px solid rgba(255,255,255,0.4);
        }
        h2 {
            color:#155724;
            font-size:38px;
            margin-bottom:30px;
            font-weight:900;
            text-shadow:2px 2px 8px rgba(0,0,0,0.2);
        }
        .message {
            padding:25px 35px;
            border-radius:20px;
            margin:30px 0;
            font-weight:800;
            font-size:20px;
            line-height:1.4;
            box-shadow:0 15px 45px rgba(0,0,0,0.15);
        }
        .success {
            background:linear-gradient(135deg,#d4edda 0%,#c3e6cb 100%);
            color:#155724;
            border:5px solid #28a745;
            animation:successBounce 2s infinite;
        }
        .error {
            background:linear-gradient(135deg,#f8d7da 0%,#f5c6cb 100%);
            color:#721c24;
            border:5px solid #dc3545;
            animation:shake 0.8s;
        }
        @keyframes successBounce {
            0%,20%,50%,80%,100% {transform:translateY(0);}
            40% {transform:translateY(-10px);}
            60% {transform:translateY(-5px);}
        }
        @keyframes shake {
            0%,100% {transform:translateX(0);}
            10%,30%,50%,70%,90% {transform:translateX(-8px);}
            20%,40%,60%,80% {transform:translateX(8px);}
        }
        input {
            width:100%;
            padding:25px 35px;
            margin:25px 0;
            border:4px solid #e9ecef;
            border-radius:25px;
            font-size:22px;
            background:rgba(248,249,255,0.9);
            transition:all 0.4s;
            outline:none;
            font-weight:700;
            letter-spacing:1.5px;
            box-shadow:0 8px 25px rgba(0,0,0,0.1);
        }
        input:focus {
            border-color:#28a745;
            box-shadow:0 0 0 8px rgba(40,167,69,0.25), 0 12px 35px rgba(0,0,0,0.2);
            transform:scale(1.02);
        }
        input.error {border-color:#dc3545 !important;animation:shake 0.6s;}
        button {
            width:100%;
            padding:28px;
            background:linear-gradient(135deg,#28a745 0%,#20c997 100%);
            color:white;
            border:none;
            border-radius:25px;
            font-size:26px;
            font-weight:900;
            cursor:pointer;
            transition:all 0.5s;
            margin:25px 0;
            text-transform:uppercase;
            letter-spacing:2px;
            box-shadow:0 15px 45px rgba(40,167,69,0.4);
        }
        button:hover:not(:disabled) {
            transform:translateY(-8px) scale(1.03);
            box-shadow:0 25px 70px rgba(40,167,69,0.6);
        }
        .login-btn {
            background:linear-gradient(135deg,#007bff,#0056b3) !important;
            font-size:24px !important;
            padding:25px !important;
            margin-top:40px !important;
            box-shadow:0 15px 45px rgba(0,123,255,0.4) !important;
            text-decoration:none !important;
            display:inline-block !important;
        }
        .login-btn:hover {
            box-shadow:0 25px 70px rgba(0,123,255,0.6) !important;
        }
        .verified-email {
            background:linear-gradient(135deg,#d1ecf1,#bee5eb);
            padding:30px;
            border-radius:25px;
            margin:30px 0;
            border-left:10px solid #17a2b8;
            font-size:20px;
            font-weight:800;
            color:#0c5460;
            box-shadow:0 15px 45px rgba(23,162,184,0.25);
            animation:verifiedSlide 1s ease-out;
        }
        @keyframes verifiedSlide {
            from {opacity:0;transform:translateX(-50px);}
            to {opacity:1;transform:translateX(0);}
        }
        .password-requirements {
            background:rgba(255,255,255,0.9);
            padding:20px;
            border-radius:20px;
            margin:20px 0;
            border-left:6px solid #28a745;
            font-size:16px;
            text-align:left;
            box-shadow:0 10px 30px rgba(0,0,0,0.1);
        }
        .password-requirements ul {
            list-style: none;
            padding:0;
        }
        .password-requirements li {
            margin:8px 0;
            padding-left:25px;
            position:relative;
        }
        .password-requirements li:before {
            content:"✅";
            position:absolute;
            left:0;
            color:#28a745;
            font-weight:900;
        }
        @media (max-width:600px) {
            .container {padding:40px 30px;margin:20px;}
            h2 {font-size:30px;}
        }
    </style>
</head>
<body>

<div class="container">
    
    <?php if ($password_changed): ?>
        <!-- SUCCESS - NOW GO TO LOGIN -->
        <h2>🎉 PASSWORD CHANGED!</h2>
        <div class="success" style="font-size:22px;">
            <div style="margin-bottom:20px;">✅ Your new password has been saved!</div>
            <div style="font-size:18px;">Click below to login</div>
        </div>
        <a href="index.php" class="login-btn">🚀 LOGIN WITH NEW PASSWORD</a>
    
    <?php else: ?>
        <!-- MUST ENTER NEW PASSWORD FIRST -->
        <h2>🔐 ENTER NEW PASSWORD</h2>
        
        <div class="verified-email">
            <strong>✅ EMAIL VERIFIED:</strong><br>
            <span style="font-size:24px;letter-spacing:2px;color:#17a2b8;"><?= htmlspecialchars($email) ?></span>
        </div>
        
        <div class="password-requirements">
            <strong>📋 Password Requirements:</strong>
            <ul>
                <li>Minimum 6 characters</li>
                <li>Enter twice to confirm</li>
                <li>No other restrictions</li>
            </ul>
        </div>
        
        <form method="POST">
            <input type="password" 
                   name="new_password" 
                   placeholder="🔑 Enter New Password" 
                   required 
                   minlength="6"
                   autocomplete="new-password"
                   value="<?= htmlspecialchars($_POST['new_password'] ?? '') ?>">
            
            <input type="password" 
                   name="confirm_password" 
                   placeholder="🔄 Confirm New Password" 
                   required 
                   minlength="6"
                   autocomplete="new-password"
                   value="<?= htmlspecialchars($_POST['confirm_password'] ?? '') ?>">
            
            <?php if ($error): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>
            
            <button type="submit">✅ CHANGE MY PASSWORD</button>
        </form>
        
        <p style="color:#666;font-size:16px;margin-top:20px;">
            <strong>You MUST enter a new password before returning to login</strong>
        </p>
    <?php endif; ?>

</div>

<script>
    // STRICT VALIDATION - NO WAY TO BYPASS
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const pass1 = document.querySelector('input[name="new_password"]').value;
            const pass2 = document.querySelector('input[name="confirm_password"]').value;
            
            if (pass1.length < 6) {
                e.preventDefault();
                alert('❌ PASSWORD MUST BE AT LEAST 6 CHARACTERS!');
                document.querySelector('input[name="new_password"]').focus();
                return false;
            }
            if (pass1 !== pass2) {
                e.preventDefault();
                alert('❌ BOTH PASSWORDS MUST MATCH EXACTLY!');
                document.querySelector('input[name="confirm_password"]').focus();
                return false;
            }
        });

        // Real-time matching
        document.querySelector('input[name="confirm_password"]').addEventListener('input', function() {
            const pass1 = document.querySelector('input[name="new_password"]').value;
            const pass2 = this.value;
            const isValid = pass1 === pass2 && pass2.length >= 6;
            
            this.style.borderColor = isValid ? '#28a745' : '#dc3545';
            document.querySelector('button[type="submit"]').style.opacity = isValid ? '1' : '0.6';
        });
    }

    // Auto-focus first password field
    setTimeout(() => {
        const firstInput = document.querySelector('input[name="new_password"]');
        if (firstInput && !document.querySelector('.success')) {
            firstInput.focus();
            firstInput.select();
        }
    }, 500);

    // BLOCK BACK BUTTON
    history.pushState(null, null, location.href);
    window.onpopstate = function() {
        history.go(1);
    };

    // Enter key submits
    document.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !document.querySelector('.success')) {
            form?.submit();
        }
    });
</script>

</body>
</html>