-- Sample officers for demos. Import once, after demo_members.sql.
USE ascentral;
INSERT INTO officer_terms (member_id, term_id, branch_id, position)
SELECT m.member_id, t.term_id, b.branch_id, x.position
FROM (
    SELECT '12345601' AS id_number, NULL AS branch_name, 'Vice President' AS position UNION ALL
    SELECT '12345602', 'Human Resources', 'HR Head'          UNION ALL
    SELECT '12345603', 'Finance',         'Finance Head'     UNION ALL
    SELECT '12345604', 'Operations',      'Operations Head'  UNION ALL
    SELECT '12345606', 'Marketing',       'Marketing Head'   UNION ALL
    SELECT '12345608', 'Relations',       'Relations Head'
) x
JOIN members m       ON m.id_number = x.id_number
JOIN terms t         ON t.academic_year = '2026-2027' AND t.term_no = 1
LEFT JOIN branches b ON b.branch_name = x.branch_name;
