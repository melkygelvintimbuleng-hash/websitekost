<?php
/**
 * KostReficy - Kelola Booking (FIXED)
 * Manage all bookings from admin side
 */

require_once '../includes/config.php';

// Check if pemilik is logged in - USE NEW FUNCTION
require_pemilik();

$pemilik_id = $_SESSION['pemilik_id'];

// Filter
$filter_status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$filter_kamar = isset($_GET['kamar']) ? intval($_GET['kamar']) : 0;

// Build query
$where = ["k.id_pemilik = ?"];
$params = [$pemilik_id];
$types = 'i';

if (!empty($filter_status)) {
    $where[] = "b.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if ($filter_kamar > 0) {
    $where[] = "b.id_kamar = ?";
    $params[] = $filter_kamar;
    $types .= 'i';
}

$where_clause = implode(' AND ', $where);

// Get all bookings
$bookings_query = "
    SELECT b.*, k.nama_kost, u.nama as nama_user, u.email, u.telepon
    FROM booking b
    JOIN kamar k ON b.id_kamar = k.id_kamar
    JOIN users u ON b.id_user = u.id_user
    WHERE $where_clause
    ORDER BY b.created_at DESC
";

$stmt = $conn->prepare($bookings_query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$bookings = $stmt->get_result();

// Get kamar list for filter
$kamar_query = "SELECT id_kamar, nama_kost FROM kamar WHERE id_pemilik = ?";
$stmt_kamar = $conn->prepare($kamar_query);
$stmt_kamar->bind_param("i", $pemilik_id);
$stmt_kamar->execute();
$kamar_list = $stmt_kamar->get_result();

// Handle action
if (isset($_POST['action']) && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $action = $_POST['action'];
    
    $new_status = match($action) {
        'approve' => 'approved',
        'reject' => 'rejected',
        'complete' => 'selesai',
        default => 'pending'
    };
    
    $update_query = "UPDATE booking SET status = ? WHERE id_booking = ?";
    $stmt_update = $conn->prepare($update_query);
    $stmt_update->bind_param("si", $new_status, $booking_id);
    
    if ($stmt_update->execute()) {
        $message = match($action) {
            'approve' => 'disetujui',
            'reject' => 'ditolak',
            'complete' => 'diselesaikan',
            default => 'diupdate'
        };
        
        set_flash_message("Booking berhasil $message!", 'success');
        redirect('kelola-booking.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Booking - <?= SITE_NAME ?></title>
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

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: var(--primary-pink);
            margin-bottom: 10px;
        }

        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #eee;
            border-radius: 8px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
        }

        .btn-filter {
            padding: 10px 25px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: transform 0.3s;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
        }

        .btn-reset {
            padding: 10px 25px;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            margin-left: 10px;
            font-family: 'Poppins', sans-serif;
        }

        .content-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.5rem;
            color: var(--primary-pink);
            margin-bottom: 20px;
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
        }

        .bookings-table td {
            padding: 15px;
            border-bottom: 1px solid var(--gray);
            vertical-align: top;
        }

        .bookings-table tbody tr:hover {
            background: var(--gray);
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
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

        .status-selesai {
            background: #D1ECF1;
            color: #0C5460;
        }

        .status-dibatalkan {
            background: #E2E3E5;
            color: #383D41;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .btn-small {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
        }

        .btn-approve {
            background: #28a745;
            color: white;
        }

        .btn-approve:hover {
            background: #218838;
        }

        .btn-reject {
            background: #dc3545;
            color: white;
        }

        .btn-reject:hover {
            background: #c82333;
        }

        .btn-complete {
            background: #17a2b8;
            color: white;
        }

        .btn-complete:hover {
            background: #138496;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state-icon {
            font-size: 5rem;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .bookings-table {
                font-size: 0.85rem;
            }

            .bookings-table th,
            .bookings-table td {
                padding: 10px;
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
                <a href="dashboard.php">Dashboard</a>
                <a href="kelola-kamar.php">Kelola Kamar</a>
                <a href="kelola-booking.php" class="active">Kelola Booking</a>
                <div class="user-info">
                    <span>👤 <?= htmlspecialchars(get_user_name()) ?></span>
                </div>
                <a href="../logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>📋 Kelola Booking</h1>
            <p>Kelola semua pemesanan kamar kost Anda</p>
        </div>

        <!-- Flash Messages -->
        <?= display_flash_message('success') ?>
        <?= display_flash_message('error') ?>
        <?= display_flash_message('warning') ?>

        <!-- Filter Section -->
        <div class="filter-section">
            <h3 style="color: var(--primary-pink); margin-bottom: 15px;">🔍 Filter Booking</h3>
            <form method="GET" action="">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">Semua Status</option>
                            <option value="pending" <?= $filter_status == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= $filter_status == 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= $filter_status == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            <option value="selesai" <?= $filter_status == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="dibatalkan" <?= $filter_status == 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Kamar</label>
                        <select name="kamar">
                            <option value="">Semua Kamar</option>
                            <?php 
                            $kamar_list->data_seek(0);
                            while ($kamar = $kamar_list->fetch_assoc()): 
                            ?>
                                <option value="<?= $kamar['id_kamar'] ?>" <?= $filter_kamar == $kamar['id_kamar'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kamar['nama_kost']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="filter-group" style="display: flex; align-items: flex-end; gap: 10px;">
                        <button type="submit" class="btn-filter">🔍 Filter</button>
                        <button type="button" class="btn-reset" onclick="window.location='kelola-booking.php'">Reset</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Content Section -->
        <div class="content-section">
            <h3 class="section-title">📊 Daftar Booking (<?= $bookings->num_rows ?>)</h3>

            <?php if ($bookings->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="bookings-table">
                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Kamar</th>
                                <th>Penyewa</th>
                                <th>Kontak</th>
                                <th>Tanggal Mulai</th>
                                <th>Durasi</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($booking = $bookings->fetch_assoc()): 
                                // Calculate time ago manually
                                $timestamp = strtotime($booking['created_at']);
                                $difference = time() - $timestamp;
                                
                                if ($difference < 60) {
                                    $time_text = $difference . ' detik yang lalu';
                                } elseif ($difference < 3600) {
                                    $time_text = floor($difference / 60) . ' menit yang lalu';
                                } elseif ($difference < 86400) {
                                    $time_text = floor($difference / 3600) . ' jam yang lalu';
                                } elseif ($difference < 604800) {
                                    $time_text = floor($difference / 86400) . ' hari yang lalu';
                                } else {
                                    $time_text = date('d/m/Y', $timestamp);
                                }
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($booking['kode_booking']) ?></strong><br>
                                        <small style="color: #666;"><?= $time_text ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($booking['nama_kost']) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($booking['nama_user']) ?></strong><br>
                                        <small><?= htmlspecialchars($booking['email']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($booking['telepon']) ?></td>
                                    <td><?= tanggal_indo($booking['tanggal_mulai']) ?></td>
                                    <td><?= $booking['durasi'] ?> <?= $booking['tipe_sewa'] == 'bulanan' ? 'bulan' : 'hari' ?></td>
                                    <td><strong><?= rupiah($booking['total_biaya']) ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?= $booking['status'] ?>">
                                            <?= ucfirst($booking['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="action-buttons" onsubmit="return confirm('Apakah Anda yakin?')">
                                            <input type="hidden" name="booking_id" value="<?= $booking['id_booking'] ?>">
                                            
                                            <?php if ($booking['status'] == 'pending'): ?>
                                                <button type="submit" name="action" value="approve" class="btn-small btn-approve">
                                                    ✅ Setujui
                                                </button>
                                                <button type="submit" name="action" value="reject" class="btn-small btn-reject">
                                                    ❌ Tolak
                                                </button>
                                            <?php elseif ($booking['status'] == 'approved'): ?>
                                                <button type="submit" name="action" value="complete" class="btn-small btn-complete">
                                                    ✓ Selesai
                                                </button>
                                            <?php else: ?>
                                                <span style="color: #999; font-size: 0.85rem;">-</span>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <h3>Tidak Ada Booking</h3>
                    <p>Belum ada booking yang masuk<?= !empty($filter_status) ? ' dengan filter yang dipilih' : '' ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>