-- Sample fee payments for demos. Import once, after demo_members.sql.
USE ascentral;

-- 150.00 is a sample fee; change it to the real amount.
UPDATE terms SET membership_fee = 150.00 WHERE academic_year = '2026-2027' AND term_no = 1;

INSERT INTO fee_payments (member_id, term_id, amount, payment_date, reference_no, recorded_by)
SELECT m.member_id, t.term_id, t.membership_fee, '2026-10-10', CONCAT('DEMO-', m.id_number), 1
FROM members m
JOIN terms t ON t.academic_year = '2026-2027' AND t.term_no = 1
WHERE m.id_number IN ('12345601', '12345602', '12345603');
