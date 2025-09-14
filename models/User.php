<?php

require_once '../models/BaseModel.php';
require_once '../includes/common.php';
require_once '../includes/auth.php';

class User extends BaseModel {
    
    public function __construct($db) {
        parent::__construct($db);
        $this->table = 'users';
    }

    /**
     * Create a new user
     * @param array $data
     * @return array
     */
    public function create($data) {
        try {
            // Validate required fields
            $required_fields = ['username', 'email', 'password', 'first_name', 'last_name'];
            $validation_errors = $this->validateInput($data, $required_fields);

            if (!empty($validation_errors)) {
                return $this->errorResponse("Validation failed", $validation_errors);
            }

            // Sanitize input
            $data = $this->sanitizeInput($data);

            // Additional validation
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                return $this->errorResponse("Invalid email format");
            }

            if (strlen($data['password']) < 6) {
                return $this->errorResponse("Password must be at least 6 characters");
            }

            // Check if username or email already exists
            if ($this->userExists($data['username'], $data['email'])) {
                return $this->errorResponse("Username or email already exists");
            }

            // Hash password
            $hashed_password = Auth::hashPassword($data['password']);

            // Insert user
            $query = "INSERT INTO " . $this->table . " 
                     (username, email, password, first_name, last_name, role, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, NOW())";

            $stmt = $this->conn->prepare($query);
            $role = $data['role'] ?? 'user';
            
            $result = $stmt->execute([
                $data['username'],
                $data['email'],
                $hashed_password,
                $data['first_name'],
                $data['last_name'],
                $role
            ]);

            if ($result) {
                $user_id = $this->conn->lastInsertId();
                $user_data = $this->getUserById($user_id);
                unset($user_data['password']); // Remove password from response
                
                return $this->successResponse($user_data, "User created successfully");
            } else {
                return $this->errorResponse("Failed to create user");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Read users
     * @param array $params
     * @return array
     */
    public function read($params = []) {
        try {
            $page = $params['page'] ?? 1;
            $limit = $params['limit'] ?? 10;
            $offset = ($page - 1) * $limit;

            $query = "SELECT id, username, email, first_name, last_name, role, created_at, updated_at 
                     FROM " . $this->table . " 
                     ORDER BY created_at DESC 
                     LIMIT ? OFFSET ?";

            $stmt = $this->conn->prepare($query);
            $stmt->execute([$limit, $offset]);
            $users = $stmt->fetchAll();

            // Get total count
            $count_query = "SELECT COUNT(*) as total FROM " . $this->table;
            $count_stmt = $this->conn->prepare($count_query);
            $count_stmt->execute();
            $total = $count_stmt->fetch()['total'];

            return $this->successResponse([
                'users' => $users,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ], "Users retrieved successfully");

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Update user
     * @param int $id
     * @param array $data
     * @return array
     */
    public function update($id, $data) {
        try {
            if (!$this->getUserById($id)) {
                return $this->errorResponse("User not found");
            }

            // Sanitize input
            $data = $this->sanitizeInput($data);
            
            $allowed_fields = ['username', 'email', 'first_name', 'last_name', 'role'];
            $update_fields = [];
            $params = [];

            foreach ($data as $key => $value) {
                if (in_array($key, $allowed_fields) && !empty($value)) {
                    $update_fields[] = "$key = ?";
                    $params[] = $value;
                }
            }

            if (empty($update_fields)) {
                return $this->errorResponse("No valid fields to update");
            }

            $params[] = $id;
            $query = "UPDATE " . $this->table . " 
                     SET " . implode(', ', $update_fields) . ", updated_at = NOW() 
                     WHERE id = ?";

            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute($params);

            if ($result) {
                $updated_user = $this->getUserById($id);
                unset($updated_user['password']);
                
                return $this->successResponse($updated_user, "User updated successfully");
            } else {
                return $this->errorResponse("Failed to update user");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Delete user
     * @param int $id
     * @return array
     */
    public function delete($id) {
        try {
            if (!$this->getUserById($id)) {
                return $this->errorResponse("User not found");
            }

            $query = "DELETE FROM " . $this->table . " WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([$id]);

            if ($result) {
                return $this->successResponse(null, "User deleted successfully");
            } else {
                return $this->errorResponse("Failed to delete user");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Authenticate user (Sign In)
     * @param string $username
     * @param string $password
     * @return array
     */
    public function authenticate($username, $password) {
        try {
            $client_ip = Common::getClientIp();
            
            // Rate limiting check
            if (!Auth::checkLoginRateLimit($client_ip) || !Auth::checkLoginRateLimit($username)) {
                Auth::logAuthAttempt($username, false, $client_ip);
                return $this->errorResponse("Too many login attempts. Please try again later.");
            }

            // Validate credentials
            $validation = Auth::validateLoginCredentials(['username' => $username, 'password' => $password]);
            if (!empty($validation['errors'])) {
                return $this->errorResponse("Validation failed", $validation['errors']);
            }

            $username = $validation['credentials']['username'];

            $query = "SELECT * FROM " . $this->table . " WHERE username = ? OR email = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            // Use secure password verification
            if ($user && Auth::verifyPassword($password, $user['password'])) {
                unset($user['password']);
                
                // Update last login time
                $this->updateLastLogin($user['id']);
                
                // Log successful attempt
                Auth::logAuthAttempt($username, true, $client_ip);
                
                return $this->successResponse([
                    'user' => $user,
                    'login_time' => date('Y-m-d H:i:s'),
                    'session_expires' => date('Y-m-d H:i:s', strtotime('+24 hours'))
                ], "Authentication successful");
            } else {
                // Log failed attempt
                Auth::logAuthAttempt($username, false, $client_ip);
                return $this->errorResponse("Invalid credentials");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Update last login time
     * @param int $user_id
     * @return bool
     */
    private function updateLastLogin($user_id) {
        try {
            $query = "UPDATE " . $this->table . " SET updated_at = NOW() WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$user_id]);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Sign Out (Logout) - In production, this would invalidate tokens
     * @param int $user_id
     * @return array
     */
    public function signOut($user_id) {
        try {
            // In production, you would invalidate JWT tokens here
            // For now, we just confirm the user exists
            if ($this->getUserById($user_id)) {
                return $this->successResponse(null, "Sign out successful");
            } else {
                return $this->errorResponse("User not found");
            }
        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Get user by ID
     * @param int $id
     * @return array|null
     */
    private function getUserById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Check if user exists
     * @param string $username
     * @param string $email
     * @return bool
     */
    private function userExists($username, $email) {
        $query = "SELECT id FROM " . $this->table . " WHERE username = ? OR email = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$username, $email]);
        return $stmt->fetch() !== false;
    }
}

?>