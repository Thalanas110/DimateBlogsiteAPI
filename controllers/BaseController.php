<?php

abstract class BaseController {
    protected $model;

    public function __construct($model) {
        $this->model = $model;
    }

    /**
     * Set headers for API responses
     */
    protected function setHeaders() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }

    /**
     * Get request method
     * @return string
     */
    protected function getRequestMethod() {
        return $_SERVER['REQUEST_METHOD'];
    }

    /**
     * Get request data
     * @return array
     */
    protected function getRequestData() {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        // Merge with $_POST and $_GET data
        $data = array_merge($_GET ?? [], $_POST ?? [], $data ?? []);
        
        return $data;
    }

    /**
     * Get URL parameters
     * @return array
     */
    protected function getUrlParams() {
        $url = $_SERVER['REQUEST_URI'];
        $url_parts = explode('/', trim($url, '/'));
        return $url_parts;
    }

    /**
     * Send JSON response
     * @param array $data
     * @param int $status_code
     */
    protected function sendResponse($data, $status_code = 200) {
        http_response_code($status_code);
        echo json_encode($data, JSON_PRETTY_PRINT);
        exit();
    }

    /**
     * Send error response
     * @param string $message
     * @param int $status_code
     * @param array $errors
     */
    protected function sendError($message, $status_code = 400, $errors = []) {
        $response = [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
        
        $this->sendResponse($response, $status_code);
    }

    /**
     * Validate required parameters
     * @param array $data
     * @param array $required_params
     * @return array
     */
    protected function validateRequiredParams($data, $required_params) {
        $missing = [];
        
        foreach ($required_params as $param) {
            if (!isset($data[$param]) || empty(trim($data[$param]))) {
                $missing[] = $param;
            }
        }
        
        return $missing;
    }

    /**
     * Get pagination parameters
     * @param array $data
     * @return array
     */
    protected function getPaginationParams($data) {
        return [
            'page' => isset($data['page']) ? max(1, (int)$data['page']) : 1,
            'limit' => isset($data['limit']) ? max(1, min(100, (int)$data['limit'])) : 10
        ];
    }

    /**
     * Handle the request
     */
    abstract public function handleRequest();
}

?>