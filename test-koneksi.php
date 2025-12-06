<?php
require_once 'includes/config.php';

if ($conn->ping()) {
    echo "✅ Koneksi database BERHASIL!<br>";
    echo "Database: " . DB_NAME . "<br>";
    
    // Test query
    $result = $conn->query("SELECT COUNT(*) as total FROM pemilik");
    $row = $result->fetch_assoc();
    echo "Total pemilik: " . $row['total'] . "<br>";
    
    $result2 = $conn->query("SELECT COUNT(*) as total FROM kamar");
    $row2 = $result2->fetch_assoc();
    echo "Total kamar: " . $row2['total'] . "<br>";
} else {
    echo "❌ Koneksi database GAGAL!";
}
?>
```

Akses: `http://localhost/KostReficy/test-koneksi.php`

Jika berhasil, akan muncul:
```
✅ Koneksi database BERHASIL!
Database: kostreficy
Total pemilik: 3
Total kamar: 6