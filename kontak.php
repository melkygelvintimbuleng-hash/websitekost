<?php
/**
 * KostReficy - Kontak Page
 * Halaman kontak untuk menghubungi admin
 */

require_once 'includes/config.php';

$success = '';
$error = '';

// Process contact form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = clean_input($_POST['nama']);
    $email = clean_input($_POST['email']);
    $subjek = clean_input($_POST['subjek']);
    $pesan = clean_input($_POST['pesan']);
    
    if (empty($nama) || empty($email) || empty($subjek) || empty($pesan)) {
        $error = 'Semua field harus diisi!';
    } elseif (!validate_email($email)) {
        $error = 'Format email tidak valid!';
    } else {
        // In real application, send email here
        // For now, just show success message
        $success = 'Pesan Anda berhasil dikirim! Kami akan segera menghubungi Anda.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak - <?= SITE_NAME ?></title>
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
            color: var(--dark);
            background: var(--gray);
        }

        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 0;
        }

        .nav-container {
            max-width: 1200px;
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

        .nav-links a {
            margin-left: 2rem;
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .hero-section {
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            padding: 60px 40px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 40px;
        }

        .hero-section h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .contact-info {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .contact-info h2 {
            color: var(--primary-pink);
            margin-bottom: 25px;
        }

        .info-item {
            display: flex;
            align-items: start;
            gap: 15px;
            margin-bottom: 25px;
            padding: 20px;
            background: var(--gray);
            border-radius: 15px;
            transition: transform 0.3s;
        }

        .info-item:hover {
            transform: translateX(5px);
        }

        .info-icon {
            font-size: 2rem;
        }

        .info-content h3 {
            margin-bottom: 5px;
            color: var(--dark);
        }

        .info-content p {
            color: #666;
        }

        .contact-form {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .contact-form h2 {
            color: var(--primary-pink);
            margin-bottom: 25px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-pink);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 150px;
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
            box-shadow: 0 10px 20px rgba(255, 20, 147, 0.3);
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .social-link {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 1.5rem;
            transition: transform 0.3s;
        }

        .social-link:hover {
            transform: scale(1.1);
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .hero-section h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.html" class="logo">🌸 KostReficy</a>
            <div class="nav-links">
                <a href="index.html">Beranda</a>
                <a href="kamar.php">Cari Kamar</a>
                <a href="kontak.php">Kontak</a>
                <a href="login.php">Login</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="container">
        <div class="hero-section">
            <h1>📞 Hubungi Kami</h1>
            <p>Ada pertanyaan? Kami siap membantu Anda!</p>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Contact Info -->
            <div class="contact-info">
                <h2>💬 Informasi Kontak</h2>

                <div class="info-item">
                    <div class="info-icon">📍</div>
                    <div class="info-content">
                        <h3>Alamat</h3>
                        <p>Jl. Raya Trans Sulawesi<br>Manado, Sulawesi Utara 95115</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">📧</div>
                    <div class="info-content">
                        <h3>Email</h3>
                        <p>info@kostreficy.com<br>support@kostreficy.com</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">📱</div>
                    <div class="info-content">
                        <h3>Telepon</h3>
                        <p>+62 812-3456-7890<br>+62 821-9876-5432</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">⏰</div>
                    <div class="info-content">
                        <h3>Jam Operasional</h3>
                        <p>Senin - Jumat: 09.00 - 17.00 WIB<br>Sabtu: 09.00 - 14.00 WIB<br>Minggu: Libur</p>
                    </div>
                </div>

                <h3 style="margin-top: 30px; margin-bottom: 15px;">Follow Kami:</h3>
                <div class="social-links">
                    <a href="#" class="social-link">📘</a>
                    <a href="#" class="social-link">📷</a>
                    <a href="#" class="social-link">🐦</a>
                    <a href="#" class="social-link">💬</a>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="contact-form">
                <h2>✉️ Kirim Pesan</h2>

                <?php if ($success): ?>
                    <div class="alert alert-success">✅ <?= $success ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">❌ <?= $error ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>👤 Nama Lengkap</label>
                        <input type="text" name="nama" placeholder="Masukkan nama Anda" required>
                    </div>

                    <div class="form-group">
                        <label>📧 Email</label>
                        <input type="email" name="email" placeholder="email@example.com" required>
                    </div>

                    <div class="form-group">
                        <label>📋 Subjek</label>
                        <select name="subjek" required>
                            <option value="">Pilih subjek...</option>
                            <option value="Pertanyaan Umum">Pertanyaan Umum</option>
                            <option value="Pendaftaran Kost">Pendaftaran Kost</option>
                            <option value="Masalah Booking">Masalah Booking</option>
                            <option value="Keluhan">Keluhan</option>
                            <option value="Saran">Saran</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>💬 Pesan</label>
                        <textarea name="pesan" placeholder="Tulis pesan Anda di sini..." required></textarea>
                    </div>

                    <button type="submit" class="btn-submit">📩 Kirim Pesan</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>