<?php
/**
 * KostReficy - Forgot Password
 * Simple password reset (email simulation)
 */

require_once 'includes/config.php';

$error = '';
$success = '';
$step = 1; // Step 1: Email, Step 2: New Password

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['check_email'])) {
        // Step 1: Check if email exists
        $email = clean_input($_POST['email']);
        $user_type = $_POST['user_type'] ?? 'user';
        
        if (empty($email)) {
            $error = 'Email harus diisi!';
        } elseif (!validate_email($email)) {
            $error = 'Format email tidak valid!';
        } else {
            $table = ($user_type == 'pemilik') ? 'pemilik' : 'users';
            $stmt = $conn->prepare("SELECT * FROM $table WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_type'] = $user_type;
                $step = 2;
                $success = 'Email ditemukan! Silakan masukkan password baru Anda.';
            } else {
                $error = 'Email tidak terdaftar dalam sistem!';
            }
        }
    }
    elseif (isset($_POST['reset_password'])) {
        // Step 2: Reset password
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($new_password) || empty($confirm_password)) {
            $error = 'Semua field harus diisi!';
            $step = 2;
        } elseif (strlen($new_password) < 8) {
            $error = 'Password minimal 8 karakter!';
            $step = 2;
        } elseif ($new_password !== $confirm_password) {
            $error = 'Password dan konfirmasi tidak sama!';
            $step = 2;
        } else {
            $email = $_SESSION['reset_email'];
            $user_type = $_SESSION['reset_type'];
            $table = ($user_type == 'pemilik') ? 'pemilik' : 'users';
            
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE $table SET password = ? WHERE email = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("ss", $password_hash, $email);
            
            if ($stmt->execute()) {
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_type']);
                $_SESSION['password_reset_success'] = true;
                redirect('login.php?reset=success');
            } else {
                $error = 'Gagal mereset password!';
                $step = 2;
            }
        }
    }
}

// Check if step 2
if (isset($_SESSION['reset_email'])) {
    $step = 2;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - <?= SITE_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FF1493 0%, #FF69B4 50%, #FFB6C1 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .reset-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 450px;
            width: 100%;
            padding: 40px;
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            font-size: 2rem;
            background: linear-gradient(135deg, #FF1493, #FF69B4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo p {
            color: #666;
            margin-top: 5px;
        }

        .icon {
            text-align: center;
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .alert {
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .step {
            flex: 1;
            text-align: center;
            padding: 10px;
            background: #f5f5f5;
            margin: 0 5px;
            border-radius: 10px;
            font-weight: 600;
            color: #999;
        }

        .step.active {
            background: linear-gradient(135deg, #FF1493, #FF69B4);
            color: white;
        }

        .user-type-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }

        .user-type-btn {
            flex: 1;
            padding: 12px;
            border: 2px solid #FF1493;
            background: white;
            color: #FF1493;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .user-type-btn.active {
            background: linear-gradient(135deg, #FF1493, #FF69B4);
            color: white;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #FF1493;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #FF1493, #FF69B4);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 20, 147, 0.3);
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #666;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .back-link a:hover {
            color: #FF1493;
        }

        .info-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: #666;
        }

        @media (max-width: 480px) {
            .reset-container {
                padding: 30px 20px;
            }

            .logo h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="logo">
            <h1>🌸 KostReficy</h1>
            <p>Reset Password</p>
        </div>

        <div class="icon">
            <?= $step == 1 ? '🔐' : '🔑' ?>
        </div>

        <div class="steps">
            <div class="step <?= $step == 1 ? 'active' : '' ?>">1. Verifikasi Email</div>
            <div class="step <?= $step == 2 ? 'active' : '' ?>">2. Password Baru</div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= $success ?></div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <!-- Step 1: Email Verification -->
            <form method="POST" action="">
                <div class="user-type-toggle">
                    <button type="button" class="user-type-btn active" data-type="user">
                        👧 Penyewa
                    </button>
                    <button type="button" class="user-type-btn" data-type="pemilik">
                        🏠 Pemilik
                    </button>
                </div>

                <input type="hidden" name="user_type" id="userType" value="user">

                <div class="info-box">
                    ℹ️ Masukkan email yang terdaftar di akun Anda. Kami akan memverifikasi email tersebut.
                </div>

                <div class="form-group">
                    <label for="email">📧 Email Terdaftar</label>
                    <input type="email" id="email" name="email" placeholder="email@example.com" required>
                </div>

                <button type="submit" name="check_email" class="btn-submit">
                    🔍 Verifikasi Email
                </button>
            </form>

        <?php else: ?>
            <!-- Step 2: New Password -->
            <form method="POST" action="">
                <div class="info-box">
                    ✅ Email: <strong><?= htmlspecialchars($_SESSION['reset_email']) ?></strong><br>
                    Silakan masukkan password baru Anda.
                </div>

                <div class="form-group">
                    <label for="new_password">🔑 Password Baru</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Minimal 8 karakter" required>
                    <small id="strengthText" style="display: block; margin-top: 5px;"></small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">✅ Konfirmasi Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password baru" required>
                </div>

                <button type="submit" name="reset_password" class="btn-submit">
                    🔐 Reset Password
                </button>
            </form>
        <?php endif; ?>

        <div class="back-link">
            <a href="login.php">← Kembali ke Login</a>
        </div>
    </div>

    <script>
        // User type toggle
        const toggleButtons = document.querySelectorAll('.user-type-btn');
        const userTypeInput = document.getElementById('userType');

        if (toggleButtons.length > 0) {
            toggleButtons.forEach(button => {
                button.addEventListener('click', () => {
                    toggleButtons.forEach(btn => btn.classList.remove('active'));
                    button.classList.add('active');
                    userTypeInput.value = button.dataset.type;
                });
            });
        }

        // Password strength checker (only for step 2)
        const newPassword = document.getElementById('new_password');
        if (newPassword) {
            const strengthText = document.getElementById('strengthText');

            newPassword.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;

                if (password.length >= 8) strength++;
                if (password.length >= 12) strength++;
                if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
                if (/\d/.test(password)) strength++;
                if (/[^a-zA-Z\d]/.test(password)) strength++;

                if (strength < 2) {
                    strengthText.textContent = '❌ Password lemah';
                    strengthText.style.color = '#dc3545';
                } else if (strength < 4) {
                    strengthText.textContent = '⚠️ Password sedang';
                    strengthText.style.color = '#ffc107';
                } else {
                    strengthText.textContent = '✅ Password kuat';
                    strengthText.style.color = '#28a745';
                }
            });

            // Confirm password match
            const confirmPassword = document.getElementById('confirm_password');
            confirmPassword.addEventListener('input', function() {
                if (this.value !== newPassword.value) {
                    this.setCustomValidity('Password tidak sama');
                } else {
                    this.setCustomValidity('');
                }
            });
        }
    </script>
</body>
</html>