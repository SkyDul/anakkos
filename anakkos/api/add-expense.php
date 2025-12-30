<?php
/**
 * Add Expense API
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Expense.php';
require_once __DIR__ . '/../classes/Budget.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$categoryId = (int) ($input['category_id'] ?? 0);
$amount = (float) ($input['amount'] ?? 0);
$note = sanitize($input['note'] ?? '');

if ($categoryId <= 0) {
    jsonResponse(['success' => false, 'error' => 'Pilih kategori!']);
}

if ($amount <= 0) {
    jsonResponse(['success' => false, 'error' => 'Masukkan jumlah!']);
}

$userId = getCurrentUserId();

// Check if category is blocked in survival mode
$budget = new Budget($userId);
if ($budget->isInSurvivalMode()) {
    $categories = Expense::getCategories();
    foreach ($categories as $cat) {
        if ($cat['id'] == $categoryId && $cat['is_blocked_in_survival']) {
            jsonResponse(['success' => false, 'error' => 'Kategori ini diblokir saat mode darurat!']);
        }
    }
}

$expense = Expense::add($userId, $categoryId, $amount, $note);

if ($expense) {
    $remaining = $budget->getRemainingToday();
    $message = $remaining >= 0 ? 'Nice, masih aman! ✨' : 'Waduh, over budget hari ini! 😬';
    
    jsonResponse([
        'success' => true,
        'message' => $message,
        'expense' => $expense->toArray(),
        'remaining_today' => $remaining,
        'remaining_formatted' => formatRupiah($remaining)
    ]);
} else {
    jsonResponse(['success' => false, 'error' => 'Gagal menyimpan!'], 500);
}
