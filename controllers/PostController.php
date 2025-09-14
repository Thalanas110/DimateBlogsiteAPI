<?php

require_once '../controllers/BaseController.php';
require_once '../models/Post.php';

class PostController extends BaseController {

    public function __construct($db) {
        $post_model = new Post($db);
        parent::__construct($post_model);
    }

    /**
     * Handle post requests
     */
    public function handleRequest() {
        $this->setHeaders();
        
        $method = $this->getRequestMethod();
        $url_params = $this->getUrlParams();
        $data = $this->getRequestData();

        // Extract action from URL (e.g., /posts/search, /posts/slug/my-post, /posts/123)
        $action = isset($url_params[1]) ? $url_params[1] : null;
        $param = isset($url_params[2]) ? $url_params[2] : null;

        switch ($method) {
            case 'POST':
                if ($action === 'search') {
                    $this->searchPosts($data);
                } else {
                    $this->createPost($data);
                }
                break;

            case 'GET':
                if ($action === 'search' && $param) {
                    $this->searchPosts(['query' => urldecode($param)] + $data);
                } elseif ($action === 'slug' && $param) {
                    $this->getPostBySlug(urldecode($param));
                } elseif ($action && is_numeric($action)) {
                    $this->getPost((int)$action);
                } else {
                    $this->getPosts($data);
                }
                break;

            case 'PUT':
                if ($action && is_numeric($action)) {
                    $this->updatePost((int)$action, $data);
                } else {
                    $this->sendError("Post ID is required for update", 400);
                }
                break;

            case 'DELETE':
                if ($action && is_numeric($action)) {
                    $this->deletePost((int)$action);
                } else {
                    $this->sendError("Post ID is required for deletion", 400);
                }
                break;

            default:
                $this->sendError("Method not allowed", 405);
        }
    }

    /**
     * Create a new post
     * @param array $data
     */
    private function createPost($data) {
        $result = $this->model->create($data);
        
        if ($result['success']) {
            $this->sendResponse($result, 201);
        } else {
            $status_code = !empty($result['errors']) ? 422 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Get all posts
     * @param array $data
     */
    private function getPosts($data) {
        $params = $this->getPaginationParams($data);
        
        // Add filter parameters
        if (isset($data['status'])) {
            $params['status'] = $data['status'];
        }
        if (isset($data['category_id'])) {
            $params['category_id'] = (int)$data['category_id'];
        }
        if (isset($data['author_id'])) {
            $params['author_id'] = (int)$data['author_id'];
        }

        $result = $this->model->read($params);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $this->sendResponse($result, 500);
        }
    }

    /**
     * Get single post
     * @param int $id
     */
    private function getPost($id) {
        try {
            $query = "SELECT p.*, u.username as author_name, u.first_name, u.last_name, 
                             c.name as category_name
                     FROM posts p
                     LEFT JOIN users u ON p.author_id = u.id
                     LEFT JOIN categories c ON p.category_id = c.id
                     WHERE p.id = ?";
            
            $stmt = $this->model->conn->prepare($query);
            $stmt->execute([$id]);
            $post = $stmt->fetch();

            if ($post) {
                $this->sendResponse([
                    'success' => true,
                    'message' => 'Post retrieved successfully',
                    'data' => $post
                ]);
            } else {
                $this->sendError("Post not found", 404);
            }
        } catch (Exception $e) {
            $this->sendError("Database error: " . $e->getMessage(), 500);
        }
    }

    /**
     * Update post
     * @param int $id
     * @param array $data
     */
    private function updatePost($id, $data) {
        $result = $this->model->update($id, $data);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Post not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Delete post
     * @param int $id
     */
    private function deletePost($id) {
        $result = $this->model->delete($id);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Post not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Get post by slug
     * @param string $slug
     */
    private function getPostBySlug($slug) {
        $result = $this->model->getBySlug($slug);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Post not found" ? 404 : 500;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Search posts
     * @param array $data
     */
    private function searchPosts($data) {
        if (!isset($data['query']) || empty(trim($data['query']))) {
            $this->sendError("Search query is required", 400);
        }

        $pagination = $this->getPaginationParams($data);
        $result = $this->model->search($data['query'], $pagination);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $this->sendResponse($result, 500);
        }
    }
}

?>