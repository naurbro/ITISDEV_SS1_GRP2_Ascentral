-- Sample expenses for demos. Import once, after seed.sql.
USE ascentral;
INSERT INTO expenses (category_id, amount, expense_date, description, recorded_by)
SELECT c.category_id, x.amount, x.expense_date, x.description, 1
FROM (
    SELECT 'Gym and Wall Fees' AS cat, 1200.00 AS amount, '2026-09-20' AS expense_date, 'Wall rental for general training' AS description UNION ALL
    SELECT 'Food',              850.50, '2026-10-05', 'Snacks for orientation' UNION ALL
    SELECT 'Printing',          320.00, '2026-10-12', 'Printed posters and forms' UNION ALL
    SELECT 'Equipment',        2400.00, '2026-11-02', 'Chalk bags and brushes' UNION ALL
    SELECT 'Transportation',    600.00, '2026-11-15', 'Shuttle for outreach event'
) x JOIN expense_categories c ON c.category_name = x.cat;
