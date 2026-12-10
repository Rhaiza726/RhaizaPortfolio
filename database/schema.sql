-- Import into an empty, selected MySQL or MariaDB database.
-- Application data, login credentials and messages are supplied separately.
CREATE TABLE profile (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  tagline VARCHAR(200) DEFAULT NULL,
  about_me TEXT DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  career_objective TEXT DEFAULT NULL,
  date_of_birth DATE DEFAULT NULL,
  gender VARCHAR(20) DEFAULT NULL,
  place_of_birth VARCHAR(150) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  github_url VARCHAR(255) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  photo_url VARCHAR(500) DEFAULT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE admin_users (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE education (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id INT NOT NULL,
  level VARCHAR(100) NOT NULL,
  institution VARCHAR(200) NOT NULL,
  year_start YEAR DEFAULT NULL,
  year_end YEAR DEFAULT NULL,
  sort_order INT DEFAULT 0,
  academic_status VARCHAR(100) NOT NULL DEFAULT '',
  coursework TEXT DEFAULT NULL,
  achievements TEXT DEFAULT NULL,
  KEY idx_education_profile_sort (profile_id, sort_order),
  FOREIGN KEY (profile_id) REFERENCES profile (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE portfolio_content (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id INT NOT NULL,
  kind VARCHAR(24) NOT NULL,
  title VARCHAR(255) NOT NULL,
  subtitle VARCHAR(500) NOT NULL DEFAULT '',
  period VARCHAR(255) NOT NULL DEFAULT '',
  details TEXT DEFAULT NULL,
  tags VARCHAR(500) NOT NULL DEFAULT '',
  url VARCHAR(500) NOT NULL DEFAULT '',
  image VARCHAR(500) NOT NULL DEFAULT '',
  position INT NOT NULL DEFAULT 0,
  context VARCHAR(20) NOT NULL DEFAULT '',
  collaboration VARCHAR(20) NOT NULL DEFAULT '',
  KEY idx_portfolio_content (profile_id, kind, position),
  FOREIGN KEY (profile_id) REFERENCES profile (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE portfolio_messages (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sender VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE portfolio_settings (
  profile_id INT NOT NULL PRIMARY KEY,
  headline VARCHAR(240) NOT NULL,
  roles TEXT NOT NULL,
  introduction TEXT NOT NULL,
  theme VARCHAR(10) NOT NULL DEFAULT 'system',
  show_email TINYINT NOT NULL DEFAULT 1,
  show_phone TINYINT NOT NULL DEFAULT 0,
  show_personal TINYINT NOT NULL DEFAULT 0,
  resume_filename VARCHAR(44) DEFAULT NULL,
  about_summary TEXT DEFAULT NULL,
  FOREIGN KEY (profile_id) REFERENCES profile (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE portfolio_migrations (
  id VARCHAR(60) NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
