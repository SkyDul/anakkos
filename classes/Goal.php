<?php
/**
 * Goal Class
 * Homecoming Fund - Savings goal management
 */

require_once __DIR__ . '/../config/app.php';

class Goal {
    private int $id;
    private int $userId;
    private string $name;
    private float $targetAmount;
    private float $currentAmount;
    private float $dailyContribution;
    private ?string $targetDate;
    private bool $isActive;
    private bool $isCompleted;
    private string $createdAt;
    
    public function __construct(array $data = []) {
        if (!empty($data)) {
            $this->id = (int) $data['id'];
            $this->userId = (int) $data['user_id'];
            $this->name = $data['name'];
            $this->targetAmount = (float) $data['target_amount'];
            $this->currentAmount = (float) ($data['current_amount'] ?? 0);
            $this->dailyContribution = (float) ($data['daily_contribution'] ?? 0);
            $this->targetDate = $data['target_date'] ?? null;
            $this->isActive = (bool) ($data['is_active'] ?? true);
            $this->isCompleted = (bool) ($data['is_completed'] ?? false);
            $this->createdAt = $data['created_at'] ?? date('Y-m-d H:i:s');
        }
    }
    
    // Getters
    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getName(): string { return $this->name; }
    public function getTargetAmount(): float { return $this->targetAmount; }
    public function getCurrentAmount(): float { return $this->currentAmount; }
    public function getDailyContribution(): float { return $this->dailyContribution; }
    public function getTargetDate(): ?string { return $this->targetDate; }
    public function isActive(): bool { return $this->isActive; }
    public function isCompleted(): bool { return $this->isCompleted; }
    public function getCreatedAt(): string { return $this->createdAt; }
    
    /**
     * Get progress percentage
     */
    public function getProgress(): float {
        if ($this->targetAmount <= 0) return 0;
        return min(100, ($this->currentAmount / $this->targetAmount) * 100);
    }
    
    /**
     * Get remaining amount
     */
    public function getRemainingAmount(): float {
        return max(0, $this->targetAmount - $this->currentAmount);
    }
    
    /**
     * Estimate days to complete
     */
    public function getEstimatedDays(): ?int {
        if ($this->dailyContribution <= 0) return null;
        $remaining = $this->getRemainingAmount();
        return (int) ceil($remaining / $this->dailyContribution);
    }
    
    /**
     * Create new goal
     */
    public static function create(int $userId, string $name, float $targetAmount, float $dailyContribution = 0, ?string $targetDate = null): ?Goal {
        $id = dbInsert(
            'INSERT INTO goals (user_id, name, target_amount, daily_contribution, target_date) VALUES (?, ?, ?, ?, ?)',
            [$userId, $name, $targetAmount, $dailyContribution, $targetDate]
        );
        
        return self::findById($id);
    }
    
    /**
     * Find goal by ID
     */
    public static function findById(int $id): ?Goal {
        $data = dbFetchOne('SELECT * FROM goals WHERE id = ?', [$id]);
        return $data ? new Goal($data) : null;
    }
    
    /**
     * Get active goals for user
     */
    public static function getActiveGoals(int $userId): array {
        $data = dbFetchAll(
            'SELECT * FROM goals WHERE user_id = ? AND is_active = TRUE AND is_completed = FALSE ORDER BY created_at DESC',
            [$userId]
        );
        
        return array_map(fn($row) => new Goal($row), $data);
    }
    
    /**
     * Get all goals for user
     */
    public static function getAllGoals(int $userId): array {
        $data = dbFetchAll(
            'SELECT * FROM goals WHERE user_id = ? ORDER BY is_completed ASC, created_at DESC',
            [$userId]
        );
        
        return array_map(fn($row) => new Goal($row), $data);
    }
    
    /**
     * Get total daily contributions for user
     */
    public static function getTotalDailyContribution(int $userId): float {
        $result = dbFetchOne(
            'SELECT COALESCE(SUM(daily_contribution), 0) as total 
             FROM goals WHERE user_id = ? AND is_active = TRUE AND is_completed = FALSE',
            [$userId]
        );
        return (float) $result['total'];
    }
    
    /**
     * Add amount to goal
     */
    public function addAmount(float $amount): bool {
        $newAmount = $this->currentAmount + $amount;
        
        $result = dbExecute(
            'UPDATE goals SET current_amount = ? WHERE id = ?',
            [$newAmount, $this->id]
        );
        
        if ($result) {
            $this->currentAmount = $newAmount;
            
            // Check if goal is completed
            if ($this->currentAmount >= $this->targetAmount) {
                $this->markAsCompleted();
            }
        }
        
        return $result > 0;
    }
    
    /**
     * Update goal
     */
    public function update(string $name, float $targetAmount, float $dailyContribution, ?string $targetDate = null): bool {
        $result = dbExecute(
            'UPDATE goals SET name = ?, target_amount = ?, daily_contribution = ?, target_date = ? WHERE id = ?',
            [$name, $targetAmount, $dailyContribution, $targetDate, $this->id]
        );
        
        if ($result) {
            $this->name = $name;
            $this->targetAmount = $targetAmount;
            $this->dailyContribution = $dailyContribution;
            $this->targetDate = $targetDate;
        }
        
        return $result > 0;
    }
    
    /**
     * Mark goal as completed
     */
    public function markAsCompleted(): bool {
        $result = dbExecute(
            'UPDATE goals SET is_completed = TRUE, is_active = FALSE WHERE id = ?',
            [$this->id]
        );
        
        if ($result) {
            $this->isCompleted = true;
            $this->isActive = false;
        }
        
        return $result > 0;
    }
    
    /**
     * Pause goal
     */
    public function pause(): bool {
        $result = dbExecute('UPDATE goals SET is_active = FALSE WHERE id = ?', [$this->id]);
        if ($result) $this->isActive = false;
        return $result > 0;
    }
    
    /**
     * Resume goal
     */
    public function resume(): bool {
        $result = dbExecute('UPDATE goals SET is_active = TRUE WHERE id = ?', [$this->id]);
        if ($result) $this->isActive = true;
        return $result > 0;
    }
    
    /**
     * Delete goal
     */
    public function delete(): bool {
        return dbExecute('DELETE FROM goals WHERE id = ?', [$this->id]) > 0;
    }
    
    /**
     * Convert to array
     */
    public function toArray(): array {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'target_amount' => $this->targetAmount,
            'target_amount_formatted' => formatRupiah($this->targetAmount),
            'current_amount' => $this->currentAmount,
            'current_amount_formatted' => formatRupiah($this->currentAmount),
            'remaining_amount' => $this->getRemainingAmount(),
            'remaining_amount_formatted' => formatRupiah($this->getRemainingAmount()),
            'daily_contribution' => $this->dailyContribution,
            'daily_contribution_formatted' => formatRupiah($this->dailyContribution),
            'progress' => $this->getProgress(),
            'estimated_days' => $this->getEstimatedDays(),
            'target_date' => $this->targetDate,
            'is_active' => $this->isActive,
            'is_completed' => $this->isCompleted
        ];
    }
}
