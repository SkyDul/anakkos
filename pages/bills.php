<?php
/**
 * Bills Page - The Nagger
 */

$pageTitle = 'Pengingat';
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login');
}

$userId = $currentUser->getId();
$error = '';
$success = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = sanitize($_POST['name'] ?? '');
        $dueDay = (int) ($_POST['due_day'] ?? 1);
        $amount = (float) preg_replace('/[^0-9]/', '', $_POST['amount'] ?? '0');
        
        if (empty($name) || $dueDay < 1 || $dueDay > 31) {
            $error = 'Nama dan tanggal jatuh tempo harus diisi!';
        } else {
            Bill::create($userId, $name, $dueDay, $amount > 0 ? $amount : null);
            $success = 'Pengingat berhasil dibuat!';
        }
    }
    
    if ($action === 'mark_paid') {
        $billId = (int) ($_POST['bill_id'] ?? 0);
        $bill = Bill::findById($billId);
        if ($bill && $bill->getUserId() === $userId) {
            $bill->markAsPaid();
            $success = 'Tagihan sudah dibayar! ✅';
        }
    }
    
    if ($action === 'mark_unpaid') {
        $billId = (int) ($_POST['bill_id'] ?? 0);
        $bill = Bill::findById($billId);
        if ($bill && $bill->getUserId() === $userId) {
            $bill->markAsUnpaid();
        }
    }
    
    if ($action === 'delete') {
        $billId = (int) ($_POST['bill_id'] ?? 0);
        $bill = Bill::findById($billId);
        if ($bill && $bill->getUserId() === $userId) {
            $bill->delete();
            $success = 'Pengingat dihapus!';
        }
    }
}

$allBills = Bill::getAllBills($userId);
$unpaidBills = Bill::getUnpaidBills($userId);
$overdueBills = Bill::getOverdueBills($userId);
?>

<div class="container">
    <h1 class="card-title mb-3">🔔 Pengingat Tagihan</h1>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    
    <!-- Overdue Alert -->
    <?php if (!empty($overdueBills)): ?>
    <div class="alert alert-danger">
        <span class="alert-icon">🚨</span>
        <div class="alert-content">
            <div class="alert-title">Ada tagihan terlambat!</div>
            <div class="alert-message">
                <?php 
                $names = array_map(fn($b) => $b->getName(), $overdueBills);
                echo implode(', ', $names);
                ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Bills List -->
    <?php if (!empty($allBills)): ?>
    <div class="card">
        <h3 class="card-title mb-2">Daftar Tagihan</h3>
        
        <?php foreach ($allBills as $bill): 
            $status = $bill->getStatus();
            $statusClass = $status;
        ?>
        <div class="bill-item <?= $statusClass ?>">
            <div class="bill-icon">
                <?php
                $icons = [
                    'overdue' => '🚨',
                    'due_today' => '⚠️',
                    'due_soon' => '📅',
                    'upcoming' => '📋',
                    'paid' => '✅'
                ];
                echo $icons[$status] ?? '📋';
                ?>
            </div>
            <div class="bill-details">
                <div class="bill-name"><?= htmlspecialchars($bill->getName()) ?></div>
                <div class="bill-due">
                    Jatuh tempo: Tanggal <?= $bill->getDueDay() ?>
                    <?php if ($status !== 'paid'): ?>
                    (<?= $bill->getDaysUntilDue() ?> hari lagi)
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($bill->getAmount()): ?>
            <div class="bill-amount"><?= formatRupiah($bill->getAmount()) ?></div>
            <?php endif; ?>
            
            <div class="flex flex-col gap-1">
                <?php if (!$bill->isPaidThisMonth()): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="mark_paid">
                    <input type="hidden" name="bill_id" value="<?= $bill->getId() ?>">
                    <button type="submit" class="btn btn-sm btn-primary">✓</button>
                </form>
                <?php else: ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="mark_unpaid">
                    <input type="hidden" name="bill_id" value="<?= $bill->getId() ?>">
                    <button type="submit" class="btn btn-sm btn-secondary">↩</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- Create New Bill -->
    <div class="card">
        <h3 class="card-title mb-2">➕ Tambah Pengingat</h3>
        
        <form method="POST">
            <input type="hidden" name="action" value="create">
            
            <div class="form-group">
                <label class="form-label">Nama Tagihan</label>
                <input type="text" name="name" class="form-input" placeholder="Contoh: Bayar Kos" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Tanggal Jatuh Tempo</label>
                <select name="due_day" class="form-input">
                    <?php for ($i = 1; $i <= 31; $i++): ?>
                    <option value="<?= $i ?>">Tanggal <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Jumlah (opsional)</label>
                <div class="amount-input-wrapper">
                    <span class="amount-prefix">Rp</span>
                    <input type="text" name="amount" class="amount-input" placeholder="500.000" data-currency>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">🔔 Buat Pengingat</button>
        </form>
    </div>
    
    <!-- Tips -->
    <div class="card">
        <h3 class="card-title mb-2">💡 Tips</h3>
        <ul style="padding-left: 1.5rem; color: var(--gray-600); font-size: var(--font-size-sm);">
            <li class="mb-1">Bayar tagihan di awal bulan biar gak lupa</li>
            <li class="mb-1">Set reminder HP juga buat jaga-jaga</li>
            <li>Jemput laundry tepat waktu biar gak berjamur! 👕</li>
        </ul>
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
