<?php
/**
 * Expenses History Page
 */

$pageTitle = 'Riwayat';
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login');
}

$monthExpenses = Expense::getMonthExpenses($currentUser->getId());
$categoryBreakdown = Expense::getCategoryBreakdown($currentUser->getId());
$budgetSummary = $budget->getSummary();

// Group expenses by date
$expensesByDate = [];
foreach ($monthExpenses as $expense) {
    $date = $expense->getExpenseDate();
    if (!isset($expensesByDate[$date])) {
        $expensesByDate[$date] = [];
    }
    $expensesByDate[$date][] = $expense;
}
?>

<div class="container">
    <h1 class="card-title mb-3">📊 Riwayat Pengeluaran</h1>
    
    <!-- Summary Stats -->
    <div class="report-summary">
        <div class="report-stat">
            <div class="report-stat-value"><?= formatRupiahShort($budgetSummary['month_expenses']) ?></div>
            <div class="report-stat-label">Bulan Ini</div>
        </div>
        <div class="report-stat">
            <div class="report-stat-value"><?= count($monthExpenses) ?></div>
            <div class="report-stat-label">Transaksi</div>
        </div>
    </div>
    
    <!-- Category Breakdown -->
    <?php if (!empty($categoryBreakdown)): ?>
    <div class="card">
        <h3 class="card-title mb-2">Per Kategori</h3>
        <?php 
        $maxAmount = max(array_column($categoryBreakdown, 'total'));
        foreach ($categoryBreakdown as $cat): 
            $percentage = ($cat['total'] / $maxAmount) * 100;
        ?>
        <div class="category-bar">
            <span class="category-bar-icon"><?= $cat['icon'] ?></span>
            <div class="category-bar-info">
                <div class="category-bar-name"><?= $cat['name_id'] ?></div>
                <div class="category-bar-progress">
                    <div class="category-bar-fill" style="width: <?= $percentage ?>%; background: <?= $cat['color'] ?>;"></div>
                </div>
            </div>
            <div class="category-bar-amount"><?= formatRupiahShort($cat['total']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- Expenses by Date -->
    <?php if (!empty($expensesByDate)): ?>
    <?php foreach ($expensesByDate as $date => $expenses): ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?php
                $dateObj = new DateTime($date);
                $today = new DateTime('today');
                $yesterday = new DateTime('yesterday');
                
                if ($dateObj->format('Y-m-d') === $today->format('Y-m-d')) {
                    echo 'Hari Ini';
                } elseif ($dateObj->format('Y-m-d') === $yesterday->format('Y-m-d')) {
                    echo 'Kemarin';
                } else {
                    echo $dateObj->format('d M Y');
                }
                ?>
            </h3>
            <span class="card-subtitle">
                <?= formatRupiah(array_sum(array_map(fn($e) => $e->getAmount(), $expenses))) ?>
            </span>
        </div>
        <ul class="expense-list">
            <?php foreach ($expenses as $expense): ?>
            <li class="expense-item">
                <div class="expense-icon" style="background: <?= $expense->getCategoryColor() ?>20;">
                    <?= $expense->getCategoryIcon() ?>
                </div>
                <div class="expense-details">
                    <div class="expense-category"><?= $expense->getCategoryName() ?></div>
                    <div class="expense-time"><?= date('H:i', strtotime($expense->getCreatedAt())) ?></div>
                </div>
                <div class="expense-amount"><?= formatRupiah($expense->getAmount()) ?></div>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endforeach; ?>
    <?php else: ?>
    <div class="empty-state">
        <div class="empty-state-icon">📭</div>
        <div class="empty-state-title">Belum ada pengeluaran</div>
        <div class="empty-state-desc">Catat pengeluaranmu di halaman beranda</div>
        <a href="<?= APP_URL ?>/pages/dashboard" class="btn btn-primary">Catat Sekarang</a>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
