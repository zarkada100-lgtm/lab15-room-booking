BEGIN;
INSERT INTO users (name, email, role, password_hash) VALUES
('Анна Никитина','anna@example.com','organizer','$2y$10$WfDukM2MKzhm/iSq2RRp8uZqCTeB9FIQqT/pr.wbQ/OkNtSn0p8v.'),
('Илья Смирнов','ilia@example.com','admin','$2y$10$WfDukM2MKzhm/iSq2RRp8uZqCTeB9FIQqT/pr.wbQ/OkNtSn0p8v.'),
('Ольга Орлова','olga@example.com','organizer','$2y$10$WfDukM2MKzhm/iSq2RRp8uZqCTeB9FIQqT/pr.wbQ/OkNtSn0p8v.');

INSERT INTO users (name, email, role, password_hash)
SELECT 'Вера Лебедева','vera@example.com','admin',password_hash FROM users WHERE email='ilia@example.com';

INSERT INTO user_profiles VALUES
(1,'Учебный отдел',NULL),(2,'Администрация','+7 000 000-00-02'),(3,'Студсовет',NULL);

INSERT INTO rooms (name, description, capacity, floor) VALUES
('Переговорная 201','Экран и доска',8,2),
('Конференц-зал','Проектор и микрофоны',40,1),
('Учебный кабинет 305','Доска и компьютеры',16,3);

INSERT INTO bookings (room_id,user_id,title,status,starts_at,ends_at) VALUES
(1,1,'Встреча команды','confirmed','2027-01-12 10:00','2027-01-12 11:00'),
(2,1,'Семинар по базам данных','new','2027-01-12 10:00','2027-01-12 11:00'),
(3,1,'Презентация проектов','confirmed','2027-01-12 10:00','2027-01-12 11:00'),
(1,1,'Круглый стол','cancelled','2027-01-13 10:00','2027-01-13 11:00'),
(2,1,'Репетиция выступлений','confirmed','2027-01-13 10:00','2027-01-13 11:00'),
(3,1,'Занятие по PHP','new','2027-01-13 10:00','2027-01-13 11:00');

INSERT INTO booking_notes (booking_id,author_id,body) VALUES
(1,1,'Подготовить доску'),(2,3,'Проверить проектор'),(3,NULL,'Открыть кабинет заранее');
INSERT INTO tags (name) VALUES ('Учёба'),('Презентация'),('Встреча');
INSERT INTO booking_tags VALUES (1,3),(2,1),(3,1),(3,2),(6,1);
COMMIT;
