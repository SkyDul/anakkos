<?php
/**
 * Expenses Action Handler
 * Handles AJAX requests for editing and deleting expenses
 */

// Suppress error display and set JSON content type
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

// Start output buffering to capture any stray output
ob_start();

require_once __DIR__ . '/../config/app.php';

// Clear any output that might have occurred during includes
ob_end_clean();

// Ensure user is logged in
if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    // Fallback to POST if not JSON
    $input = $_POST;
}

$action = $input['action'] ?? '';
$currentUser = getCurrentUserId();

if ($action === 'delete') {
    $id = (int) ($input['id'] ?? 0);
    $expense = Expense::findById($id);
    
    if (!$expense || $expense->getUserId() !== $currentUser) {
        jsonResponse(['success' => false, 'message' => 'Expense not found or access denied'], 404);
    }
    
    if ($expense->delete()) {
        jsonResponse(['success' => true, 'message' => 'Expense deleted successfully']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to delete expense'], 500);
    }
    
} elseif ($action === 'edit') {
    $id = (int) ($input['id'] ?? 0);
    $categoryId = (int) ($input['category_id'] ?? 0);
    $amount = (float) ($input['amount'] ?? 0);
    $note = sanitize($input['note'] ?? '');
    $date = sanitize($input['date'] ?? date('Y-m-d'));
    
    if ($id <= 0 || $categoryId <= 0 || $amount <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid input data'], 400);
    }
    
    // Check ownership
    $expense = Expense::findById($id);
    if (!$expense || $expense->getUserId() !== $currentUser) {
        jsonResponse(['success' => false, 'message' => 'Expense not found or access denied'], 404);
    }
    
    if (Expense::update($id, $currentUser, $categoryId, $amount, $date, $note)) {
        jsonResponse(['success' => true, 'message' => 'Expense updated successfully']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to update expense'], 500);
    }
    
} else {
    jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
}
