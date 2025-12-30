<?php
/**
 * Expense Class
 * Flash Log expense management
 */

require_once __DIR__ . '/../config/app.php';

class Expense {
    private int $id;
    private int $userId;
    private int $categoryId;
    private float $amount;
    private ?string $note;
    private string $expenseDate;
    private string $createdAt;
    
    // Category data (joined)
    private ?string $categoryName;
    private ?string $categoryIcon;
    private ?string $categoryColor;
    
    public function __construct(array $data = []) {
        if (!empty($data)) {
            $this->id = (int) $data['id'];
            $this->userId = (int) $data['user_id'];
            $this->categoryId = (int) $data['category_id'];
            $this->amount = (float) $data['amount'];
            $this->note = $data['note'] ?? null;
            $this->expenseDate = $data['expense_date'];
            $this->createdAt = $data['created_at'];
            
            // Joined data
            $this->categoryName = $data['category_name'] ?? null;
            $this->categoryIcon = $data['category_icon'] ?? null;
            $this->categoryColor = $data['category_color'] ?? null;
        }
    }
    
    // Getters
    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getCategoryId(): int { return $this->categoryId; }
    public function getAmount(): float { return $this->amount; }
    public function getNote(): ?string { return $this->note; }
    public function getExpenseDate(): string { return $this->expenseDate; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getCategoryName(): ?string { return $this->categoryName; }
    public function getCategoryIcon(): ?string { return $this->categoryIcon; }
    public function getCategoryColor(): ?string { return $this->categoryColor; }
    
    /**
     * Add new expense
     */
    public static function add(int $userId, int $categoryId, float $amount, ?string $note = null, ?string $date = null): ?Expense {
        $date = $date ?? date('Y-m-d');
        
        $id = dbInsert(
            'INSERT INTO expenses (user_id, category_id, amount, note, expense_date) VALUES (?, ?, ?, ?, ?)',
            [$userId, $categoryId, $amount, $note, $date]
        );
        
        return self::findById($id);
    }
    
    /**
     * Find expense by ID
     */
    public static function findById(int $id): ?Expense {
        $data = dbFetchOne(
            'SELECT e.*, c.name as category_name, c.icon as category_icon, c.color as category_color
             FROM expenses e
             JOIN categories c ON e.category_id = c.id
             WHERE e.id = ?',
            [$id]
        );
        return $data ? new Expense($data) : null;
    }
    
    /**
     * Get today's expenses for user
     */
    public static function getTodayExpenses(int $userId): array {
        $data = dbFetchAll(
            'SELECT e.*, c.name as category_name, c.name_id as category_name_id, 
                    c.icon as category_icon, c.color as category_color
             FROM expenses e
             JOIN categories c ON e.category_id = c.id
             WHERE e.user_id = ? AND e.expense_date = CURDATE()
             ORDER BY e.created_at DESC',
            [$userId]
        );
        
        return array_map(fn($row) => new Expense($row), $data);
    }
    
    /**
     * Get this month's expenses for user
     */
    public static function getMonthExpenses(int $userId): array {
        $data = dbFetchAll(
            'SELECT e.*, c.name as category_name, c.name_id as category_name_id,
                    c.icon as category_icon, c.color as category_color
             FROM expenses e
             JOIN categories c ON e.category_id = c.id
             WHERE e.user_id = ? 
               AND MONTH(e.expense_date) = MONTH(CURDATE())
               AND YEAR(e.expense_date) = YEAR(CURDATE())
             ORDER BY e.expense_date DESC, e.created_at DESC',
            [$userId]
        );
        
        return array_map(fn($row) => new Expense($row), $data);
    }
    
    /**
     * Get expenses by date range
     */
    public static function getByDateRange(int $userId, string $startDate, string $endDate): array {
        $data = dbFetchAll(
            'SELECT e.*, c.name as category_name, c.icon as category_icon, c.color as category_color
             FROM expenses e
             JOIN categories c ON e.category_id = c.id
             WHERE e.user_id = ? AND e.expense_date BETWEEN ? AND ?
             ORDER BY e.expense_date DESC, e.created_at DESC',
            [$userId, $startDate, $endDate]
        );
        
        return array_map(fn($row) => new Expense($row), $data);
    }
    
    /**
     * Get category breakdown for current month
     */
    public static function getCategoryBreakdown(int $userId): array {
        return dbFetchAll(
            'SELECT c.id, c.name, c.name_id, c.icon, c.color, 
                    COALESCE(SUM(e.amount), 0) as total,
                    COUNT(e.id) as count
             FROM categories c
             LEFT JOIN expenses e ON c.id = e.category_id 
                AND e.user_id = ?
                AND MONTH(e.expense_date) = MONTH(CURDATE())
                AND YEAR(e.expense_date) = YEAR(CURDATE())
             GROUP BY c.id, c.name, c.name_id, c.icon, c.color
             HAVING total > 0
             ORDER BY total DESC',
            [$userId]
        );
    }
    
    /**
     * Get daily breakdown for current month
     */
    public static function getDailyBreakdown(int $userId): array {
        return dbFetchAll(
            'SELECT expense_date, SUM(amount) as total, COUNT(*) as count
             FROM expenses
             WHERE user_id = ?
               AND MONTH(expense_date) = MONTH(CURDATE())
               AND YEAR(expense_date) = YEAR(CURDATE())
             GROUP BY expense_date
             ORDER BY expense_date ASC',
            [$userId]
        );
    }
    
    /**
     * Get top spending category
     */
    public static function getTopCategory(int $userId): ?array {
        return dbFetchOne(
            'SELECT c.name, c.name_id, c.icon, c.color, SUM(e.amount) as total
             FROM expenses e
             JOIN categories c ON e.category_id = c.id
             WHERE e.user_id = ?
               AND MONTH(e.expense_date) = MONTH(CURDATE())
               AND YEAR(e.expense_date) = YEAR(CURDATE())
             GROUP BY c.id, c.name, c.name_id, c.icon, c.color
             ORDER BY total DESC
             LIMIT 1',
            [$userId]
        );
    }
    
    /**
     * Delete expense
     */
    public function delete(): bool {
        return dbExecute('DELETE FROM expenses WHERE id = ?', [$this->id]) > 0;
    }
    
    /**
     * Get all categories
     */
    public static function getCategories(bool $excludeBlocked = false): array {
        $sql = 'SELECT * FROM categories';
        if ($excludeBlocked) {
            $sql .= ' WHERE is_blocked_in_survival = FALSE';
        }
        $sql .= ' ORDER BY sort_order ASC';
        
        return dbFetchAll($sql);
    }
    
    /**
     * Convert expense to array for JSON
     */
    public function toArray(): array {
        return [
            'id' => $this->id,
            'category_id' => $this->categoryId,
            'category_name' => $this->categoryName,
            'category_icon' => $this->categoryIcon,
            'category_color' => $this->categoryColor,
            'amount' => $this->amount,
            'amount_formatted' => formatRupiah($this->amount),
            'note' => $this->note,
            'expense_date' => $this->expenseDate,
            'created_at' => $this->createdAt
        ];
    }
}
