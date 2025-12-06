<?php
/**
 * KostReficy - Kelola Kamar (FIXED - Kolom Kota)
 * CRUD for managing rooms
 */

require_once '../includes/config.php';

// Check if pemilik is logged in
if (!is_pemilik_logged_in()) {
    redirect('../login.php');
}

$pemilik_id = $_SESSION['pemilik_id'];
$error = '';
$success = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id_kamar = intval($_GET['delete']);
    $delete_query = "DELETE FROM kamar WHERE id_kamar = ? AND id_pemilik = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("ii", $id_kamar, $pemilik_id);
    
    if ($stmt->execute()) {
        $success = 'Kamar berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus kamar!';
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kamar = isset($_POST['id_kamar']) ? intval($_POST['id_kamar']) : 0;
    $nama_kost = clean_input($_POST['nama_kost']);
    $tipe_kamar = clean_input($_POST['tipe_kamar']);
    $harga_bulanan = floatval($_POST['harga_bulanan']);
    $harga_harian = floatval($_POST['harga_harian']);
    $alamat = clean_input($_POST['alamat']);
    $kota = clean_input($_POST['kota']);
    $deskripsi = clean_input($_POST['deskripsi']);
    $fasilitas = clean_input($_POST['fasilitas']);
    $luas_kamar = intval($_POST['luas_kamar']);
    $kapasitas = intval($_POST['kapasitas']);
    $status = clean_input($_POST['status']);
    
    // Validation
    if (empty($nama_kost) || empty($alamat) || empty($kota)) {
        $error = 'Nama kost, alamat, dan kota wajib diisi!';
    } elseif ($harga_bulanan <= 0) {
        $error = 'Harga bulanan harus lebih dari 0!';
    } else {
        if ($id_kamar > 0) {
            // Update
            $update_query = "UPDATE kamar SET 
                nama_kost = ?, tipe_kamar = ?, harga_bulanan = ?, harga_harian = ?, 
                alamat = ?, kota = ?, deskripsi = ?, fasilitas = ?, 
                luas_kamar = ?, kapasitas = ?, status = ?
                WHERE id_kamar = ? AND id_pemilik = ?";
            
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("ssddssssiisii", $nama_kost, $tipe_kamar, $harga_bulanan, $harga_harian,
                $alamat, $kota, $deskripsi, $fasilitas, $luas_kamar, $kapasitas, $status, $id_kamar, $pemilik_id);
            
            if ($stmt->execute()) {
                $success = 'Kamar berhasil diupdate!';
            } else {
                $error = 'Gagal update kamar: ' . $conn->error;
            }
        } else {
            // Insert
            $insert_query = "INSERT INTO kamar (id_pemilik, nama_kost, tipe_kamar, harga_bulanan, harga_harian, 
                alamat, kota, deskripsi, fasilitas, luas_kamar, kapasitas, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("issddssssiis", $pemilik_id, $nama_kost, $tipe_kamar, $harga_bulanan, $harga_harian,
                $alamat, $kota, $deskripsi, $fasilitas, $luas_kamar, $kapasitas, $status);
            
            if ($stmt->execute()) {
                $success = 'Kamar berhasil ditambahkan!';
            } else {
                $error = 'Gagal menambah kamar: ' . $conn->error;
            }
        }
    }
}

// Get all kamar
$kamar_query = "SELECT * FROM kamar WHERE id_pemilik = ? ORDER BY created_at DESC";
$stmt_kamar = $conn->prepare($kamar_query);
$stmt_kamar->bind_param("i", $pemilik_id);
$stmt_kamar->execute();
$kamar_list = $stmt_kamar->get_result();

// Get kamar for edit
$edit_kamar = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_query = "SELECT * FROM kamar WHERE id_kamar = ? AND id_pemilik = ?";
    $stmt_edit = $conn->prepare($edit_query);
    $stmt_edit->bind_param("ii", $edit_id, $pemilik_id);
    $stmt_edit->execute();
    $edit_kamar = $stmt_edit->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kamar - <?= SITE_NAME ?></title>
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
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .nav-links a:hover {
            background: var(--gray);
            color: var(--primary-pink);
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

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
        }

        .section {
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

        .btn-cancel {
            width: 100%;
            padding: 12px;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
        }

        .kamar-table {
            width: 100%;
            border-collapse: collapse;
        }

        .kamar-table th {
            background: var(--gray);
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .kamar-table td {
            padding: 15px;
            border-bottom: 1px solid var(--gray);
        }

        .kamar-table tbody tr:hover {
            background: var(--gray);
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-tersedia {
            background: #D4EDDA;
            color: #155724;
        }

        .badge-hampir_penuh {
            background: #FFF3CD;
            color: #856404;
        }

        .badge-penuh {
            background: #F8D7DA;
            color: #721C24;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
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

        .btn-edit {
            background: var(--primary-pink);
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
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
                <a href="kelola-kamar.php">Kelola Kamar</a>
                <a href="kelola-booking.php">Kelola Booking</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>🏠 Kelola Kamar Kost</h1>
            <p>Tambah, edit, atau hapus kamar kost Anda</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= $success ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?= $error ?></div>
        <?php endif; ?>

        <div class="content-grid">
            <!-- Form Section -->
            <div class="section">
                <h3 class="section-title"><?= $edit_kamar ? '✏️ Edit Kamar' : '➕ Tambah Kamar Baru' ?></h3>

                <form method="POST" action="">
                    <?php if ($edit_kamar): ?>
                        <input type="hidden" name="id_kamar" value="<?= $edit_kamar['id_kamar'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>🏘️ Nama Kost</label>
                        <input type="text" name="nama_kost" value="<?= $edit_kamar['nama_kost'] ?? '' ?>" placeholder="Contoh: Kost Melati Residence" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>👥 Tipe Kamar</label>
                            <select name="tipe_kamar" required>
                                <option value="putri" <?= ($edit_kamar['tipe_kamar'] ?? '') == 'putri' ? 'selected' : '' ?>>Khusus Putri</option>
                                <option value="campur" <?= ($edit_kamar['tipe_kamar'] ?? '') == 'campur' ? 'selected' : '' ?>>Campur</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>🏙️ Kota</label>
                            <input type="text" name="kota" value="<?= $edit_kamar['kota'] ?? '' ?>" placeholder="Contoh: Manado" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>💰 Harga per Bulan</label>
                            <input type="number" name="harga_bulanan" value="<?= $edit_kamar['harga_bulanan'] ?? '' ?>" placeholder="1500000" required>
                        </div>

                        <div class="form-group">
                            <label>💵 Harga per Hari (Opsional)</label>
                            <input type="number" name="harga_harian" value="<?= $edit_kamar['harga_harian'] ?? 0 ?>" placeholder="50000">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>📍 Alamat Lengkap</label>
                        <textarea name="alamat" placeholder="Jl. Contoh No. 123" required><?= $edit_kamar['alamat'] ?? '' ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>📝 Deskripsi</label>
                        <textarea name="deskripsi" placeholder="Deskripsikan kost Anda..."><?= $edit_kamar['deskripsi'] ?? '' ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>✨ Fasilitas (pisahkan dengan koma)</label>
                        <input type="text" name="fasilitas" value="<?= $edit_kamar['fasilitas'] ?? 'WiFi,AC,Kamar Mandi Dalam,Kasur,Lemari' ?>" placeholder="WiFi,AC,Kamar Mandi Dalam" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>📏 Luas Kamar (m²)</label>
                            <input type="number" name="luas_kamar" value="<?= $edit_kamar['luas_kamar'] ?? 12 ?>" placeholder="12">
                        </div>

                        <div class="form-group">
                            <label>👤 Kapasitas</label>
                            <input type="number" name="kapasitas" value="<?= $edit_kamar['kapasitas'] ?? 1 ?>" placeholder="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>📊 Status</label>
                        <select name="status" required>
                            <option value="tersedia" <?= ($edit_kamar['status'] ?? '') == 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                            <option value="hampir_penuh" <?= ($edit_kamar['status'] ?? '') == 'hampir_penuh' ? 'selected' : '' ?>>Hampir Penuh</option>
                            <option value="penuh" <?= ($edit_kamar['status'] ?? '') == 'penuh' ? 'selected' : '' ?>>Penuh</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-submit">
                        <?= $edit_kamar ? '💾 Update Kamar' : '➕ Tambah Kamar' ?>
                    </button>

                    <?php if ($edit_kamar): ?>
                        <button type="button" class="btn-cancel" onclick="window.location='kelola-kamar.php'">
                            ❌ Batal
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <!-- List Section -->
            <div class="section">
                <h3 class="section-title">📋 Daftar Kamar (<?= $kamar_list->num_rows ?>)</h3>

                <?php if ($kamar_list->num_rows > 0): ?>
                    <div style="overflow-x: auto;">
                        <table class="kamar-table">
                            <thead>
                                <tr>
                                    <th>Nama Kost</th>
                                    <th>Kota</th>
                                    <th>Harga</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $kamar_list->data_seek(0); // Reset pointer
                                while ($kamar = $kamar_list->fetch_assoc()): 
                                ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($kamar['nama_kost']) ?></strong></td>
                                        <!-- FIXED LINE 514 - Handle empty kota -->
                                        <td><?= !empty($kamar['kota']) ? htmlspecialchars($kamar['kota']) : '<span style="color: #999;">Belum diisi</span>' ?></td>
                                        <td><?= rupiah($kamar['harga_bulanan']) ?></td>
                                        <td>
                                            <span class="status-badge badge-<?= $kamar['status'] ?>">
                                                <?= ucwords(str_replace('_', ' ', $kamar['status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="?edit=<?= $kamar['id_kamar'] ?>" class="btn-small btn-edit">✏️ Edit</a>
                                                <a href="?delete=<?= $kamar['id_kamar'] ?>" 
                                                   class="btn-small btn-delete" 
                                                   onclick="return confirm('Yakin ingin menghapus kamar ini?')">
                                                    🗑️ Hapus
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #999;">
                        <p>Belum ada kamar. Tambahkan kamar pertama Anda!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>