<?php
/**
 * Onboarding Page
 * Setup income and liabilities
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/User.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login');
}

$user = User::current();

// If already completed onboarding, go to dashboard
if ($user->isOnboardingComplete()) {
    redirect(APP_URL . '/pages/dashboard');
}

$step = (int)($_GET['step'] ?? 1);
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'set_income') {
        $income = (float) preg_replace('/[^0-9]/', '', $_POST['income'] ?? '0');
        
        if ($income < 100000) {
            $error = 'Pemasukan minimal Rp 100.000!';
        } else {
            $user->updateIncome($income);
            redirect(APP_URL . '/pages/onboarding?step=2');
        }
    }
    
    if ($action === 'add_liability') {
        $name = sanitize($_POST['name'] ?? '');
        $amount = (float) preg_replace('/[^0-9]/', '', $_POST['amount'] ?? '0');
        $type = sanitize($_POST['type'] ?? 'other');
        
        if (!empty($name) && $amount > 0) {
            $user->addLiability($name, $amount, $type);
        }
        redirect(APP_URL . '/pages/onboarding?step=2');
    }
    
    if ($action === 'complete') {
        $user->completeOnboarding();
        redirect(APP_URL . '/pages/dashboard');
    }
}

// Calculate daily limit for preview
$income = $user->getMonthlyIncome();
$liabilities = $user->getTotalLiabilities();
$remaining = $income - $liabilities;
$dailyLimit = $remaining / getDaysInMonth();

$hideHeader = true;
$hideNav = true;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - AnakKos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
    <div class="onboarding-page">
        <div class="container">
            <div class="onboarding-header">
                <div class="onboarding-logo">🏠</div>
                <h1 class="onboarding-title">Hai, <?= htmlspecialchars($user->getName()) ?>!</h1>
                <p class="onboarding-subtitle">Yuk setup keuanganmu dulu</p>
            </div>
            
            <div class="onboarding-card">
                <?php if ($error): ?>
                <div class="alert alert-danger mb-3">
                    <span class="alert-icon">⚠️</span>
                    <div class="alert-content"><?= $error ?></div>
                </div>
                <?php endif; ?>
                
                <?php if ($step === 1): ?>
                <!-- Step 1: Set Income -->
                <div class="onboarding-step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <div class="step-title">Berapa uang bulananmu?</div>
                        <div class="step-description">Uang saku, gaji, atau transfer dari ortu</div>
                    </div>
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="set_income">
                    
                    <div class="form-group">
                        <label class="form-label">Pemasukan per Bulan</label>
                        <div class="amount-input-wrapper">
                            <span class="amount-prefix">Rp</span>
                            <input type="text" name="income" class="amount-input" 
                                   placeholder="2.000.000" data-currency required
                                   value="<?= $income > 0 ? number_format($income, 0, ',', '.') : '' ?>">
                        </div>
                        <div class="form-hint">Contoh: 2.000.000</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Lanjut →
                    </button>
                </form>
                
                <?php elseif ($step === 2): ?>
                <!-- Step 2: Add Liabilities -->
                <div class="onboarding-step">
                    <div class="step-number completed"></div>
                    <div class="step-content">
                        <div class="step-title">Pemasukan: <?= formatRupiah($income) ?></div>
                    </div>
                </div>
                
                <div class="onboarding-step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <div class="step-title">Biaya Tetap Bulanan</div>
                        <div class="step-description">Kos, listrik, internet, dll yang wajib dibayar</div>
                    </div>
                </div>
                
                <!-- Current liabilities -->
                <?php $liabilitiesList = $user->getLiabilities(); ?>
                <?php if (!empty($liabilitiesList)): ?>
                <div class="card mb-3" style="background: var(--gray-50);">
                    <?php foreach ($liabilitiesList as $liability): ?>
                    <div class="expense-item">
                        <div class="expense-icon">
                            <?php
                            $icons = ['rent' => '🏠', 'electricity' => '⚡', 'water' => '💧', 'internet' => '📶', 'laundry' => '👕', 'other' => '📦'];
                            echo $icons[$liability['type']] ?? '📦';
                            ?>
                        </div>
                        <div class="expense-details">
                            <div class="expense-category"><?= htmlspecialchars($liability['name']) ?></div>
                        </div>
                        <div class="expense-amount" style="color: var(--gray-700);">
                            <?= formatRupiah($liability['amount']) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div class="expense-item" style="border-top: 2px solid var(--gray-200);">
                        <div class="expense-details">
                            <div class="expense-category font-bold">Total Biaya Tetap</div>
                        </div>
                        <div class="expense-amount font-bold" style="color: var(--danger);">
                            <?= formatRupiah($liabilities) ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Add new liability -->
                <form method="POST" action="" class="mb-3">
                    <input type="hidden" name="action" value="add_liability">
                    
                    <div class="form-group">
                        <label class="form-label">Jenis Biaya</label>
                        <select name="type" class="form-input">
                            <option value="rent">🏠 Kos/Kontrakan</option>
                            <option value="electricity">⚡ Listrik</option>
                            <option value="water">💧 Air</option>
                            <option value="internet">📶 Internet/WiFi</option>
                            <option value="laundry">👕 Laundry Bulanan</option>
                            <option value="other">📦 Lainnya</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Nama/Keterangan</label>
                        <input type="text" name="name" class="form-input" placeholder="Contoh: Kos Pak Budi" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Jumlah</label>
                        <div class="amount-input-wrapper">
                            <span class="amount-prefix">Rp</span>
                            <input type="text" name="amount" class="amount-input" placeholder="500.000" data-currency required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-secondary btn-block">
                        + Tambah Biaya Tetap
                    </button>
                </form>
                
                <!-- Preview & Complete -->
                <?php if ($remaining > 0): ?>
                <div class="budget-card">
                    <div class="budget-label">Sisa untuk hidup sebulan</div>
                    <div class="budget-amount"><?= formatRupiah($remaining) ?></div>
                    <div class="budget-sublabel">atau sekitar</div>
                    <div class="budget-amount" style="font-size: var(--font-size-2xl);">
                        <?= formatRupiah($dailyLimit) ?>/hari
                    </div>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="complete">
                    <button type="submit" class="btn btn-primary btn-block btn-lg" <?= $income <= 0 ? 'disabled' : '' ?>>
                        ✨ Mulai Pakai AnakKos
                    </button>
                </form>
                
                <div class="text-center mt-2">
                    <a href="<?= APP_URL ?>/pages/onboarding?step=1" class="text-muted">← Kembali</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
    document.querySelectorAll('input[data-currency]').forEach(input => {
        input.addEventListener('input', function() {
            let value = this.value.replace(/[^0-9]/g, '');
            if (value) {
                this.value = parseInt(value).toLocaleString('id-ID');
            }
        });
    });
    </script>
</body>
</html>
