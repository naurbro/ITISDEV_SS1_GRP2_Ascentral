-- Sample announcements for demos. Import once, after seed.sql.
-- Times are relative to now, so the feed always looks recent.
-- audience: 'Everyone' also shows on the public page; 'Officers' stays inside Ascentral.
USE ascentral;
INSERT INTO announcements (title, body, audience, posted_by, posted_at) VALUES
('Welcome to Ascentral!',
 'All officer records, partnerships, and announcements now live here instead of separate Google Sheets. Please update your branch''s records this week.',
 'Officers', 1, DATE_SUB(NOW(), INTERVAL 9 DAY)),
('Membership fee deadline',
 'Term 1 membership fees are due on December 12. HR and Finance will send reminders to unpaid members.',
 'Everyone', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('General assembly this Friday',
 'Join us at the Henry Sy Sr. Hall lobby, 4:00 PM. Agenda: Term 2 climbing schedule, partner updates, and officer reports.\n\nAll members are welcome.',
 'Everyone', 1, DATE_SUB(NOW(), INTERVAL 3 HOUR));
