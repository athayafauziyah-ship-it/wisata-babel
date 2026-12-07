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

$filter_pulau = isset($_GET['pulau']) ? mysqli_real_escape_string($conn, $_GET['pulau']) : '';
$filter_kab = isset($_GET['kab']) ? mysqli_real_escape_string($conn, $_GET['kab']) : '';

$query = "SELECT * FROM dataset_wisata_babel WHERE 1=1";

if ($filter_pulau != '') {
    $query .= " AND pulau = '$filter_pulau'";
}

if ($filter_kab != '') {
    $query .= " AND kabupaten_kota = '$filter_kab'";
}

$query .= " ORDER BY RAND() LIMIT 8";
$result = mysqli_query($conn, $query);

$sidebar_result = mysqli_query($conn, "SELECT * FROM dataset_wisata_babel ORDER BY RAND() LIMIT 8");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wonderful Bangka Belitung</title>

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
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), 
            url('https://images.unsplash.com/photo-1570789210967-2cac24afeb00?q=80&w=2070') center/cover;
            height: 320px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: white; 
            text-align: center;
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
            height: 200px; 
            object-fit: cover; 
        }

        .w-fit { width: fit-content; }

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
                    <a class="nav-link <?php echo (!$filter_pulau) ? 'active' : ''; ?>" href="index.php">
                        Semua Wisata
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo ($filter_pulau == 'Bangka') ? 'active text-info' : ''; ?>" href="#" role="button" data-bs-toggle="dropdown">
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
                    <a class="nav-link dropdown-toggle <?php echo ($filter_pulau == 'Belitung') ? 'active text-info' : ''; ?>" href="#" role="button" data-bs-toggle="dropdown">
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
        <h1 class="fw-bold">
            <?php echo e($filter_kab ? $filter_kab : ($filter_pulau ? "Pulau $filter_pulau" : "Wonderful Bangka Belitung")); ?>
        </h1>
        <p class="lead small">Jelajahi keajaiban Negeri Laskar Pelangi</p>
    </div>
</div>

<div class="container my-5">
    <div class="row g-4">

        <div class="col-lg-8">
            <h4 class="section-title">
                <i class="bi bi-grid-3x3-gap-fill text-primary"></i> Wisata Pilihan
            </h4>

            <div class="row g-4">
                <?php if(mysqli_num_rows($result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php $path = img_path($row['gambar']); ?>

                        <div class="col-md-6">
                            <div class="card h-100">
                                <img src="<?php echo e($path); ?>" class="card-img-top" alt="<?php echo e($row['nama_tempat']); ?>">

                                <div class="card-body d-flex flex-column">
                                    <span class="badge bg-primary mb-2 w-fit">
                                        <?php echo e($row['kategori']); ?>
                                    </span>

                                    <h5 class="fw-bold mb-1">
                                        <?php echo e($row['nama_tempat']); ?>
                                    </h5>

                                    <p class="text-muted small mb-3">
                                        <i class="bi bi-geo-alt"></i> 
                                        <?php echo e($row['kabupaten_kota']); ?>
                                    </p>

                                    <p class="small text-muted">
                                        <?php echo e(mb_strimwidth($row['deskripsi'], 0, 110, '...')); ?>
                                    </p>

                                    <a href="detail_wisata.php?id=<?php echo e($row['id']); ?>" class="btn btn-outline-primary btn-sm mt-auto">
                                        Lihat Detail
                                    </a>
                                </div>
                            </div>
                        </div>

                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-search fs-1 text-muted"></i>
                        <p class="mt-3">Maaf, destinasi wisata tidak ditemukan.</p>
                        <a href="index.php" class="btn btn-primary btn-sm">Lihat Semua Wisata</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="position-sticky" style="top: 90px;">
                <h4 class="section-title">
                    <i class="bi bi-stars text-warning"></i> Random Wisata
                </h4>

                <div class="d-flex flex-column gap-3">
                    <?php while ($side = mysqli_fetch_assoc($sidebar_result)): ?>
                        <?php $side_path = img_path($side['gambar']); ?>

                        <a href="detail_wisata.php?id=<?php echo e($side['id']); ?>" class="sidebar-card">
                            <img src="<?php echo e($side_path); ?>" class="sidebar-img" alt="<?php echo e($side['nama_tempat']); ?>">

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