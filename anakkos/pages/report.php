<?php
/**
 * Monthly Report Page
 */

$pageTitle = 'Laporan';
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login');
}

$userId = $currentUser->getId();
$budgetSummary = $budget->getSummary();
$categoryBreakdown = Expense::getCategoryBreakdown($userId);
$topCategory = Expense::getTopCategory($userId);
$dailyBreakdown = Expense::getDailyBreakdown($userId);

// Calculate averages
$totalExpenses = $budgetSummary['month_expenses'];
$daysExpensed = count($dailyBreakdown);
$averageDaily = $daysExpensed > 0 ? $totalExpenses / $daysExpensed : 0;
?>

<div class="container">
    <h1 class="card-title mb-3">📈 Laporan Bulan <?= date('F Y') ?></h1>
    
    <!-- Summary Stats -->
    <div class="report-summary">
        <div class="report-stat">
            <div class="report-stat-value"><?= formatRupiahShort($budgetSummary['monthly_income']) ?></div>
            <div class="report-stat-label">Pemasukan</div>
        </div>
        <div class="report-stat">
            <div class="report-stat-value"><?= formatRupiahShort($budgetSummary['total_liabilities']) ?></div>
            <div class="report-stat-label">Biaya Tetap</div>
        </div>
        <div class="report-stat">
            <div class="report-stat-value text-danger"><?= formatRupiahShort($totalExpenses) ?></div>
            <div class="report-stat-label">Pengeluaran</div>
        </div>
        <div class="report-stat">
            <div class="report-stat-value text-success"><?= formatRupiahShort($budgetSummary['monthly_balance']) ?></div>
            <div class="report-stat-label">Sisa</div>
        </div>
    </div>
    
    <!-- Top Category -->
    <?php if ($topCategory): ?>
    <div class="budget-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
        <div class="budget-label">Paling banyak untuk</div>
        <div style="font-size: 3rem;"><?= $topCategory['icon'] ?></div>
        <div class="budget-amount" style="font-size: var(--font-size-2xl);">
            <?= $topCategory['name_id'] ?>
        </div>
        <div class="budget-sublabel">
            <?= formatRupiah($topCategory['total']) ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Budget Status -->
    <div class="card">
        <h3 class="card-title mb-2">Status Budget</h3>
        
        <div class="progress-bar" style="height: 24px; background: var(--gray-200); margin-bottom: var(--spacing-md);">
            <div class="progress-fill" style="
                width: <?= 100 - $budgetSummary['budget_percentage'] ?>%; 
                background: <?= $budgetSummary['survival_mode'] ? 'var(--danger)' : 'var(--primary)' ?>;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                font-weight: 600;
                font-size: var(--font-size-sm);
            ">
                <?= number_format(100 - $budgetSummary['budget_percentage'], 0) ?>% terpakai
            </div>
        </div>
        
        <div class="flex justify-between text-muted" style="font-size: var(--font-size-sm);">
            <span>Terpakai: <?= formatRupiah($totalExpenses) ?></span>
            <span>Sisa: <?= formatRupiah($budgetSummary['monthly_balance']) ?></span>
        </div>
    </div>
    
    <!-- Category Breakdown -->
    <?php if (!empty($categoryBreakdown)): ?>
    <div class="card">
        <h3 class="card-title mb-2">Per Kategori</h3>
        
        <?php 
        $totalCat = array_sum(array_column($categoryBreakdown, 'total'));
        foreach ($categoryBreakdown as $cat): 
            $percentage = $totalCat > 0 ? ($cat['total'] / $totalCat) * 100 : 0;
        ?>
        <div class="category-bar">
            <span class="category-bar-icon"><?= $cat['icon'] ?></span>
            <div class="category-bar-info">
                <div class="category-bar-name">
                    <?= $cat['name_id'] ?>
                    <span class="text-muted" style="font-size: var(--font-size-xs);">
                        (<?= $cat['count'] ?>x)
                    </span>
                </div>
                <div class="category-bar-progress">
                    <div class="category-bar-fill" style="width: <?= $percentage ?>%; background: <?= $cat['color'] ?>;"></div>
                </div>
            </div>
            <div class="category-bar-amount">
                <?= formatRupiahShort($cat['total']) ?>
                <div class="text-muted" style="font-size: var(--font-size-xs);">
                    <?= number_format($percentage, 0) ?>%
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- Daily Average -->
    <div class="card">
        <h3 class="card-title mb-2">Statistik</h3>
        
        <div class="expense-item" style="border: none;">
            <div class="expense-icon">📊</div>
            <div class="expense-details">
                <div class="expense-category">Rata-rata per Hari</div>
                <div class="expense-time">Dari <?= $daysExpensed ?> hari ada pengeluaran</div>
            </div>
            <div class="expense-amount" style="color: var(--gray-700);">
                <?= formatRupiah($averageDaily) ?>
            </div>
        </div>
        
        <div class="expense-item" style="border: none;">
            <div class="expense-icon">🎯</div>
            <div class="expense-details">
                <div class="expense-category">Target Harian</div>
                <div class="expense-time">Budget yang seharusnya</div>
            </div>
            <div class="expense-amount" style="color: var(--primary);">
                <?= formatRupiah($budgetSummary['daily_limit']) ?>
            </div>
        </div>
        
        <div class="expense-item" style="border: none;">
            <div class="expense-icon">
                <?= $averageDaily <= $budgetSummary['daily_limit'] ? '✅' : '⚠️' ?>
            </div>
            <div class="expense-details">
                <div class="expense-category">Status</div>
            </div>
            <div class="expense-amount" style="color: <?= $averageDaily <= $budgetSummary['daily_limit'] ? 'var(--success)' : 'var(--danger)' ?>;">
                <?= $averageDaily <= $budgetSummary['daily_limit'] ? 'On Track!' : 'Over Budget' ?>
            </div>
        </div>
    </div>
    
    <!-- Advice -->
    <div class="card">
        <h3 class="card-title mb-2">💡 Saran</h3>
        <div style="color: var(--gray-600); font-size: var(--font-size-sm);">
            <?php if ($budgetSummary['survival_mode']): ?>
            <p>⚠️ Budget kamu sudah menipis! Fokus ke kebutuhan pokok dulu ya.</p>
            <?php elseif ($budgetSummary['budget_percentage'] < 50): ?>
            <p>📉 Budget bulan ini sudah terpakai lebih dari setengah. Yuk lebih hemat!</p>
            <?php else: ?>
            <p>✨ Bagus! Kamu masih on track. Pertahankan pengeluaranmu!</p>
            <?php endif; ?>
            
            <?php if ($topCategory && $topCategory['name_id'] === 'Nongkrong'): ?>
            <p class="mt-2">☕ Coba kurangi nongkrong di kafe, bawa tumbler dari kos aja!</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
