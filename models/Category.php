<?php

require_once '../models/BaseModel.php';

class Category extends BaseModel {
    
    public function __construct($db) {
        parent::__construct($db);
        $this->table = 'categories';
    }

    /**
     * Create a new category
     * @param array $data
     * @return array
     */
    public function create($data) {
        try {
            // Validate required fields
            $required_fields = ['name'];
            $validation_errors = $this->validateInput($data, $required_fields);

            if (!empty($validation_errors)) {
                return $this->errorResponse("Validation failed", $validation_errors);
            }

            // Sanitize input
            $data = $this->sanitizeInput($data);

            // Check if category name already exists
            if ($this->categoryExists($data['name'])) {
                return $this->errorResponse("Category name already exists");
            }

            // Generate slug from name
            $slug = $this->generateSlug($data['name']);
            $unique_slug = $this->getUniqueSlug($slug);

            // Insert category
            $query = "INSERT INTO " . $this->table . " 
                     (name, slug, description, created_at) 
                     VALUES (?, ?, ?, NOW())";

            $stmt = $this->conn->prepare($query);
            $description = $data['description'] ?? '';
            
            $result = $stmt->execute([
                $data['name'],
                $unique_slug,
                $description
            ]);

            if ($result) {
                $category_id = $this->conn->lastInsertId();
                $category_data = $this->getCategoryById($category_id);
                
                return $this->successResponse($category_data, "Category created successfully");
            } else {
                return $this->errorResponse("Failed to create category");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Read categories
     * @param array $params
     * @return array
     */
    public function read($params = []) {
        try {
            $page = $params['page'] ?? 1;
            $limit = $params['limit'] ?? 10;
            $offset = ($page - 1) * $limit;

            $query = "SELECT c.*, COUNT(p.id) as post_count
                     FROM " . $this->table . " c
                     LEFT JOIN posts p ON c.id = p.category_id AND p.status = 'published'
                     GROUP BY c.id
                     ORDER BY c.name ASC 
                     LIMIT ? OFFSET ?";

            $stmt = $this->conn->prepare($query);
            $stmt->execute([$limit, $offset]);
            $categories = $stmt->fetchAll();

            // Get total count
            $count_query = "SELECT COUNT(*) as total FROM " . $this->table;
            $count_stmt = $this->conn->prepare($count_query);
            $count_stmt->execute();
            $total = $count_stmt->fetch()['total'];

            return $this->successResponse([
                'categories' => $categories,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ], "Categories retrieved successfully");

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Update category
     * @param int $id
     * @param array $data
     * @return array
     */
    public function update($id, $data) {
        try {
            if (!$this->getCategoryById($id)) {
                return $this->errorResponse("Category not found");
            }

            // Sanitize input
            $data = $this->sanitizeInput($data);
            
            $allowed_fields = ['name', 'description'];
            $update_fields = [];
            $params = [];

            foreach ($data as $key => $value) {
                if (in_array($key, $allowed_fields) && !empty($value)) {
                    $update_fields[] = "$key = ?";
                    $params[] = $value;

                    // Update slug if name is being updated
                    if ($key === 'name') {
                        $new_slug = $this->getUniqueSlug($this->generateSlug($value), $id);
                        $update_fields[] = "slug = ?";
                        $params[] = $new_slug;
                    }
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
                $updated_category = $this->getCategoryById($id);
                return $this->successResponse($updated_category, "Category updated successfully");
            } else {
                return $this->errorResponse("Failed to update category");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Delete category
     * @param int $id
     * @return array
     */
    public function delete($id) {
        try {
            $category = $this->getCategoryById($id);
            if (!$category) {
                return $this->errorResponse("Category not found");
            }

            // Check if category has posts
            $posts_count = $this->getCategoryPostsCount($id);
            if ($posts_count > 0) {
                return $this->errorResponse("Cannot delete category with existing posts. Move or delete posts first.");
            }

            $query = "DELETE FROM " . $this->table . " WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([$id]);

            if ($result) {
                return $this->successResponse(null, "Category deleted successfully");
            } else {
                return $this->errorResponse("Failed to delete category");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Get category by slug
     * @param string $slug
     * @return array
     */
    public function getBySlug($slug) {
        try {
            $query = "SELECT c.*, COUNT(p.id) as post_count
                     FROM " . $this->table . " c
                     LEFT JOIN posts p ON c.id = p.category_id AND p.status = 'published'
                     WHERE c.slug = ?
                     GROUP BY c.id";

            $stmt = $this->conn->prepare($query);
            $stmt->execute([$slug]);
            $category = $stmt->fetch();

            if ($category) {
                return $this->successResponse($category, "Category retrieved successfully");
            } else {
                return $this->errorResponse("Category not found");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Get category by ID
     * @param int $id
     * @return array|null
     */
    private function getCategoryById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Check if category exists
     * @param string $name
     * @return bool
     */
    private function categoryExists($name) {
        $query = "SELECT id FROM " . $this->table . " WHERE name = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$name]);
        return $stmt->fetch() !== false;
    }

    /**
     * Get category posts count
     * @param int $category_id
     * @return int
     */
    private function getCategoryPostsCount($category_id) {
        $query = "SELECT COUNT(*) as count FROM posts WHERE category_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$category_id]);
        $result = $stmt->fetch();
        return $result['count'];
    }

    /**
     * Generate slug from name
     * @param string $name
     * @return string
     */
    private function generateSlug($name) {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug;
    }

    /**
     * Get unique slug
     * @param string $slug
     * @param int $exclude_id
     * @return string
     */
    private function getUniqueSlug($slug, $exclude_id = null) {
        $original_slug = $slug;
        $counter = 1;

        while ($this->slugExists($slug, $exclude_id)) {
            $slug = $original_slug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if slug exists
     * @param string $slug
     * @param int $exclude_id
     * @return bool
     */
    private function slugExists($slug, $exclude_id = null) {
        $query = "SELECT id FROM " . $this->table . " WHERE slug = ?";
        $params = [$slug];

        if ($exclude_id) {
            $query .= " AND id != ?";
            $params[] = $exclude_id;
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }
}

?>