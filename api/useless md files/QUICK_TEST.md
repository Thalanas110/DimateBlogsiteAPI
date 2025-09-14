# 🚀 Quick Thunder Client Test Commands

## Immediate Test Sequence (Copy & Paste Ready)

### 1️⃣ **First Test - API Health Check**
```
GET http://localhost/BlogsiteAPI/
```
**Expected:** JSON response with API info and database stats

---

### 2️⃣ **Login Test - Use Sample Data**
```
POST http://localhost/BlogsiteAPI/api/users.php/login
Content-Type: application/json

{
  "username": "admin",
  "password": "password"
}
```
**Expected:** Success response with user data

---

### 3️⃣ **Create Your First Post**
```
POST http://localhost/BlogsiteAPI/api/posts.php
Content-Type: application/json

{
  "title": "My First API Post",
  "content": "<p>Hello World! This post was created through the <strong>BlogSite API</strong>.</p><p>It supports HTML formatting and will generate a slug automatically.</p>",
  "excerpt": "My first post created via the BlogSite API",
  "author_id": 2,
  "category_id": 1,
  "status": "published"
}
```
**Expected:** 201 Created with new post data

---

### 4️⃣ **Get All Posts**
```
GET http://localhost/BlogsiteAPI/api/posts.php?page=1&limit=10
```
**Expected:** List of posts including your new one

---

### 5️⃣ **Search Posts**
```
POST http://localhost/BlogsiteAPI/api/posts.php/search
Content-Type: application/json

{
  "query": "API",
  "page": 1,
  "limit": 5
}
```
**Expected:** Posts containing "API" in title, content, or excerpt

---

### 6️⃣ **Create a Comment**
```
POST http://localhost/BlogsiteAPI/api/comments.php
Content-Type: application/json

{
  "post_id": 1,
  "author_name": "API Tester",
  "author_email": "tester@example.com",
  "content": "Great post! Testing the comment system through Thunder Client."
}
```
**Expected:** 201 Created with comment (status: pending)

---

### 7️⃣ **Register New User**
```
POST http://localhost/BlogsiteAPI/api/users.php
Content-Type: application/json

{
  "username": "thunderuser",
  "email": "thunder@example.com",
  "password": "thunder123",
  "first_name": "Thunder",
  "last_name": "Client",
  "role": "author"
}
```
**Expected:** 201 Created with new user data

---

### 8️⃣ **Get Categories with Post Counts**
```
GET http://localhost/BlogsiteAPI/api/categories.php
```
**Expected:** Categories with post_count field

---

## 🎯 Thunder Client Setup Instructions

### Option 1: Manual Request Creation
1. Open Thunder Client in VS Code
2. Create new request
3. Copy URL and method from above
4. Add Content-Type header: `application/json`
5. Paste JSON body
6. Send request

### Option 2: Import Collection (Recommended)
1. Thunder Client → Collections → Import
2. Select `thunder-client-collection.json`
3. All requests ready to use!

## 📊 Quick Validation Checklist

After running the tests above, verify:

- [ ] API responds with JSON
- [ ] Database shows `connected` status
- [ ] Login returns user data (no password)
- [ ] Post creation generates slug automatically
- [ ] Search finds relevant posts
- [ ] Comment created with `pending` status
- [ ] User registration validates email format
- [ ] Categories show post counts
- [ ] All responses have consistent format:
  ```json
  {
    "success": true/false,
    "message": "...",
    "data": {...}
  }
  ```

## 🔧 Troubleshooting Quick Fixes

**❌ Connection Failed?**
- Check XAMPP: Apache + MySQL running
- Visit: http://localhost/BlogsiteAPI/

**❌ Database Error?**
- Import: `database/schema.sql` in phpMyAdmin
- Check: Database name = `blogsite_api`

**❌ 404 Not Found?**
- Verify path: `e:\xampp\htdocs\BlogsiteAPI\`
- Check: All files copied correctly

**❌ 500 Internal Error?**
- Check: XAMPP error logs
- Verify: PHP version 7.4+

## 🎉 Success Indicators

✅ **You're all set if you see:**
- JSON responses with proper structure
- Auto-generated slugs for posts/categories  
- Pagination working with `page` and `limit`
- Validation errors for missing/invalid data
- HTML content properly sanitized but preserved
- Comments defaulting to "pending" status
- Password fields excluded from responses
- Proper HTTP status codes (200, 201, 404, etc.)

Now you can explore all the other endpoints in the imported collection! 🚀