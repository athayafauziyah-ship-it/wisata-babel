<?php 
include 'koneksi.php';

function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function img_path($gambar) {
    $raw = trim($gambar ?? '');
    return (!empty($raw) && file_exists("assets/img/".$raw)) 
        ? "assets/img/".$raw 
        : "https://via.placeholder.com/600x400?text=No+Image";
}

function format_harga($harga) {
    return ((int)$harga <= 0) ? "Gratis" : "Rp " . number_format((int)$harga, 0, ',', '.');
}

function parse_vector($json) {
    if (empty($json)) {
        return null;
    }

    $vector = json_decode($json, true);

    if (!is_array($vector) || count($vector) == 0) {
        return null;
    }

    return array_map('floatval', $vector);
}

function cosine_similarity($vecA, $vecB) {
    if (!$vecA || !$vecB) {
        return 0;
    }

    if (count($vecA) != count($vecB)) {
        return 0;
    }

    $dot = 0;
    $normA = 0;
    $normB = 0;

    for ($i = 0; $i < count($vecA); $i++) {
        $dot += $vecA[$i] * $vecB[$i];
        $normA += $vecA[$i] * $vecA[$i];
        $normB += $vecB[$i] * $vecB[$i];
    }

    if ($normA == 0 || $normB == 0) {
        return 0;
    }

    return $dot / (sqrt($normA) * sqrt($normB));
}

$id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

if ($id == '') {
    header("Location: index.php");
    exit;
}

$q_detail = mysqli_query($conn, "SELECT * FROM dataset_wisata_babel WHERE id = '$id' LIMIT 1");

if (!$q_detail || mysqli_num_rows($q_detail) == 0) {
    echo "Data wisata tidak ditemukan.";
    exit;
}

$wisata = mysqli_fetch_assoc($q_detail);
$current_vector = parse_vector($wisata['vektor_deskripsi'] ?? '');

$recommendations = [];

if ($current_vector) {
    $q_all = mysqli_query($conn, "
        SELECT * 
        FROM dataset_wisata_babel 
        WHERE id != '$id' 
        AND vektor_deskripsi IS NOT NULL 
        AND vektor_deskripsi != ''
    ");

    while ($row = mysqli_fetch_assoc($q_all)) {
        $other_vector = parse_vector($row['vektor_deskripsi'] ?? '');

        if ($other_vector) {
            $similarity = cosine_similarity($current_vector, $other_vector);
            $row['similarity'] = $similarity;
            $recommendations[] = $row;
        }
    }

    usort($recommendations, function($a, $b) {
        return $b['similarity'] <=> $a['similarity'];
    });

    $recommendations = array_slice($recommendations, 0, 8);
}

if (count($recommendations) == 0) {
    $fallback = mysqli_query($conn, "
        SELECT * 
        FROM dataset_wisata_babel 
        WHERE id != '$id' 
        ORDER BY RAND() 
        LIMIT 8
    ");

    while ($row = mysqli_fetch_assoc($fallback)) {
        $row['similarity'] = null;
        $recommendations[] = $row;
    }
}

$random_sidebar = mysqli_query($conn, "
    SELECT * 
    FROM dataset_wisata_babel 
    WHERE id != '$id' 
    ORDER BY RAND() 
    LIMIT 8
");

$img = img_path($wisata['gambar']);
$harga = format_harga($wisata['tiket_masuk']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($wisata['nama_tempat']); ?> - Wonderful Babel</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: #f8f9fa; 
            padding-bottom: 80px;
        }

        footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            z-index: 1030;
            background-color: #212529;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.2);
        }

        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.65), rgba(0,0,0,0.65)), 
            url('<?php echo e($img); ?>') center/cover;
            height: 340px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: white; 
            text-align: center;
        }

        .main-img {
            width: 100%;
            height: 430px;
            object-fit: cover;
            border-radius: 22px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }

        .info-box {
            background: #fff;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.06);
        }

        .card { 
            border: none; 
            border-radius: 15px; 
            transition: 0.3s; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
        }

        .card:hover { 
            transform: translateY(-7px); 
            box-shadow: 0 10px 25px rgba(0,0,0,0.1); 
        }

        .card-img-top { 
            border-radius: 15px 15px 0 0; 
            height: 170px; 
            object-fit: cover; 
        }

        .sidebar-card {
            display: flex;
            gap: 12px;
            padding: 10px;
            border-radius: 14px;
            background: #fff;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            transition: 0.25s;
        }

        .sidebar-card:hover {
            transform: translateX(5px);
            color: inherit;
            box-shadow: 0 7px 20px rgba(0,0,0,0.10);
        }

        .sidebar-img {
            width: 90px;
            height: 75px;
            object-fit: cover;
            border-radius: 10px;
            flex-shrink: 0;
        }

        .section-title {
            font-weight: 700;
            margin-bottom: 20px;
        }

        .price-tag {
            color: #198754;
            font-weight: 700;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-tsunami"></i> Wonderful Babel
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Semua Wisata</a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        Bangka
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="index.php?pulau=Bangka">Semua di Bangka</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="index.php?pulau=Bangka&kab=Bangka Induk">Bangka Induk</a></li>
                        <li><a class="dropdown-item" href="index.php?pulau=Bangka&kab=Bangka Barat">Bangka Barat</a></li>
                        <li><a class="dropdown-item" href="index.php?pulau=Bangka&kab=Bangka Tengah">Bangka Tengah</a></li>
                        <li><a class="dropdown-item" href="index.php?pulau=Bangka&kab=Bangka Selatan">Bangka Selatan</a></li>
                        <li><a class="dropdown-item" href="index.php?pulau=Bangka&kab=Pangkalpinang">Pangkalpinang</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        Belitung
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="index.php?pulau=Belitung">Semua di Belitung</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="index.php?pulau=Belitung&kab=Belitung">Belitung</a></li>
                        <li><a class="dropdown-item" href="index.php?pulau=Belitung&kab=Belitung Timur">Belitung Timur</a></li>
                    </ul>
                </li>

            </ul>
        </div>
    </div>
</nav>

<div class="hero-section">
    <div class="container">
        <span class="badge bg-primary mb-3">
            <?php echo e($wisata['kategori']); ?>
        </span>

        <h1 class="fw-bold">
            <?php echo e($wisata['nama_tempat']); ?>
        </h1>

        <p class="lead small">
            <i class="bi bi-geo-alt"></i> 
            <?php echo e($wisata['kabupaten_kota']); ?>
        </p>
    </div>
</div>

<div class="container my-5">
    <div class="row g-4">

        <div class="col-lg-8">

            <div class="mb-4">
                <a href="index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>

            <img src="<?php echo e($img); ?>" class="main-img mb-4" alt="<?php echo e($wisata['nama_tempat']); ?>">

            <div class="info-box mb-5">
                <h3 class="fw-bold mb-3">
                    <?php echo e($wisata['nama_tempat']); ?>
                </h3>

                <p class="text-muted" style="text-align: justify;">
                    <?php echo nl2br(e($wisata['deskripsi'])); ?>
                </p>

                <hr>

                <div class="row g-3 small">
                    <div class="col-md-6">
                        <p class="mb-1 fw-bold">Kategori</p>
                        <p class="text-muted"><?php echo e($wisata['kategori']); ?></p>
                    </div>

                    <div class="col-md-6">
                        <p class="mb-1 fw-bold">Wilayah</p>
                        <p class="text-muted"><?php echo e($wisata['kabupaten_kota']); ?></p>
                    </div>

                    <div class="col-md-6">
                        <p class="mb-1 fw-bold">Tiket Masuk</p>
                        <p class="price-tag"><?php echo e($harga); ?></p>
                    </div>

                    <div class="col-md-6">
                        <p class="mb-1 fw-bold">Pulau</p>
                        <p class="text-muted"><?php echo e($wisata['pulau']); ?></p>
                    </div>

                    <div class="col-12">
                        <p class="mb-1 fw-bold">Alamat</p>
                        <p class="text-muted"><?php echo e($wisata['alamat']); ?></p>
                    </div>
                </div>

                <?php if (!empty($wisata['map_link'])): ?>
                    <a href="<?php echo e($wisata['map_link']); ?>" target="_blank" class="btn btn-primary mt-3">
                        <i class="bi bi-map"></i> Buka Maps
                    </a>
                <?php endif; ?>
            </div>

            <h4 class="section-title">
                <i class="bi bi-stars text-warning"></i> Rekomendasi Berdasarkan Cosine Similarity
            </h4>

            <div class="row g-4">
                <?php foreach ($recommendations as $rec): ?>
                    <?php 
                        $rec_img = img_path($rec['gambar']); 
                        $similarity_percent = $rec['similarity'] !== null 
                            ? round($rec['similarity'] * 100, 2) . '%' 
                            : 'Random';
                    ?>

                    <div class="col-md-6">
                        <div class="card h-100">
                            <img src="<?php echo e($rec_img); ?>" class="card-img-top" alt="<?php echo e($rec['nama_tempat']); ?>">

                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-primary">
                                        <?php echo e($rec['kategori']); ?>
                                    </span>

                                    <span class="badge bg-success">
                                        <?php echo e($similarity_percent); ?>
                                    </span>
                                </div>

                                <h6 class="fw-bold">
                                    <?php echo e($rec['nama_tempat']); ?>
                                </h6>

                                <p class="text-muted small mb-2">
                                    <i class="bi bi-geo-alt"></i> 
                                    <?php echo e($rec['kabupaten_kota']); ?>
                                </p>

                                <p class="small text-muted">
                                    <?php echo e(mb_strimwidth($rec['deskripsi'], 0, 95, '...')); ?>
                                </p>

                                <a href="detail_wisata.php?id=<?php echo e($rec['id']); ?>" class="btn btn-outline-primary btn-sm mt-auto">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>

                <?php endforeach; ?>
            </div>

        </div>

        <div class="col-lg-4">
            <div class="position-sticky" style="top: 90px;">
                <h4 class="section-title">
                    <i class="bi bi-shuffle text-primary"></i> Random Wisata
                </h4>

                <div class="d-flex flex-column gap-3">
                    <?php while ($side = mysqli_fetch_assoc($random_sidebar)): ?>
                        <?php $side_img = img_path($side['gambar']); ?>

                        <a href="detail_wisata.php?id=<?php echo e($side['id']); ?>" class="sidebar-card">
                            <img src="<?php echo e($side_img); ?>" class="sidebar-img" alt="<?php echo e($side['nama_tempat']); ?>">

                            <div>
                                <span class="badge bg-light text-primary mb-1">
                                    <?php echo e($side['kategori']); ?>
                                </span>

                                <h6 class="fw-bold mb-1 small">
                                    <?php echo e($side['nama_tempat']); ?>
                                </h6>

                                <p class="text-muted mb-0" style="font-size: 0.75rem;">
                                    <i class="bi bi-geo-alt"></i> 
                                    <?php echo e($side['kabupaten_kota']); ?>
                                </p>
                            </div>
                        </a>

                    <?php endwhile; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<footer class="text-white text-center py-3">
    <div class="container">
        <p class="small mb-0">
            Sistem Rekomendasi Wisata Bangka Belitung | &copy; 2026 Athaya Fauziyah.
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>