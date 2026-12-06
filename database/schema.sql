-- =====================================================================
-- Ascentral: Organization Management System for Animo Ascend
-- Database schema (MySQL 8 / MariaDB 10.4+, InnoDB, utf8mb4)
-- ITISDEV SS1 Group 2
-- =====================================================================

DROP DATABASE IF EXISTS ascentral;
CREATE DATABASE ascentral CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ascentral;

-- ---------------------------------------------------------------------
-- 1. USER MANAGEMENT  (Login, Role & Permissions, Password Reset)
-- ---------------------------------------------------------------------

-- The five branches of Animo Ascend
CREATE TABLE branches (
    branch_id     INT AUTO_INCREMENT PRIMARY KEY,
    branch_name   VARCHAR(50) NOT NULL UNIQUE
);

-- System roles (Admin, one per branch, and Member)
CREATE TABLE roles (
    role_id       INT AUTO_INCREMENT PRIMARY KEY,
    role_name     VARCHAR(50) NOT NULL UNIQUE,
    branch_id     INT NULL,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id)
);

-- Which modules each role can open (role-based access control)
CREATE TABLE role_permissions (
    role_id       INT NOT NULL,
    module_key    VARCHAR(50) NOT NULL,
    PRIMARY KEY (role_id, module_key),
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 2. MEMBERSHIP (HR)  (Member Records, Member Status, Officer Directory,
--                      Officer Turnover, Member Self-Service)
-- ---------------------------------------------------------------------

CREATE TABLE members (
    member_id     INT AUTO_INCREMENT PRIMARY KEY,
    id_number     CHAR(8) NOT NULL UNIQUE,
    first_name    VARCHAR(50) NOT NULL,
    last_name     VARCHAR(50) NOT NULL,
    dlsu_email    VARCHAR(100) NOT NULL UNIQUE,
    contact_no    VARCHAR(15) NULL,
    date_joined   DATE NOT NULL,
    status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
);

-- Login accounts. An account may be linked to a member record.
CREATE TABLE users (
    user_id             INT AUTO_INCREMENT PRIMARY KEY,
    email               VARCHAR(100) NOT NULL UNIQUE,
    password_hash       VARCHAR(255) NOT NULL,
    role_id             INT NOT NULL,
    member_id           INT NULL UNIQUE,
    is_active           TINYINT(1) NOT NULL DEFAULT 1,
    privacy_consent_at  DATETIME NULL,
    reset_token_hash    CHAR(64) NULL,
    reset_expires_at    DATETIME NULL,
    last_login_at       DATETIME NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id)   REFERENCES roles(role_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE SET NULL
);

-- Academic terms (used by fees and officer terms)
CREATE TABLE terms (
    term_id         INT AUTO_INCREMENT PRIMARY KEY,
    academic_year   CHAR(9) NOT NULL,              -- e.g. 2026-2027
    term_no         TINYINT NOT NULL,              -- 1, 2 or 3
    start_date      DATE NOT NULL,
    end_date        DATE NOT NULL,
    membership_fee  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    UNIQUE (academic_year, term_no)
);

-- Who held which officer position in which term (keeps history on turnover)
CREATE TABLE officer_terms (
    officer_term_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id       INT NOT NULL,
    term_id         INT NOT NULL,
    branch_id       INT NULL,                      -- NULL for executive board
    position        VARCHAR(60) NOT NULL,          -- e.g. Vice President
    UNIQUE (member_id, term_id, position),
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    FOREIGN KEY (term_id)   REFERENCES terms(term_id),
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id)
);

-- ---------------------------------------------------------------------
-- 3. FINANCE  (Fee Tracking, Expense Logging, Financial Reports)
-- ---------------------------------------------------------------------

-- One row per member per term = paid. No row = unpaid.
CREATE TABLE fee_payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    member_id       INT NOT NULL,
    term_id         INT NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    payment_date    DATE NOT NULL,
    reference_no    VARCHAR(50) NULL,              -- e.g. GCash reference
    recorded_by     INT NOT NULL,
    recorded_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, term_id),
    FOREIGN KEY (member_id)   REFERENCES members(member_id),
    FOREIGN KEY (term_id)     REFERENCES terms(term_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
);

CREATE TABLE expense_categories (
    category_id     INT AUTO_INCREMENT PRIMARY KEY,
    category_name   VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE expenses (
    expense_id      INT AUTO_INCREMENT PRIMARY KEY,
    category_id     INT NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    expense_date    DATE NOT NULL,
    description     VARCHAR(255) NOT NULL,
    receipt_path    VARCHAR(255) NULL,
    event_id        INT NULL,                      -- optional link to an event
    recorded_by     INT NOT NULL,
    recorded_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES expense_categories(category_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
    -- event_id foreign key is added after the events table is created
);

-- ---------------------------------------------------------------------
-- 4. DOCUMENTS  (Template Repository, Compliance Document Generation)
-- ---------------------------------------------------------------------

CREATE TABLE templates (
    template_id     INT AUTO_INCREMENT PRIMARY KEY,
    template_name   VARCHAR(100) NOT NULL UNIQUE,
    doc_type        ENUM('Compliance','Financial','Event','Partnership','Other') NOT NULL,
    description     VARCHAR(255) NULL,
    created_by      INT NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- Every uploaded version of a template (version history)
CREATE TABLE template_versions (
    version_id      INT AUTO_INCREMENT PRIMARY KEY,
    template_id     INT NOT NULL,
    version_no      INT NOT NULL,
    file_path       VARCHAR(255) NOT NULL,
    uploaded_by     INT NOT NULL,
    uploaded_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (template_id, version_no),
    FOREIGN KEY (template_id) REFERENCES templates(template_id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(user_id)
);

-- Documents produced from a template version
CREATE TABLE generated_documents (
    document_id     INT AUTO_INCREMENT PRIMARY KEY,
    version_id      INT NOT NULL,
    title           VARCHAR(150) NOT NULL,
    file_path       VARCHAR(255) NOT NULL,
    generated_by    INT NOT NULL,
    generated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (version_id)   REFERENCES template_versions(version_id),
    FOREIGN KEY (generated_by) REFERENCES users(user_id)
);

-- ---------------------------------------------------------------------
-- 5. EVENTS & PROJECTS  (Event Management, Task Assignment,
--                        Team Formation, Event Attendance)
-- ---------------------------------------------------------------------

CREATE TABLE events (
    event_id        INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(150) NOT NULL,
    event_type      ENUM('Event','Project') NOT NULL DEFAULT 'Event',
    description     TEXT NULL,
    venue           VARCHAR(150) NULL,
    start_datetime  DATETIME NOT NULL,
    end_datetime    DATETIME NULL,
    status          ENUM('Planned','Ongoing','Completed','Cancelled') NOT NULL DEFAULT 'Planned',
    created_by      INT NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

ALTER TABLE expenses
    ADD CONSTRAINT fk_expenses_event FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE SET NULL;

CREATE TABLE teams (
    team_id         INT AUTO_INCREMENT PRIMARY KEY,
    event_id        INT NOT NULL,
    team_name       VARCHAR(100) NOT NULL,
    UNIQUE (event_id, team_name),
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
);

CREATE TABLE team_members (
    team_id         INT NOT NULL,
    member_id       INT NOT NULL,
    team_role       VARCHAR(50) NULL,              -- e.g. Head, Member
    PRIMARY KEY (team_id, member_id),
    FOREIGN KEY (team_id)   REFERENCES teams(team_id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(member_id)
);

CREATE TABLE tasks (
    task_id         INT AUTO_INCREMENT PRIMARY KEY,
    event_id        INT NOT NULL,
    title           VARCHAR(150) NOT NULL,
    description     TEXT NULL,
    assigned_to     INT NULL,                      -- member_id
    deadline        DATE NULL,
    status          ENUM('To Do','In Progress','Done') NOT NULL DEFAULT 'To Do',
    created_by      INT NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id)    REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES members(member_id) ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES users(user_id)
);

CREATE TABLE attendance (
    attendance_id   INT AUTO_INCREMENT PRIMARY KEY,
    event_id        INT NOT NULL,
    member_id       INT NOT NULL,
    status          ENUM('Present','Absent','Excused') NOT NULL,
    recorded_by     INT NOT NULL,
    recorded_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (event_id, member_id),
    FOREIGN KEY (event_id)    REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (member_id)   REFERENCES members(member_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
);

-- ---------------------------------------------------------------------
-- 6. NOTIFICATIONS  (Announcements)
-- ---------------------------------------------------------------------

CREATE TABLE announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(150) NOT NULL,
    body            TEXT NOT NULL,
    audience        ENUM('Everyone', 'Officers') NOT NULL DEFAULT 'Everyone',  -- Everyone = also on the public page
    posted_by       INT NOT NULL,
    posted_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(user_id)
);

-- ---------------------------------------------------------------------
-- 7. PARTNERSHIPS (Relations)  (Partner Records, Deliverable Tracking,
--                                Deadline Reminders)
-- ---------------------------------------------------------------------

CREATE TABLE partners (
    partner_id      INT AUTO_INCREMENT PRIMARY KEY,
    partner_name    VARCHAR(150) NOT NULL UNIQUE,
    partner_type    ENUM('Organization','Company') NOT NULL,
    contact_person  VARCHAR(100) NULL,
    contact_email   VARCHAR(100) NULL,
    contact_no      VARCHAR(15) NULL,
    agreement_terms TEXT NULL,
    start_date      DATE NULL,
    end_date        DATE NULL,
    status          ENUM('Active','Ended') NOT NULL DEFAULT 'Active',
    created_by      INT NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

CREATE TABLE deliverables (
    deliverable_id  INT AUTO_INCREMENT PRIMARY KEY,
    partner_id      INT NOT NULL,
    description     VARCHAR(255) NOT NULL,
    due_date        DATE NOT NULL,
    status          ENUM('Pending','Done') NOT NULL DEFAULT 'Pending',
    completed_at    DATETIME NULL,
    FOREIGN KEY (partner_id) REFERENCES partners(partner_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 8. SECURITY  (Audit Logging)
-- ---------------------------------------------------------------------

CREATE TABLE audit_logs (
    log_id          BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NULL,
    action          VARCHAR(50) NOT NULL,          -- e.g. LOGIN, UPDATE_PAYMENT
    table_name      VARCHAR(50) NULL,
    record_id       INT NULL,
    details         VARCHAR(255) NULL,
    ip_address      VARCHAR(45) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Indexes for common lookups (dashboard, reminders, reports)
CREATE INDEX idx_members_status      ON members(status);
CREATE INDEX idx_expenses_date       ON expenses(expense_date);
CREATE INDEX idx_events_start        ON events(start_datetime);
CREATE INDEX idx_deliverables_due    ON deliverables(due_date, status);
CREATE INDEX idx_audit_created       ON audit_logs(created_at);
