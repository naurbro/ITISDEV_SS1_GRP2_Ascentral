-- Sample members for demos. Import once, after schema.sql and seed.sql.
USE ascentral;
INSERT INTO members (id_number, first_name, last_name, dlsu_email, contact_no, date_joined, status) VALUES
('12345601', 'Manolo',   'Santiago',   'manolo_santiago@dlsu.edu.ph',   '0917 111 2233', '2026-09-08', 'Active'),
('12345602', 'Bea',      'Villanueva', 'bea_villanueva@dlsu.edu.ph',    '0918 222 3344', '2026-09-08', 'Active'),
('12345603', 'Paolo',    'Reyes',      'paolo_reyes@dlsu.edu.ph',       '0919 333 4455', '2026-09-10', 'Active'),
('12345604', 'Kaye',     'Mendoza',    'kaye_mendoza@dlsu.edu.ph',      NULL,            '2026-09-12', 'Active'),
('12345605', 'Joaquin',  'Cruz',       'joaquin_cruz@dlsu.edu.ph',      '0920 444 5566', '2026-09-15', 'Inactive'),
('12345606', 'Lianne',   'Tan',        'lianne_tan@dlsu.edu.ph',        '0921 555 6677', '2026-09-20', 'Active'),
('12345607', 'Miguel',   'Bautista',   'miguel_bautista@dlsu.edu.ph',   NULL,            '2026-10-01', 'Inactive'),
('12345608', 'Andrea',   'Lim',        'andrea_lim@dlsu.edu.ph',        '0922 666 7788', '2026-10-05', 'Active');
