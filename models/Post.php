<?php

require_once '../models/BaseModel.php';

class Post extends BaseModel {
    
    public function __construct($db) {
        parent::__construct($db);
        $this->table = 'posts';
    }

    /**
     * Create a new post
     * @param array $data
     * @return array
     */
    public function create($data) {
        try {
            // Validate required fields
            $required_fields = ['title', 'content', 'author_id'];
            $validation_errors = $this->validateInput($data, $required_fields);

            if (!empty($validation_errors)) {
                return $this->errorResponse("Validation failed", $validation_errors);
            }

            // Sanitize input (except content which needs special handling)
            $sanitized_data = $this->sanitizeInput($data);
            
            // For content, we'll allow some HTML but sanitize it properly
            $allowed_tags = '<p><br><strong><em><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><a><img>';
            $sanitized_data['content'] = strip_tags($data['content'], $allowed_tags);

            // Generate slug from title
            $slug = $this->generateSlug($sanitized_data['title']);

            // Check if slug already exists and make it unique if necessary
            $unique_slug = $this->getUniqueSlug($slug);

            // Insert post
            $query = "INSERT INTO " . $this->table . " 
                     (title, slug, content, excerpt, author_id, category_id, status, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

            $stmt = $this->conn->prepare($query);
            
            // Generate excerpt if not provided
            $excerpt = $data['excerpt'] ?? $this->generateExcerpt($sanitized_data['content']);
            $category_id = $data['category_id'] ?? null;
            $status = $data['status'] ?? 'draft';
            
            $result = $stmt->execute([
                $sanitized_data['title'],
                $unique_slug,
                $sanitized_data['content'],
                $excerpt,
                $sanitized_data['author_id'],
                $category_id,
                $status
            ]);

            if ($result) {
                $post_id = $this->conn->lastInsertId();
                $post_data = $this->getPostById($post_id);
                
                return $this->successResponse($post_data, "Post created successfully");
            } else {
                return $this->errorResponse("Failed to create post");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Read posts
     * @param array $params
     * @return array
     */
    public function read($params = []) {
        try {
            $page = $params['page'] ?? 1;
            $limit = $params['limit'] ?? 10;
            $offset = ($page - 1) * $limit;
            $status = $params['status'] ?? 'published';
            $category_id = $params['category_id'] ?? null;
            $author_id = $params['author_id'] ?? null;

            $where_conditions = ["p.status = ?"];
            $query_params = [$status];

            if ($category_id) {
                $where_conditions[] = "p.category_id = ?";
                $query_params[] = $category_id;
            }

            if ($author_id) {
                $where_conditions[] = "p.author_id = ?";
                $query_params[] = $author_id;
            }

            $where_clause = implode(' AND ', $where_conditions);

            $query = "SELECT p.*, u.username as author_name, u.first_name, u.last_name, 
                             c.name as category_name
                     FROM " . $this->table . " p
                     LEFT JOIN users u ON p.author_id = u.id
                     LEFT JOIN categories c ON p.category_id = c.id
                     WHERE $where_clause
                     ORDER BY p.created_at DESC 
                     LIMIT ? OFFSET ?";

            $query_params = array_merge($query_params, [$limit, $offset]);

            $stmt = $this->conn->prepare($query);
            $stmt->execute($query_params);
            $posts = $stmt->fetchAll();

            // Get total count
            $count_query = "SELECT COUNT(*) as total FROM " . $this->table . " p WHERE $where_clause";
            $count_stmt = $this->conn->prepare($count_query);
            $count_stmt->execute(array_slice($query_params, 0, -2));
            $total = $count_stmt->fetch()['total'];

            return $this->successResponse([
                'posts' => $posts,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ], "Posts retrieved successfully");

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Update post
     * @param int $id
     * @param array $data
     * @return array
     */
    public function update($id, $data) {
        try {
            if (!$this->getPostById($id)) {
                return $this->errorResponse("Post not found");
            }

            $allowed_fields = ['title', 'content', 'excerpt', 'category_id', 'status'];
            $update_fields = [];
            $params = [];

            foreach ($data as $key => $value) {
                if (in_array($key, $allowed_fields) && isset($value)) {
                    if ($key === 'content') {
                        $allowed_tags = '<p><br><strong><em><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><a><img>';
                        $value = strip_tags($value, $allowed_tags);
                    } else {
                        $value = htmlspecialchars(strip_tags(trim($value)));
                    }
                    
                    $update_fields[] = "$key = ?";
                    $params[] = $value;

                    // Update slug if title is being updated
                    if ($key === 'title') {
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
                $updated_post = $this->getPostById($id);
                return $this->successResponse($updated_post, "Post updated successfully");
            } else {
                return $this->errorResponse("Failed to update post");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Delete post
     * @param int $id
     * @return array
     */
    public function delete($id) {
        try {
            if (!$this->getPostById($id)) {
                return $this->errorResponse("Post not found");
            }

            $query = "DELETE FROM " . $this->table . " WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([$id]);

            if ($result) {
                return $this->successResponse(null, "Post deleted successfully");
            } else {
                return $this->errorResponse("Failed to delete post");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Get post by slug
     * @param string $slug
     * @return array
     */
    public function getBySlug($slug) {
        try {
            $query = "SELECT p.*, u.username as author_name, u.first_name, u.last_name, 
                             c.name as category_name
                     FROM " . $this->table . " p
                     LEFT JOIN users u ON p.author_id = u.id
                     LEFT JOIN categories c ON p.category_id = c.id
                     WHERE p.slug = ?";

            $stmt = $this->conn->prepare($query);
            $stmt->execute([$slug]);
            $post = $stmt->fetch();

            if ($post) {
                return $this->successResponse($post, "Post retrieved successfully");
            } else {
                return $this->errorResponse("Post not found");
            }

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Search posts
     * @param string $query
     * @param array $params
     * @return array
     */
    public function search($search_query, $params = []) {
        try {
            $page = $params['page'] ?? 1;
            $limit = $params['limit'] ?? 10;
            $offset = ($page - 1) * $limit;

            $query = "SELECT p.*, u.username as author_name, u.first_name, u.last_name, 
                             c.name as category_name
                     FROM " . $this->table . " p
                     LEFT JOIN users u ON p.author_id = u.id
                     LEFT JOIN categories c ON p.category_id = c.id
                     WHERE (p.title LIKE ? OR p.content LIKE ? OR p.excerpt LIKE ?) 
                     AND p.status = 'published'
                     ORDER BY p.created_at DESC 
                     LIMIT ? OFFSET ?";

            $search_term = "%$search_query%";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$search_term, $search_term, $search_term, $limit, $offset]);
            $posts = $stmt->fetchAll();

            return $this->successResponse($posts, "Search completed successfully");

        } catch (Exception $e) {
            return $this->errorResponse("Database error: " . $e->getMessage());
        }
    }

    /**
     * Get post by ID
     * @param int $id
     * @return array|null
     */
    private function getPostById($id) {
        $query = "SELECT p.*, u.username as author_name, u.first_name, u.last_name, 
                         c.name as category_name
                 FROM " . $this->table . " p
                 LEFT JOIN users u ON p.author_id = u.id
                 LEFT JOIN categories c ON p.category_id = c.id
                 WHERE p.id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Generate slug from title
     * @param string $title
     * @return string
     */
    private function generateSlug($title) {
        $slug = strtolower(trim($title));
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

    /**
     * Generate excerpt from content
     * @param string $content
     * @param int $length
     * @return string
     */
    private function generateExcerpt($content, $length = 150) {
        $excerpt = strip_tags($content);
        if (strlen($excerpt) > $length) {
            $excerpt = substr($excerpt, 0, $length) . '...';
        }
        return $excerpt;
    }
}

?>