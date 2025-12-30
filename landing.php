<?php
/**
 * Landing Page
 * Clean, professional marketing page for AnakKos
 */

require_once __DIR__ . '/config/app.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(APP_URL . '/pages/dashboard');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="AnakKos - Aplikasi pengelola keuangan untuk mahasiswa dan anak kos. Kelola budget harianmu dengan mudah!">
    <title>AnakKos - Smart Budget untuk Anak Kos</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/landing.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container navbar-content">
            <a href="#" class="navbar-brand">
                <img src="<?= APP_URL ?>/logo.jpg" alt="AnakKos" class="brand-logo-img">
                <span class="brand-text">AnakKos</span>
            </a>
            <div class="navbar-actions">
                <a href="<?= APP_URL ?>/auth/login" class="btn btn-ghost">Masuk</a>
                <a href="<?= APP_URL ?>/auth/register" class="btn btn-primary">Daftar Gratis</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <div class="hero-badge">100% Gratis untuk Mahasiswa</div>
                <h1 class="hero-title">
                    Kelola Uangmu,<br>
                    <span class="gradient-text">Survive Sampai Akhir Bulan</span>
                </h1>
                <p class="hero-subtitle">
                    Aplikasi budget pintar yang memahami kehidupan anak kos. 
                    Catat pengeluaran dalam 1 detik, pantau limit harian, 
                    dan hindari bokek di akhir bulan.
                </p>
                <div class="hero-actions">
                    <a href="<?= APP_URL ?>/auth/register" class="btn btn-primary btn-xl">
                        <span>Mulai Sekarang</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                    </a>
                    <a href="#features" class="btn btn-outline btn-xl">Lihat Fitur</a>
                </div>
                <div class="hero-stats">
                    <div class="stat">
                        <span class="stat-value">50rb+</span>
                        <span class="stat-label">Pengguna Aktif</span>
                    </div>
                    <div class="stat-divider"></div>
                    <div class="stat">
                        <span class="stat-value">4.9</span>
                        <span class="stat-label">Rating</span>
                    </div>
                    <div class="stat-divider"></div>
                    <div class="stat">
                        <span class="stat-value">Rp 2M+</span>
                        <span class="stat-label">Uang Terkelola</span>
                    </div>
                </div>
            </div>
            <div class="hero-visual">
                <div class="phone-mockup">
                    <div class="phone-screen">
                        <!-- App Header -->
                        <div class="demo-app-header">
                            <img src="<?= APP_URL ?>/logo.jpg" alt="AnakKos" class="demo-logo-img">
                            <span class="demo-app-title">AnakKos</span>
                        </div>
                        
                        <!-- Budget Card -->
                        <div class="demo-budget-card">
                            <div class="demo-budget-label">Sisa Budget Hari Ini</div>
                            <div class="demo-budget-amount">Rp 35.000</div>
                            <div class="demo-budget-sublabel">dari Rp 50.000/hari</div>
                            <div class="demo-progress">
                                <div class="demo-progress-fill" style="width: 70%"></div>
                            </div>
                            <div class="demo-metrics">
                                <div class="demo-metric">
                                    <span class="metric-value">Rp 15rb</span>
                                    <span class="metric-label">Terpakai</span>
                                </div>
                                <div class="demo-metric">
                                    <span class="metric-value">Rp 35rb</span>
                                    <span class="metric-label">Sisa</span>
                                </div>
                                <div class="demo-metric">
                                    <span class="metric-value">25 hari</span>
                                    <span class="metric-label">Tersisa</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Add Section -->
                        <div class="demo-quick-section">
                            <div class="demo-section-title">Catat Cepat</div>
                            <div class="demo-categories">
                                <div class="demo-cat">
                                    <span class="demo-cat-icon">🍜</span>
                                    <span class="demo-cat-label">Jajanan</span>
                                </div>
                                <div class="demo-cat">
                                    <span class="demo-cat-icon">🍚</span>
                                    <span class="demo-cat-label">Makan</span>
                                </div>
                                <div class="demo-cat active">
                                    <span class="demo-cat-icon">🛵</span>
                                    <span class="demo-cat-label">Transport</span>
                                </div>
                                <div class="demo-cat">
                                    <span class="demo-cat-icon">☕</span>
                                    <span class="demo-cat-label">Ngopi</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="floating-card card-1">
                    <span class="card-text">Tiket Mudik<br><strong>75% tercapai</strong></span>
                </div>
                <div class="floating-card card-2">
                    <span class="card-text">Hari ini<br><strong>-Rp 15.000</strong></span>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Fitur Unggulan</span>
                <h2 class="section-title">Dibuat Khusus untuk<br>Kehidupan Anak Kos</h2>
                <p class="section-subtitle">
                    Bukan app finance biasa. AnakKos paham struggle kamu.
                </p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card feature-main">
                    <div class="feature-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 6v6l4 2"/>
                        </svg>
                    </div>
                    <h3 class="feature-title">Survival Ration</h3>
                    <p class="feature-desc">
                        Langsung potong biaya tetap (kos, listrik, internet) di awal. 
                        Lihat budget harian yang <em>benar-benar</em> bisa kamu pakai.
                    </p>
                    <div class="feature-demo">
                        <div class="demo-calc">
                            <div class="calc-row">
                                <span>Uang Bulanan</span>
                                <span>Rp 2.000.000</span>
                            </div>
                            <div class="calc-row subtract">
                                <span>Kos + Listrik + WiFi</span>
                                <span>- Rp 800.000</span>
                            </div>
                            <div class="calc-row result">
                                <span>Budget/Hari</span>
                                <span>Rp 40.000</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                        </svg>
                    </div>
                    <h3 class="feature-title">Flash Log</h3>
                    <p class="feature-desc">
                        Catat pengeluaran dalam 1 detik. Tap kategori, tap nominal, done!
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon-box warning">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </div>
                    <h3 class="feature-title">Mode Darurat</h3>
                    <p class="feature-desc">
                        Budget tinggal 20%? App berubah merah, kategori "nongkrong" diblokir, 
                        plus saran menu hemat.
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <h3 class="feature-title">Patungan</h3>
                    <p class="feature-desc">
                        Hitung split bill otomatis. Langsung kirim tagihan via WhatsApp ke teman.
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                    </div>
                    <h3 class="feature-title">Dana Mudik</h3>
                    <p class="feature-desc">
                        Sisihkan Rp 5.000/hari untuk tiket pulang kampung. Tanpa terasa!
                    </p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon-box">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                    </div>
                    <h3 class="feature-title">The Nagger</h3>
                    <p class="feature-desc">
                        Pengingat bayar kos, ambil laundry, dan beli token listrik. 
                        Bye-bye denda telat!
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Cara Kerja</span>
                <h2 class="section-title">Semudah 1-2-3</h2>
            </div>
            
            <div class="steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h3>Setup Sekali</h3>
                        <p>Input uang bulanan dan biaya tetap. Cuma 2 menit.</p>
                    </div>
                </div>
                <div class="step-connector"></div>
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h3>Catat Tiap Hari</h3>
                        <p>Beli makan? Tap 3x, selesai. Gak perlu ketik apapun.</p>
                    </div>
                </div>
                <div class="step-connector"></div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h3>Survive!</h3>
                        <p>Pantau limit harian. Akhir bulan masih ada sisa duit.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="testimonials">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Testimoni</span>
                <h2 class="section-title">Kata Mereka</h2>
            </div>
            
            <div class="testimonial-grid">
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        "Dulu akhir bulan selalu ngutang. Sekarang malah bisa nabung buat beli HP baru!"
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">R</div>
                        <div class="author-info">
                            <div class="author-name">Rizky</div>
                            <div class="author-title">Mahasiswa Teknik UGM</div>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        "Fitur patungan & WA reminder-nya genius! Gak perlu malu-malu nagih temen lagi."
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">P</div>
                        <div class="author-info">
                            <div class="author-name">Putri</div>
                            <div class="author-title">Mahasiswa UI</div>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        "Mode darurat bikin sadar kalau kebanyakan ngopi. Sekarang lebih hemat!"
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">B</div>
                        <div class="author-info">
                            <div class="author-name">Bayu</div>
                            <div class="author-title">Mahasiswa ITB</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <div class="cta-card">
                <h2 class="cta-title">Siap Survive Sampai Akhir Bulan?</h2>
                <p class="cta-subtitle">Gratis selamanya. Tanpa iklan. Tanpa ribet.</p>
                <a href="<?= APP_URL ?>/auth/register" class="btn btn-white btn-xl">
                    <span>Daftar Sekarang</span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <img src="<?= APP_URL ?>/logo.jpg" alt="AnakKos" class="brand-logo-img">
                    <span class="brand-text">AnakKos</span>
                </div>
                <div class="footer-text">
                    Made with care for Indonesian Students
                </div>
                <div class="footer-links">
                    <a href="#">Privacy</a>
                    <a href="#">Terms</a>
                    <a href="#">Contact</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
        
        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>
