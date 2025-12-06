<?php
/**
 * KostReficy - Admin Dashboard (FIXED - Kolom Kota)
 * Main dashboard for pemilik kost
 */

require_once '../includes/config.php';

// Require pemilik login
require_pemilik();

$pemilik_id = $_SESSION['pemilik_id'];

// Get statistics
$stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM kamar WHERE id_pemilik = ?) as total_kamar,
        (SELECT COUNT(*) FROM booking b JOIN kamar k ON b.id_kamar = k.id_kamar WHERE k.id_pemilik = ?) as total_booking,
        (SELECT COUNT(*) FROM booking b JOIN kamar k ON b.id_kamar = k.id_kamar WHERE k.id_pemilik = ? AND b.status = 'pending') as pending_approval,
        (SELECT COALESCE(SUM(b.total_biaya), 0) FROM booking b JOIN kamar k ON b.id_kamar = k.id_kamar WHERE k.id_pemilik = ? AND b.status = 'approved') as total_pendapatan
";

$stmt = $conn->prepare($stats_query);
$stmt->bind_param("iiii", $pemilik_id, $pemilik_id, $pemilik_id, $pemilik_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get recent bookings (pending approval)
$recent_bookings_query = "
    SELECT b.*, k.nama_kost, u.nama as nama_user 
    FROM booking b
    JOIN kamar k ON b.id_kamar = k.id_kamar
    JOIN users u ON b.id_user = u.id_user
    WHERE k.id_pemilik = ? AND b.status = 'pending'
    ORDER BY b.created_at DESC
    LIMIT 5
";

$stmt_bookings = $conn->prepare($recent_bookings_query);
$stmt_bookings->bind_param("i", $pemilik_id);
$stmt_bookings->execute();
$recent_bookings = $stmt_bookings->get_result();

// Get kamar list
$kamar_query = "SELECT * FROM kamar WHERE id_pemilik = ? ORDER BY created_at DESC LIMIT 5";
$stmt_kamar = $conn->prepare($kamar_query);
$stmt_kamar->bind_param("i", $pemilik_id);
$stmt_kamar->execute();
$kamar_list = $stmt_kamar->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - <?= SITE_NAME ?></title>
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
            position: sticky;
            top: 0;
            z-index: 100;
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
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .nav-links a:hover {
            background: var(--gray);
            color: var(--primary-pink);
        }

        .nav-links a.active {
            background: var(--primary-pink);
            color: white;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            background: var(--gray);
            border-radius: 25px;
        }

        .btn-logout {
            padding: 8px 20px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
        }

        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .welcome-banner {
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(255, 20, 147, 0.3);
        }

        .welcome-banner h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-pink);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 1rem;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 30px;
        }

        .content-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 1.3rem;
            color: var(--primary-pink);
        }

        .btn-add {
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.3s;
        }

        .btn-add:hover {
            transform: translateY(-2px);
        }

        .list-item {
            padding: 15px;
            border-bottom: 1px solid var(--gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .list-item:last-child {
            border-bottom: none;
        }

        .list-item:hover {
            background: var(--gray);
            border-radius: 8px;
        }

        .item-info h4 {
            color: var(--dark);
            margin-bottom: 5px;
        }

        .item-info p {
            color: #666;
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-tersedia {
            background: #D4EDDA;
            color: #155724;
        }

        .status-hampir-penuh {
            background: #FFF3CD;
            color: #856404;
        }

        .status-penuh {
            background: #F8D7DA;
            color: #721C24;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 15px;
        }

        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .welcome-banner h1 {
                font-size: 1.8rem;
            }

            .nav-links {
                gap: 10px;
            }

            .nav-links a {
                padding: 6px 12px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="../index.html" class="logo">🌸 <?= SITE_NAME ?></a>
            <div class="nav-links">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="kelola-kamar.php">Kelola Kamar</a>
                <a href="kelola-booking.php">Kelola Booking</a>
                <div class="user-info">
                    <span>👤 <?= htmlspecialchars(get_user_name()) ?></span>
                </div>
                <a href="../logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h1>👋 Selamat Datang, <?= htmlspecialchars(get_user_name()) ?>!</h1>
            <p>Kelola kamar kost dan booking Anda dengan mudah</p>
        </div>

        <!-- Flash Messages -->
        <?= display_flash_message('success') ?>
        <?= display_flash_message('error') ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">🏠</div>
                <div class="stat-value"><?= $stats['total_kamar'] ?></div>
                <div class="stat-label">Total Kamar</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-value"><?= $stats['total_booking'] ?></div>
                <div class="stat-label">Total Booking</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-value"><?= $stats['pending_approval'] ?></div>
                <div class="stat-label">Pending Approval</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-value"><?= rupiah($stats['total_pendapatan']) ?></div>
                <div class="stat-label">Total Pendapatan</div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Bookings -->
            <div class="content-section">
                <div class="section-header">
                    <h3 class="section-title">⏳ Booking Menunggu Persetujuan</h3>
                </div>

                <?php if ($recent_bookings->num_rows > 0): ?>
                    <?php while ($booking = $recent_bookings->fetch_assoc()): 
                        // Calculate time ago
                        $timestamp = strtotime($booking['created_at']);
                        $difference = time() - $timestamp;
                        
                        if ($difference < 60) {
                            $time_text = 'baru saja';
                        } elseif ($difference < 3600) {
                            $time_text = floor($difference / 60) . ' menit yang lalu';
                        } elseif ($difference < 86400) {
                            $time_text = floor($difference / 3600) . ' jam yang lalu';
                        } else {
                            $time_text = floor($difference / 86400) . ' hari yang lalu';
                        }
                    ?>
                        <div class="list-item">
                            <div class="item-info">
                                <h4><?= htmlspecialchars($booking['kode_booking']) ?></h4>
                                <p><?= htmlspecialchars($booking['nama_kost']) ?> • <?= htmlspecialchars($booking['nama_user']) ?></p>
                                <p style="font-size: 0.8rem; color: #999;"><?= $time_text ?></p>
                            </div>
                            <a href="kelola-booking.php?status=pending" class="btn-add" style="padding: 8px 15px; font-size: 0.85rem;">Lihat</a>
                        </div>
                    <?php endwhile; ?>
                    <a href="kelola-booking.php?status=pending" style="display: block; text-align: center; margin-top: 15px; color: var(--primary-pink); text-decoration: none; font-weight: 600;">Lihat Semua →</a>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <p>Tidak ada booking yang menunggu persetujuan</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Kamar List -->
            <div class="content-section">
                <div class="section-header">
                    <h3 class="section-title">🏠 Daftar Kamar</h3>
                    <a href="kelola-kamar.php" class="btn-add">+ Tambah Kamar</a>
                </div>

                <?php if ($kamar_list->num_rows > 0): ?>
                    <?php while ($kamar = $kamar_list->fetch_assoc()): ?>
                        <div class="list-item">
                            <div class="item-info">
                                <h4><?= htmlspecialchars($kamar['nama_kost']) ?></h4>
                                <!-- FIXED LINE 440 - Handle empty kota -->
                                <p>📍 <?= !empty($kamar['kota']) ? htmlspecialchars($kamar['kota']) : htmlspecialchars(substr($kamar['alamat'], 0, 30)) . '...' ?> • <?= rupiah($kamar['harga_bulanan']) ?>/bulan</p>
                            </div>
                            <span class="status-badge status-<?= str_replace('_', '-', $kamar['status']) ?>">
                                <?= ucfirst(str_replace('_', ' ', $kamar['status'])) ?>
                            </span>
                        </div>
                    <?php endwhile; ?>
                    <a href="kelola-kamar.php" style="display: block; text-align: center; margin-top: 15px; color: var(--primary-pink); text-decoration: none; font-weight: 600;">Lihat Semua →</a>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🏠</div>
                        <p>Belum ada kamar. Tambahkan kamar pertama Anda!</p>
                        <a href="kelola-kamar.php" class="btn-add" style="margin-top: 15px; display: inline-block;">+ Tambah Kamar</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>