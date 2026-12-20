
<?php

class User
{
    
    // Create default categories for a new user
    public function createDefaultCategories(int $userId): void
    {
        $categories = [
            ['Food', 'expense', '#ef4444', 'utensils'],
            ['Transportation', 'expense', '#3b82f6', 'car'],
            ['Education', 'expense', '#8b5cf6', 'graduation-cap'],
            ['Shopping', 'expense', '#ec4899', 'shopping-bag'],
            ['Healthcare', 'expense', '#10b981', 'heart-pulse'],
            ['Entertainment', 'expense', '#f59e0b', 'film'],
            ['Housing', 'expense', '#64748b', 'house'],
            ['Other', 'expense', '#94a3b8', 'circle'],
            ['Salary', 'income', '#22c55e', 'briefcase'],
            ['Freelancing', 'income', '#06b6d4', 'laptop'],
            ['Business', 'income', '#a855f7', 'building'],
            ['Other Income', 'income', '#64748b', 'wallet']
        ];

        $sql = "INSERT INTO categories
                (user_id, name, category_type, color, icon)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);

        foreach ($categories as $category) {
            $stmt->execute([
                $userId,
                $category[0],
                $category[1],
                $category[2],
                $category[3]
            ]);
        }
    }

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Register new user
    public function register(
        string $fullName,
        string $email,
        string $password,
        string $currency = 'ETB'
    ) {
        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $sql = "INSERT INTO users
                (full_name, email, password_hash, preferred_currency)
                VALUES (?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $fullName,
            $email,
            $passwordHash,
            $currency
        ]);
    }

    // Find user by email
    public function findByEmail(string $email)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE email = ? LIMIT 1"
        );

        $stmt->execute([$email]);

        return $stmt->fetch();
    }

    // Find user by ID
    public function findById(int $id)
    {
        $stmt = $this->db->prepare(
            "SELECT id, full_name, email, preferred_currency
             FROM users WHERE id = ? LIMIT 1"
        );

        $stmt->execute([$id]);

        return $stmt->fetch();
    }

    // Authenticate user
    public function login(
        string $email,
        string $password
    ) {
        $user = $this->findByEmail($email);

        if (!$user || !$user['is_active']) {
            return false;
        }

        if (!password_verify(
            $password,
            $user['password_hash']
        )) {
            return false;
        }

        return $user;
    }
}
