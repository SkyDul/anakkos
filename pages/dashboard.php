<?php
/**
 * Dashboard Page
 * Main screen with budget overview and quick add
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login');
}

// Get budget summary
$budgetSummary = $budget->getSummary();
$todayExpenses = Expense::getTodayExpenses($currentUser->getId());
$categories = Expense::getCategories($survivalMode);
$upcomingBills = Bill::getUpcomingBills($currentUser->getId());
$activeGoals = Goal::getActiveGoals($currentUser->getId());

// Quick amounts
$quickAmounts = QUICK_AMOUNTS;
?>

<div class="container">
    <!-- Budget Hero Card -->
    <div class="budget-hero">
        <div class="budget-hero-content">
            <div class="budget-label">Budget Hari Ini</div>
            <div class="budget-amount">
                <?= formatRupiah(max(0, $budgetSummary['remaining_today'])) ?>
            </div>
            <div class="budget-sublabel">
                dari <?= formatRupiah($budgetSummary['daily_limit']) ?>/hari
            </div>
            
            <div class="budget-progress">
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= min(100, max(0, $budgetSummary['budget_percentage'])) ?>%"></div>
                </div>
            </div>
            
            <div class="budget-stats">
                <div class="budget-stat">
                    <div class="budget-stat-value"><?= formatRupiahShort($budgetSummary['month_expenses']) ?></div>
                    <div class="budget-stat-label">Terpakai</div>
                </div>
                <div class="budget-stat">
                    <div class="budget-stat-value"><?= formatRupiahShort($budgetSummary['monthly_balance']) ?></div>
                    <div class="budget-stat-label">Sisa</div>
                </div>
                <div class="budget-stat">
                    <div class="budget-stat-value"><?= $budgetSummary['days_remaining'] ?> hari</div>
                    <div class="budget-stat-label">Tersisa</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard Grid -->
    <div class="dashboard-grid">
        <!-- Main Column -->
        <div class="dashboard-main">
            <!-- Quick Add Section -->
            <div class="quick-add">
                <h2 class="quick-add-title">Catat Pengeluaran</h2>
                
                <!-- Categories -->
                <div class="category-grid">
                    <?php foreach ($categories as $cat): ?>
                    <button class="category-btn <?= $cat['is_blocked_in_survival'] && $survivalMode ? 'blocked' : '' ?>" 
                            data-category-id="<?= $cat['id'] ?>">
                        <span class="category-icon"><?= $cat['icon'] ?></span>
                        <span class="category-name"><?= $cat['name_id'] ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
                
                <!-- Quick Amounts -->
                <div class="quick-amounts">
                    <?php foreach ($quickAmounts as $amount): ?>
                    <button class="amount-btn" data-amount="<?= $amount ?>">
                        <?= formatRupiahShort($amount) ?>
                    </button>
                    <?php endforeach; ?>
                </div>
                
                <!-- Custom Amount -->
                <div class="custom-amount">
                    <div class="amount-input-wrapper">
                        <span class="amount-prefix">Rp</span>
                        <input type="text" class="amount-input" id="customAmount" placeholder="Jumlah lain...">
                    </div>
                </div>
                
                <!-- Submit -->
                <button class="submit-btn" id="submitExpense">
                    Simpan Pengeluaran
                </button>
            </div>
            
            <!-- Today's Expenses -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Pengeluaran Hari Ini</h3>
                    <span class="card-subtitle"><?= count($todayExpenses) ?> transaksi</span>
                </div>
                <div class="card-body">
                    <?php if (!empty($todayExpenses)): ?>
                    <ul class="expense-list">
                        <?php foreach ($todayExpenses as $expense): ?>
                        <li class="expense-item">
                            <div class="expense-icon" style="background: <?= $expense->getCategoryColor() ?>20;">
                                <?= $expense->getCategoryIcon() ?>
                            </div>
                            <div class="expense-details">
                                <div class="expense-category"><?= $expense->getCategoryName() ?></div>
                                <div class="expense-time">
                                    <?= date('H:i', strtotime($expense->getCreatedAt())) ?>
                                </div>
                            </div>
                            <div class="expense-amount">
                                <?= formatRupiah($expense->getAmount()) ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">-</div>
                        <div class="empty-state-title">Belum ada pengeluaran</div>
                        <div class="empty-state-desc">Catat pengeluaran pertamamu hari ini</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Side Column -->
        <div class="dashboard-side">
            <!-- Bill Alerts -->
            <?php if (!empty($upcomingBills)): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Tagihan Mendatang</h3>
                    <a href="<?= APP_URL ?>/pages/bills" class="card-subtitle">Lihat semua</a>
                </div>
                <div class="card-body">
                    <?php foreach (array_slice($upcomingBills, 0, 3) as $bill): ?>
                    <div class="bill-item <?= $bill->getStatus() ?>">
                        <span class="bill-indicator"></span>
                        <div class="bill-details">
                            <div class="bill-name"><?= htmlspecialchars($bill->getName()) ?></div>
                            <div class="bill-due"><?= $bill->getDaysUntilDue() ?> hari lagi</div>
                        </div>
                        <?php if ($bill->getAmount()): ?>
                        <div class="bill-amount"><?= formatRupiahShort($bill->getAmount()) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Active Goals -->
            <?php if (!empty($activeGoals)): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Tabungan Aktif</h3>
                    <a href="<?= APP_URL ?>/pages/goals" class="card-subtitle">Lihat semua</a>
                </div>
                <div class="card-body">
                    <?php foreach (array_slice($activeGoals, 0, 2) as $goal): ?>
                    <div class="goal-card">
                        <div class="goal-header">
                            <div class="goal-name"><?= htmlspecialchars($goal->getName()) ?></div>
                        </div>
                        <div class="goal-amount">
                            <?= formatRupiahShort($goal->getCurrentAmount()) ?> / <?= formatRupiahShort($goal->getTargetAmount()) ?>
                        </div>
                        <div class="goal-progress">
                            <div class="goal-progress-fill" style="width: <?= $goal->getProgress() ?>%"></div>
                        </div>
                        <div class="goal-footer">
                            <span><?= number_format($goal->getProgress(), 0) ?>%</span>
                            <?php if ($goal->getEstimatedDays()): ?>
                            <span>~<?= $goal->getEstimatedDays() ?> hari</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Quick Stats -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Ringkasan Bulan Ini</h3>
                </div>
                <div class="card-body">
                    <div class="stats-grid" style="grid-template-columns: 1fr 1fr;">
                        <div class="stat-card" style="border: none; padding: 0;">
                            <div class="stat-card-value"><?= formatRupiahShort($budgetSummary['monthly_income']) ?></div>
                            <div class="stat-card-label">Pemasukan</div>
                        </div>
                        <div class="stat-card" style="border: none; padding: 0;">
                            <div class="stat-card-value"><?= formatRupiahShort($budgetSummary['total_liabilities']) ?></div>
                            <div class="stat-card-label">Biaya Tetap</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Survival Tips (only in survival mode) -->
            <?php if ($survivalMode): ?>
            <div class="survival-tips">
                <div class="survival-tips-header">
                    <strong>Tips Bertahan Hidup</strong>
                </div>
                <?php foreach ($budget->getSurvivalTips() as $tip): ?>
                <div class="survival-tip-item">
                    <span class="survival-tip-bullet">•</span>
                    <div class="survival-tip-info">
                        <div class="survival-tip-name"><?= $tip['title'] ?></div>
                        <div class="survival-tip-desc"><?= $tip['description'] ?></div>
                    </div>
                    <div class="survival-tip-cost"><?= formatRupiah($tip['cost']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
