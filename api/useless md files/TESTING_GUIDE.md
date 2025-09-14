# 🧪 Thunder Client Testing Guide - BlogSite API

## Prerequisites
1. ✅ XAMPP running (Apache + MySQL)
2. ✅ Database imported from `database/schema.sql`
3. ✅ Thunder Client extension installed in VS Code
4. ✅ Collection imported from `thunder-client-collection.json`

## Step-by-Step Testing Process

### 🔍 **Step 1: Verify API is Running**

**Request:** API Info
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/`
- **Expected Response:** API information with database stats
- **What to check:** 
  - `database_status: "connected"`
  - Stats showing sample data counts

---

### 👥 **Step 2: Test User Management**

#### 2.1 Login with Sample User
**Request:** Login User
- **Method:** POST  
- **URL:** `http://localhost/BlogsiteAPI/api/users.php/login`
- **Body:**
```json
{
  "username": "admin",
  "password": "password"
}
```
- **Expected Response:** Success with user data (no password field)

#### 2.2 Register New User
**Request:** Register User
- **Method:** POST
- **URL:** `http://localhost/BlogsiteAPI/api/users.php`
- **Body:**
```json
{
  "username": "testuser123",
  "email": "testuser123@example.com", 
  "password": "password123",
  "first_name": "Test",
  "last_name": "User",
  "role": "user"
}
```
- **Expected Response:** 201 Created with new user data

#### 2.3 Get All Users
**Request:** Get All Users
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/users.php?page=1&limit=10`
- **Expected Response:** Paginated list of users

#### 2.4 Get Single User  
**Request:** Get Single User
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/users.php/1`
- **Expected Response:** Single user details

#### 2.5 Update User
**Request:** Update User
- **Method:** PUT
- **URL:** `http://localhost/BlogsiteAPI/api/users.php/4` (use the new user's ID)
- **Body:**
```json
{
  "first_name": "Updated Test",
  "last_name": "Updated User"
}
```
- **Expected Response:** Updated user data

---

### 📝 **Step 3: Test Categories**

#### 3.1 Get All Categories
**Request:** Get All Categories
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/categories.php`
- **Expected Response:** List of categories with post counts

#### 3.2 Create New Category
**Request:** Create Category
- **Method:** POST
- **URL:** `http://localhost/BlogsiteAPI/api/categories.php`
- **Body:**
```json
{
  "name": "Programming",
  "description": "Posts about programming and software development"
}
```
- **Expected Response:** 201 Created with category data and auto-generated slug

#### 3.3 Get Category by Slug
**Request:** Get Category by Slug  
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/categories.php/slug/technology`
- **Expected Response:** Technology category with post count

#### 3.4 Get Single Category
**Request:** Get Single Category
- **Method:** GET  
- **URL:** `http://localhost/BlogsiteAPI/api/categories.php/1`
- **Expected Response:** Single category details

---

### 📄 **Step 4: Test Posts**

#### 4.1 Get All Published Posts
**Request:** Get All Posts
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/posts.php?page=1&limit=10&status=published`
- **Expected Response:** Published posts with author and category names

#### 4.2 Create New Post
**Request:** Create Post
- **Method:** POST
- **URL:** `http://localhost/BlogsiteAPI/api/posts.php`
- **Body:**
```json
{
  "title": "Testing the BlogSite API",
  "content": "<p>This is a test post created through the API.</p><p>It supports <strong>HTML formatting</strong> and <em>rich text</em>.</p><h2>Subheading</h2><p>More content here...</p>",
  "excerpt": "A test post to verify the API is working correctly.",
  "author_id": 2,
  "category_id": 1,
  "status": "published"
}
```
- **Expected Response:** 201 Created with post data and auto-generated slug

#### 4.3 Get Post by Slug
**Request:** Get Post by Slug
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/posts.php/slug/getting-started-with-php-oop`
- **Expected Response:** Full post details with author info

#### 4.4 Search Posts
**Request:** Search Posts
- **Method:** POST
- **URL:** `http://localhost/BlogsiteAPI/api/posts.php/search`
- **Body:**
```json
{
  "query": "PHP",
  "page": 1,
  "limit": 10
}
```
- **Expected Response:** Posts containing "PHP" in title, content, or excerpt

#### 4.5 Get Single Post
**Request:** Get Single Post
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/posts.php/1`
- **Expected Response:** Single post with full details

#### 4.6 Update Post
**Request:** Update Post
- **Method:** PUT
- **URL:** `http://localhost/BlogsiteAPI/api/posts.php/4` (use your new post's ID)
- **Body:**
```json
{
  "title": "Updated: Testing the BlogSite API",
  "content": "<p>This post has been updated through the API.</p>",
  "status": "published"
}
```
- **Expected Response:** Updated post data with new slug

---

### 💬 **Step 5: Test Comments**

#### 5.1 Create Comment
**Request:** Create Comment
- **Method:** POST
- **URL:** `http://localhost/BlogsiteAPI/api/comments.php`
- **Body:**
```json
{
  "post_id": 1,
  "author_name": "Thunder Client Tester",
  "author_email": "tester@thunderclient.com",
  "author_url": "https://example.com",
  "content": "This is a test comment created through Thunder Client. Great API!"
}
```
- **Expected Response:** 201 Created with comment (status: pending)

#### 5.2 Get Comments by Post
**Request:** Get Comments by Post
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/comments.php/post/1?status=approved`
- **Expected Response:** Approved comments for post ID 1

#### 5.3 Get All Comments (Admin View)
**Request:** Get All Comments
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/comments.php?status=pending`
- **Expected Response:** Pending comments awaiting moderation

#### 5.4 Approve Comment
**Request:** Approve Comment
- **Method:** POST
- **URL:** `http://localhost/BlogsiteAPI/api/comments.php/approve/5` (use your comment's ID)
- **Expected Response:** Comment status updated to "approved"

#### 5.5 Get Comments After Approval
**Request:** Get Comments by Post (After Approval)
- **Method:** GET
- **URL:** `http://localhost/BlogsiteAPI/api/comments.php/post/1?status=approved`
- **Expected Response:** Should now include your approved comment

---

## 🧪 **Advanced Testing Scenarios**

### Error Testing
1. **Invalid Login:**
   - URL: `http://localhost/BlogsiteAPI/api/users.php/login`
   - Body: `{"username": "invalid", "password": "wrong"}`
   - Expected: 401 Unauthorized

2. **Duplicate User Registration:**
   - Try registering with same email/username
   - Expected: 400 Bad Request with error message

3. **Invalid Post ID:**
   - URL: `http://localhost/BlogsiteAPI/api/posts.php/999`
   - Expected: 404 Not Found

4. **Missing Required Fields:**
   - Try creating post without required fields
   - Expected: 422 Unprocessable Entity with validation errors

### Filter Testing
1. **Posts by Category:**
   - URL: `http://localhost/BlogsiteAPI/api/posts.php?category_id=1`
   - Expected: Only posts from category 1

2. **Posts by Author:**
   - URL: `http://localhost/BlogsiteAPI/api/posts.php?author_id=2`
   - Expected: Only posts by author 2

3. **Draft Posts:**
   - URL: `http://localhost/BlogsiteAPI/api/posts.php?status=draft`
   - Expected: Only draft posts

---

## 📊 **Testing Checklist**

Use this checklist to ensure comprehensive testing:

- [ ] ✅ API Info endpoint responds
- [ ] ✅ Database connection working
- [ ] ✅ User registration works
- [ ] ✅ User login authentication works  
- [ ] ✅ User CRUD operations work
- [ ] ✅ Category CRUD operations work
- [ ] ✅ Post CRUD operations work
- [ ] ✅ Comment CRUD operations work
- [ ] ✅ Search functionality works
- [ ] ✅ Pagination works
- [ ] ✅ Slug generation works
- [ ] ✅ Comment moderation works
- [ ] ✅ Error handling works
- [ ] ✅ Input validation works
- [ ] ✅ SQL injection protection works
- [ ] ✅ XSS protection works

---

## 🛠️ **Troubleshooting**

### Common Issues:

1. **Database Connection Failed:**
   - Check XAMPP MySQL is running
   - Verify database exists and schema imported
   - Check `config/Database.php` settings

2. **404 Not Found:**
   - Verify file paths are correct
   - Check XAMPP Apache is running
   - Ensure files are in correct directory

3. **500 Internal Server Error:**
   - Check PHP error logs in XAMPP
   - Verify all required files exist
   - Check file permissions

4. **CORS Errors:**
   - Headers are set in the API
   - Try different browser or disable CORS temporarily

### Debug Tips:
- Check browser Network tab for request/response details
- Look at XAMPP error logs
- Use var_dump() in PHP files for debugging
- Test with simple GET requests first

---

## 🎯 **Success Indicators**

Your API is working correctly if:
- ✅ All endpoints return proper JSON responses
- ✅ Database operations complete successfully  
- ✅ Error messages are descriptive and helpful
- ✅ Security measures prevent SQL injection
- ✅ Input validation catches invalid data
- ✅ Authentication works as expected
- ✅ CRUD operations maintain data integrity