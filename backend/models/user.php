<?php
require_once __DIR__ . '/../config/database.php';

class User {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // ---------------- LOGIN ----------------
    public function login($email, $password) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['last_activity'] = time();

            // update last login
            $updateStmt = $this->pdo->prepare(
                "UPDATE users SET last_login = NOW() WHERE id = ?"
            );
            $updateStmt->execute([$user['id']]);

            return [
                'success' => true,
                'user' => $user
            ];
        }

        return [
            'success' => false,
            'error' => 'Invalid email or password'
        ];
    }

    // ---------------- REGISTER ----------------
    public function register($name, $email, $password) {
        try {
            // check if email exists
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                return [
                    'success' => false,
                    'error' => 'Email already exists'
                ];
            }

            // hash password
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            // insert user
            $stmt = $this->pdo->prepare("
                INSERT INTO users (name, email, password, role, created_at)
                VALUES (:name, :email, :password, 'citizen', NOW())
            ");

            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => $hashedPassword
            ]);

            return ['success' => true];

        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    // ---------------- GET USER ----------------
    public function getUserById($id) {
        $sql = "SELECT id, name, email, role, avatar, bio, created_at, last_login 
                FROM users WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ---------------- UPDATE PROFILE ----------------
    public function updateProfile($id, $data) {
        $fields = [];
        $params = [];

        if (isset($data['name'])) {
            $fields[] = "name = ?";
            $params[] = $data['name'];
        }

        if (isset($data['bio'])) {
            $fields[] = "bio = ?";
            $params[] = $data['bio'];
        }

        if (isset($data['avatar'])) {
            $fields[] = "avatar = ?";
            $params[] = $data['avatar'];
        }

        if (empty($fields)) return false;

        $params[] = $id;

        $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($params);
    }

    // ---------------- USER STATS ----------------
    public function getUserStats($userId) {
        $sql = "SELECT 
                    (SELECT COUNT(*) FROM issues WHERE user_id = ?) as total_issues,
                    (SELECT COUNT(*) FROM comments WHERE user_id = ?) as total_comments,
                    (SELECT COUNT(*) FROM votes WHERE user_id = ?) as total_votes,
                    (SELECT COUNT(*) FROM reports WHERE user_id = ?) as total_reports,
                    (SELECT COUNT(*) FROM community_posts WHERE user_id = ?) as total_posts";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $userId,
            $userId,
            $userId,
            $userId,
            $userId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>