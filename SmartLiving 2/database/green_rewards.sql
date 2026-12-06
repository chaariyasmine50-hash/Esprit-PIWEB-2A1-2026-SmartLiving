-- Green Rewards module: Pack 1 --- * Reward
-- Run it on an existing smartliving database (phpMyAdmin > smartliving > SQL).
-- It replaces the old reward / redemption tables.

USE smartliving;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS redemption, reward, pack;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS pack (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  level INT NOT NULL UNIQUE,
  color VARCHAR(7) NOT NULL DEFAULT '#16A34A',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reward (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  required_points INT NOT NULL,
  icon VARCHAR(30) NOT NULL DEFAULT 'gift',
  pack_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pack_points (pack_id, required_points),
  FOREIGN KEY (pack_id) REFERENCES pack(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO pack (name, description, level, color) VALUES
('Green Starter', 'Your first steps as a green citizen. Report problems and join events to unlock these rewards.', 1, '#16A34A'),
('Eco Citizen', 'You are now an active member of the community. Bigger rewards are waiting for you.', 2, '#0F766E'),
('City Champion', 'Only the most committed citizens reach this pack. Make your city proud!', 3, '#B45309');

INSERT INTO reward (name, description, required_points, icon, pack_id) VALUES
('Green badge on your profile', 'A green badge shows everyone that you care about your city.', 20, 'star', 1),
('Free coffee at a partner cafe', 'One free coffee in a partner cafe of the municipality.', 50, 'gift', 1),
('Reusable water bottle', 'A Smart Living water bottle to say goodbye to plastic.', 100, 'leaf', 1),
('One-day public transport pass', 'Travel for free on buses and the metro for one day.', 150, 'tag', 2),
('10 DT voucher at a local organic shop', 'Spend it on local and organic products.', 200, 'gift', 2),
('A tree planted in your name', 'The municipality plants a tree in a city park with your name on it.', 250, 'leaf', 2),
('Free entry to the city museum', 'One free visit for you and a friend.', 350, 'star', 3),
('Weekend bike rental', 'Discover the city by bike for a whole weekend.', 450, 'tag', 3),
('Champion certificate from the mayor', 'An official certificate and a meeting with the municipal council.', 600, 'heart', 3);

-- Two demo citizens for the leaderboard (password: User@1234)
INSERT IGNORE INTO users (username, first_name, last_name, email, password, role, status, points) VALUES
('sami_b', 'Sami', 'Belhaj', 'sami@smartliving.tn', '$2y$10$XFB4hpKKzq3jtJ0YiwJg/u2WITuXUIZn0VWY4/rlpSHAeC2z/GuAm', 'user', 'active', 340),
('nour_k', 'Nour', 'Karoui', 'nour@smartliving.tn', '$2y$10$XFB4hpKKzq3jtJ0YiwJg/u2WITuXUIZn0VWY4/rlpSHAeC2z/GuAm', 'user', 'active', 75);
