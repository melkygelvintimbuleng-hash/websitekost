<?php
/**
 * KostReficy - User Profile
 * Edit profil dan ganti password
 */

require_once '../includes/config.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user data
$user_query = "SELECT * FROM users WHERE id_user = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Process form update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update Profile
        $nama = clean_input($_POST['nama']);
        $email = clean_input($_POST['email']);
        $telepon = clean_input($_POST['telepon']);
        $no_ktp = clean_input($_POST['no_ktp']);
        
        if (empty($nama) || empty($email) || empty($telepon)) {
            $error = 'Nama, email, dan telepon harus diisi!';
        } elseif (!validate_email($email)) {
            $error = 'Format email tidak valid!';
        } else {
            // Check if email already used by other user
            $check_email = "SELECT id_user FROM users WHERE email = ? AND id_user != ?";
            $stmt_check = $conn->prepare($check_email);
            $stmt_check->bind_param("si", $email, $user_id);
            $stmt_check->execute();
            
            if ($stmt_check->get_result()->num_rows > 0) {
                $error = 'Email sudah digunakan user lain!';
            } else {
                $update_query = "UPDATE users SET nama = ?, email = ?, telepon = ?, no_ktp = ? WHERE id_user = ?";
                $stmt_update = $conn->prepare($update_query);
                $stmt_update->bind_param("ssssi", $nama, $email, $telepon, $no_ktp, $user_id);
                
                if ($stmt_update->execute()) {
                    $_SESSION['user_name'] = $nama;
                    $_SESSION['user_email'] = $email;
                    $success = 'Profil berhasil diupdate!';
                    
                    // Refresh user data
                    $stmt->execute();
                    $user = $stmt->get_result()->fetch_assoc();
                } else {
                    $error = 'Gagal update profil!';
                }
            }
        }
    } 
    elseif (isset($_POST['change_password'])) {
        // Change Password
        $password_lama = $_POST['password_lama'];
        $password_baru = $_POST['password_baru'];
        $password_konfirmasi = $_POST['password_konfirmasi'];
        
        if (empty($password_lama) || empty($password_baru) || empty($password_konfirmasi)) {
            $error = 'Semua field password harus diisi!';
        } elseif (!password_verify($password_lama, $user['password'])) {
            $error = 'Password lama salah!';
        } elseif (strlen($password_baru) < 8) {
            $error = 'Password baru minimal 8 karakter!';
        } elseif ($password_baru !== $password_konfirmasi) {
            $error = 'Password baru dan konfirmasi tidak sama!';
        } else {
            $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $update_pass = "UPDATE users SET password = ? WHERE id_user = ?";
            $stmt_pass = $conn->prepare($update_pass);
            $stmt_pass->bind_param("si", $password_hash, $user_id);
            
            if ($stmt_pass->execute()) {
                $success = 'Password berhasil diubah!';
            } else {
                $error = 'Gagal mengubah password!';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - <?= SITE_NAME ?></title>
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
            background: var(--gray);
            color: var(--dark);
        }

        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 0;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
        }

        .btn-logout {
            background: var(--primary-pink);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            border: none;
            cursor: pointer;
            font-weight: 600;
        }

        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: var(--primary-pink);
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        .tab-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .tab-btn {
            flex: 1;
            padding: 15px;
            background: white;
            border: 2px solid var(--primary-pink);
            color: var(--primary-pink);
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
        }

        .tab-content {
            display: none;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .tab-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-pink);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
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
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .tab-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="../index.html" class="logo">🌸 KostReficy</a>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="../kamar.php">Cari Kamar</a>
                <a href="profile.php">Profil</a>
                <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                <form method="POST" action="../logout.php" style="display: inline;">
                    <button type="submit" class="btn-logout">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>⚙️ Pengaturan Profil</h1>
            <p>Kelola informasi pribadi dan keamanan akun Anda</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= $success ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?= $error ?></div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tab-container">
            <button class="tab-btn active" onclick="switchTab('profile')">👤 Informasi Profil</button>
            <button class="tab-btn" onclick="switchTab('password')">🔒 Ganti Password</button>
        </div>

        <!-- Tab 1: Edit Profile -->
        <div id="profile-tab" class="tab-content active">
            <h2 style="color: var(--primary-pink); margin-bottom: 20px;">📝 Edit Profil</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>👤 Nama Lengkap</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>📧 Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>📱 No. Telepon</label>
                        <input type="tel" name="telepon" value="<?= htmlspecialchars($user['telepon']) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>🆔 No. KTP</label>
                    <input type="text" name="no_ktp" value="<?= htmlspecialchars($user['no_ktp'] ?? '') ?>" maxlength="16">
                    <small style="color: #666; font-size: 0.85rem;">16 digit nomor KTP Anda</small>
                </div>

                <button type="submit" name="update_profile" class="btn-submit">💾 Simpan Perubahan</button>
            </form>
        </div>

        <!-- Tab 2: Change Password -->
        <div id="password-tab" class="tab-content">
            <h2 style="color: var(--primary-pink); margin-bottom: 20px;">🔐 Ganti Password</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>🔒 Password Lama</label>
                    <input type="password" name="password_lama" placeholder="Masukkan password lama" required>
                </div>

                <div class="form-group">
                    <label>🔑 Password Baru</label>
                    <input type="password" name="password_baru" id="passwordBaru" placeholder="Minimal 8 karakter" required>
                    <small id="strengthText" style="display: block; margin-top: 5px;"></small>
                </div>

                <div class="form-group">
                    <label>✅ Konfirmasi Password Baru</label>
                    <input type="password" name="password_konfirmasi" id="passwordKonfirmasi" placeholder="Ulangi password baru" required>
                </div>

                <button type="submit" name="change_password" class="btn-submit">🔐 Ubah Password</button>
            </form>
        </div>
    </div>

    <script>
        // Tab Switching
        function switchTab(tab) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tab + '-tab').classList.add('active');
            event.target.classList.add('active');
        }

        // Password Strength Checker
        const passwordBaru = document.getElementById('passwordBaru');
        const strengthText = document.getElementById('strengthText');

        passwordBaru.addEventListener('input', function() {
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

        // Confirm Password Match
        const passwordKonfirmasi = document.getElementById('passwordKonfirmasi');
        
        passwordKonfirmasi.addEventListener('input', function() {
            if (this.value !== passwordBaru.value) {
                this.setCustomValidity('Password tidak sama');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>