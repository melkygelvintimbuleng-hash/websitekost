<?php
/**
 * KostReficy - Booking Form (FIXED - Include kota)
 * Form pemesanan kamar kost
 */

require_once 'includes/config.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    redirect('login.php');
}

// Get kamar ID
$id_kamar = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_kamar == 0) {
    redirect('kamar.php');
}

// Get kamar details - FIXED: Include kota column
$query = "SELECT k.*, p.nama as nama_pemilik FROM kamar k 
          JOIN pemilik p ON k.id_pemilik = p.id_pemilik 
          WHERE k.id_kamar = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id_kamar);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    redirect('kamar.php');
}

$kamar = $result->fetch_assoc();

// Get user data
$user_id = $_SESSION['user_id'];
$user_query = "SELECT * FROM users WHERE id_user = ?";
$stmt_user = $conn->prepare($user_query);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();

$error = '';
$success = '';

// Process booking
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = clean_input($_POST['nama']);
    $email = clean_input($_POST['email']);
    $telepon = clean_input($_POST['telepon']);
    $no_ktp = clean_input($_POST['no_ktp']);
    $tanggal_mulai = clean_input($_POST['tanggal_mulai']);
    $durasi = intval($_POST['durasi']);
    $tipe_sewa = clean_input($_POST['tipe_sewa']);
    $catatan = clean_input($_POST['catatan']);
    
    // Validation
    if (empty($nama) || empty($email) || empty($telepon) || empty($tanggal_mulai) || $durasi == 0) {
        $error = 'Semua field wajib diisi!';
    } elseif ($tipe_sewa == 'bulanan' && $durasi < 1) {
        $error = 'Durasi minimal 1 bulan!';
    } elseif ($tipe_sewa == 'harian' && $durasi < 3) {
        $error = 'Durasi minimal 3 hari!';
    } else {
        // Calculate total
        $harga_per_unit = ($tipe_sewa == 'bulanan') ? $kamar['harga_bulanan'] : $kamar['harga_harian'];
        $total_biaya = $harga_per_unit * $durasi;
        
        // Generate booking code
        $kode_booking = generate_booking_code();
        
        // Insert booking
        $insert_query = "INSERT INTO booking (kode_booking, id_kamar, id_user, tanggal_mulai, durasi, tipe_sewa, total_biaya, catatan, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt_insert = $conn->prepare($insert_query);
        $stmt_insert->bind_param("siisisds", $kode_booking, $id_kamar, $user_id, $tanggal_mulai, $durasi, $tipe_sewa, $total_biaya, $catatan);
        
        if ($stmt_insert->execute()) {
            $_SESSION['booking_success'] = [
                'kode' => $kode_booking,
                'kamar' => $kamar['nama_kost'],
                'total' => $total_biaya
            ];
            redirect('user/dashboard.php');
        } else {
            $error = 'Gagal menyimpan booking. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Kamar - <?= SITE_NAME ?></title>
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

        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .booking-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        .form-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.8rem;
            color: var(--primary-pink);
            margin-bottom: 20px;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            min-height: 100px;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #999;
            font-size: 0.85rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .radio-group {
            display: flex;
            gap: 20px;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .radio-option input[type="radio"] {
            width: auto;
        }

        /* Summary Section */
        .summary-section {
            position: sticky;
            top: 20px;
            height: fit-content;
        }

        .summary-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .kamar-info {
            padding-bottom: 20px;
            border-bottom: 2px solid var(--gray);
            margin-bottom: 20px;
        }

        .kamar-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark);
        }

        .kamar-location {
            color: #666;
            font-size: 0.9rem;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .location-address {
            color: #666;
        }

        .location-city {
            color: var(--primary-pink);
            font-weight: 600;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--gray);
        }

        .summary-item label {
            color: #666;
        }

        .summary-item strong {
            color: var(--dark);
        }

        .total-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid var(--primary-pink);
        }

        .total-label {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
        }

        .total-amount {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-pink);
            margin-top: 10px;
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
            margin-top: 20px;
            transition: transform 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 20, 147, 0.3);
        }

        .terms {
            margin-top: 15px;
            padding: 15px;
            background: var(--gray);
            border-radius: 10px;
            font-size: 0.85rem;
            color: #666;
        }

        @media (max-width: 768px) {
            .booking-container {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .summary-section {
                position: static;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.html" class="logo">🌸 KostReficy</a>
            <div style="display: flex; gap: 20px; align-items: center;">
                <span>Halo, <?= htmlspecialchars($user['nama']) ?></span>
                <a href="user/dashboard.php" style="text-decoration: none; color: var(--primary-pink); font-weight: 600;">Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="booking-container">
            <!-- Form Section -->
            <div class="form-section">
                <h2 class="section-title">📝 Form Pemesanan</h2>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" action="" id="bookingForm">
                    <div class="form-group">
                        <label>👤 Nama Lengkap</label>
                        <input type="text" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" readonly style="background: var(--gray);">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>📧 Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background: var(--gray);">
                        </div>

                        <div class="form-group">
                            <label>📱 No. Telepon</label>
                            <input type="tel" name="telepon" value="<?= htmlspecialchars($user['telepon']) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>🆔 No. KTP</label>
                        <input type="text" name="no_ktp" placeholder="Masukkan nomor KTP" maxlength="16" required>
                        <small>16 digit nomor KTP Anda</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>📅 Tanggal Mulai Sewa</label>
                            <input type="date" name="tanggal_mulai" id="tanggalMulai" min="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="form-group">
                            <label>⏱️ Durasi Sewa</label>
                            <input type="number" name="durasi" id="durasi" min="1" value="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>📋 Tipe Sewa</label>
                        <div class="radio-group">
                            <label class="radio-option">
                                <input type="radio" name="tipe_sewa" value="bulanan" id="bulanan" checked>
                                <span>Bulanan</span>
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="tipe_sewa" value="harian" id="harian" <?= $kamar['harga_harian'] == 0 ? 'disabled' : '' ?>>
                                <span>Harian</span>
                            </label>
                        </div>
                        <small id="minDurasi">Minimal: 1 bulan</small>
                    </div>

                    <div class="form-group">
                        <label>📝 Catatan Tambahan (Opsional)</label>
                        <textarea name="catatan" placeholder="Pesan atau permintaan khusus..."></textarea>
                    </div>

                    <div class="terms">
                        <strong>⚠️ Syarat & Ketentuan:</strong><br>
                        - Pembayaran dilakukan setelah konfirmasi dari pemilik<br>
                        - Booking dapat dibatalkan maksimal 3 hari sebelum tanggal mulai<br>
                        - Pembayaran uang muka 50% untuk konfirmasi booking<br>
                        - Pembayaran penuh dilakukan saat masuk kost
                    </div>

                    <button type="submit" class="btn-submit">🏠 Kirim Pemesanan</button>
                </form>
            </div>

            <!-- Summary Section -->
            <div class="summary-section">
                <div class="summary-card">
                    <h3 style="color: var(--primary-pink); margin-bottom: 20px;">📊 Ringkasan Pesanan</h3>

                    <div class="kamar-info">
                        <div class="kamar-name"><?= htmlspecialchars($kamar['nama_kost']) ?></div>
                        <div class="kamar-location">
                            <span class="location-address">📍 <?= htmlspecialchars($kamar['alamat']) ?></span>
                            <?php if (!empty($kamar['kota'])): ?>
                                <span class="location-city">📌 <?= htmlspecialchars($kamar['kota']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="summary-item">
                        <label>Harga per Bulan:</label>
                        <strong id="hargaBulanan"><?= rupiah($kamar['harga_bulanan']) ?></strong>
                    </div>

                    <?php if ($kamar['harga_harian'] > 0): ?>
                        <div class="summary-item" id="hargaHarianRow" style="display: none;">
                            <label>Harga per Hari:</label>
                            <strong id="hargaHarian"><?= rupiah($kamar['harga_harian']) ?></strong>
                        </div>
                    <?php endif; ?>

                    <div class="summary-item">
                        <label>Durasi:</label>
                        <strong id="durasiText">1 bulan</strong>
                    </div>

                    <div class="total-section">
                        <div class="total-label">Total Biaya:</div>
                        <div class="total-amount" id="totalBiaya"><?= rupiah($kamar['harga_bulanan']) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const hargaBulanan = <?= $kamar['harga_bulanan'] ?>;
        const hargaHarian = <?= $kamar['harga_harian'] ?>;
        const durasiInput = document.getElementById('durasi');
        const tipeBulanan = document.getElementById('bulanan');
        const tipeHarian = document.getElementById('harian');
        const minDurasi = document.getElementById('minDurasi');
        const totalBiayaEl = document.getElementById('totalBiaya');
        const durasiTextEl = document.getElementById('durasiText');
        const hargaBulananRow = document.getElementById('hargaBulanan').parentElement;
        const hargaHarianRow = document.getElementById('hargaHarianRow');

        function formatRupiah(angka) {
            return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function hitungTotal() {
            const durasi = parseInt(durasiInput.value) || 1;
            const tipe = tipeBulanan.checked ? 'bulanan' : 'harian';
            
            let total, durasiText;
            
            if (tipe === 'bulanan') {
                total = hargaBulanan * durasi;
                durasiText = durasi + ' bulan';
                minDurasi.textContent = 'Minimal: 1 bulan';
                durasiInput.min = 1;
                
                hargaBulananRow.style.display = 'flex';
                if (hargaHarianRow) hargaHarianRow.style.display = 'none';
            } else {
                total = hargaHarian * durasi;
                durasiText = durasi + ' hari';
                minDurasi.textContent = 'Minimal: 3 hari';
                durasiInput.min = 3;
                
                hargaBulananRow.style.display = 'none';
                if (hargaHarianRow) hargaHarianRow.style.display = 'flex';
            }
            
            totalBiayaEl.textContent = formatRupiah(total);
            durasiTextEl.textContent = durasiText;
        }

        durasiInput.addEventListener('input', hitungTotal);
        tipeBulanan.addEventListener('change', hitungTotal);
        if (tipeHarian) tipeHarian.addEventListener('change', hitungTotal);

        // Form validation
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const durasi = parseInt(durasiInput.value);
            const tipe = tipeBulanan.checked ? 'bulanan' : 'harian';
            
            if (tipe === 'bulanan' && durasi < 1) {
                e.preventDefault();
                alert('Durasi minimal 1 bulan!');
                return false;
            }
            
            if (tipe === 'harian' && durasi < 3) {
                e.preventDefault();
                alert('Durasi minimal 3 hari!');
                return false;
            }
        });

        // Initialize
        hitungTotal();
    </script>
</body>
</html>