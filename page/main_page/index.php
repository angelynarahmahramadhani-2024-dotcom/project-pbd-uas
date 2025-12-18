<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Penjualan & Inventori</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background-color: #f8fafc;
      color: #1e293b;
    }
    nav {
      background-color: #ffffff;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .navbar-brand {
      font-weight: 700;
      color: #1E3A8A !important;
    }
    .nav-link {
      color: #334155 !important;
      margin-right: 20px;
      transition: 0.2s;
    }
    .nav-link:hover {
      color: #1E3A8A !important;
    }
    .btn-main {
      background: linear-gradient(90deg, #1E3A8A, #3B82F6);
      color: #fff;
      border-radius: 8px;
      padding: 12px 28px;
      font-weight: 600;
      letter-spacing: 0.3px;
      border: none;
      transition: all 0.3s ease;
      box-shadow: 0 4px 12px rgba(30, 58, 138, 0.3);
      text-decoration: none;
    }
    .btn-main:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 18px rgba(30, 58, 138, 0.4);
      background: linear-gradient(90deg, #2563EB, #60A5FA);
      color: #fff;
    }

    /* Hero */
    .hero {
      background: linear-gradient(to right, #1E3A8A, #60A5FA);
      color: #fff;
      padding: 100px 0;
    }
    .hero img {
      border-radius: 12px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.15);
      width: 100%;
      object-fit: cover;
    }

    h2.section-title {
      font-weight: 700;
      text-align: center;
      margin-bottom: 1rem;
      color: #1E3A8A;
    }
    p.section-subtitle {
      text-align: center;
      color: #64748b;
      margin-bottom: 3rem;
    }

    /* Feature & Why */
    .feature-card, .why-card {
      background-color: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      text-align: center;
      padding: 30px 20px;
      transition: 0.3s;
    }
    .feature-card:hover, .why-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 18px rgba(0,0,0,0.05);
      border-color: #60A5FA;
    }
    .feature-card img {
      width: 70px;
      margin-bottom: 15px;
    }
    footer {
      background-color: #1E3A8A;
      color: #e2e8f0;
      text-align: center;
      padding: 25px 0;
      margin-top: 60px;
    }

  </style>
</head>
<body>

  <!-- NAVBAR -->
  <nav class="navbar navbar-expand-lg navbar-light fixed-top">
    <div class="container">
      <a class="navbar-brand" href="#">Inventori.ID</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-center">
          <li class="nav-item"><a class="nav-link" href="#home">Beranda</a></li>
          <li class="nav-item"><a class="nav-link" href="#about">Tentang</a></li>
          <li class="nav-item"><a class="nav-link" href="#features">Fitur</a></li>
          <li class="nav-item"><a class="nav-link" href="#why">Keunggulan</a></li>
          <li class="nav-item"><a class="nav-link" href="#contact">Kontak</a></li>
          <li class="nav-item"><a href="login.php" class="btn-main ms-2">Masuk</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- HERO -->
  <section class="hero" id="home">
    <div class="container">
      <div class="row align-items-center">
        <div class="col-md-6 mb-4 mb-md-0" data-aos="fade-right">
          <h1 class="fw-bold mb-3">Sistem Penjualan & Inventori Terintegrasi</h1>
          <p class="mb-4">Kelola stok, transaksi, dan laporan bisnis Anda dengan tampilan modern dan fitur lengkap.</p>
          <a href="../login.php" class="btn-main">Mulai Sekarang</a>
        </div>
        <div class="col-md-6" data-aos="fade-left">
          <img src="https://images.unsplash.com/photo-1629904853716-f0bc54eea481?auto=format&fit=crop&w=1100&q=80" alt="Dashboard Mockup">
        </div>
      </div>
    </div>
  </section>

  <!-- ABOUT -->
  <section class="py-5 bg-white" id="about" data-aos="fade-up">
    <div class="container text-center">
      <h2 class="section-title">Tentang Sistem</h2>
      <p class="section-subtitle">Membantu bisnis modern dalam mengelola inventori dan transaksi dengan lebih efisien.</p>
      <div class="row align-items-center">
        <div class="col-md-6">
          <img src="https://images.unsplash.com/photo-1567443024551-f3e30f36a9b9?auto=format&fit=crop&w=900&q=80" class="img-fluid rounded shadow-sm" alt="Warehouse">
        </div>
        <div class="col-md-6 text-start mt-4 mt-md-0">
          <h4 class="fw-bold mb-3">Digitalisasi Bisnis Anda</h4>
          <p class="text-muted">Semua aktivitas inventori, pembelian, dan penjualan dikelola otomatis dalam satu dashboard. 
          Tingkatkan produktivitas dengan laporan instan dan tampilan profesional.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- FEATURES -->
  <section id="features" class="py-5 bg-light" data-aos="fade-up">
    <div class="container">
      <h2 class="section-title">Fitur Utama</h2>
      <p class="section-subtitle">Semua yang Anda butuhkan dalam satu sistem terpadu.</p>
      <div class="row g-4">
        <div class="col-md-4" data-aos="zoom-in" data-aos-delay="100">
          <div class="feature-card">
            <img src="https://cdn-icons-png.flaticon.com/512/3191/3191579.png" alt="Data Master">
            <h5 class="fw-bold mb-2">Manajemen Data Master</h5>
            <p class="text-muted">Kelola barang, vendor, dan kategori dengan mudah dan cepat.</p>
          </div>
        </div>
        <div class="col-md-4" data-aos="zoom-in" data-aos-delay="200">
          <div class="feature-card">
            <img src="https://cdn-icons-png.flaticon.com/512/3281/3281312.png" alt="Transaksi">
            <h5 class="fw-bold mb-2">Transaksi Penjualan</h5>
            <p class="text-muted">Pantau penjualan harian dan periksa performa bisnis secara langsung.</p>
          </div>
        </div>
        <div class="col-md-4" data-aos="zoom-in" data-aos-delay="300">
          <div class="feature-card">
            <img src="https://cdn-icons-png.flaticon.com/512/1828/1828884.png" alt="Laporan">
            <h5 class="fw-bold mb-2">Laporan & Statistik</h5>
            <p class="text-muted">Dapatkan insight bisnis dengan grafik dan laporan otomatis.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- WHY -->
  <section class="py-5 bg-white" id="why" data-aos="fade-up">
    <div class="container">
      <h2 class="section-title">Keunggulan Sistem</h2>
      <p class="section-subtitle">Alasan kenapa ribuan bisnis memilih Inventori.ID</p>
      <div class="row g-4">
        <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
          <div class="why-card">
            <h5 class="fw-bold mb-2">☁️ Akses Cloud</h5>
            <p class="text-muted">Data tersimpan aman dan dapat diakses dari mana saja.</p>
          </div>
        </div>
        <div class="col-md-3" data-aos="fade-up" data-aos-delay="200">
          <div class="why-card">
            <h5 class="fw-bold mb-2">🔒 Keamanan Data</h5>
            <p class="text-muted">Sistem terenkripsi melindungi seluruh data bisnis Anda.</p>
          </div>
        </div>
        <div class="col-md-3" data-aos="fade-up" data-aos-delay="300">
          <div class="why-card">
            <h5 class="fw-bold mb-2">📈 Analitik Real-time</h5>
            <p class="text-muted">Pantau performa penjualan kapan pun secara langsung.</p>
          </div>
        </div>
        <div class="col-md-3" data-aos="fade-up" data-aos-delay="400">
          <div class="why-card">
            <h5 class="fw-bold mb-2">💬 Dukungan Penuh</h5>
            <p class="text-muted">Tim kami siap membantu Anda 24/7.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- FOOTER -->
  <footer data-aos="fade-up">
    <p class="mb-0">© <?= date('Y') ?> Inventori.ID — Dibuat dengan 💙 untuk kemudahan bisnis Anda</p>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>
    AOS.init({
      duration: 900,
      offset: 120,
      once: true
    });
  </script>
</body>
</html>