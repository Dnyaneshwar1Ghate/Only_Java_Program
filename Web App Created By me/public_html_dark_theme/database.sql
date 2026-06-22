-- ==============================================================================
-- DATABASE SETUP FOR DGTECHQA — Full Community Backend
-- Run this in Hostinger phpMyAdmin on database: u939956862_dgtechqa
-- ==============================================================================

-- Users table (already exists — extended with last_seen for active tracking)
CREATE TABLE IF NOT EXISTS Users (
    id         INT          PRIMARY KEY AUTO_INCREMENT,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    role       VARCHAR(100) NOT NULL,
    password   VARCHAR(255) NOT NULL,
    last_seen  TIMESTAMP    NULL DEFAULT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
-- Add last_seen if upgrading existing table
ALTER TABLE Users ADD COLUMN IF NOT EXISTS last_seen TIMESTAMP NULL DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_email    ON Users(email);
CREATE INDEX IF NOT EXISTS idx_lastseen ON Users(last_seen);
-- PERFORMANCE FIX: needed for the dashboard "new testers today" count in stats-api.php
CREATE INDEX IF NOT EXISTS idx_users_created ON Users(created_at);

-- Blogs table
CREATE TABLE IF NOT EXISTS Blogs (
    id         INT           PRIMARY KEY AUTO_INCREMENT,
    user_id    INT           NOT NULL,
    title      VARCHAR(255)  NOT NULL,
    category   VARCHAR(100)  DEFAULT 'General',
    content    TEXT          NOT NULL,
    tags       VARCHAR(255)  DEFAULT '',
    status     ENUM('public','draft') DEFAULT 'public',
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_blogs_user   ON Blogs(user_id);
CREATE INDEX IF NOT EXISTS idx_blogs_status ON Blogs(status);
-- PERFORMANCE FIX: needed for the dashboard "added today" counts in stats-api.php
CREATE INDEX IF NOT EXISTS idx_blogs_created ON Blogs(created_at);

-- Interview Questions table
CREATE TABLE IF NOT EXISTS InterviewQuestions (
    id         INT           PRIMARY KEY AUTO_INCREMENT,
    user_id    INT           NOT NULL,
    question   TEXT          NOT NULL,
    answer     TEXT          NOT NULL,
    category   VARCHAR(100)  DEFAULT 'General',
    difficulty ENUM('Beginner','Intermediate','Advanced') DEFAULT 'Beginner',
    status     ENUM('public','pending') DEFAULT 'public',
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_iq_user   ON InterviewQuestions(user_id);
CREATE INDEX IF NOT EXISTS idx_iq_status ON InterviewQuestions(status);
-- PERFORMANCE FIX: needed for the dashboard "added today" counts in stats-api.php
CREATE INDEX IF NOT EXISTS idx_iq_created ON InterviewQuestions(created_at);

-- Activity Feed table
CREATE TABLE IF NOT EXISTS ActivityFeed (
    id         INT           PRIMARY KEY AUTO_INCREMENT,
    user_id    INT           NOT NULL,
    type       ENUM('blog','interview','job_view','job_apply','practice','login') NOT NULL,
    label      VARCHAR(255)  NOT NULL,
    ref_id     INT           DEFAULT NULL,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_act_user ON ActivityFeed(user_id);
CREATE INDEX IF NOT EXISTS idx_act_date ON ActivityFeed(created_at);

-- Job Applications table
CREATE TABLE IF NOT EXISTS JobApplications (
    id         INT           PRIMARY KEY AUTO_INCREMENT,
    user_id    INT           NOT NULL,
    job_title  VARCHAR(255)  NOT NULL,
    company    VARCHAR(150)  DEFAULT '',
    location   VARCHAR(150)  DEFAULT '',
    ref_job_id INT           DEFAULT NULL,   -- FK to Jobs.id (community-posted jobs)
    status     ENUM('viewed','applied','saved') DEFAULT 'viewed',
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE,
    FOREIGN KEY (ref_job_id) REFERENCES Jobs(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_jobs_user   ON JobApplications(user_id);
CREATE INDEX IF NOT EXISTS idx_jobs_ref    ON JobApplications(ref_job_id);
-- Migration: add ref_job_id if upgrading an existing table
ALTER TABLE JobApplications ADD COLUMN IF NOT EXISTS ref_job_id INT DEFAULT NULL;
ALTER TABLE JobApplications ADD CONSTRAINT IF NOT EXISTS fk_ja_job FOREIGN KEY (ref_job_id) REFERENCES Jobs(id) ON DELETE SET NULL;

-- Jobs posted by testers (community job board)
CREATE TABLE IF NOT EXISTS Jobs (
    id          INT           PRIMARY KEY AUTO_INCREMENT,
    user_id     INT           NOT NULL,
    title       VARCHAR(255)  NOT NULL,
    company     VARCHAR(150)  DEFAULT '',
    location    VARCHAR(150)  DEFAULT '',
    job_type    ENUM('Remote','Hybrid','On-site','Contract') DEFAULT 'Remote',
    experience  VARCHAR(100)  DEFAULT '',
    description TEXT          DEFAULT '',
    status      ENUM('active','closed') DEFAULT 'active',
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_jobs_status ON Jobs(status);
CREATE INDEX IF NOT EXISTS idx_jobs_user   ON Jobs(user_id);
-- PERFORMANCE FIX: needed for the dashboard "added today" counts in stats-api.php
CREATE INDEX IF NOT EXISTS idx_jobs_created ON Jobs(created_at);

-- Live community chat (home page)
CREATE TABLE IF NOT EXISTS ChatMessages (
    id         INT           PRIMARY KEY AUTO_INCREMENT,
    user_id    INT           NOT NULL,
    message    VARCHAR(500)  NOT NULL,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_chat_created ON ChatMessages(created_at);
CREATE INDEX IF NOT EXISTS idx_chat_user    ON ChatMessages(user_id);

-- Tester Discussions — threads (discussions.html)
CREATE TABLE IF NOT EXISTS Threads (
    id         INT           PRIMARY KEY AUTO_INCREMENT,
    user_id    INT           NOT NULL,
    title      VARCHAR(255)  NOT NULL,
    body       TEXT          NOT NULL,
    category   VARCHAR(50)   DEFAULT 'General',
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_threads_created  ON Threads(created_at);
CREATE INDEX IF NOT EXISTS idx_threads_category ON Threads(category);
CREATE INDEX IF NOT EXISTS idx_threads_user     ON Threads(user_id);

-- Tester Discussions — replies to a thread (live, polled like ChatMessages)
CREATE TABLE IF NOT EXISTS ThreadReplies (
    id         INT           PRIMARY KEY AUTO_INCREMENT,
    thread_id  INT           NOT NULL,
    user_id    INT           NOT NULL,
    message    TEXT          NOT NULL,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES Threads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES Users(id)   ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_replies_thread  ON ThreadReplies(thread_id);
CREATE INDEX IF NOT EXISTS idx_replies_created ON ThreadReplies(created_at);

-- Email OTP verification table
CREATE TABLE IF NOT EXISTS EmailOTP (
    id         INT PRIMARY KEY AUTO_INCREMENT,
    email      VARCHAR(150) NOT NULL,
    otp        VARCHAR(10)  NOT NULL,
    expires_at DATETIME     NOT NULL,
    verified   TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
);

