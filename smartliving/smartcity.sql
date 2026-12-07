-- Smart City Database Schema (MySQL / phpMyAdmin)
CREATE DATABASE IF NOT EXISTS `smartcity_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `smartcity_db`;

-- --------------------------------------------------------
-- Shared Module: User Entity
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    `phone` VARCHAR(30) DEFAULT NULL,
    `avatar_color` VARCHAR(20) DEFAULT '#0284c7',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Module 1: Urban Reporting (IncidentCategory + Incident)
-- Join: Incident.category_id = IncidentCategory.id
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `incident_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NOT NULL,
    `icon` VARCHAR(60) DEFAULT 'fa-city',
    `severity_level` ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `incidents` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT NOT NULL,
    `location` VARCHAR(200) NOT NULL,
    `latitude` DECIMAL(10, 7) DEFAULT 36.8065000,
    `longitude` DECIMAL(10, 7) DEFAULT 10.1815000,
    `status` ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') DEFAULT 'Pending',
    `priority` ENUM('Low', 'Normal', 'High', 'Urgent') DEFAULT 'Normal',
    `category_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_incident_category` FOREIGN KEY (`category_id`) REFERENCES `incident_categories`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_incident_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Module 3: Forum (Post + Comment)
-- Join: Comment.post_id = Post.id
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `posts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL,
    `content` TEXT NOT NULL,
    `topic` VARCHAR(80) NOT NULL DEFAULT 'Smart Mobility',
    `tags` VARCHAR(200) DEFAULT 'SmartCity,Eco,Innovation',
    `likes_count` INT DEFAULT 0,
    `views_count` INT DEFAULT 0,
    `status` ENUM('Published', 'Pinned', 'Archived') DEFAULT 'Published',
    `user_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_post_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `comments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `post_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `content` TEXT NOT NULL,
    `is_solution` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_comment_post` FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comment_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Module 6: Donations (Campaign + Donation)
-- Join: Donation.campaign_id = Campaign.id
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaigns` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT NOT NULL,
    `target_amount` DECIMAL(12, 2) NOT NULL,
    `collected_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM('Active', 'Completed', 'Paused') DEFAULT 'Active',
    `category_badge` VARCHAR(80) DEFAULT 'Green Energy',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `donations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `amount` DECIMAL(12, 2) NOT NULL,
    `payment_method` ENUM('Credit Card', 'EcoWallet', 'Bank Transfer', 'Crypto Green') DEFAULT 'Credit Card',
    `message` VARCHAR(255) DEFAULT NULL,
    `is_anonymous` TINYINT(1) DEFAULT 0,
    `status` ENUM('Verified', 'Pending', 'Refunded') DEFAULT 'Verified',
    `donation_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_donation_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_donation_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Seed Data
-- --------------------------------------------------------
INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `phone`, `avatar_color`) VALUES
(1, 'Yassine Ben Ali (Admin)', 'admin@smartcity.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+216 22 100 200', '#0284c7'),
(2, 'Amira Mansouri', 'amira@smartcity.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '+216 55 300 400', '#10b981'),
(3, 'Karim Trabelsi', 'karim@smartcity.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '+216 98 765 432', '#0d9488'),
(4, 'Salma Gharbi', 'salma@smartcity.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '+216 20 111 333', '#0369a1')
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);

INSERT INTO `incident_categories` (`id`, `name`, `description`, `icon`, `severity_level`) VALUES
(1, 'Smart Street Lighting', 'Solar LED malfunctions, broken smart grid poles, or sensor outages.', 'fa-lightbulb', 'Medium'),
(2, 'Waste & Eco-Bins', 'Overflowing IoT smart waste containers or recycling station damage.', 'fa-recycle', 'High'),
(3, 'Road & Mobility Sensors', 'Potholes, EV charging station faults, or traffic signal failures.', 'fa-road', 'Critical'),
(4, 'Water & Green Irrigation', 'Smart park irrigation leaks or water quality sensor alerts.', 'fa-droplet', 'High')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `incidents` (`id`, `title`, `description`, `location`, `latitude`, `longitude`, `status`, `priority`, `category_id`, `user_id`) VALUES
(1, 'Solar Streetlight Array Offline', '5 consecutive smart solar LED poles are dark near Avenue Habib Bourguiba Bike Lane.', 'Zone A - Central Eco-Boulevard', 36.8008, 10.1800, 'In Progress', 'High', 1, 2),
(2, 'IoT Smart Bin #42 Full Sensor Stuck', 'Compactor sensor shows 100% full and lid locked even after morning collection.', 'Green Park North Entrance', 36.8189, 10.1658, 'Pending', 'Normal', 2, 3),
(3, 'EV Fast Charger Port B Fault', 'Type-2 connector shows ground fault code E-09 on screen.', 'Smart Mobility Hub - Station 3', 36.8425, 10.2015, 'Resolved', 'Urgent', 3, 2),
(4, 'Automated Drip Line Leak in Botanical Zone', 'Main valve sensor continues pumping water after soil moisture reached 85%.', 'Eco-District Sector 4', 36.7950, 10.1720, 'Pending', 'High', 4, 4)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `posts` (`id`, `title`, `content`, `topic`, `tags`, `likes_count`, `views_count`, `status`, `user_id`) VALUES
(1, 'Proposal: Solar Canopies Over All Public Bicycle Stations', 'By integrating bifacial solar panels above our city bike docks, we can power e-bike charging 100% off-grid while shading commuters during summer months.', 'Renewable Energy', 'Solar,Mobility,GreenBikes', 38, 215, 'Pinned', 2),
(2, 'Feedback on the New AI Traffic Light Timing on Main Avenue', 'Morning commute times dropped by 18% this week since the adaptive green-wave sensors went live! However, pedestrian crossing at 5th Street could use 5 extra seconds.', 'Smart Mobility', 'TrafficAI,Pedestrians,Sensors', 24, 142, 'Published', 3),
(3, 'Community Urban Rooftop Gardens: IoT Moisture Sensor Kit Guide', 'Here is a step-by-step guide on connecting your neighborhood rooftop garden to the municipal LoRaWAN weather network for free automated watering alerts.', 'Urban Agriculture', 'IoT,LoRaWAN,GreenRoofs', 45, 310, 'Published', 4)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `comments` (`id`, `post_id`, `user_id`, `content`, `is_solution`) VALUES
(1, 1, 3, 'Love this idea! If we add rainwater harvesting gutters to those canopies, we can also irrigate adjacent street trees.', 1),
(2, 1, 1, 'Municipal Engineering has reviewed this proposal and included 12 pilot stations in the Q3 Green Budget!', 0),
(3, 2, 4, 'Agreed on the 5th Street crossing! Elderly residents mentioned the countdown is slightly too fast.', 0),
(4, 3, 2, 'Just connected our building garden sensor using your guide. Worked on the first try!', 1)
ON DUPLICATE KEY UPDATE `content` = VALUES(`content`);

INSERT INTO `campaigns` (`id`, `title`, `description`, `target_amount`, `collected_amount`, `start_date`, `end_date`, `status`, `category_badge`) VALUES
(1, '1,000 Smart Air Quality & Tree Pods', 'Planting 1,000 mature carbon-capture trees paired with real-time PM2.5 air quality IoT monitors across school zones.', 25000.00, 18450.00, '2026-01-15', '2026-12-31', 'Active', 'Urban Forestry'),
(2, 'Solar Micro-Grid for Community Libraries', 'Installing 45kW rooftop solar arrays and battery storage so neighborhood study hubs stay open 24/7 with zero carbon footprint.', 40000.00, 31200.00, '2026-02-01', '2026-11-30', 'Active', 'Clean Energy'),
(3, 'Smart Wheelchair & Accessible Transit Ramps', 'Equipping 30 city bus stops with automated hydraulic ramps and audio-beacon guidance for visually impaired citizens.', 15000.00, 15000.00, '2026-01-01', '2026-09-01', 'Completed', 'Inclusive Mobility')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `donations` (`id`, `campaign_id`, `user_id`, `amount`, `payment_method`, `message`, `is_anonymous`, `status`) VALUES
(1, 1, 2, 250.00, 'EcoWallet', 'For cleaner air around North Primary School!', 0, 'Verified'),
(2, 1, 3, 500.00, 'Credit Card', 'Happy to support green smart city initiatives.', 0, 'Verified'),
(3, 2, 4, 1200.00, 'Bank Transfer', 'Renewable power for our youth libraries!', 0, 'Verified'),
(4, 3, 2, 300.00, 'EcoWallet', 'Accessibility is the heart of a true smart city.', 1, 'Verified')
ON DUPLICATE KEY UPDATE `amount` = VALUES(`amount`);
