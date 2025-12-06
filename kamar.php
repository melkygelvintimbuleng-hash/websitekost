<?php
/**
 * KostReficy - Daftar Kamar Page (COMPLETE WITH ICONS)
 * Display all available rooms with proper facility icons
 */

require_once 'includes/config.php';

// 🔒 REQUIRE LOGIN TO ACCESS THIS PAGE
require_login();

// Get search and filter parameters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$type = isset($_GET['type']) ? clean_input($_GET['type']) : '';
$min_harga = isset($_GET['min_harga']) && $_GET['min_harga'] != '' ? intval($_GET['min_harga']) : 0;
$max_harga = isset($_GET['max_harga']) && $_GET['max_harga'] != '' ? intval($_GET['max_harga']) : 10000000;
$sort = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'terbaru';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 9;
$offset = ($page - 1) * $limit;

// Build query
$where = ["k.status != 'penuh'"];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(k.nama_kost LIKE ? OR k.alamat LIKE ? OR k.kota LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

if (!empty($type)) {
    $where[] = "k.tipe_kamar = ?";
    $params[] = $type;
    $types .= 's';
}

if ($min_harga > 0) {
    $where[] = "k.harga_bulanan >= ?";
    $params[] = $min_harga;
    $types .= 'i';
}

if ($max_harga < 10000000) {
    $where[] = "k.harga_bulanan <= ?";
    $params[] = $max_harga;
    $types .= 'i';
}

$where_clause = implode(' AND ', $where);

// Sorting
$order_by = match($sort) {
    'termurah' => 'k.harga_bulanan ASC',
    'termahal' => 'k.harga_bulanan DESC',
    'populer' => 'k.views DESC',
    default => 'k.created_at DESC'
};

// Count total
$count_query = "SELECT COUNT(*) as total FROM kamar k WHERE $where_clause";
$stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_result = $stmt->get_result()->fetch_assoc();
$total_kamar = $total_result['total'];
$total_pages = ceil($total_kamar / $limit);

// Get kamar data
$query = "
    SELECT k.*, p.nama as nama_pemilik, p.whatsapp, p.telepon
    FROM kamar k
    JOIN pemilik p ON k.id_pemilik = p.id_pemilik
    WHERE $where_clause
    ORDER BY $order_by
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($query);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Kamar - <?= SITE_NAME ?></title>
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
            align-items: center;
            gap: 1.5rem;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: var(--primary-pink);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            background: var(--gray);
            border-radius: 25px;
        }

        .user-info span {
            font-weight: 600;
            color: var(--primary-pink);
        }

        .btn-logout {
            padding: 8px 20px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: transform 0.3s;
        }

        .btn-logout:hover {
            transform: translateY(-2px);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
            display: flex;
            gap: 20px;
        }

        .sidebar {
            width: 280px;
            background: white;
            padding: 20px;
            border-radius: 15px;
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .sidebar h3 {
            color: var(--primary-pink);
            margin-bottom: 20px;
            font-size: 1.2rem;
        }

        .filter-group {
            margin-bottom: 25px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 0.95rem;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #eee;
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: 'Poppins', sans-serif;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: var(--primary-pink);
        }

        .price-range {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn-filter {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
            font-size: 1rem;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }

        .btn-reset {
            width: 100%;
            padding: 10px;
            background: white;
            color: var(--primary-pink);
            border: 2px solid var(--primary-pink);
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .btn-reset:hover {
            background: var(--primary-pink);
            color: white;
        }

        .main-content {
            flex: 1;
        }

        .search-header {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
        }

        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
        }

        .search-bar input:focus {
            outline: none;
            border-color: var(--primary-pink);
        }

        .search-bar button {
            padding: 12px 30px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.3s;
        }

        .search-bar button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }

        .sort-filter {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .result-count {
            color: #666;
            font-size: 0.95rem;
        }

        .sort-select {
            padding: 8px 15px;
            border: 2px solid #eee;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
        }

        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .room-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .room-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(255, 20, 147, 0.2);
        }

        .room-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, var(--light-pink), var(--rose));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
        }

        .room-content {
            padding: 20px;
        }

        .room-title {
            font-size: 1.2rem;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .room-location {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .room-address {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .room-city {
            font-weight: 600;
            color: var(--primary-pink);
        }

        .room-price {
            font-size: 1.5rem;
            color: var(--primary-pink);
            font-weight: 700;
            margin: 12px 0;
        }

        .room-price small {
            font-size: 0.8rem;
            font-weight: 400;
        }

        .room-facilities {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .facility {
            background: var(--gray);
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
        }

        .badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-available {
            background: #D4EDDA;
            color: #155724;
        }

        .badge-almost {
            background: #FFF3CD;
            color: #856404;
        }

        .btn-detail {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--primary-pink), var(--rose));
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            transition: transform 0.3s;
        }

        .btn-detail:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 20, 147, 0.3);
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span {
            padding: 10px 15px;
            background: white;
            border: 2px solid var(--primary-pink);
            color: var(--primary-pink);
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background: var(--light-pink);
            border-color: var(--light-pink);
            color: white;
        }

        .pagination span {
            background: var(--primary-pink);
            color: white;
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
        }

        .no-results h3 {
            font-size: 2rem;
            color: var(--primary-pink);
            margin-bottom: 10px;
        }

        @media (max-width: 968px) {
            .container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                position: static;
            }

            .rooms-grid {
                grid-template-columns: 1fr;
            }

            .nav-links {
                gap: 0.8rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.html" class="logo">🌸 KostReficy</a>
            <div class="nav-links">
                <a href="index.html">Beranda</a>
                <a href="kamar.php">Cari Kamar</a>
                <div class="user-info">
                    <span>👤 <?= htmlspecialchars(get_user_name()) ?></span>
                </div>
                <form method="POST" action="logout.php" style="margin: 0;">
                    <button type="submit" class="btn-logout">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container">
        <div style="width: 100%;">
            <?= display_flash_message('success') ?>
            <?= display_flash_message('error') ?>
            <?= display_flash_message('warning') ?>
            <?= display_flash_message('info') ?>
        </div>
    </div>

    <div class="container">
        <aside class="sidebar">
            <h3>🔍 Filter Pencarian</h3>
            <form method="GET" action="kamar.php">
                <?php if (!empty($search)): ?>
                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <?php endif; ?>
                <?php if (!empty($sort) && $sort != 'terbaru'): ?>
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                <?php endif; ?>

                <div class="filter-group">
                    <label>👥 Tipe Kamar</label>
                    <select name="type">
                        <option value="">Semua Tipe</option>
                        <option value="putri" <?= $type == 'putri' ? 'selected' : '' ?>>Khusus Putri</option>
                        <option value="campur" <?= $type == 'campur' ? 'selected' : '' ?>>Campur</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>💰 Rentang Harga (per bulan)</label>
                    <div class="price-range">
                        <input type="number" name="min_harga" placeholder="Min" value="<?= $min_harga > 0 ? $min_harga : '' ?>" step="100000">
                        <span>-</span>
                        <input type="number" name="max_harga" placeholder="Max" value="<?= $max_harga < 10000000 ? $max_harga : '' ?>" step="100000">
                    </div>
                </div>

                <button type="submit" class="btn-filter">Terapkan Filter</button>
                <button type="button" class="btn-reset" onclick="window.location='kamar.php'">Reset Filter</button>
            </form>
        </aside>

        <main class="main-content">
            <div class="search-header">
                <form method="GET" action="kamar.php" class="search-bar">
                    <?php if (!empty($type)): ?>
                        <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
                    <?php endif; ?>
                    <?php if ($min_harga > 0): ?>
                        <input type="hidden" name="min_harga" value="<?= $min_harga ?>">
                    <?php endif; ?>
                    <?php if ($max_harga < 10000000): ?>
                        <input type="hidden" name="max_harga" value="<?= $max_harga ?>">
                    <?php endif; ?>
                    <?php if (!empty($sort) && $sort != 'terbaru'): ?>
                        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                    <?php endif; ?>

                    <input type="text" name="search" placeholder="Cari nama kost, lokasi, atau kota..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit">🔍 Cari</button>
                </form>

                <div class="sort-filter">
                    <div class="result-count">
                        Ditemukan <strong><?= $total_kamar ?></strong> kamar kost
                    </div>
                    <form method="GET" action="kamar.php" style="margin: 0;">
                        <?php if (!empty($search)): ?>
                            <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                        <?php endif; ?>
                        <?php if (!empty($type)): ?>
                            <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
                        <?php endif; ?>
                        <?php if ($min_harga > 0): ?>
                            <input type="hidden" name="min_harga" value="<?= $min_harga ?>">
                        <?php endif; ?>
                        <?php if ($max_harga < 10000000): ?>
                            <input type="hidden" name="max_harga" value="<?= $max_harga ?>">
                        <?php endif; ?>

                        <select name="sort" class="sort-select" onchange="this.form.submit()">
                            <option value="terbaru" <?= $sort == 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="termurah" <?= $sort == 'termurah' ? 'selected' : '' ?>>Harga Terendah</option>
                            <option value="termahal" <?= $sort == 'termahal' ? 'selected' : '' ?>>Harga Tertinggi</option>
                            <option value="populer" <?= $sort == 'populer' ? 'selected' : '' ?>>Paling Populer</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if ($result->num_rows > 0): ?>
                <div class="rooms-grid">
                    <?php while ($kamar = $result->fetch_assoc()): ?>
                        <div class="room-card">
                            <div class="room-image">🏠</div>
                            <div class="room-content">
                                <h3 class="room-title"><?= htmlspecialchars($kamar['nama_kost']) ?></h3>
                                
                                <div class="room-location">
                                    <span class="room-address">📍 <?= htmlspecialchars($kamar['alamat']) ?></span>
                                    <?php if (!empty($kamar['kota'])): ?>
                                        <span class="room-city">📌 <?= htmlspecialchars($kamar['kota']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="room-price">
                                    <?= rupiah($kamar['harga_bulanan']) ?>
                                    <small>/bulan</small>
                                </div>
                                
                                <div class="room-facilities">
                                    <?php
                                    $facilities = explode(',', $kamar['fasilitas']);
                                    foreach (array_slice($facilities, 0, 3) as $facility):
                                        $facility = trim($facility);
                                        $icon = get_facility_icon($facility);
                                    ?>
                                        <span class="facility"><?= $icon ?> <?= htmlspecialchars($facility) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                
                                <span class="badge <?= $kamar['status'] == 'tersedia' ? 'badge-available' : 'badge-almost' ?>">
                                    <?= $kamar['status'] == 'tersedia' ? 'Tersedia' : 'Hampir Penuh' ?>
                                </span>
                                <button class="btn-detail" onclick="location.href='detail-kamar.php?id=<?= $kamar['id_kamar'] ?>'">
                                    Lihat Detail
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">« Prev</a>
                        <?php endif; ?>

                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">1</a>
                            <?php if ($start_page > 2): ?>
                                <span style="border: none; background: transparent; color: var(--dark);">...</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span><?= $i ?></span>
                            <?php else: ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($end_page < $total_pages): ?>
                            <?php if ($end_page < $total_pages - 1): ?>
                                <span style="border: none; background: transparent; color: var(--dark);">...</span>
                            <?php endif; ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>"><?= $total_pages ?></a>
                        <?php endif; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next »</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="no-results">
                    <h3>😢 Tidak ada kamar ditemukan</h3>
                    <p>Coba ubah filter atau kata kunci pencarian Anda</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>