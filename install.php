<?php
// ============================================================
//  NEON DYNASTY — Database Installer
//  Visit: http://localhost/freelance_market/install.php
// ============================================================

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'neon_dynasty';

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql_blocks = [

"CREATE DATABASE IF NOT EXISTS `neon_dynasty` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",

"USE `neon_dynasty`",

"CREATE TABLE IF NOT EXISTS `users` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `username`     VARCHAR(60)  NOT NULL UNIQUE,
  `email`        VARCHAR(120) NOT NULL UNIQUE,
  `password`     VARCHAR(255) NOT NULL,
  `full_name`    VARCHAR(120) DEFAULT '',
  `avatar`       VARCHAR(255) DEFAULT '',
  `bio`          TEXT,
  `role`         ENUM('student','client','admin') DEFAULT 'student',
  `skills`       TEXT COMMENT 'comma-separated',
  `hourly_rate`  DECIMAL(10,2) DEFAULT 0,
  `university`   VARCHAR(150) DEFAULT '',
  `gpa`          DECIMAL(3,2) DEFAULT 0,
  `portfolio_url` VARCHAR(255) DEFAULT '',
  `github_url`   VARCHAR(255) DEFAULT '',
  `linkedin_url` VARCHAR(255) DEFAULT '',
  `rating`       DECIMAL(3,2) DEFAULT 0,
  `total_reviews` INT DEFAULT 0,
  `total_earned` DECIMAL(12,2) DEFAULT 0,
  `balance`      DECIMAL(12,2) DEFAULT 0,
  `is_verified`  TINYINT(1) DEFAULT 0,
  `is_active`    TINYINT(1) DEFAULT 1,
  `level`        ENUM('Dragon','Phoenix','Tiger','Crane','Beginner') DEFAULT 'Beginner',
  `xp`           INT DEFAULT 0,
  `joined_at`    DATETIME DEFAULT CURRENT_TIMESTAMP,
  `last_seen`    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `categories` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `name`      VARCHAR(80) NOT NULL,
  `slug`      VARCHAR(80) NOT NULL UNIQUE,
  `icon`      VARCHAR(10) DEFAULT '⚡',
  `gig_count` INT DEFAULT 0
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `gigs` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`      INT NOT NULL,
  `category_id`  INT NOT NULL,
  `title`        VARCHAR(200) NOT NULL,
  `slug`         VARCHAR(220) NOT NULL UNIQUE,
  `description`  TEXT NOT NULL,
  `price_basic`  DECIMAL(10,2) NOT NULL DEFAULT 5,
  `price_standard` DECIMAL(10,2) DEFAULT NULL,
  `price_premium`  DECIMAL(10,2) DEFAULT NULL,
  `delivery_days` INT DEFAULT 3,
  `revisions`    INT DEFAULT 1,
  `tags`         VARCHAR(255) DEFAULT '',
  `cover_image`  VARCHAR(255) DEFAULT '',
  `gallery`      TEXT COMMENT 'JSON array of image paths',
  `status`       ENUM('active','paused','pending','rejected') DEFAULT 'active',
  `views`        INT DEFAULT 0,
  `orders_count` INT DEFAULT 0,
  `rating`       DECIMAL(3,2) DEFAULT 0,
  `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `orders` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `gig_id`        INT NOT NULL,
  `buyer_id`      INT NOT NULL,
  `seller_id`     INT NOT NULL,
  `package`       ENUM('basic','standard','premium') DEFAULT 'basic',
  `price`         DECIMAL(10,2) NOT NULL,
  `status`        ENUM('pending','in_progress','revision','delivered','completed','cancelled','disputed') DEFAULT 'pending',
  `requirements`  TEXT,
  `delivery_file` VARCHAR(255) DEFAULT '',
  `delivery_msg`  TEXT,
  `deadline`      DATETIME,
  `completed_at`  DATETIME,
  `created_at`    DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (gig_id)     REFERENCES gigs(id),
  FOREIGN KEY (buyer_id)   REFERENCES users(id),
  FOREIGN KEY (seller_id)  REFERENCES users(id)
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `reviews` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `order_id`   INT NOT NULL UNIQUE,
  `gig_id`     INT NOT NULL,
  `reviewer_id` INT NOT NULL,
  `seller_id`  INT NOT NULL,
  `rating`     TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  `comment`    TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id)    REFERENCES orders(id),
  FOREIGN KEY (gig_id)      REFERENCES gigs(id),
  FOREIGN KEY (reviewer_id) REFERENCES users(id),
  FOREIGN KEY (seller_id)   REFERENCES users(id)
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `messages` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `from_id`     INT NOT NULL,
  `to_id`       INT NOT NULL,
  `order_id`    INT DEFAULT NULL,
  `body`        TEXT NOT NULL,
  `is_read`     TINYINT(1) DEFAULT 0,
  `created_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (from_id) REFERENCES users(id),
  FOREIGN KEY (to_id)   REFERENCES users(id)
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT NOT NULL,
  `type`       VARCHAR(40) DEFAULT 'info',
  `title`      VARCHAR(200),
  `body`       TEXT,
  `link`       VARCHAR(255) DEFAULT '',
  `is_read`    TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `wishlist` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT NOT NULL,
  `gig_id`     INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_wish (user_id, gig_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (gig_id)  REFERENCES gigs(id)  ON DELETE CASCADE
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `disputes` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `order_id`    INT NOT NULL,
  `raised_by`   INT NOT NULL,
  `reason`      TEXT,
  `status`      ENUM('open','resolved','closed') DEFAULT 'open',
  `admin_note`  TEXT,
  `created_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id)  REFERENCES orders(id),
  FOREIGN KEY (raised_by) REFERENCES users(id)
) ENGINE=InnoDB",

"CREATE TABLE IF NOT EXISTS `transactions` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT NOT NULL,
  `order_id`    INT DEFAULT NULL,
  `type`        ENUM('credit','debit','refund','withdrawal') DEFAULT 'credit',
  `amount`      DECIMAL(12,2) NOT NULL,
  `description` VARCHAR(255),
  `created_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB",

// ---- Seed categories
"INSERT IGNORE INTO `categories` (name, slug, icon) VALUES
  ('Web Development',    'web-development',    '🌐'),
  ('Mobile Apps',        'mobile-apps',        '📱'),
  ('UI/UX Design',       'ui-ux-design',       '🎨'),
  ('Data Science & AI',  'data-science',       '🤖'),
  ('Video & Animation',  'video-animation',    '🎬'),
  ('Writing & Content',  'writing-content',    '✍️'),
  ('Cybersecurity',      'cybersecurity',      '🔒'),
  ('Game Development',   'game-development',   '🎮'),
  ('Digital Marketing',  'digital-marketing',  '📣'),
  ('Music & Audio',      'music-audio',        '🎵')",

// ---- Seed demo admin
"INSERT IGNORE INTO `users` (username, email, password, full_name, role, is_verified, level, bio)
  VALUES ('admin', 'admin@neondynasty.com', '" . password_hash('admin123', PASSWORD_DEFAULT) . "',
  'System Admin', 'admin', 1, 'Dragon', 'Master of the Neon Dynasty platform.')",

// ---- Seed demo student
"INSERT IGNORE INTO `users` (username, email, password, full_name, role, is_verified, level, bio, skills, hourly_rate, university)
  VALUES ('dragon_coder', 'demo@student.com', '" . password_hash('demo123', PASSWORD_DEFAULT) . "',
  'Li Wei', 'student', 1, 'Dragon', 'Full-stack dev & cyberpunk enthusiast.',
  'PHP,JavaScript,React,Python,Laravel', 45.00, 'Beijing Tech University')",

// ---- Seed demo client
"INSERT IGNORE INTO `users` (username, email, password, full_name, role, is_verified, level, bio)
  VALUES ('client_master', 'client@demo.com', '" . password_hash('demo123', PASSWORD_DEFAULT) . "',
  'Zhang Corp', 'client', 1, 'Phoenix', 'Hiring top student talent.')",

];

$errors = [];
$success = 0;

foreach ($sql_blocks as $sql) {
    if (!$conn->query($sql)) {
        $errors[] = $conn->error . " — SQL: " . substr($sql, 0, 80) . "...";
    } else {
        $success++;
    }
}

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>NEON DYNASTY — Installer</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Share+Tech+Mono&family=Noto+Serif+SC:wght@400;700&display=swap');
  *{margin:0;padding:0;box-sizing:border-box}
  body{background:#050510;color:#e0e0e0;font-family:'Share Tech Mono',monospace;min-height:100vh;display:flex;align-items:center;justify-content:center;}
  .box{max-width:700px;width:90%;background:rgba(0,255,204,.04);border:1px solid #00ffcc44;border-radius:4px;padding:40px;}
  h1{color:#00ffcc;font-family:'Noto Serif SC',serif;font-size:2rem;margin-bottom:4px;letter-spacing:4px;}
  .sub{color:#ff6600;margin-bottom:30px;font-size:.85rem;}
  .ok{color:#00ffcc;} .err{color:#ff003c;}
  .step{padding:8px 0;border-bottom:1px solid #ffffff11;font-size:.82rem;}
  .bigbtn{display:inline-block;margin-top:30px;padding:14px 40px;background:linear-gradient(135deg,#ff6600,#ff003c);color:#fff;text-decoration:none;border-radius:2px;font-family:'Noto Serif SC',serif;letter-spacing:2px;font-size:1rem;}
  .bigbtn:hover{opacity:.8;}
  .demo{margin-top:20px;background:rgba(255,100,0,.08);border:1px solid #ff660033;padding:16px;border-radius:2px;font-size:.8rem;line-height:1.8;}
</style>
</head>
<body>
<div class="box">
  <h1>⚡ NEON DYNASTY</h1>
  <div class="sub">DATABASE INSTALLER — XAMPP / MySQL</div>

  <?php foreach($sql_blocks as $i => $s): ?>
  <div class="step">
    <?php if(isset($errors[$i])): ?>
      <span class="err">✗</span> <?= htmlspecialchars(substr($s,0,65)) ?>...
    <?php else: ?>
      <span class="ok">✓</span> <?= htmlspecialchars(substr($s,0,65)) ?>...
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <?php if(empty($errors)): ?>
    <div style="margin-top:24px;color:#00ffcc;font-size:1.1rem;">✅ All <?= $success ?> steps completed successfully!</div>
  <?php else: ?>
    <div style="margin-top:24px;color:#ff003c;">⚠️ <?= count($errors) ?> error(s). Check MySQL is running.</div>
    <?php foreach($errors as $e): ?><div class="err" style="font-size:.75rem;margin-top:4px;"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
  <?php endif; ?>

  <div class="demo">
    <strong style="color:#ff6600;">🔑 DEMO CREDENTIALS</strong><br>
    Admin &nbsp;&nbsp;→ admin@neondynasty.com / admin123<br>
    Student → demo@student.com / demo123<br>
    Client &nbsp;→ client@demo.com / demo123
  </div>

  <a class="bigbtn" href="index.php">⚡ ENTER THE DYNASTY →</a>
</div>
</body>
</html>
