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
                <div class="expense-actions">
                    <button class="action-btn edit" onclick="openEditModal(<?= $expense->getId() ?>, <?= $expense->getCategoryId() ?>, <?= $expense->getAmount() ?>, '<?= $expense->getExpenseDate() ?>')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </button>
                    <button class="action-btn delete" onclick="openDeleteModal(<?= $expense->getId() ?>)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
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

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal-container">
        <div class="modal-header">
            <h3 class="modal-title">Edit Pengeluaran</h3>
            <button class="modal-close" onclick="closeEditModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <form class="edit-form" id="editForm">
                <input type="hidden" id="editId" name="id">
                
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <div class="category-select-grid">
                        <?php foreach (Expense::getCategories() as $cat): ?>
                        <div class="category-option">
                            <input type="radio" name="category_id" id="cat_<?= $cat['id'] ?>" value="<?= $cat['id'] ?>">
                            <label for="cat_<?= $cat['id'] ?>">
                                <span class="cat-icon"><?= $cat['icon'] ?></span>
                                <span class="cat-name"><?= $cat['name_id'] ?></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Jumlah</label>
                    <div class="amount-input-group">
                        <span class="prefix">Rp</span>
                        <input type="text" class="form-input" id="editAmount" name="amount" placeholder="0">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tanggal</label>
                    <input type="date" class="form-input" id="editDate" name="date">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Batal</button>
            <button type="button" class="btn btn-primary" id="saveEditBtn" onclick="saveEdit()">Simpan</button>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal-overlay confirm-dialog" id="deleteModal">
    <div class="modal-container">
        <div class="modal-body">
            <div class="confirm-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="confirm-title">Hapus Pengeluaran?</h3>
            <p class="confirm-message">Data pengeluaran ini akan dihapus permanen dan tidak dapat dikembalikan.</p>
            <input type="hidden" id="deleteId">
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Batal</button>
            <button type="button" class="btn btn-danger" id="confirmDeleteBtn" onclick="confirmDelete()">Hapus</button>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div class="toast" id="toast"></div>

<script>
const APP_URL = '<?= APP_URL ?>';

// Toast notification
function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.className = 'toast show ' + type;
    setTimeout(() => toast.classList.remove('show'), 3000);
}

// Format currency
function formatCurrency(input) {
    let value = input.value.replace(/[^0-9]/g, '');
    if (value) {
        input.value = parseInt(value).toLocaleString('id-ID');
    }
}

// Parse currency to number
function parseCurrency(str) {
    return parseInt(str.replace(/[^0-9]/g, '')) || 0;
}

// Edit Modal
function openEditModal(id, categoryId, amount, date) {
    document.getElementById('editId').value = id;
    document.getElementById('editAmount').value = amount.toLocaleString('id-ID');
    document.getElementById('editDate').value = date;
    
    // Select category
    const catRadio = document.getElementById('cat_' + categoryId);
    if (catRadio) catRadio.checked = true;
    
    document.getElementById('editModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('show');
    document.body.style.overflow = '';
}

async function saveEdit() {
    const btn = document.getElementById('saveEditBtn');
    const id = document.getElementById('editId').value;
    const categoryId = document.querySelector('input[name="category_id"]:checked')?.value;
    const amount = parseCurrency(document.getElementById('editAmount').value);
    const date = document.getElementById('editDate').value;
    
    if (!categoryId || !amount || !date) {
        showToast('Lengkapi semua data!', 'error');
        return;
    }
    
    btn.classList.add('btn-loading');
    
    try {
        const response = await fetch(APP_URL + '/pages/expenses_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'edit',
                id: parseInt(id),
                category_id: parseInt(categoryId),
                amount: amount,
                date: date
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Berhasil diperbarui!', 'success');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.message || 'Gagal memperbarui', 'error');
        }
    } catch (error) {
        showToast('Terjadi kesalahan', 'error');
        console.error(error);
    } finally {
        btn.classList.remove('btn-loading');
    }
}

// Delete Modal
let deleteTargetId = null;

function openDeleteModal(id) {
    deleteTargetId = id;
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('show');
    document.body.style.overflow = '';
    deleteTargetId = null;
}

async function confirmDelete() {
    if (!deleteTargetId) return;
    
    const btn = document.getElementById('confirmDeleteBtn');
    btn.classList.add('btn-loading');
    
    try {
        const response = await fetch(APP_URL + '/pages/expenses_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'delete',
                id: deleteTargetId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Berhasil dihapus!', 'success');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.message || 'Gagal menghapus', 'error');
        }
    } catch (error) {
        showToast('Terjadi kesalahan', 'error');
        console.error(error);
    } finally {
        btn.classList.remove('btn-loading');
        closeDeleteModal();
    }
}

// Close modals on overlay click
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
    });
});

// Close modals on Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.show').forEach(modal => {
            modal.classList.remove('show');
        });
        document.body.style.overflow = '';
    }
});

// Format amount input
document.getElementById('editAmount').addEventListener('input', function() {
    formatCurrency(this);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
