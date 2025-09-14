<?php

require_once '../controllers/BaseController.php';
require_once '../models/User.php';

class UserController extends BaseController {

    public function __construct($db) {
        $user_model = new User($db);
        parent::__construct($user_model);
    }

    /**
     * Handle user requests
     */
    public function handleRequest() {
        $this->setHeaders();
        
        $method = $this->getRequestMethod();
        $url_params = $this->getUrlParams();
        $data = $this->getRequestData();

        // Extract action from URL (e.g., /users/login, /users/123) or JSON data
        $action = isset($url_params[1]) ? $url_params[1] : null;
        
        // If no action in URL, check JSON data
        if (!$action && isset($data['action'])) {
            $action = $data['action'];
        }
        
        // Debug: Log what we're getting
        error_log("DEBUG - Method: " . $method);
        error_log("DEBUG - Action: " . ($action ?? 'NULL'));
        error_log("DEBUG - Data: " . json_encode($data));
        
        $id = isset($url_params[2]) && is_numeric($url_params[2]) ? (int)$url_params[2] : null;

        switch ($method) {
            case 'POST':
                if ($action === 'login' || $action === 'signin') {
                    $this->signIn($data);
                } elseif ($action === 'register' || $action === 'signup') {
                    $this->signUp($data);
                } elseif ($action === 'logout' || $action === 'signout') {
                    $this->signOut($data);
                } else {
                    // If no action specified, return error instead of defaulting
                    $this->sendError("Action is required. Use 'signin', 'signup', or 'signout'", 400);
                }
                break;

            case 'GET':
                if ($id) {
                    $this->getUser($id);
                } else {
                    $this->getUsers($data);
                }
                break;

            case 'PUT':
                if ($id) {
                    $this->updateUser($id, $data);
                } else {
                    $this->sendError("User ID is required for update", 400);
                }
                break;

            case 'DELETE':
                if ($id) {
                    $this->deleteUser($id);
                } else {
                    $this->sendError("User ID is required for deletion", 400);
                }
                break;

            default:
                $this->sendError("Method not allowed", 405);
        }
    }

    /**
     * User Sign Up (Registration)
     * @param array $data
     */
    private function signUp($data) {
        $result = $this->model->create($data);
        
        if ($result['success']) {
            $this->sendResponse($result, 201);
        } else {
            $status_code = !empty($result['errors']) ? 422 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Get all users
     * @param array $data
     */
    private function getUsers($data) {
        $pagination = $this->getPaginationParams($data);
        $result = $this->model->read($pagination);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $this->sendResponse($result, 500);
        }
    }

    /**
     * Get single user
     * @param int $id
     */
    private function getUser($id) {
        // For security, we'll create a simple method to get user info without password
        try {
            $query = "SELECT id, username, email, first_name, last_name, role, created_at, updated_at 
                     FROM users WHERE id = ?";
            $stmt = $this->model->conn->prepare($query);
            $stmt->execute([$id]);
            $user = $stmt->fetch();

            if ($user) {
                $this->sendResponse([
                    'success' => true,
                    'message' => 'User retrieved successfully',
                    'data' => $user
                ]);
            } else {
                $this->sendError("User not found", 404);
            }
        } catch (Exception $e) {
            $this->sendError("Database error: " . $e->getMessage(), 500);
        }
    }

    /**
     * Update user
     * @param int $id
     * @param array $data
     */
    private function updateUser($id, $data) {
        $result = $this->model->update($id, $data);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "User not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Delete user
     * @param int $id
     */
    private function deleteUser($id) {
        $result = $this->model->delete($id);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "User not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * User Sign In (Login)
     * @param array $data
     */
    private function signIn($data) {
        $required_params = ['username', 'password'];
        $missing_params = $this->validateRequiredParams($data, $required_params);
        
        if (!empty($missing_params)) {
            $this->sendError("Missing required parameters: " . implode(', ', $missing_params), 422);
        }

        $result = $this->model->authenticate($data['username'], $data['password']);
        
        if ($result['success']) {
            // Generate JWT token for session
            $response = $result;
            $response['message'] = "Sign in successful";
            $response['data']['session_token'] = $this->generateSessionToken($result['data']['id'], $result['data']);
            unset($response['data']['password']); // Remove password from response
            $this->sendResponse($response);
        } else {
            $this->sendResponse($result, 401);
        }
    }

    /**
     * Generate a JWT session token
     * @param int $user_id
     * @param array $user_data
     * @return string
     */
    private function generateSessionToken($user_id, $user_data) {
        $payload = [
            'user_id' => $user_id,
            'username' => $user_data['username'],
            'role' => $user_data['role'],
            'iat' => time(),
            'exp' => time() + (24 * 60 * 60) // 24 hours
        ];
        
        return Auth::generateJWT($payload);
    }

    /**
     * Legacy login method (kept for backward compatibility)
     * @param array $data
     */
    private function login($data) {
        return $this->signIn($data);
    }

    /**
     * User Sign Out (Logout)
     * @param array $data
     */
    private function signOut($data) {
        if (!isset($data['user_id']) || empty($data['user_id'])) {
            $this->sendError("User ID is required for sign out", 422);
        }

        $result = $this->model->signOut($data['user_id']);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "User not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Legacy createUser method (kept for backward compatibility)
     * @param array $data
     */
    private function createUser($data) {
        return $this->signUp($data);
    }
}

?>