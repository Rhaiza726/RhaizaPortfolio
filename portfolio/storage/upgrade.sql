-- Back up the existing database before running this additive migration.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS portfolio_settings (
    profile_id INT PRIMARY KEY,
    headline VARCHAR(240) NOT NULL,
    roles TEXT NOT NULL,
    introduction TEXT NOT NULL,
    theme VARCHAR(10) NOT NULL DEFAULT 'system',
    show_email TINYINT NOT NULL DEFAULT 1,
    show_phone TINYINT NOT NULL DEFAULT 0,
    show_personal TINYINT NOT NULL DEFAULT 0,
    resume_filename VARCHAR(44) NULL,
    FOREIGN KEY (profile_id) REFERENCES profile(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS portfolio_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    kind VARCHAR(24) NOT NULL,
    title VARCHAR(255) NOT NULL,
    subtitle VARCHAR(500) NOT NULL DEFAULT '',
    period VARCHAR(255) NOT NULL DEFAULT '',
    details TEXT NULL,
    tags VARCHAR(500) NOT NULL DEFAULT '',
    url VARCHAR(500) NOT NULL DEFAULT '',
    image VARCHAR(500) NOT NULL DEFAULT '',
    position INT NOT NULL DEFAULT 0,
    INDEX (profile_id, kind, position),
    FOREIGN KEY (profile_id) REFERENCES profile(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS portfolio_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS portfolio_migrations (
    id VARCHAR(60) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

START TRANSACTION;
INSERT IGNORE INTO portfolio_migrations VALUES ('portfolio-redesign-v1');
SET @portfolio_seed = ROW_COUNT();
INSERT INTO portfolio_settings (profile_id, headline, roles, introduction)
SELECT id, 'IT Student | Real Estate Virtual Assistant | Administrative & Technical Support Professional',
    'Real Estate Virtual Assistant|Administrative & Technical Support|IT Student',
    'I’m a technology-driven, detail-oriented professional with experience in real estate administration, virtual assistance, customer service, dispatching, and software development. I combine technical knowledge, organizational skills, and creative problem-solving to deliver efficient and reliable solutions.'
FROM profile WHERE id = 1 AND @portfolio_seed = 1;
INSERT INTO portfolio_content (profile_id, kind, title, subtitle, details, tags, position)
SELECT profile.id, seed.kind, seed.title, seed.subtitle, seed.details, seed.tags, seed.position
FROM profile CROSS JOIN (
    SELECT 'experience' AS kind, 'Administrative Assistant & Dispatching VA' AS title, 'The SELLING Team, Keller Williams Realty' AS subtitle, 'CRM management and database organization
Listing close-out processes
Team communications and announcements
Administrative and operational support
Workflow automation and documentation
Digital content creation' AS details, '' AS tags, 0 AS position
    UNION ALL
    SELECT 'experience', 'Real Estate Administrative Assistant', 'The Scurlock Group', 'Showing and inspection coordination
Photography scheduling
Lead inquiry management
Real estate administrative support
Task and workflow management', '', 10
    UNION ALL
    SELECT 'experience', 'Real Estate Virtual Assistant', 'KW NJ Metro Group', 'CRM and contact management
Property showing coordination
Listing and rental administration
Client communication
Lead generation support', '', 20
    UNION ALL
    SELECT 'experience', 'Additional Professional Experience', '', 'BPO customer service
Roadside assistance dispatching
Quality assurance
Event organization
Video editing and digital content creation', '', 30
    UNION ALL
    SELECT 'skills', 'Programming and Development', 'PHP, HTML5, CSS3, JavaScript, Python, SQL, Laravel, React, Django, Kotlin', '', '', 40
    UNION ALL
    SELECT 'skills', 'Database and Development Tools', 'MySQL, Git and GitHub, Visual Studio Code, XAMPP, Apache, Linux and WSL, Postman', '', '', 50
    UNION ALL
    SELECT 'skills', 'Real Estate and Administrative Tools', 'KW Command, Dotloop, Lofty, ShowingTime, Zillow Rental Manager, Evernote, Asana, ClickUp, Slack, 0toClose', '', '', 60
    UNION ALL
    SELECT 'skills', 'Creative and Productivity Tools', 'Canva, CapCut, Zapier, NotebookLM, ChatGPT, Microsoft Office, Google Workspace', '', '', 70
    UNION ALL
    SELECT 'skills', 'Professional Skills', 'Communication, Customer service, Time management, Problem-solving, Attention to detail, Adaptability, Team collaboration, Administrative coordination', '', '', 80
    UNION ALL
    SELECT 'projects', 'CropDirect', 'Farm Financial Intelligence & True-Profit Buyer Matchmaker', 'An agricultural management and marketplace system designed to support farm operations, financial monitoring, inventory management, and buyer-seller matching.', 'Laravel, React, MySQL', 90
    UNION ALL
    SELECT 'projects', 'IT Help Desk Ticketing System', '', 'A web-based support ticket management system featuring role-based access, ticket tracking, administrative tools, and knowledge base management.', 'PHP, MySQL, Apache, Linux', 100
    UNION ALL
    SELECT 'projects', 'Melbourne Housing Price Prediction', '', 'A data science project that analyzes housing data and uses machine learning to predict property prices through a web application.', 'Python, Django, Machine Learning', 110
    UNION ALL
    SELECT 'projects', 'Dynamic Personal Portfolio', '', 'A database-driven résumé and portfolio site with an administrative dashboard for managing professional information.', 'PHP, MySQL, HTML, CSS, JavaScript', 120
) AS seed WHERE profile.id = 1 AND @portfolio_seed = 1;
COMMIT;

ALTER TABLE portfolio_settings ADD COLUMN IF NOT EXISTS about_summary TEXT NULL;
START TRANSACTION;
INSERT IGNORE INTO portfolio_migrations VALUES ('portfolio-about-summary-v1');
SET @portfolio_about_seed = ROW_COUNT();
UPDATE portfolio_settings
SET about_summary = 'My information technology background informs how I approach software and web development, real estate virtual assistance, and administrative support. Across customer service and dispatching, I’ve coordinated people, tasks, and information to keep operations moving. I bring clear communication and collaboration to team projects, and use creativity and adaptability to improve processes and automate repetitive work.'
WHERE profile_id = 1 AND @portfolio_about_seed = 1 AND about_summary IS NULL;
COMMIT;
