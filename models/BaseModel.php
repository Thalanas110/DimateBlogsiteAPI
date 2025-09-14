<?php

abstract class BaseModel {
    protected $conn;
    protected $table;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create a new record
     * @param array $data
     * @return array
     */
    abstract public function create($data);

    /**
     * Read records
     * @param array $params
     * @return array
     */
    abstract public function read($params = []);

    /**
     * Update a record
     * @param int $id
     * @param array $data
     * @return array
     */
    abstract public function update($id, $data);

    /**
     * Delete a record
     * @param int $id
     * @return array
     */
    abstract public function delete($id);

    /**
     * Validate input data
     * @param array $data
     * @param array $required_fields
     * @return array
     */
    protected function validateInput($data, $required_fields) {
        $errors = [];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                $errors[] = ucfirst($field) . " is required";
            }
        }

        return $errors;
    }

    /**
     * Sanitize input data
     * @param array $data
     * @return array
     */
    protected function sanitizeInput($data) {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            $sanitized[$key] = htmlspecialchars(strip_tags(trim($value)));
        }

        return $sanitized;
    }

    /**
     * Create success response
     * @param mixed $data
     * @param string $message
     * @return array
     */
    protected function successResponse($data = null, $message = "Success") {
        return [
            'success' => true,
            'message' => $message,
            'data' => $data
        ];
    }

    /**
     * Create error response
     * @param string $message
     * @param array $errors
     * @return array
     */
    protected function errorResponse($message = "Error", $errors = []) {
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
    }
}

?>