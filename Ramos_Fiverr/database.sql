CREATE DATABASE `fiverr_clone`;
USE `fiverr_clone`;

-- Clients
CREATE TABLE `clients` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categories (must come first as it's referenced by subcategories and proposals)
CREATE TABLE `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Subcategories (depends on categories)
CREATE TABLE `subcategories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY `uniq_subcategory` (`category_id`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Proposals (depends on categories and subcategories)
CREATE TABLE `proposals` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `freelancer_name` VARCHAR(100) NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `subcategory_id` INT UNSIGNED NOT NULL,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`subcategory_id`) REFERENCES `subcategories`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Offers (depends on proposals and clients)
CREATE TABLE `offers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `proposal_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) UNSIGNED NOT NULL,
  `message` TEXT,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_offer` (`proposal_id`, `client_id`),
  INDEX `idx_offer_proposal` (`proposal_id`),
  INDEX `idx_offer_client` (`client_id`),
  CONSTRAINT `fk_offers_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposals`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_offers_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User roles
CREATE TABLE `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Users (depends on roles)
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default roles
INSERT INTO `roles` (`name`) VALUES 
  ('fiverr_administrator'), 
  ('freelancer'), 
  ('client')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Insert default admin user (username: admin, password: admin123)
INSERT INTO `users` (`username`, `password_hash`, `role_id`)
SELECT 'admin', '$2y$10$u1qQjzj0kI9qQ5n8X7N8gOZ8xwG1wI7m3QK1wQh1yK1h3K1wQh1yK', id 
FROM roles 
WHERE name = 'fiverr_administrator'
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

-- Insert sample clients
INSERT INTO `clients` (`name`) VALUES 
  ('Acme Corp'), 
  ('Globex LLC')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Insert sample categories and subcategories
INSERT INTO `categories` (`name`) VALUES 
  ('Web Development'),
  ('Mobile Development'),
  ('Design')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Insert sample subcategories
INSERT INTO `subcategories` (`category_id`, `name`) VALUES
  (1, 'Frontend Development'),
  (1, 'Backend Development'),
  (1, 'Full Stack'),
  (2, 'iOS Development'),
  (2, 'Android Development'),
  (3, 'UI/UX Design'),
  (3, 'Graphic Design')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Insert sample proposals
INSERT INTO `proposals` (`title`, `description`, `freelancer_name`, `category_id`, `subcategory_id`) VALUES
  ('Build a Marketing Website', 'I will build a modern responsive marketing website.', 'Jane Freelancer', 1, 1),
  ('Mobile App UI/UX Design', 'I will design a sleek UI/UX for your mobile app.', 'John Designer', 3, 6)
ON DUPLICATE KEY UPDATE 
  `title` = VALUES(`title`), 
  `description` = VALUES(`description`), 
  `freelancer_name` = VALUES(`freelancer_name`),
  `category_id` = VALUES(`category_id`),
  `subcategory_id` = VALUES(`subcategory_id`);