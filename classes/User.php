<?php
/**
 * User Class
 * Handles authentication and user management
 */

require_once __DIR__ . '/../config/app.php';

class User {
    private int $id;
    private string $email;
    private string $name;
    private float $monthlyIncome;
    private ?string $incomeDate;
    private bool $onboardingComplete;
    
    public function __construct(array $data = []) {
        if (!empty($data)) {
            $this->id = (int) $data['id'];
            $this->email = $data['email'];
            $this->name = $data['name'];
            $this->monthlyIncome = (float) ($data['monthly_income'] ?? 0);
            $this->incomeDate = $data['income_date'] ?? null;
            $this->onboardingComplete = (bool) ($data['onboarding_complete'] ?? false);
        }
    }
    
    // Getters
    public function getId(): int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function getName(): string { return $this->name; }
    public function getMonthlyIncome(): float { return $this->monthlyIncome; }
    public function getIncomeDate(): ?string { return $this->incomeDate; }
    public function isOnboardingComplete(): bool { return $this->onboardingComplete; }
    
    /**
     * Register new user
     */
    public static function register(string $email, string $name, string $password): ?User {
        $email = strtolower(trim($email));
        
        // Check if email exists
        $existing = dbFetchOne('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existing) {
            return null;
        }
        
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $id = dbInsert(
            'INSERT INTO users (email, name, password_hash) VALUES (?, ?, ?)',
            [$email, $name, $passwordHash]
        );
        
        return self::findById($id);
    }
    
    /**
     * Login user
     */
    public static function login(string $email, string $password): ?User {
        $email = strtolower(trim($email));
        
        $data = dbFetchOne('SELECT * FROM users WHERE email = ?', [$email]);
        
        if (!$data || !password_verify($password, $data['password_hash'])) {
            return null;
        }
        
        $user = new User($data);
        
        // Set session
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_name'] = $user->getName();
        
        return $user;
    }
    
    /**
     * Logout current user
     */
    public static function logout(): void {
        session_destroy();
        session_start();
    }
    
    /**
     * Find user by ID
     */
    public static function findById(int $id): ?User {
        $data = dbFetchOne('SELECT * FROM users WHERE id = ?', [$id]);
        return $data ? new User($data) : null;
    }
    
    /**
     * Get current logged in user
     */
    public static function current(): ?User {
        $userId = getCurrentUserId();
        return $userId ? self::findById($userId) : null;
    }
    
    /**
     * Update monthly income
     */
    public function updateIncome(float $amount): bool {
        $result = dbExecute(
            'UPDATE users SET monthly_income = ?, income_date = CURDATE() WHERE id = ?',
            [$amount, $this->id]
        );
        
        if ($result) {
            $this->monthlyIncome = $amount;
            $this->incomeDate = date('Y-m-d');
        }
        
        return $result > 0;
    }
    
    /**
     * Complete onboarding
     */
    public function completeOnboarding(): bool {
        $result = dbExecute(
            'UPDATE users SET onboarding_complete = TRUE WHERE id = ?',
            [$this->id]
        );
        
        if ($result) {
            $this->onboardingComplete = true;
        }
        
        return $result > 0;
    }
    
    /**
     * Get user's liabilities
     */
    public function getLiabilities(): array {
        return dbFetchAll(
            'SELECT * FROM liabilities WHERE user_id = ? ORDER BY type, name',
            [$this->id]
        );
    }
    
    /**
     * Get total liabilities
     */
    public function getTotalLiabilities(): float {
        $result = dbFetchOne(
            'SELECT COALESCE(SUM(amount), 0) as total FROM liabilities WHERE user_id = ?',
            [$this->id]
        );
        return (float) $result['total'];
    }
    
    /**
     * Add liability
     */
    public function addLiability(string $name, float $amount, string $type): int {
        return dbInsert(
            'INSERT INTO liabilities (user_id, name, amount, type) VALUES (?, ?, ?, ?)',
            [$this->id, $name, $amount, $type]
        );
    }
    
    /**
     * Update liability
     */
    public function updateLiability(int $id, string $name, float $amount, string $type): bool {
        return dbExecute(
            'UPDATE liabilities SET name = ?, amount = ?, type = ? WHERE id = ? AND user_id = ?',
            [$name, $amount, $type, $id, $this->id]
        ) > 0;
    }
    
    /**
     * Delete liability
     */
    public function deleteLiability(int $id): bool {
        return dbExecute(
            'DELETE FROM liabilities WHERE id = ? AND user_id = ?',
            [$id, $this->id]
        ) > 0;
    }
    
    /**
     * Clear all liabilities
     */
    public function clearLiabilities(): bool {
        return dbExecute('DELETE FROM liabilities WHERE user_id = ?', [$this->id]) >= 0;
    }
}
