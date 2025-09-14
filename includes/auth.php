<?php

require_once 'common.php';

/**
 * Authentication and Authorization utilities
 */
class Auth {

    /**
     * Generate JWT token (simplified version)
     * @param array $payload
     * @param string $secret
     * @return string
     */
    public static function generateJWT($payload, $secret = 'your-secret-key') {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload['iat'] = time();
        $payload['exp'] = time() + (24 * 60 * 60); // 24 hours
        $payload = json_encode($payload);
        
        $headerEncoded = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
        $payloadEncoded = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        
        $signature = hash_hmac('sha256', $headerEncoded . "." . $payloadEncoded, $secret, true);
        $signatureEncoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        
        return $headerEncoded . "." . $payloadEncoded . "." . $signatureEncoded;
    }

    /**
     * Verify JWT token
     * @param string $token
     * @param string $secret
     * @return array|false
     */
    public static function verifyJWT($token, $secret = 'your-secret-key') {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }

        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;

        $signature = base64_decode(str_pad(strtr($signatureEncoded, '-_', '+/'), strlen($signatureEncoded) % 4, '=', STR_PAD_RIGHT));
        $expectedSignature = hash_hmac('sha256', $headerEncoded . "." . $payloadEncoded, $secret, true);

        if (!hash_equals($signature, $expectedSignature)) {
            return false;
        }

        $payload = json_decode(base64_decode(str_pad(strtr($payloadEncoded, '-_', '+/'), strlen($payloadEncoded) % 4, '=', STR_PAD_RIGHT)), true);

        if ($payload['exp'] < time()) {
            return false; // Token expired
        }

        return $payload;
    }

    /**
     * Check if user has required role
     * @param string $user_role
     * @param string $required_role
     * @return bool
     */
    public static function hasRole($user_role, $required_role) {
        $roles = ['user' => 1, 'author' => 2, 'editor' => 3, 'admin' => 4];
        return ($roles[$user_role] ?? 0) >= ($roles[$required_role] ?? 999);
    }

    /**
     * Get authorization header
     * @return string|null
     */
    public static function getAuthHeader() {
        $headers = getallheaders();
        if (isset($headers['Authorization'])) {
            return $headers['Authorization'];
        } elseif (isset($headers['authorization'])) {
            return $headers['authorization'];
        }
        return null;
    }

    /**
     * Extract bearer token from authorization header
     * @return string|null
     */
    public static function getBearerToken() {
        $auth_header = self::getAuthHeader();
        if ($auth_header && preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            return $matches[1];
        }
        return null;
    }

    /**
     * Authenticate request using bearer token
     * @return array|false
     */
    public static function authenticateRequest() {
        $token = self::getBearerToken();
        if (!$token) {
            return false;
        }

        return self::verifyJWT($token);
    }

    /**
     * Check login rate limiting
     * @param string $identifier (IP or username)
     * @return bool
     */
    public static function checkLoginRateLimit($identifier) {
        return Common::checkRateLimit("login_$identifier", 5, 900); // 5 attempts per 15 minutes
    }

    /**
     * Hash password with additional security
     * @param string $password
     * @return string
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID);
    }

    /**
     * Verify password with timing attack protection
     * @param string $password
     * @param string $hash
     * @return bool
     */
    public static function verifyPassword($password, $hash) {
        // Always perform a hash operation to prevent timing attacks
        if (empty($hash)) {
            password_verify($password, '$2y$10$dummy.hash.to.prevent.timing.attack');
            return false;
        }
        
        return password_verify($password, $hash);
    }

    /**
     * Generate secure session ID
     * @return string
     */
    public static function generateSessionId() {
        return bin2hex(random_bytes(32));
    }

    /**
     * Sanitize and validate login credentials
     * @param array $credentials
     * @return array
     */
    public static function validateLoginCredentials($credentials) {
        $errors = [];

        if (empty($credentials['username'])) {
            $errors[] = "Username or email is required";
        }

        if (empty($credentials['password'])) {
            $errors[] = "Password is required";
        }

        if (!empty($credentials['username'])) {
            $credentials['username'] = Common::sanitizeString($credentials['username']);
        }

        return ['credentials' => $credentials, 'errors' => $errors];
    }

    /**
     * Log authentication attempt
     * @param string $username
     * @param bool $success
     * @param string $ip
     */
    public static function logAuthAttempt($username, $success, $ip) {
        $status = $success ? 'SUCCESS' : 'FAILED';
        $message = "Login attempt for '$username' from IP '$ip' - $status";
        Common::logError($message, 'AUTH');
    }
}

?>