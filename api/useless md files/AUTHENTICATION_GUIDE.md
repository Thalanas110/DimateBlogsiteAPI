# 🔐 User Authentication Guide - BlogSite API

## Authentication Endpoints Overview

The BlogSite API provides comprehensive user authentication with multiple endpoint options:

### 📝 **Sign Up (User Registration)**
Create a new user account

### 🔑 **Sign In (User Login)**  
Authenticate existing user credentials

### 🚪 **Sign Out (User Logout)**
End user session (token invalidation in production)

---

## 🔐 Authentication Endpoints

### 1️⃣ **User Sign Up (Registration)**

**Multiple URL Options:**
- `POST /api/users.php/signup` *(preferred)*
- `POST /api/users.php/register` *(alias)*
- `POST /api/users.php` *(default behavior)*

**Request Body:**
```json
{
  "username": "newuser2024",
  "email": "newuser2024@example.com", 
  "password": "password123",
  "first_name": "John",
  "last_name": "Doe",
  "role": "user"
}
```

**Success Response (201 Created):**
```json
{
  "success": true,
  "message": "User created successfully",
  "data": {
    "id": 5,
    "username": "newuser2024",
    "email": "newuser2024@example.com",
    "first_name": "John", 
    "last_name": "Doe",
    "role": "user",
    "created_at": "2025-09-11 10:30:00",
    "updated_at": "2025-09-11 10:30:00"
  }
}
```

**Validation Features:**
- ✅ Username uniqueness check
- ✅ Email format validation
- ✅ Email uniqueness check  
- ✅ Password minimum length (6 characters)
- ✅ Required field validation
- ✅ Password hashing with PHP's `password_hash()`
- ✅ Input sanitization

---

### 2️⃣ **User Sign In (Login)**

**Multiple URL Options:**
- `POST /api/users.php/signin` *(preferred)*
- `POST /api/users.php/login` *(alias)*

**Request Body:**
```json
{
  "username": "admin",
  "password": "password"
}
```

**Note:** You can use either username OR email for login.

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Sign in successful",
  "data": {
    "user": {
      "id": 1,
      "username": "admin",
      "email": "admin@blogsite.com",
      "first_name": "Admin",
      "last_name": "User", 
      "role": "admin",
      "created_at": "2025-09-11 08:00:00",
      "updated_at": "2025-09-11 10:35:00"
    },
    "login_time": "2025-09-11 10:35:00",
    "session_expires": "2025-09-12 10:35:00",
    "session_token": "MToxNzMxMzI0OTAwOjQzYWY5ZGU4NzFlZjQyYWQ="
  }
}
```

**Error Response (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Invalid credentials",
  "errors": []
}
```

**Security Features:**
- ✅ Password verification using `password_verify()`
- ✅ Login with username OR email
- ✅ Last login time tracking
- ✅ Session token generation
- ✅ Password excluded from response

---

### 3️⃣ **User Sign Out (Logout)**

**Multiple URL Options:**
- `POST /api/users.php/signout` *(preferred)*
- `POST /api/users.php/logout` *(alias)*

**Request Body:**
```json
{
  "user_id": 1
}
```

**Success Response (200 OK):**
```json
{
  "success": true,
  "message": "Sign out successful",
  "data": null
}
```

**Note:** In a production environment with JWT tokens, this endpoint would invalidate the user's tokens.

---

## 🧪 Thunder Client Test Scenarios

### **Scenario 1: Complete User Registration Flow**

1. **Sign Up New User**
```http
POST http://localhost/BlogsiteAPI/api/users.php/signup
Content-Type: application/json

{
  "username": "testuser2024",
  "email": "testuser2024@example.com",
  "password": "mypassword123",
  "first_name": "Test",
  "last_name": "User",
  "role": "author"
}
```

2. **Sign In with New User**
```http
POST http://localhost/BlogsiteAPI/api/users.php/signin
Content-Type: application/json

{
  "username": "testuser2024",
  "password": "mypassword123"
}
```

3. **Sign Out**
```http
POST http://localhost/BlogsiteAPI/api/users.php/signout
Content-Type: application/json

{
  "user_id": 5
}
```

---

### **Scenario 2: Using Sample Data**

**Sign In with Pre-created Users:**

**Admin User:**
```json
{
  "username": "admin",
  "password": "password"
}
```

**Author User:**
```json
{
  "username": "john_doe", 
  "password": "password"
}
```

**Editor User:**
```json
{
  "username": "jane_smith",
  "password": "password"
}
```

---

### **Scenario 3: Error Testing**

**Test Invalid Credentials:**
```http
POST http://localhost/BlogsiteAPI/api/users.php/signin
Content-Type: application/json

{
  "username": "wronguser",
  "password": "wrongpass"
}
```
*Expected: 401 Unauthorized*

**Test Duplicate Registration:**
```http
POST http://localhost/BlogsiteAPI/api/users.php/signup
Content-Type: application/json

{
  "username": "admin",
  "email": "admin@blogsite.com",
  "password": "password123",
  "first_name": "Duplicate",
  "last_name": "User"
}
```
*Expected: 400 Bad Request with "Username or email already exists"*

**Test Missing Fields:**
```http
POST http://localhost/BlogsiteAPI/api/users.php/signup
Content-Type: application/json

{
  "username": "incompleteuser"
}
```
*Expected: 422 Unprocessable Entity with validation errors*

---

## 🔒 Security Features

### **Password Security**
- ✅ **Hashing**: Uses PHP's `password_hash()` with default algorithm
- ✅ **Verification**: Uses `password_verify()` for login
- ✅ **Minimum Length**: 6 characters required
- ✅ **No Storage**: Raw passwords never stored in database

### **Input Validation**
- ✅ **Email Format**: Valid email address required
- ✅ **Uniqueness**: Username and email must be unique
- ✅ **Sanitization**: All inputs are sanitized
- ✅ **Required Fields**: Server-side validation

### **Session Management**
- ✅ **Token Generation**: Simple session tokens generated
- ✅ **Expiration**: 24-hour session expiry
- ✅ **Login Tracking**: Last login time recorded

### **SQL Injection Protection**
- ✅ **Prepared Statements**: All queries use PDO prepared statements
- ✅ **Parameter Binding**: No direct SQL injection possible

---

## 📋 Authentication Testing Checklist

Use this checklist to verify authentication is working:

- [ ] ✅ **Sign Up** creates new user successfully
- [ ] ✅ **Sign Up** validates required fields
- [ ] ✅ **Sign Up** prevents duplicate usernames
- [ ] ✅ **Sign Up** prevents duplicate emails
- [ ] ✅ **Sign Up** validates email format
- [ ] ✅ **Sign Up** enforces password minimum length
- [ ] ✅ **Sign Up** hashes passwords securely
- [ ] ✅ **Sign In** accepts valid credentials
- [ ] ✅ **Sign In** rejects invalid credentials
- [ ] ✅ **Sign In** works with username OR email
- [ ] ✅ **Sign In** returns session token
- [ ] ✅ **Sign In** excludes password from response
- [ ] ✅ **Sign In** updates last login time
- [ ] ✅ **Sign Out** processes successfully
- [ ] ✅ **Authentication** prevents SQL injection
- [ ] ✅ **Error Messages** are descriptive but secure

---

## 🚀 Quick Test Commands

**Copy-paste ready Thunder Client requests:**

### Sign Up
```http
POST http://localhost/BlogsiteAPI/api/users.php/signup
Content-Type: application/json

{
  "username": "quicktest",
  "email": "quicktest@example.com",
  "password": "test123",
  "first_name": "Quick",
  "last_name": "Test",
  "role": "user"
}
```

### Sign In
```http
POST http://localhost/BlogsiteAPI/api/users.php/signin
Content-Type: application/json

{
  "username": "quicktest",
  "password": "test123"
}
```

### Sign Out
```http
POST http://localhost/BlogsiteAPI/api/users.php/signout
Content-Type: application/json

{
  "user_id": 6
}
```

---

## 💡 Production Considerations

In a production environment, you would typically:

1. **JWT Tokens**: Implement JSON Web Tokens instead of simple session tokens
2. **Rate Limiting**: Add rate limiting for login attempts
3. **Account Lockout**: Lock accounts after failed login attempts  
4. **Email Verification**: Require email verification for new accounts
5. **Password Reset**: Implement password reset functionality
6. **Two-Factor Auth**: Add 2FA support
7. **Refresh Tokens**: Implement refresh token mechanism
8. **HTTPS Only**: Ensure all authentication over HTTPS
9. **Session Storage**: Use Redis or database for session management
10. **Audit Logging**: Log all authentication events

The current implementation provides a solid foundation that can be extended with these production features! 🚀