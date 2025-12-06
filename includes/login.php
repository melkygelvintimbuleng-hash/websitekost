<?php
/**
 * KostReficy - Login Page
 * Handle user and pemilik login
 */

require_once 'includes/config.php';

// Redirect if already logged in
if (is_logged_in()) {
    if (is_user()) {
        redirect('user/dashboard.php');
    } else {
        redirect('admin/dashboard.php');
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $user_type = clean_input($_POST['user_type']); // 'user' or 'pemilik'
    
    // Validate input
    if (empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi!';
    } else {
        // Choose table based on user type
        $table = ($user_type === 'pemilik') ? 'pemilik' : 'users';
        $id_field = ($user_type === 'pemilik') ? 'id_pemilik' : 'id_user';
        
        // Query user
        $query = "SELECT * FROM $table WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session
                set_user_session(
                    $user[$id_field],
                    $user['nama'],
                    $user_type,
                    ['email' => $user['email']]
                );
                
                // Check if there's a redirect URL
                $redirect_url = $_SESSION['redirect_after_login'] ?? null;
                unset($_SESSION['redirect_after_login']);
                
                if ($redirect_url) {
                    header('Location: ' . $redirect_url);
                } else {
                    // Default redirect
                    set_flash_message('Selamat datang, ' . $user['nama'] . '!', 'success');
                    if ($user_type === 'pemilik') {
                        redirect('admin/dashboard.php');
                    } else {
                        redirect('user/dashboard.php');
                    }
                }
            } else {
                $error = 'Password salah!';
            }
        } else {
            $error = 'Email tidak ditemukan!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= SITE_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-pink: #FF1493;
            --light-pink: #FFB6C1;
            --rose: #FF69B4;
            --white: #FFFFFF;
            --dark: #333333;
            --gray: #F5F5F5;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--light-pink), var(--rose));
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            padding: 40px 30px;
            text-align: center;
            color: white;
        }

        .login-header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .login-header p {
            opacity: 0.9;
        }

        .login-body {
            padding: 40px 30px;
        }

        .error-message {
            background: #fee;
            border: 2px solid #f88;
            color: #c33;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .success-message {
            background: #dfd;
            border: 2px solid #8d8;
            color: #373;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-pink);
        }

        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }

        .radio-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-weight: 400;
        }

        .radio-group input[type="radio"] {
            width: auto;
            margin: 0;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 20, 147, 0.3);
        }

        .login-footer {
            text-align: center;
            padding: 20px 30px;
            background: var(--gray);
        }

        .login-footer a {
            color: var(--primary-pink);
            text-decoration: none;
            font-weight: 600;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        .back-home {
            text-align: center;
            margin-top: 20px;
        }

        .back-home a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }

        @media (max-width: 480px) {
            .login-header h1 {
                font-size: 1.5rem;
            }

            .login-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🌸 KostReficy</h1>
            <p>Silakan login untuk melanjutkan</p>
        </div>

        <div class="login-body">
            <?php if (isset($error)): ?>
                <div class="error-message">❌ <?= $error ?></div>
            <?php endif; ?>

            <?= display_flash_message('error') ?>
            <?= display_flash_message('success') ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>📧 Email</label>
                    <input type="email" name="email" placeholder="nama@email.com" required value="<?= isset($email) ? htmlspecialchars($email) : '' ?>">
                </div>

                <div class="form-group">
                    <label>🔒 Password</label>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>

                <div class="form-group">
                    <label>👤 Login Sebagai</label>
                    <div class="radio-group">
                        <label>
                            <input type="radio" name="user_type" value="user" <?= (!isset($user_type) || $user_type === 'user') ? 'checked' : '' ?>>
                            Penyewa
                        </label>
                        <label>
                            <input type="radio" name="user_type" value="pemilik" <?= (isset($user_type) && $user_type === 'pemilik') ? 'checked' : '' ?>>
                            Pemilik Kost
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn-login">Login</button>
            </form>
        </div>

        <div class="login-footer">
            Belum punya akun? <a href="register.php">Daftar Sekarang</a>
        </div>
    </div>

    <div class="back-home">
        <a href="index.html">← Kembali ke Beranda</a>
    </div>
</body>
</html>