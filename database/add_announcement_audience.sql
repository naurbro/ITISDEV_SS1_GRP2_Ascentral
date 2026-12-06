-- Adds "Who can see this" to announcements. Run this ONCE on a database that was created before this change.
-- (A fresh setup from schema.sql already has this column.)
USE ascentral;
ALTER TABLE announcements
    ADD COLUMN audience ENUM('Everyone', 'Officers') NOT NULL DEFAULT 'Everyone' AFTER body;

-- The sample "Welcome to Ascentral!" post is meant for officers, so keep it off the public page.
UPDATE announcements SET audience = 'Officers' WHERE title = 'Welcome to Ascentral!';
