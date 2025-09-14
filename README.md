# BlogSite API

A comprehensive RESTful API for a blog website built with PHP using object-oriented programming principles. The API provides secure endpoints for managing users, posts, categories, and comments with protection against SQL injection attacks.

## WARNING
API is not usable and is still under construction. Don't be fooled!

## Features

- ✅ **Object-Oriented PHP** - Clean, maintainable code structure
- ✅ **SQL Injection Protection** - All database queries use prepared statements
- ✅ **RESTful API Design** - Standard HTTP methods and status codes
- ✅ **User Management** - Registration, authentication, and profile management
- ✅ **Content Management** - Create, read, update, delete posts and categories
- ✅ **Comment System** - Moderated comments with approval workflow
- ✅ **Search Functionality** - Full-text search across posts
- ✅ **Pagination** - Efficient data loading with pagination support
- ✅ **Input Validation** - Comprehensive data validation and sanitization
- ✅ **Error Handling** - Consistent error responses with proper HTTP status codes

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- XAMPP (recommended for local development)
- Thunder Client (for testing)

## Installation

1. **Clone/Download** the project to your XAMPP htdocs directory:
   ```
   e:\xampp\htdocs\BlogsiteAPI\
   ```

2. **Start XAMPP** services:
   - Apache
   - MySQL

3. **Create Database**:
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the database schema: `database/schema.sql`
   - Or run the SQL commands manually

4. **Configure Database**:
   - Edit `config/Database.php` if needed
   - Default settings work with standard XAMPP installation

## API Endpoints

### Base URL
```
http://localhost/BlogsiteAPI/api/
```

### Users API (`/api/users.php`)

#### Register User
- **POST** `/api/users.php`
- **Body**:
  ```json
  {
    "username": "testuser",
    "email": "test@example.com",
    "password": "password123",
    "first_name": "Test",
    "last_name": "User",
    "role": "user"
  }
  ```

#### Login User
- **POST** `/api/users.php/login`
- **Body**:
  ```json
  {
    "username": "testuser",
    "password": "password123"
  }
  ```

#### Get All Users
- **GET** `/api/users.php?page=1&limit=10`

#### Get Single User
- **GET** `/api/users.php/123`

#### Update User
- **PUT** `/api/users.php/123`
- **Body**:
  ```json
  {
    "first_name": "Updated",
    "last_name": "Name"
  }
  ```

#### Delete User
- **DELETE** `/api/users.php/123`

### Posts API (`/api/posts.php`)

#### Create Post
- **POST** `/api/posts.php`
- **Body**:
  ```json
  {
    "title": "My Blog Post",
    "content": "<p>This is the content of my blog post.</p>",
    "excerpt": "This is a short excerpt.",
    "author_id": 2,
    "category_id": 1,
    "status": "published"
  }
  ```

#### Get All Posts
- **GET** `/api/posts.php?page=1&limit=10&status=published&category_id=1&author_id=2`

#### Get Single Post
- **GET** `/api/posts.php/123`

#### Get Post by Slug
- **GET** `/api/posts.php/slug/my-blog-post`

#### Update Post
- **PUT** `/api/posts.php/123`
- **Body**:
  ```json
  {
    "title": "Updated Title",
    "content": "<p>Updated content.</p>",
    "status": "published"
  }
  ```

#### Delete Post
- **DELETE** `/api/posts.php/123`

#### Search Posts
- **POST** `/api/posts.php/search`
- **Body**:
  ```json
  {
    "query": "search term",
    "page": 1,
    "limit": 10
  }
  ```

#### Search Posts (GET)
- **GET** `/api/posts.php/search/my%20search%20term?page=1&limit=10`

### Categories API (`/api/categories.php`)

#### Create Category
- **POST** `/api/categories.php`
- **Body**:
  ```json
  {
    "name": "Technology",
    "description": "Posts about technology"
  }
  ```

#### Get All Categories
- **GET** `/api/categories.php?page=1&limit=10`

#### Get Single Category
- **GET** `/api/categories.php/123`

#### Get Category by Slug
- **GET** `/api/categories.php/slug/technology`

#### Update Category
- **PUT** `/api/categories.php/123`
- **Body**:
  ```json
  {
    "name": "Updated Category",
    "description": "Updated description"
  }
  ```

#### Delete Category
- **DELETE** `/api/categories.php/123`

### Comments API (`/api/comments.php`)

#### Create Comment
- **POST** `/api/comments.php`
- **Body**:
  ```json
  {
    "post_id": 1,
    "author_name": "John Doe",
    "author_email": "john@example.com",
    "author_url": "https://johndoe.com",
    "content": "Great post! Thanks for sharing."
  }
  ```

#### Get All Comments
- **GET** `/api/comments.php?page=1&limit=10&status=approved&post_id=1`

#### Get Comments by Post
- **GET** `/api/comments.php/post/123?page=1&limit=10&status=approved`

#### Get Single Comment
- **GET** `/api/comments.php/123`

#### Update Comment
- **PUT** `/api/comments.php/123`
- **Body**:
  ```json
  {
    "content": "Updated comment content",
    "status": "approved"
  }
  ```

#### Delete Comment
- **DELETE** `/api/comments.php/123`

#### Approve Comment
- **POST** `/api/comments.php/approve/123`

#### Reject Comment
- **POST** `/api/comments.php/reject/123`

## Response Format

All API responses follow this format:

### Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {
    // Response data
  }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error message",
  "errors": [
    "Validation error 1",
    "Validation error 2"
  ]
}
```

### Paginated Response
```json
{
  "success": true,
  "message": "Data retrieved successfully",
  "data": {
    "posts": [...],
    "pagination": {
      "page": 1,
      "limit": 10,
      "total": 25,
      "pages": 3
    }
  }
}
```

## HTTP Status Codes

- `200` - OK
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `404` - Not Found
- `405` - Method Not Allowed
- `422` - Unprocessable Entity
- `500` - Internal Server Error

## Security Features

1. **Prepared Statements** - All SQL queries use prepared statements to prevent SQL injection
2. **Input Validation** - All input is validated and sanitized
3. **Password Hashing** - Passwords are hashed using PHP's `password_hash()` function
4. **HTML Sanitization** - User content is sanitized to prevent XSS attacks
5. **CORS Headers** - Proper CORS headers for cross-origin requests

## Testing with Thunder Client

1. **Install Thunder Client** extension in VS Code
2. **Import Collection** (or create requests manually)
3. **Set Base URL**: `http://localhost/BlogsiteAPI/api/`
4. **Test Endpoints**:

### Example Test Sequence:

1. **Create a User**:
   - Method: POST
   - URL: `http://localhost/BlogsiteAPI/api/users.php`
   - Body: JSON with user data

2. **Login**:
   - Method: POST
   - URL: `http://localhost/BlogsiteAPI/api/users.php/login`
   - Body: JSON with credentials

3. **Create a Category**:
   - Method: POST
   - URL: `http://localhost/BlogsiteAPI/api/categories.php`
   - Body: JSON with category data

4. **Create a Post**:
   - Method: POST
   - URL: `http://localhost/BlogsiteAPI/api/posts.php`
   - Body: JSON with post data

5. **Get Posts**:
   - Method: GET
   - URL: `http://localhost/BlogsiteAPI/api/posts.php`

## Database Schema

The API uses four main tables:

- **users** - User accounts and authentication
- **categories** - Post categories
- **posts** - Blog posts with content
- **comments** - User comments on posts

See `database/schema.sql` for complete schema with indexes and relationships.

## Project Structure

```
BlogsiteAPI/
├── api/
│   ├── users.php          # User API endpoint
│   ├── posts.php          # Posts API endpoint
│   ├── categories.php     # Categories API endpoint
│   └── comments.php       # Comments API endpoint
├── config/
│   └── Database.php       # Database connection class
├── controllers/
│   ├── BaseController.php # Base controller with common functionality
│   ├── UserController.php # User operations controller
│   ├── PostController.php # Post operations controller
│   ├── CategoryController.php # Category operations controller
│   └── CommentController.php # Comment operations controller
├── models/
│   ├── BaseModel.php      # Base model with common functionality
│   ├── User.php          # User model
│   ├── Post.php          # Post model
│   ├── Category.php      # Category model
│   └── Comment.php       # Comment model
├── database/
│   └── schema.sql        # Database schema and sample data
└── README.md            # This file
```

## Sample Data

The database schema includes sample data:

- **Users**: admin, john_doe, jane_smith (password: `password` for all)
- **Categories**: Technology, Travel, Food, Lifestyle, Business
- **Posts**: Several sample blog posts
- **Comments**: Sample comments on posts

## Error Handling

The API includes comprehensive error handling:

- Database connection errors
- Validation errors with detailed messages  
- Not found errors (404)
- Method not allowed errors (405)
- SQL errors with safe error messages
- Input sanitization and XSS prevention

## Contributing

1. Follow PHP PSR standards
2. Use prepared statements for all database queries
3. Validate and sanitize all inputs
4. Follow the existing class structure and naming conventions
5. Add appropriate error handling
6. Test all endpoints thoroughly

## License

This project is for educational purposes. Feel free to use and modify as needed.