USE eating_go;

INSERT INTO cafes
    (id, name, description, address, city, phone, opening_time, closing_time, image_url, status)
VALUES
    (1, 'Kopi Senja', 'Kafe nyaman untuk bekerja dan menikmati kopi lokal.',
     'Jl. Braga No. 12', 'Bandung', '0224200101', '08:00:00', '22:00:00', NULL, 'aktif'),
    (2, 'Ruang Rasa', 'Tempat berkumpul dengan pilihan makanan dan minuman beragam.',
     'Jl. Dipatiukur No. 45', 'Bandung', '0224200102', '09:00:00', '23:00:00', NULL, 'aktif'),
    (3, 'Pagi Cerita', 'Kafe dengan suasana tenang untuk memulai hari.',
     'Jl. Malioboro No. 8', 'Yogyakarta', '02744200103', '07:00:00', '21:00:00', NULL, 'aktif');

INSERT INTO cafe_tables
    (id, cafe_id, table_code, capacity)
VALUES
    (1, 1, 'A1', 2),
    (2, 1, 'A2', 4),
    (3, 1, 'A3', 4),
    (4, 2, 'B1', 2),
    (5, 2, 'B2', 6),
    (6, 3, 'C1', 4);
