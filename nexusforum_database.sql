CREATE DATABASE IF NOT EXISTS nexusforum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexusforum;

CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  UNIQUE NOT NULL,
    email         VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(100) DEFAULT '',
    bio           TEXT         DEFAULT '',
    avatar        VARCHAR(255) DEFAULT '',
    role          ENUM('member','moderator','admin') DEFAULT 'member',
    reputation    INT          DEFAULT 0,
    created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL,
    slug        VARCHAR(80)  UNIQUE NOT NULL,
    icon        VARCHAR(10)  DEFAULT '',
    color       VARCHAR(20)  DEFAULT '',
    description VARCHAR(255) DEFAULT ''
);

CREATE TABLE threads (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT  NOT NULL,
    category_id INT  NOT NULL,
    title       VARCHAR(200) NOT NULL,
    body        TEXT NOT NULL,
    views       INT  DEFAULT 0,
    is_pinned   TINYINT(1)   DEFAULT 0,
    is_locked   TINYINT(1)   DEFAULT 0,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE replies (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    thread_id  INT  NOT NULL,
    user_id    INT  NOT NULL,
    body       TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES threads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
);

CREATE TABLE votes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT  NOT NULL,
    target_type ENUM('thread','reply') NOT NULL,
    target_id   INT  NOT NULL,
    vote_type   ENUM('up','down')      NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vote (user_id, target_type, target_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO categories (name, slug, icon, color, description) VALUES
('General Discussion', 'general',    '🌐', '#0052CC', 'Open conversations for the whole community'),
('Technology',         'technology', '💻', '#0065FF', 'Dev tools, software, and digital innovation'),
('Science',            'science',    '🔬', '#00875A', 'Research, discoveries, and STEM topics'),
('Business & Finance', 'business',   '📊', '#DE350B', 'Markets, strategy, and entrepreneurship'),
('Arts & Culture',     'arts',       '🎨', '#FF8B00', 'Creativity, media, music, and literature'),
('Help & Support',     'help',       '🤝', '#5243AA', 'Ask questions, get answers from peers');

INSERT INTO users (username, email, password_hash, full_name, bio, role, reputation) VALUES
('markdavis', 'mark@iai.cm',
 '$2y$12$BXE9jocMinY6JhsWl7Dn4eU2TTLvskqKfV0Q9C53p77jrObfivN4G',
 'NGWA Prince Mark Davis',
 'IAI Cameroon student — BA2A Group 9. Passionate about full-stack web development and software engineering.',
 'admin', 250);

INSERT INTO threads (user_id, category_id, title, body, views, is_pinned) VALUES
(1, 1, '📢 Welcome to NexusForum — Please Read First!',
 'Welcome to our community forum! Before you post, please take a moment to read the community guidelines. Be respectful, stay on-topic, and help each other grow. We are glad to have you here!',
 512, 1),
(1, 2, 'Best PHP frameworks to learn in 2024?',
 'I am comparing Laravel, Symfony, and CodeIgniter for my next project at IAI. What do you all recommend and why? I am looking at performance, community size, and ease of learning.',
 278, 0),
(1, 3, 'James Webb Telescope — what discovery amazes you most?',
 'The latest JWST deep-field images are absolutely incredible. We can now observe galaxies that formed only 300 million years after the Big Bang. What finding do you find most fascinating?',
 143, 0),
(1, 1, 'How to stay productive as a student developer?',
 'Balancing coursework, personal projects, and rest is really tough. What strategies do you use to stay productive without burning out? Looking for practical advice from fellow developers.',
 89, 0);
