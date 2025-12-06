<?php
/**
 * KostReficy - Detail Kamar Page (FINAL FIXED)
 * Display detailed information about a room
 */

require_once 'includes/config.php';

// Get kamar ID
$id_kamar = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_kamar == 0) {
    redirect('kamar.php');
}

// Get kamar details
$query = "
    SELECT k.*, p.nama as nama_pemilik, p.telepon, p.whatsapp, p.email as email_pemilik
    FROM kamar k
    JOIN pemilik p ON k.id_pemilik = p.id_pemilik
    WHERE k.id_kamar = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id_kamar);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    redirect('kamar.php');
}

$kamar = $result->fetch_assoc();

// Update views count
$update_views = $conn->prepare("UPDATE kamar SET views = views + 1 WHERE id_kamar = ?");
$update_views->bind_param("i", $id_kamar);
$update_views->execute();

// Get additional photos
$photos_query = "SELECT * FROM foto_kamar WHERE id_kamar = ? ORDER BY urutan ASC";
$stmt_photos = $conn->prepare($photos_query);
$stmt_photos->bind_param("i", $id_kamar);
$stmt_photos->execute();
$photos_result = $stmt_photos->get_result();

// Get similar rooms - FIXED: Handle empty kota
$similar_query = "
    SELECT k.*, p.nama as nama_pemilik
    FROM kamar k
    JOIN pemilik p ON k.id_pemilik = p.id_pemilik
    WHERE k.kota = ? AND k.id_kamar != ? AND k.status != 'penuh'
    LIMIT 3
";
$stmt_similar = $conn->prepare($similar_query);
$kota_search = !empty($kamar['kota']) ? $kamar['kota'] : 'Unknown';
$stmt_similar->bind_param("si", $kota_search, $id_kamar);
$stmt_similar->execute();
$similar_result = $stmt_similar->get_result();

// Parse facilities
$facilities = explode(',', $kamar['fasilitas']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($kamar['nama_kost']) ?> - <?= SITE_NAME ?></title>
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

        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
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
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: var(--primary-pink);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 20px;
            background: white;
            color: var(--primary-pink);
            text-decoration: none;
            font-weight: 600;
            border-radius: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .back-link:hover {
            background: var(--primary-pink);
            color: white;
            transform: translateY(-2px);
        }

        /* Main Content */
        .detail-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        /* Image Gallery */
        .image-gallery {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .main-image {
            width: 100%;
            height: 400px;
            background: linear-gradient(135deg, var(--light-pink), var(--rose));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 8rem;
        }

        .thumbnail-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            padding: 15px;
            background: var(--gray);
        }

        .thumbnail {
            height: 80px;
            background: linear-gradient(135deg, var(--light-pink), var(--rose));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .thumbnail:hover {
            transform: scale(1.05);
        }

        /* Info Section */
        .info-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-top: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .title {
            font-size: 2rem;
            color: var(--dark);
            margin-bottom: 15px;
            font-weight: 700;
        }

        /* LOKASI SECTION - FIXED */
        .location-info {
            padding: 20px;
            background: var(--gray);
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-pink);
        }

        .location-address {
            color: #555;
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 10px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .location-address-icon {
            font-size: 1.2rem;
            margin-top: 2px;
        }

        .location-city {
            font-weight: 700;
            color: var(--primary-pink);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-left: 32px;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }

        .badge-available {
            background: #D4EDDA;
            color: #155724;
        }

        .badge-almost {
            background: #FFF3CD;
            color: #856404;
        }

        .badge-penuh {
            background: #F8D7DA;
            color: #721C24;
        }

        .price-section {
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            padding: 25px;
            border-radius: 15px;
            margin: 20px 0;
            color: white;
        }

        .price-label {
            font-size: 0.9rem;
            opacity: 0.95;
            margin-bottom: 8px;
        }

        .price {
            font-size: 2.8rem;
            font-weight: 700;
        }

        .price small {
            font-size: 1.1rem;
            font-weight: 400;
        }

        .price-daily {
            margin-top: 10px;
            font-size: 1.1rem;
            opacity: 0.95;
        }

        .section-title {
            font-size: 1.4rem;
            color: var(--primary-pink);
            margin: 30px 0 15px;
            font-weight: 600;
        }

        .description {
            line-height: 1.9;
            color: #555;
            font-size: 1rem;
        }

        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 15px;
        }

        .facility-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: var(--gray);
            border-radius: 10px;
            transition: all 0.3s;
        }

        .facility-item:hover {
            background: var(--light-pink);
            transform: translateX(5px);
        }

        .facility-icon {
            font-size: 1.5rem;
        }

        /* Sidebar */
        .sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }

        .contact-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .contact-card h3 {
            color: var(--primary-pink);
            margin-bottom: 15px;
            font-size: 1.3rem;
        }

        .owner-info {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--gray);
        }

        .owner-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .contact-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn-contact {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 1rem;
        }

        .btn-contact:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-whatsapp {
            background: #25D366;
            color: white;
        }

        .btn-phone {
            background: var(--primary-pink);
            color: white;
        }

        .btn-email {
            background: #4285F4;
            color: white;
        }

        .btn-booking {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.15rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 20px;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }

        .btn-booking:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(255, 20, 147, 0.4);
        }

        /* Map */
        .map-container {
            margin-top: 20px;
            border-radius: 15px;
            overflow: hidden;
            height: 350px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* Similar Rooms */
        .similar-rooms {
            margin-top: 50px;
            padding: 40px 0;
            border-top: 3px solid #eee;
        }

        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 25px;
        }

        .room-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .room-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 10px 25px rgba(255, 20, 147, 0.2);
        }

        .room-image-small {
            width: 100%;
            height: 150px;
            background: linear-gradient(135deg, var(--light-pink), var(--rose));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }

        .room-content {
            padding: 18px;
        }

        .room-title-small {
            font-size: 1.1rem;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .room-price-small {
            font-size: 1.3rem;
            color: var(--primary-pink);
            font-weight: 700;
        }

        .info-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 15px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: var(--gray);
            border-radius: 8px;
        }

        .info-label {
            color: #666;
            font-size: 0.95rem;
        }

        .info-value {
            font-weight: 600;
            color: var(--dark);
        }

        @media (max-width: 968px) {
            .detail-container {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: static;
            }

            .rooms-grid {
                grid-template-columns: 1fr;
            }

            .facilities-grid {
                grid-template-columns: 1fr;
            }

            .thumbnail-container {
                grid-template-columns: repeat(2, 1fr);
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
                <a href="login.php">Login</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <a href="kamar.php" class="back-link">← Kembali ke Daftar Kamar</a>

        <div class="detail-container">
            <!-- Main Content -->
            <div class="main-content">
                <!-- Image Gallery -->
                <div class="image-gallery">
                    <div class="main-image">🏠</div>
                    <?php if ($photos_result->num_rows > 0): ?>
                        <div class="thumbnail-container">
                            <?php while ($photo = $photos_result->fetch_assoc()): ?>
                                <div class="thumbnail">📷</div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Info Section -->
                <div class="info-section">
                    <h1 class="title"><?= htmlspecialchars($kamar['nama_kost']) ?></h1>
                    
                    <!-- LOKASI YANG SUDAH DIPERBAIKI -->
                    <div class="location-info">
                        <div class="location-address">
                            <span class="location-address-icon">📍</span>
                            <span><?= htmlspecialchars($kamar['alamat']) ?></span>
                        </div>
                        <?php if (!empty($kamar['kota'])): ?>
                            <div class="location-city">
                                📌 <?= htmlspecialchars($kamar['kota']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <span class="status-badge <?= 
                        $kamar['status'] == 'tersedia' ? 'badge-available' : 
                        ($kamar['status'] == 'hampir_penuh' ? 'badge-almost' : 'badge-penuh') 
                    ?>">
                        <?= $kamar['status'] == 'tersedia' ? '✓ Tersedia' : ($kamar['status'] == 'hampir_penuh' ? '⚠ Hampir Penuh' : '✗ Penuh') ?>
                    </span>

                    <div class="price-section">
                        <div class="price-label">Harga Sewa:</div>
                        <div class="price">
                            <?= rupiah($kamar['harga_bulanan']) ?>
                            <small>/ bulan</small>
                        </div>
                        <?php if ($kamar['harga_harian'] > 0): ?>
                            <div class="price-daily">
                                atau <?= rupiah($kamar['harga_harian']) ?> / hari
                            </div>
                        <?php endif; ?>
                    </div>

                    <h3 class="section-title">📋 Deskripsi</h3>
                    <p class="description">
                        <?= nl2br(htmlspecialchars($kamar['deskripsi'] ?: 'Kost nyaman dan strategis dengan fasilitas lengkap. Lingkungan aman dan tenang, cocok untuk mahasiswi atau wanita pekerja.')) ?>
                    </p>

<h3 class="section-title">✨ Fasilitas</h3>
<div class="facilities-grid">
    <?php
    $facilities = explode(',', $kamar['fasilitas']);
    foreach ($facilities as $facility):
        $facility = trim($facility);
        $icon = get_facility_icon($facility);
    ?>
        <div class="facility-item">
            <span class="facility-icon"><?= $icon ?></span>
            <span><?= htmlspecialchars($facility) ?></span>
        </div>
    <?php endforeach; ?>
</div>

                    <?php if (!empty($kamar['peraturan'])): ?>
                        <h3 class="section-title">📜 Peraturan Kost</h3>
                        <p class="description">
                            <?= nl2br(htmlspecialchars($kamar['peraturan'])) ?>
                        </p>
                    <?php endif; ?>

                    <h3 class="section-title">🗺️ Lokasi</h3>
                    <div class="map-container">
                        <?php if (!empty($kamar['latitude']) && !empty($kamar['longitude'])): ?>
                            <iframe 
                                width="100%" 
                                height="350" 
                                frameborder="0" 
                                style="border:0" 
                                src="https://maps.google.com/maps?q=<?= $kamar['latitude'] ?>,<?= $kamar['longitude'] ?>&z=15&output=embed"
                                allowfullscreen>
                            </iframe>
                        <?php else: ?>
                            <iframe 
                                width="100%" 
                                height="350" 
                                frameborder="0" 
                                style="border:0" 
                                src="https://maps.google.com/maps?q=<?= urlencode($kamar['alamat'] . ', ' . $kamar['kota']) ?>&z=15&output=embed"
                                allowfullscreen>
                            </iframe>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Contact Card -->
                <div class="contact-card">
                    <h3>📞 Hubungi Pemilik</h3>
                    <div class="owner-info">
                        <div class="owner-name"><?= htmlspecialchars($kamar['nama_pemilik']) ?></div>
                        <small style="color: #666;">Pemilik Kost</small>
                    </div>

                    <div class="contact-buttons">
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $kamar['whatsapp']) ?>?text=Halo, saya tertarik dengan <?= urlencode($kamar['nama_kost']) ?>" 
                           target="_blank" 
                           class="btn-contact btn-whatsapp">
                            💬 WhatsApp
                        </a>
                        <a href="tel:<?= $kamar['telepon'] ?>" class="btn-contact btn-phone">
                            📞 Telepon
                        </a>
                        <a href="mailto:<?= $kamar['email_pemilik'] ?>?subject=Pertanyaan tentang <?= urlencode($kamar['nama_kost']) ?>" 
                           class="btn-contact btn-email">
                            ✉️ Email
                        </a>
                    </div>

                    <button class="btn-booking" onclick="location.href='pesan.php?id=<?= $id_kamar ?>'">
                        🏠 Pesan Sekarang
                    </button>
                </div>

                <!-- Stats Card -->
                <div class="contact-card">
                    <h3>📊 Informasi Tambahan</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Tipe Kamar:</span>
                            <span class="info-value"><?= ucfirst($kamar['tipe_kamar']) ?></span>
                        </div>
                        <?php if ($kamar['luas_kamar']): ?>
                            <div class="info-item">
                                <span class="info-label">Luas:</span>
                                <span class="info-value"><?= $kamar['luas_kamar'] ?> m²</span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($kamar['kapasitas'])): ?>
                            <div class="info-item">
                                <span class="info-label">Kapasitas:</span>
                                <span class="info-value"><?= $kamar['kapasitas'] ?> orang</span>
                            </div>
                        <?php endif; ?>
                        <div class="info-item">
                            <span class="info-label">Dilihat:</span>
                            <span class="info-value"><?= $kamar['views'] + 1 ?> kali</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Similar Rooms -->
        <?php if ($similar_result->num_rows > 0): ?>
            <div class="similar-rooms">
                <h2 class="section-title">🏘️ Kamar Sejenis di <?= htmlspecialchars($kamar['kota']) ?></h2>
                <div class="rooms-grid">
                    <?php while ($similar = $similar_result->fetch_assoc()): ?>
                        <div class="room-card">
                            <div class="room-image-small">🏠</div>
                            <div class="room-content">
                                <h3 class="room-title-small"><?= htmlspecialchars($similar['nama_kost']) ?></h3>
                                <div class="room-price-small"><?= rupiah($similar['harga_bulanan']) ?></div>
                                <button class="btn-booking" style="margin-top: 15px; padding: 10px; font-size: 0.9rem;" 
                                        onclick="location.href='detail-kamar.php?id=<?= $similar['id_kamar'] ?>'">
                                    Lihat Detail
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>