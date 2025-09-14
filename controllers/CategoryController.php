<?php

require_once '../controllers/BaseController.php';
require_once '../models/Category.php';

class CategoryController extends BaseController {

    public function __construct($db) {
        $category_model = new Category($db);
        parent::__construct($category_model);
    }

    /**
     * Handle category requests
     */
    public function handleRequest() {
        $this->setHeaders();
        
        $method = $this->getRequestMethod();
        $url_params = $this->getUrlParams();
        $data = $this->getRequestData();

        // Extract action from URL (e.g., /categories/slug/technology, /categories/123)
        $action = isset($url_params[1]) ? $url_params[1] : null;
        $param = isset($url_params[2]) ? $url_params[2] : null;

        switch ($method) {
            case 'POST':
                $this->createCategory($data);
                break;

            case 'GET':
                if ($action === 'slug' && $param) {
                    $this->getCategoryBySlug(urldecode($param));
                } elseif ($action && is_numeric($action)) {
                    $this->getCategory((int)$action);
                } else {
                    $this->getCategories($data);
                }
                break;

            case 'PUT':
                if ($action && is_numeric($action)) {
                    $this->updateCategory((int)$action, $data);
                } else {
                    $this->sendError("Category ID is required for update", 400);
                }
                break;

            case 'DELETE':
                if ($action && is_numeric($action)) {
                    $this->deleteCategory((int)$action);
                } else {
                    $this->sendError("Category ID is required for deletion", 400);
                }
                break;

            default:
                $this->sendError("Method not allowed", 405);
        }
    }

    /**
     * Create a new category
     * @param array $data
     */
    private function createCategory($data) {
        $result = $this->model->create($data);
        
        if ($result['success']) {
            $this->sendResponse($result, 201);
        } else {
            $status_code = !empty($result['errors']) ? 422 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Get all categories
     * @param array $data
     */
    private function getCategories($data) {
        $pagination = $this->getPaginationParams($data);
        $result = $this->model->read($pagination);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $this->sendResponse($result, 500);
        }
    }

    /**
     * Get single category
     * @param int $id
     */
    private function getCategory($id) {
        try {
            $query = "SELECT c.*, COUNT(p.id) as post_count
                     FROM categories c
                     LEFT JOIN posts p ON c.id = p.category_id AND p.status = 'published'
                     WHERE c.id = ?
                     GROUP BY c.id";
            
            $stmt = $this->model->conn->prepare($query);
            $stmt->execute([$id]);
            $category = $stmt->fetch();

            if ($category) {
                $this->sendResponse([
                    'success' => true,
                    'message' => 'Category retrieved successfully',
                    'data' => $category
                ]);
            } else {
                $this->sendError("Category not found", 404);
            }
        } catch (Exception $e) {
            $this->sendError("Database error: " . $e->getMessage(), 500);
        }
    }

    /**
     * Update category
     * @param int $id
     * @param array $data
     */
    private function updateCategory($id, $data) {
        $result = $this->model->update($id, $data);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Category not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Delete category
     * @param int $id
     */
    private function deleteCategory($id) {
        $result = $this->model->delete($id);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Category not found" ? 404 : 400;
            $this->sendResponse($result, $status_code);
        }
    }

    /**
     * Get category by slug
     * @param string $slug
     */
    private function getCategoryBySlug($slug) {
        $result = $this->model->getBySlug($slug);
        
        if ($result['success']) {
            $this->sendResponse($result);
        } else {
            $status_code = $result['message'] === "Category not found" ? 404 : 500;
            $this->sendResponse($result, $status_code);
        }
    }
}

?>