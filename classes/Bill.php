<?php
/**
 * Bill Class
 * The Nagger - Bill reminder management
 */

require_once __DIR__ . '/../config/app.php';

class Bill {
    private int $id;
    private int $userId;
    private string $name;
    private ?float $amount;
    private int $dueDay;
    private bool $isRecurring;
    private bool $isPaidThisMonth;
    private ?string $lastPaidDate;
    private string $createdAt;
    
    public function __construct(array $data = []) {
        if (!empty($data)) {
            $this->id = (int) $data['id'];
            $this->userId = (int) $data['user_id'];
            $this->name = $data['name'];
            $this->amount = isset($data['amount']) ? (float) $data['amount'] : null;
            $this->dueDay = (int) $data['due_day'];
            $this->isRecurring = (bool) ($data['is_recurring'] ?? true);
            $this->isPaidThisMonth = (bool) ($data['is_paid_this_month'] ?? false);
            $this->lastPaidDate = $data['last_paid_date'] ?? null;
            $this->createdAt = $data['created_at'] ?? date('Y-m-d H:i:s');
        }
    }
    
    // Getters
    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getName(): string { return $this->name; }
    public function getAmount(): ?float { return $this->amount; }
    public function getDueDay(): int { return $this->dueDay; }
    public function isRecurring(): bool { return $this->isRecurring; }
    public function isPaidThisMonth(): bool { return $this->isPaidThisMonth; }
    public function getLastPaidDate(): ?string { return $this->lastPaidDate; }
    
    /**
     * Get next due date
     */
    public function getNextDueDate(): string {
        $today = new DateTime();
        $currentDay = (int) $today->format('d');
        $currentMonth = (int) $today->format('m');
        $currentYear = (int) $today->format('Y');
        
        // If already paid this month or due day has passed, show next month
        if ($this->isPaidThisMonth || $currentDay > $this->dueDay) {
            $nextMonth = $currentMonth === 12 ? 1 : $currentMonth + 1;
            $nextYear = $currentMonth === 12 ? $currentYear + 1 : $currentYear;
        } else {
            $nextMonth = $currentMonth;
            $nextYear = $currentYear;
        }
        
        // Handle months with fewer days
        $daysInMonth = (int) date('t', mktime(0, 0, 0, $nextMonth, 1, $nextYear));
        $day = min($this->dueDay, $daysInMonth);
        
        return sprintf('%04d-%02d-%02d', $nextYear, $nextMonth, $day);
    }
    
    /**
     * Get days until due
     */
    public function getDaysUntilDue(): int {
        $today = new DateTime('today');
        $dueDate = new DateTime($this->getNextDueDate());
        return (int) $today->diff($dueDate)->days;
    }
    
    /**
     * Check if bill is due today
     */
    public function isDueToday(): bool {
        return !$this->isPaidThisMonth && (int) date('d') === $this->dueDay;
    }
    
    /**
     * Check if bill is overdue
     */
    public function isOverdue(): bool {
        return !$this->isPaidThisMonth && (int) date('d') > $this->dueDay;
    }
    
    /**
     * Check if bill is due soon (within 3 days)
     */
    public function isDueSoon(): bool {
        if ($this->isPaidThisMonth) return false;
        $daysUntil = $this->getDaysUntilDue();
        return $daysUntil >= 0 && $daysUntil <= 3;
    }
    
    /**
     * Get status
     */
    public function getStatus(): string {
        if ($this->isPaidThisMonth) return 'paid';
        if ($this->isOverdue()) return 'overdue';
        if ($this->isDueToday()) return 'due_today';
        if ($this->isDueSoon()) return 'due_soon';
        return 'upcoming';
    }
    
    /**
     * Create new bill
     */
    public static function create(int $userId, string $name, int $dueDay, ?float $amount = null, bool $isRecurring = true): ?Bill {
        $id = dbInsert(
            'INSERT INTO bills (user_id, name, amount, due_day, is_recurring) VALUES (?, ?, ?, ?, ?)',
            [$userId, $name, $amount, $dueDay, $isRecurring]
        );
        
        return self::findById($id);
    }
    
    /**
     * Find bill by ID
     */
    public static function findById(int $id): ?Bill {
        $data = dbFetchOne('SELECT * FROM bills WHERE id = ?', [$id]);
        return $data ? new Bill($data) : null;
    }
    
    /**
     * Get all bills for user
     */
    public static function getAllBills(int $userId): array {
        $data = dbFetchAll(
            'SELECT * FROM bills WHERE user_id = ? ORDER BY due_day ASC',
            [$userId]
        );
        
        return array_map(fn($row) => new Bill($row), $data);
    }
    
    /**
     * Get unpaid bills for current month
     */
    public static function getUnpaidBills(int $userId): array {
        $data = dbFetchAll(
            'SELECT * FROM bills WHERE user_id = ? AND is_paid_this_month = FALSE ORDER BY due_day ASC',
            [$userId]
        );
        
        return array_map(fn($row) => new Bill($row), $data);
    }
    
    /**
     * Get bills due today
     */
    public static function getBillsDueToday(int $userId): array {
        $today = (int) date('d');
        $data = dbFetchAll(
            'SELECT * FROM bills WHERE user_id = ? AND due_day = ? AND is_paid_this_month = FALSE',
            [$userId, $today]
        );
        
        return array_map(fn($row) => new Bill($row), $data);
    }
    
    /**
     * Get overdue bills
     */
    public static function getOverdueBills(int $userId): array {
        $today = (int) date('d');
        $data = dbFetchAll(
            'SELECT * FROM bills WHERE user_id = ? AND due_day < ? AND is_paid_this_month = FALSE',
            [$userId, $today]
        );
        
        return array_map(fn($row) => new Bill($row), $data);
    }
    
    /**
     * Get upcoming bills (next 7 days)
     */
    public static function getUpcomingBills(int $userId): array {
        $bills = self::getUnpaidBills($userId);
        return array_filter($bills, fn($bill) => $bill->getDaysUntilDue() <= 7);
    }
    
    /**
     * Mark as paid
     */
    public function markAsPaid(): bool {
        $result = dbExecute(
            'UPDATE bills SET is_paid_this_month = TRUE, last_paid_date = CURDATE() WHERE id = ?',
            [$this->id]
        );
        
        if ($result) {
            $this->isPaidThisMonth = true;
            $this->lastPaidDate = date('Y-m-d');
        }
        
        return $result > 0;
    }
    
    /**
     * Mark as unpaid
     */
    public function markAsUnpaid(): bool {
        $result = dbExecute(
            'UPDATE bills SET is_paid_this_month = FALSE WHERE id = ?',
            [$this->id]
        );
        
        if ($result) {
            $this->isPaidThisMonth = false;
        }
        
        return $result > 0;
    }
    
    /**
     * Update bill
     */
    public function update(string $name, int $dueDay, ?float $amount = null): bool {
        $result = dbExecute(
            'UPDATE bills SET name = ?, due_day = ?, amount = ? WHERE id = ?',
            [$name, $dueDay, $amount, $this->id]
        );
        
        if ($result) {
            $this->name = $name;
            $this->dueDay = $dueDay;
            $this->amount = $amount;
        }
        
        return $result > 0;
    }
    
    /**
     * Delete bill
     */
    public function delete(): bool {
        return dbExecute('DELETE FROM bills WHERE id = ?', [$this->id]) > 0;
    }
    
    /**
     * Reset all bills for new month (should be called via cron)
     */
    public static function resetMonthlyStatus(): int {
        return dbExecute('UPDATE bills SET is_paid_this_month = FALSE WHERE is_recurring = TRUE');
    }
    
    /**
     * Convert to array
     */
    public function toArray(): array {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'amount' => $this->amount,
            'amount_formatted' => $this->amount ? formatRupiah($this->amount) : null,
            'due_day' => $this->dueDay,
            'next_due_date' => $this->getNextDueDate(),
            'days_until_due' => $this->getDaysUntilDue(),
            'status' => $this->getStatus(),
            'is_recurring' => $this->isRecurring,
            'is_paid_this_month' => $this->isPaidThisMonth,
            'is_due_today' => $this->isDueToday(),
            'is_overdue' => $this->isOverdue(),
            'is_due_soon' => $this->isDueSoon()
        ];
    }
}
