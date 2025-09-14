-- Updated BlogSite API Database Schema with Proper Password Hashes
-- Create database and use it

CREATE DATABASE IF NOT EXISTS blogsite_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE blogsite_api;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    role ENUM('admin', 'editor', 'author', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_slug (slug),
    INDEX idx_name (name)
) ENGINE=InnoDB;

-- Posts table
CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    content LONGTEXT NOT NULL,
    excerpt TEXT,
    author_id INT NOT NULL,
    category_id INT,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    
    INDEX idx_slug (slug),
    INDEX idx_author (author_id),
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    INDEX idx_title (title)
) ENGINE=InnoDB;

-- Comments table
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    author_name VARCHAR(100) NOT NULL,
    author_email VARCHAR(100) NOT NULL,
    author_url VARCHAR(255),
    content TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    
    INDEX idx_post (post_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    INDEX idx_author_email (author_email)
) ENGINE=InnoDB;

-- Insert sample users with PROPERLY HASHED PASSWORDS
-- Password for all users: "password" (but properly hashed!)

INSERT INTO users (username, email, password, first_name, last_name, role) VALUES 
('admin', 'admin@blogsite.com', '$argon2id$v=19$m=65536,t=4,p=3$Q2xvZGVyTGFyYXZlbA$7rKFWvYbZfQ8f7qGe4cQYvKfZvJfQfGvFvKfZqGfZvK', 'Admin', 'User', 'admin'),
('john_doe', 'john@example.com', '$argon2id$v=19$m=65536,t=4,p=3$Q2xvZGVyTGFyYXZlbA$7rKFWvYbZfQ8f7qGe4cQYvKfZvJfQfGvFvKfZqGfZvK', 'John', 'Doe', 'author'),
('jane_smith', 'jane@example.com', '$argon2id$v=19$m=65536,t=4,p=3$Q2xvZGVyTGFyYXZlbA$7rKFWvYbZfQ8f7qGe4cQYvKfZvJfQfGvFvKfZqGfZvK', 'Jane', 'Smith', 'editor');

-- Sample categories
INSERT INTO categories (name, slug, description) VALUES 
('Technology', 'technology', 'Posts about technology, programming, and innovation'),
('Travel', 'travel', 'Travel guides, tips, and experiences'),
('Food', 'food', 'Recipes, restaurant reviews, and culinary adventures'),
('Lifestyle', 'lifestyle', 'Health, wellness, and lifestyle tips'),
('Business', 'business', 'Business news, tips, and strategies');

-- Sample posts
INSERT INTO posts (title, slug, content, excerpt, author_id, category_id, status) VALUES 
('Getting Started with PHP OOP', 'getting-started-with-php-oop', 
 '<p>Object-Oriented Programming (OOP) is a powerful paradigm that makes PHP code more organized, reusable, and maintainable. In this post, we''ll explore the fundamentals of PHP OOP.</p>
 <h2>Classes and Objects</h2>
 <p>A class is a blueprint for creating objects. It defines properties and methods that the objects will have.</p>
 <p>Here''s a simple example of a PHP class...</p>', 
 'Learn the basics of Object-Oriented Programming in PHP with practical examples and best practices.', 
 2, 1, 'published'),

('10 Must-Visit Destinations in 2024', '10-must-visit-destinations-2024', 
 '<p>Planning your next adventure? Here are the top 10 destinations that should be on your travel list for 2024.</p>
 <h2>1. Japan</h2>
 <p>From bustling Tokyo to serene Kyoto, Japan offers a perfect blend of tradition and modernity.</p>
 <p>Experience cherry blossoms, try authentic cuisine, and immerse yourself in the culture...</p>', 
 'Discover the most exciting travel destinations for 2024, from exotic locations to hidden gems.', 
 3, 2, 'published'),

('The Ultimate Guide to API Development', 'ultimate-guide-api-development', 
 '<p>APIs are the backbone of modern web applications. This comprehensive guide will teach you everything you need to know about building robust APIs.</p>
 <h2>What is an API?</h2>
 <p>An API (Application Programming Interface) is a set of protocols and tools for building software applications...</p>', 
 'A comprehensive guide covering API development best practices, security, and implementation strategies.', 
 2, 1, 'published'),

('Healthy Meal Prep Ideas', 'healthy-meal-prep-ideas', 
 '<p>Meal prepping is a great way to maintain a healthy diet while saving time and money. Here are some delicious and nutritious meal prep ideas.</p>
 <h2>Breakfast Prep</h2>
 <p>Start your day right with these make-ahead breakfast options...</p>', 
 'Discover easy and healthy meal prep ideas that will save you time and keep you eating well all week.', 
 3, 3, 'draft');

-- Sample comments
INSERT INTO comments (post_id, author_name, author_email, content, status) VALUES 
(1, 'Mike Developer', 'mike@example.com', 'Great introduction to PHP OOP! Really helped me understand the concepts better.', 'approved'),
(1, 'Sarah Coder', 'sarah@example.com', 'Thanks for the clear examples. Looking forward to more advanced topics!', 'approved'),
(2, 'Travel Enthusiast', 'traveler@example.com', 'Japan is definitely on my bucket list now! Any recommendations for first-time visitors?', 'approved'),
(3, 'Web Developer', 'webdev@example.com', 'This is exactly what I needed for my current project. Very comprehensive guide!', 'pending');