 
-- Create database
CREATE DATABASE IF NOT EXISTS freelance_hub_db;
USE freelance_hub_db;
 
-- ========== TABLES ==========
 
-- Users Table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('client', 'freelancer') NOT NULL,
    bio TEXT,
    rating FLOAT DEFAULT 0,
    completed_projects INT DEFAULT 0,
    profile_image VARCHAR(255),
    verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
-- Projects Table
CREATE TABLE projects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT NOT NULL,
    category VARCHAR(50),
    budget DECIMAL(10, 2),
    deadline DATE,
    status ENUM('open', 'in_progress', 'completed', 'closed') DEFAULT 'open',
    accepted_freelancer_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (accepted_freelancer_id) REFERENCES users(id),
    INDEX idx_client (client_id),
    INDEX idx_status (status),
    INDEX idx_category (category),
    INDEX idx_deadline (deadline)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
-- Bids Table
CREATE TABLE bids (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    freelancer_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    proposal LONGTEXT,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_project (project_id),
    INDEX idx_freelancer (freelancer_id),
    INDEX idx_status (status),
    UNIQUE KEY unique_bid (project_id, freelancer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
-- Messages Table
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    project_id INT,
    message LONGTEXT NOT NULL,
    read_status BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id),
    INDEX idx_sender (sender_id),
    INDEX idx_receiver (receiver_id),
    INDEX idx_conversation (sender_id, receiver_id),
    INDEX idx_read_status (read_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
-- Ratings Table
CREATE TABLE ratings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    from_user_id INT NOT NULL,
    to_user_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    review LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_project (project_id),
    INDEX idx_to_user (to_user_id),
    UNIQUE KEY unique_rating (project_id, from_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
-- ========== SAMPLE DATA ==========
 
-- Insert sample users (Password: password123)
INSERT INTO users (username, email, password, full_name, role, bio, rating, verified) VALUES
('admin', 'admin@freelance.com', '$2y$10$N9qo8uLOickgx2ZMRZoMye/aD3rrGWvMDrIbSd6VQkJkMTfMZEi2i', 'Admin User', 'client', 'Platform Administrator', 5.0, TRUE),
('john_dev', 'john@freelance.com', '$2y$10$N9qo8uLOickgx2ZMRZoMye/aD3rrGWvMDrIbSd6VQkJkMTfMZEi2i', 'John Developer', 'freelancer', 'Full stack developer with 5+ years experience in web technologies. Specialized in PHP, JavaScript, and MySQL.', 4.8, TRUE),
('sarah_designer', 'sarah@freelance.com', '$2y$10$N9qo8uLOickgx2ZMRZoMye/aD3rrGWvMDrIbSd6VQkJkMTfMZEi2i', 'Sarah Designer', 'freelancer', 'UI/UX Designer specializing in modern interfaces and user experience. 3+ years in digital design.', 4.9, TRUE),
('mike_client', 'mike@freelance.com', '$2y$10$N9qo8uLOickgx2ZMRZoMye/aD3rrGWvMDrIbSd6VQkJkMTfMZEi2i', 'Mike Johnson', 'client', 'Startup founder looking for talented developers and designers.', 4.7, TRUE),
('alex_writer', 'alex@freelance.com', '$2y$10$N9qo8uLOickgx2ZMRZoMye/aD3rrGWvMDrIbSd6VQkJkMTfMZEi2i', 'Alex Writer', 'freelancer', 'Professional content writer with expertise in tech and business topics.', 4.6, TRUE);
 
-- Insert sample projects
INSERT INTO projects (client_id, title, description, category, budget, deadline, status) VALUES
(4, 'E-Commerce Website Development', 'Build a modern e-commerce platform with the following features: Product catalog, shopping cart, payment gateway integration, user authentication, order management, and admin dashboard. Must be responsive and fast.', 'web', 5000.00, '2025-06-30', 'open'),
(4, 'Mobile App UI/UX Design', 'Create beautiful and intuitive UI/UX design for a fitness tracking mobile application. Includes wireframes, prototypes, and high-fidelity mockups for iOS and Android platforms.', 'design', 3000.00, '2025-05-15', 'open'),
(1, 'Company Logo Design', 'Professional logo design for tech startup. Need modern, unique design that represents innovation and reliability. Will need multiple concepts and revisions.', 'design', 1500.00, '2025-05-01', 'open'),
(4, 'WordPress Website Customization', 'Customize existing WordPress theme for corporate website. Add custom functionality, optimize performance, implement SEO, and ensure mobile responsiveness.', 'web', 2000.00, '2025-05-20', 'open'),
(4, 'Content Writing - Blog Posts', 'Write 10 high-quality blog posts about technology and business trends. Each post should be 2000+ words, SEO-optimized, and original content.', 'writing', 1200.00, '2025-04-30', 'open');
 
-- Insert sample bids
INSERT INTO bids (project_id, freelancer_id, amount, proposal, status) VALUES
(1, 2, 4800.00, 'I am a full stack developer with 5+ years of experience in building e-commerce platforms. I have successfully delivered similar projects using PHP and MySQL. I can start immediately and deliver within 45 days.', 'pending'),
(1, 5, 5200.00, 'Experienced developer ready to build your e-commerce website. I specialize in Laravel and modern JavaScript frameworks. Can deliver a high-performance solution.', 'pending'),
(2, 3, 2800.00, 'UI/UX Designer with 3+ years of experience in mobile app design. I will provide comprehensive wireframes, prototypes, and high-fidelity designs that align with your vision.', 'pending'),
(3, 3, 1400.00, 'I can create a modern, unique logo that represents your tech startup. I offer multiple design concepts and unlimited revisions until you are satisfied.', 'pending'),
(4, 2, 1900.00, 'Experienced WordPress developer. I can customize your theme, add custom functionality, and optimize for SEO and performance. Quick turnaround time.', 'pending');
 
-- Insert sample messages
INSERT INTO messages (sender_id, receiver_id, project_id, message, read_status) VALUES
(4, 2, 1, 'Hi John, I am interested in your proposal for the e-commerce project. Can you provide more details about your approach?', TRUE),
(2, 4, 1, 'Hi Mike, thanks for your interest! I would build the platform using modern PHP frameworks. Let me know if you want to discuss further.', TRUE),
(4, 3, 2, 'Hi Sarah, your portfolio looks impressive. Are you available to start immediately?', FALSE),
(3, 4, 2, 'Hi Mike, yes I am available! I am excited about this project and ready to start ASAP.', FALSE);
 
-- Insert sample ratings
INSERT INTO ratings (project_id, from_user_id, to_user_id, rating, review) VALUES
(1, 4, 2, 5, 'Excellent work! John delivered the project on time and with high quality. Highly recommended!'),
(2, 4, 3, 5, 'Sarah created amazing designs for our mobile app. Great communication and professional approach.');
 
-- ========== TRIGGERS & STORED PROCEDURES ==========
 
-- Update user rating when a new rating is added
DELIMITER $$
 
CREATE TRIGGER update_user_rating AFTER INSERT ON ratings
FOR EACH ROW
BEGIN
    UPDATE users 
    SET rating = (SELECT AVG(rating) FROM ratings WHERE to_user_id = NEW.to_user_id)
    WHERE id = NEW.to_user_id;
END$$
 
DELIMITER ;
 
-- ========== FINAL VERIFICATION ==========
 
-- Show all tables
SHOW TABLES;
 
-- Display row counts
SELECT 'users' AS table_name, COUNT(*) AS row_count FROM users
UNION ALL
SELECT 'projects', COUNT(*) FROM projects
UNION ALL
SELECT 'bids', COUNT(*) FROM bids
UNION ALL
SELECT 'messages', COUNT(*) FROM messages
UNION ALL
SELECT 'ratings', COUNT(*) FROM ratings;