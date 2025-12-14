<?php
/**
 * Da.am World - Authentication Functions
 */

require_once __DIR__ . '/database.php';

class Auth {
    
    public static function register($name, $email, $password, $role = ROLE_USER) {
        $db = db();
        
        // Check if email exists
        $existing = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            return ['success' => false, 'message' => 'Энэ имэйл хаяг бүртгэлтэй байна'];
        }
        
        // Hash password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $userId = $db->insert('users', [
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => $role,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // Log action
        self::logAction($userId, 'register', 'users', $userId);
        
        return ['success' => true, 'user_id' => $userId];
    }
    
    public static function login($email, $password) {
        $db = db();
        
        $user = $db->fetchOne("SELECT * FROM users WHERE email = ? AND is_active = 1", [$email]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Имэйл эсвэл нууц үг буруу байна'];
        }
        
        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Имэйл эсвэл нууц үг буруу байна'];
        }
        
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        
        // Update last login
        $db->update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
        
        // Log action
        self::logAction($user['id'], 'login', 'users', $user['id']);
        
        return ['success' => true, 'user' => $user];
    }
    
    public static function logout() {
        if (isset($_SESSION['user_id'])) {
            self::logAction($_SESSION['user_id'], 'logout', 'users', $_SESSION['user_id']);
        }
        
        session_unset();
        session_destroy();
        
        return true;
    }
    
    public static function requireLogin() {
        if (!isLoggedIn()) {
            redirect(SITE_URL . '/login.php');
        }
    }
    
    public static function requireAdmin() {
        if (!isLoggedIn()) {
            redirect(SITE_URL . '/admin/login.php');
        }
        if (!isAdmin()) {
            redirect(SITE_URL . '/403.php');
        }
    }
    
    public static function updatePassword($userId, $currentPassword, $newPassword) {
        $db = db();
        
        $user = $db->fetchOne("SELECT password_hash FROM users WHERE id = ?", [$userId]);
        
        if (!password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Одоогийн нууц үг буруу байна'];
        }
        
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $db->update('users', ['password_hash' => $newHash], 'id = ?', [$userId]);
        
        self::logAction($userId, 'password_change', 'users', $userId);
        
        return ['success' => true, 'message' => 'Нууц үг амжилттай солигдлоо'];
    }
    
    public static function logAction($userId, $action, $model = null, $modelId = null, $details = null) {
        $db = db();
        
        $db->insert('audit_logs', [
            'user_id' => $userId,
            'action' => $action,
            'model' => $model,
            'model_id' => $modelId,
            'details' => $details ? json_encode($details) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
}

