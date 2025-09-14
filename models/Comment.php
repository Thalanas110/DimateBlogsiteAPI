<?php

require_once '../models/BaseModel.php';

class Comment extends BaseModel {
    
    public function __construct($db) {
        parent::__construct($db);
        $this->table = 'comments';
    }

    /**
     * Create a new comment
     * @param array $data
     * @return array
     */
    public function create($data) {
        try {
            // Validate required fields
            $required_fields = ['post_id', 'author_name', 'author_email', 'content'];
            $validation_errors = $this->validateInput($data, $required_fields);

            if (!empty($validation_errors)) {
                return $this->errorResponse("Validation failed", $validation_errors);
            }

            // Sanitize input
            $data = $this->sanitizeInput($data);

            // Validate email
            if (!filter_var($data['author_email'], FILTER_VALIDATE_EMAIL)) {
                return $this->errorResponse("Invalid email format");
            }

            // Check if post exists
            if (!$this->postExists($data['post_id'])) {
                return $this->errorResponse("Post not found");
            }

            // Insert comment
            $query = "INSERT INTO " . $this->table . " 
                     (post_id, author_name, author_email, author_url, content, status, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, NOW())";

            $stmt = $this->conn->prepare($query);
            $author_url = $data['author_url'] ?? '';
            $status = $data['status'] ?? 'pending'; // Default to pending for moderation
            
            $result = $stmt->execute([
                $data['post_id'],
                $data['author_name'],
                $data['author_email'],
                $author_url,
                $data['content'],
                $status
            ]);

            if ($result) {
                $comment_id = $this->conn->lastInsertId();
                $comment_data = $this->getCommentById($comment_id);
                
                return $this->successResponse($comment_data, "Comment created successfully");
            } else {
                return $this->errorResponse("Failed to create comment");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Read comments
     * @param array $params
     * @return array
     */
    public function read($params = []) {
        try {
            $page = $params['page'] ?? 1;
            $limit = $params['limit'] ?? 10;
            $offset = ($page - 1) * $limit;
            $post_id = $params['post_id'] ?? null;
            $status = $params['status'] ?? 'approved';

            $where_conditions = ["c.status = ?"];
            $query_params = [$status];

            if ($post_id) {
                $where_conditions[] = "c.post_id = ?";
                $query_params[] = $post_id;
            }

            $where_clause = implode(' AND ', $where_conditions);

            $query = "SELECT c.*, p.title as post_title
                     FROM " . $this->table . " c
                     LEFT JOIN posts p ON c.post_id = p.id
                     WHERE $where_clause
                     ORDER BY c.created_at DESC 
                     LIMIT ? OFFSET ?";

            $query_params = array_merge($query_params, [$limit, $offset]);

            $stmt = $this->conn->prepare($query);
            $stmt->execute($query_params);
            $comments = $stmt->fetchAll();

            // Get total count
            $count_query = "SELECT COUNT(*) as total FROM " . $this->table . " c WHERE $where_clause";
            $count_stmt = $this->conn->prepare($count_query);
            $count_stmt->execute(array_slice($query_params, 0, -2));
            $total = $count_stmt->fetch()['total'];

            return $this->successResponse([
                'comments' => $comments,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ], "Comments retrieved successfully");

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Update comment
     * @param int $id
     * @param array $data
     * @return array
     */
    public function update($id, $data) {
        try {
            if (!$this->getCommentById($id)) {
                return $this->errorResponse("Comment not found");
            }

            // Sanitize input
            $data = $this->sanitizeInput($data);
            
            $allowed_fields = ['author_name', 'author_email', 'author_url', 'content', 'status'];
            $update_fields = [];
            $params = [];

            foreach ($data as $key => $value) {
                if (in_array($key, $allowed_fields) && isset($value)) {
                    // Validate email if being updated
                    if ($key === 'author_email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        return $this->errorResponse("Invalid email format");
                    }
                    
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
                $updated_comment = $this->getCommentById($id);
                return $this->successResponse($updated_comment, "Comment updated successfully");
            } else {
                return $this->errorResponse("Failed to update comment");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Delete comment
     * @param int $id
     * @return array
     */
    public function delete($id) {
        try {
            if (!$this->getCommentById($id)) {
                return $this->errorResponse("Comment not found");
            }

            $query = "DELETE FROM " . $this->table . " WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([$id]);

            if ($result) {
                return $this->successResponse(null, "Comment deleted successfully");
            } else {
                return $this->errorResponse("Failed to delete comment");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Approve comment
     * @param int $id
     * @return array
     */
    public function approve($id) {
        return $this->updateStatus($id, 'approved');
    }

    /**
     * Reject comment
     * @param int $id
     * @return array
     */
    public function reject($id) {
        return $this->updateStatus($id, 'rejected');
    }

    /**
     * Update comment status
     * @param int $id
     * @param string $status
     * @return array
     */
    private function updateStatus($id, $status) {
        try {
            if (!$this->getCommentById($id)) {
                return $this->errorResponse("Comment not found");
            }

            $query = "UPDATE " . $this->table . " SET status = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([$status, $id]);

            if ($result) {
                $updated_comment = $this->getCommentById($id);
                return $this->successResponse($updated_comment, "Comment status updated successfully");
            } else {
                return $this->errorResponse("Failed to update comment status");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Get comments by post
     * @param int $post_id
     * @param array $params
     * @return array
     */
    public function getByPost($post_id, $params = []) {
        $params['post_id'] = $post_id;
        return $this->read($params);
    }

    /**
     * Get comment by ID
     * @param int $id
     * @return array|null
     */
    private function getCommentById($id) {
        $query = "SELECT c.*, p.title as post_title
                 FROM " . $this->table . " c
                 LEFT JOIN posts p ON c.post_id = p.id
                 WHERE c.id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Check if post exists
     * @param int $post_id
     * @return bool
     */
    private function postExists($post_id) {
        $query = "SELECT id FROM posts WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$post_id]);
        return $stmt->fetch() !== false;
    }
}

?>