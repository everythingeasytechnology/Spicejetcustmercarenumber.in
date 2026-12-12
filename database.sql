-- cPanel/phpMyAdmin: select the database created in cPanel first,
-- then import this file. A domain name is not a valid cPanel database name.

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$j0kEurSa5Vdxw7CpB07cU.AqjZBj3PJZbtsxTCl7vEkOnIOEg6ghK')
ON DUPLICATE KEY UPDATE username = username;

CREATE TABLE IF NOT EXISTS applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_name VARCHAR(120) NOT NULL,
  contact VARCHAR(20) NOT NULL,
  dob DATE NOT NULL,
  job_role VARCHAR(120) NOT NULL,
  location VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  category VARCHAR(150) NOT NULL,
  reference_id VARCHAR(100) DEFAULT '',
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS site_settings (
  id TINYINT PRIMARY KEY,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NOT NULL,
  address TEXT NOT NULL
);

INSERT INTO site_settings (id, phone, email, address) VALUES
(1, '+91 70444 87792', 'support@spicejets.in', 'Level 1, Tower C, Global Business Park Mehrauli - Gurgaon Road, Gurugram, Haryana')
ON DUPLICATE KEY UPDATE id = id;

CREATE TABLE IF NOT EXISTS success_stories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reference_code VARCHAR(32) NOT NULL UNIQUE,
  candidate_name VARCHAR(120) NOT NULL,
  category ENUM('ground', 'cabin', 'ops') NOT NULL,
  job_role VARCHAR(120) NOT NULL,
  location VARCHAR(150) NOT NULL,
  training_date DATE NOT NULL,
  appointment_status VARCHAR(80) NOT NULL,
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  quote VARCHAR(1000) NOT NULL DEFAULT '',
  notice_url VARCHAR(2048) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS success_story_photos (
  story_id INT PRIMARY KEY,
  image MEDIUMBLOB NOT NULL,
  mime VARCHAR(20) NOT NULL,
  FOREIGN KEY (story_id) REFERENCES success_stories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS schema_migrations (
  migration VARCHAR(100) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Import the original public cards once. Reimports preserve edits and deletions.
START TRANSACTION;
INSERT IGNORE INTO schema_migrations (migration) VALUES ('seed_success_stories');
SET @seed_success_stories = ROW_COUNT();

INSERT INTO success_stories
  (id, reference_code, candidate_name, category, job_role, location, training_date, appointment_status, is_verified, quote)
SELECT id, reference_code, candidate_name, category, job_role, location, training_date, 'Offer Confirmed', 1, quote
FROM (
  SELECT 4 AS id, 'SJ-2026-7D64C' AS reference_code, 'Siddharth Sinha' AS candidate_name, 'ground' AS category,
    'Ground Staff / CSA' AS job_role, 'Kolkata' AS location, '2026-11-16' AS training_date,
    'Joining SpiceJet aviation induction was a life-changing milestone!' AS quote
  UNION ALL SELECT 3, 'SPJ-2026-ST06', 'Aleena Gomes', 'ops', 'Cadet Pilot', 'Bangalore', '2026-11-03',
    'A proud beginning to an exciting career in Indian aviation.'
  UNION ALL SELECT 2, 'SPJ-2026-ST05', 'Priti Vambhatnal', 'ground', 'Ground Staff', 'Kolkata', '2026-11-03',
    'Chhatrapati Shivaji Maharaj International Airport.'
  UNION ALL SELECT 1, 'SPJ-2026-CC12', 'Riya Sharma', 'cabin', 'Cabin Crew', 'New Delhi', '2026-10-21',
    'Ready to welcome every passenger with confidence and care.'
) AS original_stories
WHERE @seed_success_stories = 1;
COMMIT;

CREATE TABLE IF NOT EXISTS payment_settings (
  id TINYINT PRIMARY KEY,
  amount DECIMAL(10,2) NOT NULL,
  qr_image MEDIUMBLOB NOT NULL,
  qr_mime VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS public_photo (
  id TINYINT PRIMARY KEY,
  image MEDIUMBLOB NOT NULL,
  mime VARCHAR(20) NOT NULL,
  id_number VARCHAR(32) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS flight_api_settings (
  id TINYINT PRIMARY KEY,
  rapidapi_key VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking_test_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_token CHAR(32) NOT NULL UNIQUE,
  sample_profile TINYINT UNSIGNED NOT NULL,
  origin CHAR(3) NOT NULL,
  destination CHAR(3) NOT NULL,
  departure_date DATE DEFAULT NULL,
  return_date DATE DEFAULT NULL,
  adults TINYINT UNSIGNED NOT NULL,
  children TINYINT UNSIGNED NOT NULL,
  estimated_fare_inr DECIMAL(12,2) DEFAULT NULL,
  preferences JSON NOT NULL,
  contact_email VARCHAR(254) DEFAULT NULL,
  contact_country_code VARCHAR(5) DEFAULT NULL,
  contact_mobile VARCHAR(15) DEFAULT NULL,
  passenger_details JSON DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
