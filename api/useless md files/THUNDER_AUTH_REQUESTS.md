# 🔐 Thunder Client Authentication Requests

## Copy these requests into Thunder Client for comprehensive authentication testing:

### 1. Sign Up New User
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signup`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "authtest2024",
  "email": "authtest2024@example.com",
  "password": "secure123",
  "first_name": "Auth",
  "last_name": "Tester",
  "role": "author"
}
```

### 2. Sign In User
**Method:** POST  
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signin`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "authtest2024",
  "password": "secure123"
}
```

### 3. Sign In with Email
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signin`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "admin@blogsite.com",
  "password": "password"
}
```

### 4. Sign In Admin User
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signin`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "admin",
  "password": "password"
}
```

### 5. Sign Out User
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signout`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "user_id": 1
}
```

### 6. Test Invalid Login
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signin`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "wronguser",
  "password": "wrongpass"
}
```

### 7. Test Duplicate Registration
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signup`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "admin",
  "email": "admin@blogsite.com",
  "password": "password123",
  "first_name": "Duplicate",
  "last_name": "User"
}
```

### 8. Test Missing Fields
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signup`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "incomplete",
  "password": "test123"
}
```

### 9. Test Invalid Email Format
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signup`
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "testbademail",
  "email": "not-an-email",
  "password": "password123",
  "first_name": "Test",
  "last_name": "User"
}
```

### 10. Test Short Password
**Method:** POST
**URL:** `http://localhost/BlogsiteAPI/api/users.php/signup`  
**Headers:** Content-Type: application/json
**Body:**
```json
{
  "username": "testshortpass",
  "email": "shortpass@example.com",
  "password": "12345",
  "first_name": "Test",
  "last_name": "User"
}
```

## Expected Results:

1. **Sign Up** → 201 Created with user data
2. **Sign In** → 200 OK with user data + session token
3. **Sign In with Email** → 200 OK (works with email too)
4. **Sign In Admin** → 200 OK with admin user data
5. **Sign Out** → 200 OK with success message
6. **Invalid Login** → 401 Unauthorized
7. **Duplicate Registration** → 400 Bad Request
8. **Missing Fields** → 422 Unprocessable Entity with errors
9. **Invalid Email** → 400 Bad Request
10. **Short Password** → 400 Bad Request

## Testing Tips:

1. **Start with Sign Up** to create a test user
2. **Then Sign In** with the same credentials
3. **Try Sign Out** using the user ID from sign in response
4. **Test error cases** to verify validation
5. **Check response format** is consistent across all endpoints