<?php
/**
 * KostReficy - User Dashboard
 * Dashboard untuk penyewa/user
 */

require_once '../includes/config.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Get user stats
$stats_query = "
    SELECT 
        COUNT(*) as total_booking,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM booking WHERE id_user = ?
";
$stmt_stats = $conn->prepare($stats_query);
$stmt_stats->bind_param("i", $user_id);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();

// Get bookings
$bookings_query = "
    SELECT b.*, k.nama_kost, k.alamat, k.kota, k.foto_utama, p.nama as nama_pemilik, p.telepon, p.whatsapp
    FROM booking b
    JOIN kamar k ON b.id_kamar = k.id_kamar
    JOIN pemilik p ON k.id_pemilik = p.id_pemilik
    WHERE b.id_user = ?
    ORDER BY b.created_at DESC
    LIMIT 10
";
$stmt_bookings = $conn->prepare($bookings_query);
$stmt_bookings->bind_param("i", $user_id);
$stmt_bookings->execute();
$bookings = $stmt_bookings->get_result();

// Check for success message
$success_message = '';
if (isset($_SESSION['booking_success'])) {
    $booking_data = $_SESSION['booking_success'];
    $success_message = "Booking berhasil! Kode booking: <strong>{$booking_data['kode']}</strong>";
    unset($_SESSION['booking_success']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= SITE_NAME ?></title>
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
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .welcome-section {
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(255, 20, 147, 0.3);
        }

        .welcome-section h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .welcome-section p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 3rem;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-pink);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 1rem;
        }

        .section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 1.8rem;
            color: var(--primary-pink);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s;
            display: inline-block;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
        }

        .bookings-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bookings-table thead {
            background: var(--gray);
        }

        .bookings-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
        }

        .bookings-table td {
            padding: 15px;
            border-bottom: 1px solid var(--gray);
        }

        .bookings-table tbody tr:hover {
            background: var(--gray);
        }

        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: #FFF3CD;
            color: #856404;
        }

        .status-approved {
            background: #D4EDDA;
            color: #155724;
        }

        .status-rejected {
            background: #F8D7DA;
            color: #721C24;
        }

        .booking-actions {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            border: none;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }

        .btn-detail {
            background: var(--primary-pink);
            color: white;
        }

        .btn-whatsapp {
            background: #25D366;
            color: white;
        }

        .btn-cancel {
            background: #dc3545;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state-icon {
            font-size: 5rem;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #666;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .welcome-section h1 {
                font-size: 1.8rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .bookings-table {
                font-size: 0.9rem;
            }

            .bookings-table th,
            .bookings-table td {
                padding: 10px;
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
                <span><?= htmlspecialchars($user_name) ?></span>
                <form method="POST" action="../logout.php" style="display: inline;">
                    <button type="submit" class="btn-logout">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1>👋 Selamat Datang, <?= htmlspecialchars($user_name) ?>!</h1>
            <p>Kelola semua booking kamar kost Anda di sini</p>
        </div>

        <!-- Success Message -->
        <?php if ($success_message): ?>
            <div class="alert-success">
                ✅ <?= $success_message ?>. Silakan tunggu konfirmasi dari pemilik kost.
            </div>
        <?php endif; ?>

        <!-- Flash Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert-success">
                ✅ <?= $_SESSION['success_message'] ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                ❌ <?= $_SESSION['error_message'] ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-number"><?= $stats['total_booking'] ?></div>
                <div class="stat-label">Total Booking</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?= $stats['pending'] ?></div>
                <div class="stat-label">Menunggu Konfirmasi</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?= $stats['approved'] ?></div>
                <div class="stat-label">Disetujui</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">❌</div>
                <div class="stat-number"><?= $stats['rejected'] ?></div>
                <div class="stat-label">Ditolak</div>
            </div>
        </div>

        <!-- Bookings Section -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">📜 Riwayat Booking</h2>
                <a href="../kamar.php" class="btn-primary">+ Cari Kamar Baru</a>
            </div>

            <?php if ($bookings->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="bookings-table">
                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Nama Kost</th>
                                <th>Tanggal Mulai</th>
                                <th>Durasi</th>
                                <th>Total Biaya</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($booking = $bookings->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= $booking['kode_booking'] ?></strong></td>
                                    <td>
                                        <div style="font-weight: 600;"><?= htmlspecialchars($booking['nama_kost']) ?></div>
                                        <small style="color: #666;">📍 <?= htmlspecialchars($booking['kota']) ?></small>
                                    </td>
                                    <td><?= tanggal_indo($booking['tanggal_mulai']) ?></td>
                                    <td><?= $booking['durasi'] ?> <?= $booking['tipe_sewa'] == 'bulanan' ? 'bulan' : 'hari' ?></td>
                                    <td><strong><?= rupiah($booking['total_biaya']) ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?= $booking['status'] ?>">
                                            <?php
                                            echo match($booking['status']) {
                                                'pending' => '⏳ Pending',
                                                'approved' => '✅ Disetujui',
                                                'rejected' => '❌ Ditolak',
                                                'selesai' => '✓ Selesai',
                                                'dibatalkan' => '🚫 Dibatalkan',
                                                default => $booking['status']
                                            };
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="booking-actions">
                                            <?php if ($booking['status'] == 'approved'): ?>
                                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $booking['whatsapp']) ?>?text=Halo, saya ingin konfirmasi booking <?= $booking['kode_booking'] ?>" 
                                                   target="_blank" 
                                                   class="btn-small btn-whatsapp">
                                                    💬 Hubungi
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($booking['status'] == 'pending'): ?>
                                                <button class="btn-small btn-cancel" onclick="cancelBooking('<?= $booking['id_booking'] ?>')">
                                                    ❌ Batal
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🏠</div>
                    <h3>Belum Ada Booking</h3>
                    <p>Anda belum memiliki booking kamar kost. Mulai cari kamar impian Anda sekarang!</p>
                    <a href="../kamar.php" class="btn-primary">🔍 Cari Kamar</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function cancelBooking(bookingId) {
            if (confirm('Apakah Anda yakin ingin membatalkan booking ini?')) {
                window.location.href = 'cancel-booking.php?id=' + bookingId;
            }
        }
    </script>
</body>
</html>