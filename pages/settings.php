<?php
/**
 * Settings Page
 */

$pageTitle = 'Pengaturan';
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login');
}

$userId = $currentUser->getId();
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_income') {
        $income = (float) preg_replace('/[^0-9]/', '', $_POST['income'] ?? '0');
        if ($income >= 100000) {
            $currentUser->updateIncome($income);
            $success = 'Pemasukan berhasil diperbarui!';
        } else {
            $error = 'Pemasukan minimal Rp 100.000!';
        }
    }
    
    if ($action === 'add_liability') {
        $name = sanitize($_POST['name'] ?? '');
        $amount = (float) preg_replace('/[^0-9]/', '', $_POST['amount'] ?? '0');
        $type = sanitize($_POST['type'] ?? 'other');
        
        if (!empty($name) && $amount > 0) {
            $currentUser->addLiability($name, $amount, $type);
            $success = 'Biaya tetap berhasil ditambahkan!';
        }
    }
    
    if ($action === 'delete_liability') {
        $liabilityId = (int) ($_POST['liability_id'] ?? 0);
        $currentUser->deleteLiability($liabilityId);
        $success = 'Biaya tetap dihapus!';
    }
}

$liabilities = $currentUser->getLiabilities();
$totalLiabilities = $currentUser->getTotalLiabilities();
?>

<div class="container">
    <h1 class="card-title mb-3">⚙️ Pengaturan</h1>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    
    <!-- Profile -->
    <div class="card">
        <h3 class="card-title mb-2">👤 Profil</h3>
        <div class="expense-item" style="border: none;">
            <div class="expense-icon">📧</div>
            <div class="expense-details">
                <div class="expense-category"><?= htmlspecialchars($currentUser->getName()) ?></div>
                <div class="expense-time"><?= htmlspecialchars($currentUser->getEmail()) ?></div>
            </div>
        </div>
    </div>
    
    <!-- Income -->
    <div class="card">
        <h3 class="card-title mb-2">💰 Pemasukan Bulanan</h3>
        
        <form method="POST">
            <input type="hidden" name="action" value="update_income">
            
            <div class="form-group">
                <div class="amount-input-wrapper">
                    <span class="amount-prefix">Rp</span>
                    <input type="text" name="income" class="amount-input" data-currency
                           value="<?= number_format($currentUser->getMonthlyIncome(), 0, ',', '.') ?>">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Simpan</button>
        </form>
    </div>
    
    <!-- Liabilities -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">📋 Biaya Tetap</h3>
            <span class="card-subtitle"><?= formatRupiah($totalLiabilities) ?></span>
        </div>
        
        <?php if (!empty($liabilities)): ?>
        <?php foreach ($liabilities as $liability): ?>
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
            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete_liability">
                <input type="hidden" name="liability_id" value="<?= $liability['id'] ?>">
                <button type="submit" class="btn btn-sm" style="background:none;color:var(--danger);" 
                        onclick="return confirm('Hapus biaya ini?')">✕</button>
            </form>
        </div>
        <?php endforeach; ?>
        <?php else: ?>
        <p class="text-muted" style="font-size: var(--font-size-sm);">Belum ada biaya tetap</p>
        <?php endif; ?>
        
        <!-- Add Liability Form -->
        <form method="POST" class="mt-3">
            <input type="hidden" name="action" value="add_liability">
            
            <div class="form-group">
                <select name="type" class="form-input">
                    <option value="rent">🏠 Kos/Kontrakan</option>
                    <option value="electricity">⚡ Listrik</option>
                    <option value="water">💧 Air</option>
                    <option value="internet">📶 Internet</option>
                    <option value="laundry">👕 Laundry</option>
                    <option value="other">📦 Lainnya</option>
                </select>
            </div>
            
            <div class="flex gap-1">
                <input type="text" name="name" class="form-input" placeholder="Nama" style="flex: 1;">
                <input type="text" name="amount" class="form-input" placeholder="Jumlah" data-currency style="flex: 1;">
                <button type="submit" class="btn btn-primary">+</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('input[data-currency]').forEach(input => {
    input.addEventListener('input', function() {
        let value = this.value.replace(/[^0-9]/g, '');
        if (value) this.value = parseInt(value).toLocaleString('id-ID');
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
