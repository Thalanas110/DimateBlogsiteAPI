<?php

/**
 * Common utility functions for the BlogSite API
 */

class Common {
    
    /**
     * Generate secure password hash
     * @param string $password
     * @return string
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Verify password against hash
     * @param string $password
     * @param string $hash
     * @return bool
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Generate secure random token
     * @param int $length
     * @return string
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }

    /**
     * Sanitize input string
     * @param string $input
     * @return string
     */
    public static function sanitizeString($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }

    /**
     * Validate email format
     * @param string $email
     * @return bool
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Generate slug from string
     * @param string $text
     * @return string
     */
    public static function generateSlug($text) {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug;
    }

    /**
     * Log error message
     * @param string $message
     * @param string $level
     */
    public static function logError($message, $level = 'ERROR') {
        $timestamp = date('Y-m-d H:i:s');
        $log_message = "[$timestamp] [$level] $message" . PHP_EOL;
        file_put_contents('logs/error.log', $log_message, FILE_APPEND | LOCK_EX);
    }

    /**
     * Send JSON response
     * @param array $data
     * @param int $status_code
     */
    public static function sendJsonResponse($data, $status_code = 200) {
        http_response_code($status_code);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT);
        exit();
    }

    /**
     * Get client IP address
     * @return string
     */
    public static function getClientIp() {
        if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return $_SERVER['HTTP_CF_CONNECTING_IP'];
        } elseif (isset($_SERVER['HTTP_X_REAL_IP'])) {
            return $_SERVER['HTTP_X_REAL_IP'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
    }

    /**
     * Rate limiting check (simple implementation)
     * @param string $key
     * @param int $limit
     * @param int $window_seconds
     * @return bool
     */
    public static function checkRateLimit($key, $limit = 5, $window_seconds = 300) {
        $file = "cache/rate_limit_" . md5($key) . ".json";
        
        if (!file_exists($file)) {
            $data = ['count' => 1, 'window_start' => time()];
            file_put_contents($file, json_encode($data));
            return true;
        }

        $data = json_decode(file_get_contents($file), true);
        $current_time = time();

        // Reset window if expired
        if ($current_time - $data['window_start'] > $window_seconds) {
            $data = ['count' => 1, 'window_start' => $current_time];
            file_put_contents($file, json_encode($data));
            return true;
        }

        // Check if limit exceeded
        if ($data['count'] >= $limit) {
            return false;
        }

        // Increment counter
        $data['count']++;
        file_put_contents($file, json_encode($data));
        return true;
    }
}

?>