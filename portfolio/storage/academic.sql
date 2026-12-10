-- Apply after upgrade.sql. Back up the database before running.
SET NAMES utf8mb4;

ALTER TABLE education
    ADD COLUMN IF NOT EXISTS academic_status VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS coursework TEXT NULL,
    ADD COLUMN IF NOT EXISTS achievements TEXT NULL;

ALTER TABLE portfolio_content
    ADD COLUMN IF NOT EXISTS context VARCHAR(20) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS collaboration VARCHAR(20) NOT NULL DEFAULT '';

START TRANSACTION;
INSERT IGNORE INTO portfolio_migrations VALUES ('portfolio-academic-v1');
SET @academic_seed = ROW_COUNT();

UPDATE portfolio_settings SET
    headline = 'Computer Science Student | Aspiring Software Developer | Tech Enthusiast',
    roles = 'Computer Science Student|Aspiring Software Developer|Tech Enthusiast',
    introduction = 'Hi! I’m a Computer Science student passionate about technology, software development, and creative problem-solving. I enjoy exploring new technologies, building meaningful applications, and continuously improving my technical and professional skills.',
    about_summary = 'I’m interested in software and web development, database management, data science, UI/UX design, and emerging technologies. I enjoy figuring out how things work, solving problems creatively, and learning through projects.'
WHERE profile_id = 1 AND @academic_seed = 1;

INSERT INTO education (profile_id, level, institution, academic_status, sort_order)
SELECT id, 'Bachelor of Science in Computer Science', 'Western Mindanao State University', 'Currently studying', -10
FROM profile
WHERE id = 1 AND @academic_seed = 1
  AND NOT EXISTS (SELECT 1 FROM education WHERE profile_id = 1 AND level = 'Bachelor of Science in Computer Science');

UPDATE portfolio_content SET context = 'additional'
WHERE profile_id = 1 AND kind = 'skills' AND context = '' AND @academic_seed = 1;

INSERT INTO portfolio_content (profile_id, kind, title, subtitle, context, position)
SELECT profile.id, seed.kind, seed.title, seed.subtitle, seed.context, seed.position
FROM profile CROSS JOIN (
    SELECT 'skills' AS kind, 'Programming Languages' AS title, 'Python, PHP, JavaScript, Kotlin, SQL, HTML and CSS' AS subtitle, 'academic' AS context, 10 AS position
    UNION ALL SELECT 'skills', 'Frameworks and Technologies', 'Laravel, React, Django, MySQL, ESP32', 'academic', 20
    UNION ALL SELECT 'skills', 'Development Tools', 'Git and GitHub, Visual Studio Code, XAMPP, Postman, Linux and WSL', 'academic', 30
    UNION ALL SELECT 'interests', 'Sports', '', '', 10
    UNION ALL SELECT 'interests', 'Anime', '', '', 20
    UNION ALL SELECT 'interests', 'Video editing', '', '', 30
    UNION ALL SELECT 'interests', 'Technology', '', '', 40
) AS seed
WHERE profile.id = 1 AND @academic_seed = 1;

UPDATE portfolio_content SET context = 'academic', details = CASE title
    WHEN 'CropDirect' THEN 'An agricultural management and marketplace system supporting farm operations, financial monitoring, and buyer-seller matching.'
    WHEN 'IT Help Desk Ticketing System' THEN 'A web-based ticketing system for managing technical support requests and tracking their resolution.'
    WHEN 'Melbourne Housing Price Prediction' THEN 'A data science and machine learning project for predicting housing prices using Python and Django.'
    WHEN 'Dynamic Personal Portfolio' THEN 'A PHP and MySQL website with an administrative dashboard for managing résumé information dynamically.'
    ELSE details END,
    title = CASE WHEN title = 'Dynamic Personal Portfolio' THEN 'Dynamic Résumé and Portfolio' ELSE title END
WHERE profile_id = 1 AND kind = 'projects' AND @academic_seed = 1
  AND title IN ('CropDirect', 'IT Help Desk Ticketing System', 'Melbourne Housing Price Prediction', 'Dynamic Personal Portfolio');

UPDATE portfolio_content SET image = 'assets/projects/portfolio.webp'
WHERE profile_id = 1 AND kind = 'projects' AND title = 'Dynamic Résumé and Portfolio'
  AND image = '' AND @academic_seed = 1;

UPDATE portfolio_content SET tags = CASE title
    WHEN 'Administrative Assistant & Dispatching VA' THEN 'Virtual assistance, Administrative support, Dispatching, Communication'
    WHEN 'Real Estate Administrative Assistant' THEN 'Real estate administration, Time management'
    WHEN 'Real Estate Virtual Assistant' THEN 'Virtual assistance, Communication'
    WHEN 'Additional Professional Experience' THEN 'Customer service, Dispatching'
    ELSE tags END
WHERE profile_id = 1 AND kind = 'experience' AND @academic_seed = 1 AND tags = '';

COMMIT;
