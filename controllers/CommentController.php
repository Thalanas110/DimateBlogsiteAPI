<?php

require_once '../controllers/BaseController.php';
require_once '../models/Comment.php';

class CommentController extends BaseController {

    public function __construct($db) {
        $comment_model = new Comment($db);
        parent::__construct($comment_model);
    }

    /**
     * Handle comment requests
     */
    public function handleRequest() {
        $this->setHeaders();
        
        $method = $this->getRequestMethod();
        $url_params = $this->getUrlParams();
        $data = $this->getRequestData();

        // Extract action from URL (e.g., /comments/post/123, /comments/approve/456, /comments/123)
        $action = isset($url_params[1]) ? $url_params[1] : null;
        $param = isset($url_params[2]) ? $url_params[2] : null;

        switch ($method) {
            case 'POST':
                if ($action === 'approve' && $param && is_numeric($param)) {
                    $this->approveComment((int)$param);
                } elseif ($action === 'reject' && $param && is_numeric($param)) {
                    $this->rejectComment((int)$param);
                } else {
                    $this->createComment($data);
                }
                break;

            case 'GET':
                if ($action === 'post' && $param && is_numeric($param)) {
                    $this->getCommentsByPost((int)$param, $data);
                } elseif ($action && is_numeric($action)) {
                    $this->getComment((int)$action);
                } else {
                    $this->getComments($data);
                }
                break;

            case 'PUT':
                if ($action && is_numeric($action)) {
                    $this->updateComment((int)$action, $data);
                } else {
                    $this->sendError("Comment ID is required for update", 400);
                }
                break;

            case 'DELETE':
                if ($action && is_numeric($action)) {
                    $this->deleteComment((int)$action);
                } else {
                    $this->sendError("Comment ID is required for deletion", 400);
                }
                break;

            default:
                $this->sendError("Method not allowed", 405);
        }
    }

    /**
     * Create a new comment
     * @param array $data
     */
    private function createComment($data) {
        $result = $this->model->create($data);
        
        if ($result['success']) {
            $this->sendResponse($result, 201);
        } else {
            $status_code = !empty($result['errors']) ? 422 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Get all comments
     * @param array $data
     */
    private function getComments($data) {
        $params = $this->getPaginationParams($data);
        
        // Add filter parameters
        if (isset($data['status'])) {
            $params['status'] = $data['status'];
        }
        if (isset($data['post_id'])) {
            $params['post_id'] = (int)$data['post_id'];
        }

        $result = $this->model->read($params);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $this->sendResponse($result, 500);
        }
    }

    /**
     * Get single comment
     * @param int $id
     */
    private function getComment($id) {
        try {
            $query = "SELECT c.*, p.title as post_title
                     FROM comments c
                     LEFT JOIN posts p ON c.post_id = p.id
                     WHERE c.id = ?";
            
            $stmt = $this->model->conn->prepare($query);
            $stmt->execute([$id]);
            $comment = $stmt->fetch();

            if ($comment) {
                $this->sendResponse([
                    'success' => true,
                    'message' => 'Comment retrieved successfully',
                    'data' => $comment
                ]);
            } else {
                $this->sendError("Comment not found", 404);
            }
        } catch (Exception $e) {
            $this->sendError("Database error: " . $e->getMessage(), 500);
        }
    }

    /**
     * Update comment
     * @param int $id
     * @param array $data
     */
    private function updateComment($id, $data) {
        $result = $this->model->update($id, $data);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Comment not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Delete comment
     * @param int $id
     */
    private function deleteComment($id) {
        $result = $this->model->delete($id);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Comment not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Get comments by post
     * @param int $post_id
     * @param array $data
     */
    private function getCommentsByPost($post_id, $data) {
        $params = $this->getPaginationParams($data);
        $params['post_id'] = $post_id;
        $params['status'] = $data['status'] ?? 'approved';

        $result = $this->model->read($params);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $this->sendResponse($result, 500);
        }
    }

    /**
     * Approve comment
     * @param int $id
     */
    private function approveComment($id) {
        $result = $this->model->approve($id);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Comment not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Reject comment
     * @param int $id
     */
    private function rejectComment($id) {
        $result = $this->model->reject($id);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Comment not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }
}

?>