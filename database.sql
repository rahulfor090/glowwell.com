-- Glowwell Database Schema & Seed Data

CREATE DATABASE IF NOT EXISTS `glowwell` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `glowwell`;

-- Admin users (admin panel login)
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('superadmin','editor') DEFAULT 'editor',
  login_attempts INT DEFAULT 0,
  lockout_until DATETIME NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Site-wide settings (key/value)
CREATE TABLE IF NOT EXISTS settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT NULL
) ENGINE=InnoDB;

-- Static pages
CREATE TABLE IF NOT EXISTS pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  hero_image VARCHAR(255) NULL,
  content LONGTEXT NULL,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  status ENUM('published','draft') DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Practice areas
CREATE TABLE IF NOT EXISTS practices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  short_description TEXT NULL,
  hero_image VARCHAR(255) NULL,
  intro TEXT NULL,
  awards_content LONGTEXT NULL,
  cta_title VARCHAR(255) NULL,
  cta_text TEXT NULL,
  cta_btn_label VARCHAR(100) NULL,
  cta_btn_link VARCHAR(255) NULL,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  is_featured TINYINT(1) DEFAULT 0,
  sort_order INT DEFAULT 0,
  status ENUM('published','draft') DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Repeatable sub-service sections per practice
CREATE TABLE IF NOT EXISTS practice_sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  practice_id INT NOT NULL,
  heading VARCHAR(255) NOT NULL,
  content LONGTEXT NULL,
  sort_order INT DEFAULT 0,
  FOREIGN KEY (practice_id) REFERENCES practices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Industries
CREATE TABLE IF NOT EXISTS industries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  hero_image VARCHAR(255) NULL,
  short_description TEXT NULL,
  content LONGTEXT NULL,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  is_featured TINYINT(1) DEFAULT 0,
  sort_order INT DEFAULT 0,
  status ENUM('published','draft') DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Attorneys / team members
CREATE TABLE IF NOT EXISTS attorneys (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  designation VARCHAR(255) NULL,
  photo VARCHAR(255) NULL,
  bio LONGTEXT NULL,
  awards LONGTEXT NULL,
  landmark_cases LONGTEXT NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(50) NULL,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  sort_order INT DEFAULT 0,
  status ENUM('published','draft') DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Many-to-many: attorneys <-> practices
CREATE TABLE IF NOT EXISTS attorney_practice (
  attorney_id INT NOT NULL,
  practice_id INT NOT NULL,
  PRIMARY KEY (attorney_id, practice_id),
  FOREIGN KEY (attorney_id) REFERENCES attorneys(id) ON DELETE CASCADE,
  FOREIGN KEY (practice_id) REFERENCES practices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- News & Insights articles
CREATE TABLE IF NOT EXISTS news (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  category VARCHAR(100) NULL,
  is_featured TINYINT(1) DEFAULT 0,
  cover_image VARCHAR(255) NULL,
  excerpt TEXT NULL,
  content LONGTEXT NULL,
  author_name VARCHAR(255) NULL,
  author_attorney_id INT NULL,
  source_name VARCHAR(255) NULL,
  source_url VARCHAR(500) NULL,
  published_date DATE NULL,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  status ENUM('published','draft') DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (author_attorney_id) REFERENCES attorneys(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Awards & recognitions
CREATE TABLE IF NOT EXISTS awards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  year VARCHAR(20) NULL,
  image VARCHAR(255) NULL,
  description TEXT NULL,
  sort_order INT DEFAULT 0,
  status ENUM('published','draft') DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Offices (contact page)
CREATE TABLE IF NOT EXISTS offices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  city VARCHAR(100) NOT NULL,
  address TEXT NULL,
  phone VARCHAR(100) NULL,
  email VARCHAR(190) NULL,
  image VARCHAR(255) NULL,
  map_embed VARCHAR(500) NULL,
  sort_order INT DEFAULT 0,
  status ENUM('published','draft') DEFAULT 'published'
) ENGINE=InnoDB;

-- Careers / job openings
CREATE TABLE IF NOT EXISTS careers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  job_type VARCHAR(50) NULL,
  location VARCHAR(150) NULL,
  description LONGTEXT NULL,
  posted_date DATE NULL,
  status ENUM('published','draft') DEFAULT 'published',
  sort_order INT DEFAULT 0
) ENGINE=InnoDB;

-- Job applications
CREATE TABLE IF NOT EXISTS job_applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  career_id INT NULL,
  name VARCHAR(190) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(50) NULL,
  resume_path VARCHAR(255) NULL,
  cover_note TEXT NULL,
  applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (career_id) REFERENCES careers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Contact form messages
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(50) NULL,
  subject VARCHAR(255) NULL,
  office VARCHAR(100) NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Navigation menus
CREATE TABLE IF NOT EXISTS menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(100) NOT NULL,
  link_type ENUM('page','practice','industry','news','custom') DEFAULT 'custom',
  page_id INT NULL,
  custom_url VARCHAR(500) NULL,
  parent_id INT NULL DEFAULT 0,
  sort_order INT DEFAULT 0,
  menu_group ENUM('header', 'footer') DEFAULT 'header',
  FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Media library
CREATE TABLE IF NOT EXISTS media (
  id INT AUTO_INCREMENT PRIMARY KEY,
  filename VARCHAR(255) NOT NULL,
  filepath VARCHAR(500) NOT NULL,
  alt_text VARCHAR(255) NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ==========================================
-- SEED DATA
-- ==========================================

-- Default admin user: admin / admin123
INSERT INTO admins (username, email, password_hash, role) VALUES 
('admin', 'admin@glowwell.com', '$2y$12$SiWDBIvxARMe6LLZ1zegt.ndf7qTlQUh2YUj/gfRKrQPvaINHJIb6', 'superadmin');

-- Default Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'Glowwell'),
('tagline', 'Excellence. Integrity. Innovation.'),
('logo', ''),
('favicon', ''),
('contact_address', '100 Premium Plaza, Suite 500, New York, NY 10001'),
('contact_phone', '+1 (555) 123-4567'),
('contact_email', 'info@glowwell.com'),
('footer_about', 'Glowwell is a premium professional services firm committed to delivering stellar results with uncompromising integrity.'),
('copyright', '© 2026 Glowwell. All rights reserved.'),
('facebook', 'https://facebook.com/glowwell'),
('twitter', 'https://twitter.com/glowwell'),
('linkedin', 'https://linkedin.com/company/glowwell'),
('instagram', 'https://instagram.com/glowwell'),
('youtube', 'https://youtube.com/glowwell'),
('hero_slides', '[{"title":"Stellar Legal Protection","subtitle":"Providing premier corporate defense and advisory services globally.","btn_label":"Our Practices","btn_link":"practices.php","image":""},{"title":"Pioneering Innovation","subtitle":"Guiding high-growth startups and tech giants through complex landscapes.","btn_label":"Contact Us","btn_link":"contact.php","image":""}]'),
('stats', '[{"number":"25+","label":"Years of Trust"},{"number":"150+","label":"Attorneys Worldwide"},{"number":"98%","label":"Success Rate"},{"number":"5000+","label":"Satisfied Clients"}]'),
('cta_title', 'Ready to discuss your challenges?'),
('cta_text', 'Contact our experts today for a confidential consultation tailored to your needs.'),
('cta_btn_label', 'Get in Touch'),
('cta_btn_link', 'contact.php');

-- Sample Pages
INSERT INTO pages (slug, title, hero_image, content, meta_title, meta_description, status) VALUES
('about-us', 'About Us', '', '<p>Founded in 2001, Glowwell has grown into a leading international professional services and advisory firm. We cater to businesses across multiple industries, including Artificial Intelligence, Healthcare, and Finance.</p><h3>Our Mission</h3><p>To deliver top-tier, reliable strategic solutions designed to accelerate growth while maintaining compliance and mitigating operational risks.</p>', 'About Us | Glowwell', 'Learn about Glowwell history, mission, and team.', 'published'),
('disclaimer-privacy-policy', 'Disclaimer & Privacy Policy', '', '<h2>Disclaimer</h2><p>The information on this website is for general informational purposes only and does not constitute legal or professional advice.</p><h2>Privacy Policy</h2><p>We respect your privacy. Any personal information submitted through our contact forms is handled with strict confidentiality and never sold to third parties.</p>', 'Privacy Policy & Disclaimer | Glowwell', 'Official disclaimer and privacy policy documentation for Glowwell.', 'published');

-- Sample Practices
INSERT INTO practices (slug, title, short_description, hero_image, intro, awards_content, cta_title, cta_text, cta_btn_label, cta_btn_link, meta_title, meta_description, is_featured, sort_order, status) VALUES
('patents', 'Patent Law & Prosecution', 'Protecting your intellectual property through robust patent drafting, prosecution, and enforcement.', '', 'Innovation requires protection. Our team works with leading innovators to draft and secure patents across tech and bio sectors.', '<h3>Rankings</h3><p>Ranked Tier 1 in Intellectual Property Law by IP Today (2024–2026).</p>', 'Need IP protection?', 'Contact our patent team to discuss your innovation today.', 'Consult an IP Specialist', 'contact.php', 'Patent Law & Prosecution | Glowwell', 'Top-tier patent prosecution, advisory, and litigation services.', 1, 1, 'published'),
('corporate-mergers', 'Corporate & Mergers', 'Leading cross-border acquisitions, corporate restructuring, and transaction advisory.', '', 'In an evolving global marketplace, corporate transactions require rigorous execution and deep foresight.', '<h3>Rankings</h3><p>Recognized as a leading Corporate M&A team by LegalAdvisors International.</p>', 'Planning an M&A Transaction?', 'Reach out to our lead transaction advisors.', 'Contact M&A Team', 'contact.php', 'Corporate & Mergers | Glowwell', 'Professional transactional and M&A advisory.', 1, 2, 'published');

-- Sample Practice Sections (repeatable sub-services)
INSERT INTO practice_sections (practice_id, heading, content, sort_order) VALUES
(1, 'Patent Prosecution', '<p>Securing utility and design patents globally with direct representation before major patent offices.</p>', 1),
(1, 'Patent Litigation & Disputes', '<p>Enforcing IP rights and defending against infringement allegations in federal courts and appeal boards.</p>', 2),
(2, 'Mergers & Acquisitions', '<p>Structuring complex asset purchases, equity buyout structures, and joint venture alliances.</p>', 1);

-- Sample Industries
INSERT INTO industries (slug, title, hero_image, short_description, content, meta_title, meta_description, is_featured, sort_order, status) VALUES
('artificial-intelligence', 'Artificial Intelligence & Robotics', '', 'Navigating regulatory compliance, copyright fair use, and safety guidelines for advanced systems.', '<p>Glowwell represents generative AI platforms, robotics builders, and model creators. We assist in licensing negotiations, data acquisition governance, and compliance with emerging AI regulations.</p>', 'AI & Robotics Sector | Glowwell', 'Advisory for artificial intelligence and automation firms.', 1, 1, 'published'),
('biotechnology', 'Biotechnology & Life Sciences', '', 'Helping pharma developers and genetic labs register IP, run clinical trial agreements, and launch globally.', '<p>Our experts advise life sciences companies from early-stage research agreements through drug development, patent clearances, and global distribution licensing.</p>', 'Biotech & Life Sciences Industry | Glowwell', 'Advisory services for biotech and healthcare developers.', 0, 2, 'published');

-- Sample Attorneys
INSERT INTO attorneys (slug, name, designation, photo, bio, awards, landmark_cases, email, phone, meta_title, meta_description, sort_order, status) VALUES
('pravin-anand', 'Pravin Anand', 'Senior IP Counsel', '', '<p>Pravin is a veteran IP attorney with over 20 years of experience litigating milestone patent disputes in high-technology fields.</p>', '<p>• IP Litigator of the Year (2025)<br>• Recognized in Legal 500 for IP Prosecution</p>', '<p>• <i>TechCorp v. SystemSystems</i>: Secured $150M infringement verdict.<br>• <i>BioVax Inc.</i>: Defended key vaccine patents against global challenges.</p>', 'pravin@glowwell.com', '+1 (555) 123-9876', 'Pravin Anand - Senior IP Counsel | Glowwell', 'Attorney profile of Pravin Anand, specializing in Patent Litigation and IP.', 1, 'published'),
('sarah-jenkins', 'Sarah Jenkins', 'Corporate Partner', '', '<p>Sarah advises Fortune 500 enterprises on complex cross-border merges, corporate governance, and venture capital financing.</p>', '<p>• Top 40 Under 40 Corporate Advisor (2024)</p>', '<p>• Advised <i>Apex Platforms</i> on its $2.1B acquisition of <i>NetSphere</i>.</p>', 'sarah.j@glowwell.com', '+1 (555) 123-9877', 'Sarah Jenkins - Corporate Partner | Glowwell', 'Attorney profile of Sarah Jenkins, corporate merger specialist.', 2, 'published');

-- Many-to-many link (Attorneys <-> Practices)
INSERT INTO attorney_practice (attorney_id, practice_id) VALUES
(1, 1), -- Pravin -> Patents
(2, 2); -- Sarah -> Corporate

-- Sample News
INSERT INTO news (slug, title, category, is_featured, cover_image, excerpt, content, author_name, author_attorney_id, source_name, source_url, published_date, meta_title, meta_description, status) VALUES
('new-trends-ai-copyright', 'New Trends in AI and Copyright Law', 'Insights', 1, '', 'An in-depth review of recent legal rulings surrounding machine learning training data and fair use claims.', '<p>As generative AI models scale, courts globally are grappling with copyright infringement challenges. Companies using scrapers or datasets must analyze compliance under licensing guidelines to mitigate risk.</p>', 'Pravin Anand', 1, 'Glowwell Insights', '', '2026-08-15', 'AI and Copyright Law Trends | Glowwell', 'Analysis of copyright rulings in generative model training.', 'published'),
('securing-venture-capital', 'Securing Venture Capital: Key Clauses for Startups', 'Guides', 0, '', 'What founders need to watch for during Series A term sheet negotiations, from liquidation preferences to board control.', '<p>Venture rounds require balancing rapid liquidity and voting structures. Understanding anti-dilution provisions, liquidation multipliers, and drag-along rights is key to preserving founder value.</p>', 'Sarah Jenkins', 2, 'Financial Daily', 'https://example.com/financial-daily', '2026-08-20', 'VC Term Sheets Checklist | Glowwell', 'A founder guide to Series A venture capital term sheets.', 'published');

-- Sample Awards
INSERT INTO awards (title, year, image, description, sort_order, status) VALUES
('Top Corporate Law Firm', '2026', '', 'Recognized by the Law Alliance for outstanding deal volume and execution quality.', 1, 'published'),
('IP Firm of the Decade', '2025', '', 'Awarded by IP World Congress for continuous excellence in patent litigation and defense.', 2, 'published');

-- Sample Offices
INSERT INTO offices (city, address, phone, email, image, map_embed, sort_order, status) VALUES
('New York', '100 Premium Plaza, Suite 500, New York, NY 10001', '+1 (555) 123-4567', 'ny@glowwell.com', '', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3022.4284568853757!2d-73.98755038459388!3d40.75482397932757!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c259a9b3117469%3A0xd134e199a405a163!2sTimes%20Square!5e0!3m2!1sen!2sus!4v1620000000000!5m2!1sen!2sus', 1, 'published'),
('San Francisco', '500 Tech Parkway, Suite 10, San Francisco, CA 94107', '+1 (555) 123-4568', 'sf@glowwell.com', '', '', 2, 'published');

-- Sample Careers
INSERT INTO careers (title, job_type, location, description, posted_date, status, sort_order) VALUES
('Intellectual Property Associate', 'Full-time', 'New York, NY', '<h3>Responsibilities</h3><p>Drafting patent claims, prosecuting applications with USPTO, performing IP clearances.</p><h3>Requirements</h3><p>3+ years experience, member of patent bar.</p>', '2026-08-01', 'published', 1),
('Corporate M&A Legal Intern', 'Internship', 'San Francisco, CA', '<h3>Overview</h3><p>Support deal teams in due diligence reviews and transaction document drafting.</p>', '2026-08-10', 'published', 2);

-- Sample Menu Items
INSERT INTO menu_items (label, link_type, page_id, custom_url, parent_id, sort_order, menu_group) VALUES
('Home', 'custom', NULL, 'index.php', 0, 1, 'header'),
('About Us', 'page', 1, NULL, 0, 2, 'header'),
('Practices', 'custom', NULL, 'practices.php', 0, 3, 'header'),
('Industries', 'custom', NULL, 'industries.php', 0, 4, 'header'),
('Our Team', 'custom', NULL, 'team.php', 0, 5, 'header'),
('News & Insights', 'custom', NULL, 'news.php', 0, 6, 'header'),
('Awards', 'custom', NULL, 'awards.php', 0, 7, 'header'),
('Careers', 'custom', NULL, 'careers.php', 0, 8, 'header'),
('Contact', 'custom', NULL, 'contact.php', 0, 9, 'header'),
-- Footer Menus
('Disclaimer & Privacy', 'page', 2, NULL, 0, 1, 'footer'),
('Contact Us', 'custom', NULL, 'contact.php', 0, 2, 'footer');
