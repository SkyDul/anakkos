<?php
/**
 * Goals Page - Homecoming Fund
 */

$pageTitle = 'Tabungan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../classes/Goal.php';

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
        $target = (float) preg_replace('/[^0-9]/', '', $_POST['target'] ?? '0');
        $daily = (float) preg_replace('/[^0-9]/', '', $_POST['daily'] ?? '0');
        
        if (empty($name) || $target <= 0) {
            $error = 'Nama dan target harus diisi!';
        } else {
            Goal::create($userId, $name, $target, $daily);
            $success = 'Tabungan berhasil dibuat!';
        }
    }
    
    if ($action === 'add_fund') {
        $goalId = (int) ($_POST['goal_id'] ?? 0);
        $amount = (float) preg_replace('/[^0-9]/', '', $_POST['amount'] ?? '0');
        
        if ($goalId > 0 && $amount > 0) {
            $goal = Goal::findById($goalId);
            if ($goal && $goal->getUserId() === $userId) {
                $goal->addAmount($amount);
                $success = 'Dana berhasil ditambahkan!';
            }
        }
    }
    
    if ($action === 'delete') {
        $goalId = (int) ($_POST['goal_id'] ?? 0);
        $goal = Goal::findById($goalId);
        if ($goal && $goal->getUserId() === $userId) {
            $goal->delete();
            $success = 'Tabungan dihapus!';
        }
    }
}

$activeGoals = Goal::getActiveGoals($userId);
$allGoals = Goal::getAllGoals($userId);
$totalDaily = Goal::getTotalDailyContribution($userId);
?>

<div class="container">
    <h1 class="card-title mb-3">🎯 Dana Impian</h1>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    
    <!-- Daily Contribution Info -->
    <?php if ($totalDaily > 0): ?>
    <div class="alert alert-info">
        <span class="alert-icon">💰</span>
        <div class="alert-content">
            <strong><?= formatRupiah($totalDaily) ?>/hari</strong> disisihkan untuk tabungan
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Active Goals -->
    <?php if (!empty($activeGoals)): ?>
    <?php foreach ($activeGoals as $goal): ?>
    <div class="goal-card">
        <div class="goal-header">
            <div>
                <div class="goal-name"><?= htmlspecialchars($goal->getName()) ?></div>
                <div class="goal-amount">
                    <?= formatRupiah($goal->getCurrentAmount()) ?> / <?= formatRupiah($goal->getTargetAmount()) ?>
                </div>
            </div>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="goal_id" value="<?= $goal->getId() ?>">
                <button type="submit" class="btn btn-sm" style="background:none;color:var(--gray-400);" 
                        onclick="return confirm('Hapus tabungan ini?')">✕</button>
            </form>
        </div>
        
        <div class="goal-progress">
            <div class="goal-progress-fill" style="width: <?= $goal->getProgress() ?>%"></div>
        </div>
        
        <div class="goal-footer">
            <span><?= number_format($goal->getProgress(), 0) ?>% tercapai</span>
            <?php if ($goal->getDailyContribution() > 0): ?>
            <span>+<?= formatRupiah($goal->getDailyContribution()) ?>/hari</span>
            <?php endif; ?>
            <?php if ($goal->getEstimatedDays()): ?>
            <span>~<?= $goal->getEstimatedDays() ?> hari lagi</span>
            <?php endif; ?>
        </div>
        
        <!-- Quick Add -->
        <form method="POST" class="flex gap-1 mt-2">
            <input type="hidden" name="action" value="add_fund">
            <input type="hidden" name="goal_id" value="<?= $goal->getId() ?>">
            <input type="text" name="amount" class="form-input" placeholder="Tambah dana" data-currency style="flex:1;">
            <button type="submit" class="btn btn-primary btn-sm">+</button>
        </form>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Create New Goal -->
    <div class="card">
        <h3 class="card-title mb-2">✨ Buat Tabungan Baru</h3>
        
        <form method="POST">
            <input type="hidden" name="action" value="create">
            
            <div class="form-group">
                <label class="form-label">Nama Tabungan</label>
                <input type="text" name="name" class="form-input" placeholder="Contoh: Tiket Pulang Kampung" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Target Dana</label>
                <div class="amount-input-wrapper">
                    <span class="amount-prefix">Rp</span>
                    <input type="text" name="target" class="amount-input" placeholder="500.000" data-currency required>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Sisihkan per Hari (opsional)</label>
                <div class="amount-input-wrapper">
                    <span class="amount-prefix">Rp</span>
                    <input type="text" name="daily" class="amount-input" placeholder="5.000" data-currency>
                </div>
                <div class="form-hint">Akan dikurangi dari budget harianmu</div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">🎯 Buat Tabungan</button>
        </form>
    </div>
    
    <!-- Completed Goals -->
    <?php 
    $completedGoals = array_filter($allGoals, fn($g) => $g->isCompleted());
    if (!empty($completedGoals)): 
    ?>
    <div class="card">
        <h3 class="card-title mb-2">✅ Tercapai</h3>
        <?php foreach ($completedGoals as $goal): ?>
        <div class="expense-item">
            <div class="expense-icon" style="background: var(--success)20;">🎉</div>
            <div class="expense-details">
                <div class="expense-category"><?= htmlspecialchars($goal->getName()) ?></div>
            </div>
            <div class="expense-amount" style="color: var(--success);">
                <?= formatRupiah($goal->getTargetAmount()) ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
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
