# 🔧 Thunder Client Setup Guide

## 📍 **Correct API URLs (Don't use thunderclient.com!)**

### 🎯 **Base URL:** `http://localhost/BlogsiteAPI/api/`

### 🔐 **Authentication Endpoints:**
- **Sign In:** `POST http://localhost/BlogsiteAPI/api/users.php`
- **Sign Up:** `POST http://localhost/BlogsiteAPI/api/users.php`
- **Sign Out:** `POST http://localhost/BlogsiteAPI/api/users.php`

### 📝 **Other Endpoints:**
- **Posts:** `http://localhost/BlogsiteAPI/api/posts.php`
- **Categories:** `http://localhost/BlogsiteAPI/api/categories.php`
- **Comments:** `http://localhost/BlogsiteAPI/api/comments.php`

---

## 🧪 **Test the Password Bug Fix**

### ❌ **Test Wrong Password (Should Return 401):**
```json
POST http://localhost/BlogsiteAPI/api/users.php
Content-Type: application/json

{
  "action": "signin",
  "username": "admin",
  "password": "password1"
}
```
**Expected:** `401 Unauthorized` ❌

### ✅ **Test Correct Password (Should Return 200):**
```json
POST http://localhost/BlogsiteAPI/api/users.php
Content-Type: application/json

{
  "action": "signin",
  "username": "admin", 
  "password": "password"
}
```
**Expected:** `200 OK` with JWT token ✅

---

## 🛠️ **Setup Steps:**

### 1. **Fix the Database First:**
```bash
cd e:\xampp\htdocs\BlogsiteAPI
php fix_passwords.php
```

### 2. **Import Thunder Client Collection:**
- Open Thunder Client in VS Code
- Click "Collections" → "Import"
- Select `thunder-collection-blogsite.json`

### 3. **Test Authentication:**
- Run "❌ Sign In (Wrong Password)" - should get 401
- Run "✅ Sign In (Valid Credentials)" - should get 200 + JWT

---

## 🔒 **Security Features Now Active:**

✅ **JWT with SHA-256 HMAC**  
✅ **Argon2ID Password Hashing**  
✅ **Rate Limiting**  
✅ **Timing Attack Protection**  
✅ **SQL Injection Protection**  

---

## 🎯 **Quick Test Commands:**

### Wrong Password Test:
```bash
curl -X POST http://localhost/BlogsiteAPI/api/users.php \
  -H "Content-Type: application/json" \
  -d '{"action":"signin","username":"admin","password":"wrong123"}'
```

### Correct Password Test:
```bash
curl -X POST http://localhost/BlogsiteAPI/api/users.php \
  -H "Content-Type: application/json" \
  -d '{"action":"signin","username":"admin","password":"password"}'
```

**Pro Tip:** The JWT token will be in the `session_token` field of successful login responses! 🚀