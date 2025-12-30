<?php
/**
 * Budget Class
 * Core "Survival Ration" calculation engine
 */

require_once __DIR__ . '/../config/app.php';

class Budget {
    private int $userId;
    
    public function __construct(int $userId) {
        $this->userId = $userId;
    }
    
    /**
     * Get user's monthly income
     */
    public function getMonthlyIncome(): float {
        $result = dbFetchOne(
            'SELECT monthly_income FROM users WHERE id = ?',
            [$this->userId]
        );
        return (float) ($result['monthly_income'] ?? 0);
    }
    
    /**
     * Get total liabilities (fixed costs)
     */
    public function getTotalLiabilities(): float {
        $result = dbFetchOne(
            'SELECT COALESCE(SUM(amount), 0) as total FROM liabilities WHERE user_id = ?',
            [$this->userId]
        );
        return (float) $result['total'];
    }
    
    /**
     * Get total daily contributions to goals
     */
    public function getTotalGoalContributions(): float {
        $result = dbFetchOne(
            'SELECT COALESCE(SUM(daily_contribution), 0) as total 
             FROM goals WHERE user_id = ? AND is_active = TRUE AND is_completed = FALSE',
            [$this->userId]
        );
        return (float) $result['total'];
    }
    
    /**
     * Get available budget for the month (after liabilities)
     */
    public function getMonthlyBudget(): float {
        return $this->getMonthlyIncome() - $this->getTotalLiabilities();
    }
    
    /**
     * Get available budget after goal contributions
     */
    public function getSpendableBudget(): float {
        $daysInMonth = getDaysInMonth();
        $goalContributions = $this->getTotalGoalContributions() * $daysInMonth;
        return $this->getMonthlyBudget() - $goalContributions;
    }
    
    /**
     * Calculate daily limit (Survival Ration)
     */
    public function getDailyLimit(): float {
        $monthlyBudget = $this->getMonthlyBudget();
        $goalContributions = $this->getTotalGoalContributions();
        $daysInMonth = getDaysInMonth();
        
        // Daily limit = (Monthly Budget / Days) - Goal Contributions
        return ($monthlyBudget / $daysInMonth) - $goalContributions;
    }
    
    /**
     * Get today's expenses total
     */
    public function getTodayExpenses(): float {
        $result = dbFetchOne(
            'SELECT COALESCE(SUM(amount), 0) as total 
             FROM expenses 
             WHERE user_id = ? AND expense_date = CURDATE()',
            [$this->userId]
        );
        return (float) $result['total'];
    }
    
    /**
     * Get this month's expenses total
     */
    public function getMonthExpenses(): float {
        $result = dbFetchOne(
            'SELECT COALESCE(SUM(amount), 0) as total 
             FROM expenses 
             WHERE user_id = ? 
               AND MONTH(expense_date) = MONTH(CURDATE()) 
               AND YEAR(expense_date) = YEAR(CURDATE())',
            [$this->userId]
        );
        return (float) $result['total'];
    }
    
    /**
     * Get remaining budget for today
     */
    public function getRemainingToday(): float {
        return $this->getDailyLimit() - $this->getTodayExpenses();
    }
    
    /**
     * Get remaining budget for the month
     */
    public function getMonthlyBalance(): float {
        return $this->getSpendableBudget() - $this->getMonthExpenses();
    }
    
    /**
     * Get budget percentage remaining
     */
    public function getBudgetPercentage(): float {
        $spendable = $this->getSpendableBudget();
        if ($spendable <= 0) return 0;
        
        $remaining = $this->getMonthlyBalance();
        return max(0, min(100, ($remaining / $spendable) * 100));
    }
    
    /**
     * Check if in survival mode (below threshold)
     */
    public function isInSurvivalMode(): bool {
        $percentage = $this->getBudgetPercentage() / 100;
        return $percentage <= SURVIVAL_THRESHOLD;
    }
    
    /**
     * Get survival mode level (0 = normal, 1 = warning, 2 = critical)
     */
    public function getSurvivalLevel(): int {
        $percentage = $this->getBudgetPercentage() / 100;
        
        if ($percentage <= 0.10) return 2; // Critical (10% or less)
        if ($percentage <= 0.20) return 1; // Warning (20% or less)
        return 0; // Normal
    }
    
    /**
     * Get adjusted daily limit for remaining days
     */
    public function getAdjustedDailyLimit(): float {
        $remaining = $this->getMonthlyBalance();
        $daysLeft = getDaysRemaining();
        $goalContributions = $this->getTotalGoalContributions();
        
        if ($daysLeft <= 0) return 0;
        
        return ($remaining / $daysLeft) - $goalContributions;
    }
    
    /**
     * Get budget status message
     */
    public function getStatusMessage(): array {
        $remainingToday = $this->getRemainingToday();
        $dailyLimit = $this->getDailyLimit();
        $survivalLevel = $this->getSurvivalLevel();
        
        if ($survivalLevel === 2) {
            return [
                'type' => 'critical',
                'icon' => '🚨',
                'message' => 'Mode Darurat! Cuma boleh beli mie instan!',
                'tip' => 'Coba resep telur atau mie instan kreatif'
            ];
        }
        
        if ($survivalLevel === 1) {
            return [
                'type' => 'warning',
                'icon' => '⚠️',
                'message' => 'Hati-hati! Budgetmu tinggal sedikit',
                'tip' => 'Hindari nongkrong & belanja online dulu'
            ];
        }
        
        if ($remainingToday < 0) {
            return [
                'type' => 'over',
                'icon' => '😬',
                'message' => 'Waduh, hari ini over budget!',
                'tip' => 'Besok harus lebih hemat ya'
            ];
        }
        
        if ($remainingToday < ($dailyLimit * 0.3)) {
            return [
                'type' => 'low',
                'icon' => '😅',
                'message' => 'Budget hari ini hampir habis',
                'tip' => 'Masih cukup buat makan siang'
            ];
        }
        
        return [
            'type' => 'good',
            'icon' => '✨',
            'message' => 'Masih aman! Tetap hemat ya',
            'tip' => 'Pertahankan pengeluaranmu'
        ];
    }
    
    /**
     * Get cheap meal suggestions for survival mode
     */
    public function getSurvivalTips(): array {
        return [
            [
                'title' => 'Mie Instan Upgrade',
                'description' => 'Tambah telur + sayur = kenyang & bergizi',
                'cost' => 8000
            ],
            [
                'title' => 'Telur Dadar Nasi',
                'description' => 'Nasi + 2 telur dadar = super hemat',
                'cost' => 7000
            ],
            [
                'title' => 'Nasi Telur Kecap',
                'description' => 'Comfort food anak kos sejati',
                'cost' => 5000
            ],
            [
                'title' => 'Bubur Ayam Gerobak',
                'description' => 'Lebih murah dari warteg',
                'cost' => 10000
            ]
        ];
    }
    
    /**
     * Get budget summary for display
     */
    public function getSummary(): array {
        return [
            'monthly_income' => $this->getMonthlyIncome(),
            'total_liabilities' => $this->getTotalLiabilities(),
            'monthly_budget' => $this->getMonthlyBudget(),
            'goal_contributions' => $this->getTotalGoalContributions() * getDaysInMonth(),
            'spendable_budget' => $this->getSpendableBudget(),
            'daily_limit' => $this->getDailyLimit(),
            'adjusted_daily_limit' => $this->getAdjustedDailyLimit(),
            'today_expenses' => $this->getTodayExpenses(),
            'month_expenses' => $this->getMonthExpenses(),
            'remaining_today' => $this->getRemainingToday(),
            'monthly_balance' => $this->getMonthlyBalance(),
            'budget_percentage' => $this->getBudgetPercentage(),
            'survival_mode' => $this->isInSurvivalMode(),
            'survival_level' => $this->getSurvivalLevel(),
            'status' => $this->getStatusMessage(),
            'days_remaining' => getDaysRemaining(),
            'days_in_month' => getDaysInMonth()
        ];
    }
}
