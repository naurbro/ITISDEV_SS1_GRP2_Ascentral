-- Sample partners and deliverables for demos (fictional). Import once, after seed.sql.
-- Due dates are relative to today, so the demo always shows overdue and upcoming items.
USE ascentral;

INSERT INTO partners (partner_name, partner_type, contact_person, contact_email, contact_no, agreement_terms, start_date, end_date, status, created_by) VALUES
('Crux Climbing Hub',        'Company',      'Maria Santos',  'partnerships@cruxhub.example',   '0917 555 0101', '20% off day passes for members; Animo Ascend posts the gym''s promos on IG twice a month.', '2026-09-01', '2027-05-31', 'Active', 1),
('Basecamp Outdoor Supply',  'Company',      'Rafael Go',     'rafael@basecamp.example',        '0918 555 0202', 'Lends harnesses and shoes for beginner sessions; logo on event shirts.',                   '2026-10-01', '2027-03-31', 'Active', 1),
('Vertex Sports Drinks',     'Company',      'Trisha Ong',    'trisha.ong@vertex.example',      NULL,            'Drinks for the inter-org climbing competition in exchange for booth space.',              '2026-11-01', '2026-12-31', 'Active', 1),
('Lasallian Wellness Circle','Organization', 'Carlo Dizon',   'wellness.circle@dlsu.edu.ph',    NULL,            'Co-hosted Mental Health Week bouldering session.',                                         '2026-09-15', '2026-10-15', 'Ended',  1);

INSERT INTO deliverables (partner_id, description, due_date, status, completed_at)
SELECT p.partner_id, x.description, DATE_ADD(CURDATE(), INTERVAL x.offset_days DAY), x.status,
       IF(x.status = 'Done', DATE_ADD(CURDATE(), INTERVAL x.offset_days DAY), NULL)
FROM (
    SELECT 'Crux Climbing Hub' AS partner_name, 'Post December promo on IG'      AS description, -2  AS offset_days, 'Pending' AS status UNION ALL
    SELECT 'Crux Climbing Hub',               'Send member list for discounts',                 3,  'Pending' UNION ALL
    SELECT 'Crux Climbing Hub',               'Post November promo on IG',                    -20, 'Done'    UNION ALL
    SELECT 'Basecamp Outdoor Supply',         'Return borrowed harnesses',                      1,  'Pending' UNION ALL
    SELECT 'Basecamp Outdoor Supply',         'Send shirt mockup with logo',                   14,  'Pending' UNION ALL
    SELECT 'Vertex Sports Drinks',            'Confirm booth location',                         6,  'Pending' UNION ALL
    SELECT 'Vertex Sports Drinks',            'Submit post-event report',                      25,  'Pending' UNION ALL
    SELECT 'Lasallian Wellness Circle',       'Share event photos',                           -40, 'Done'
) x
JOIN partners p ON p.partner_name = x.partner_name;
