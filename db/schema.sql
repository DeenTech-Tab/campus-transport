CREATE DATABASE IF NOT EXISTS campus_transport;
USE campus_transport;

CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone VARCHAR(20),
    role ENUM('teacher','cafe_worker','cleaner','security','admin','driver') NOT NULL,
    department VARCHAR(100),
    qr_code VARCHAR(255),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS buses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_number VARCHAR(20) UNIQUE NOT NULL,
    plate_number VARCHAR(20) UNIQUE NOT NULL,
    capacity INT NOT NULL DEFAULT 30,
    driver_id INT DEFAULT NULL,
    status ENUM('active','maintenance','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES staff(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    route_name VARCHAR(100) NOT NULL,
    start_point VARCHAR(150) NOT NULL,
    end_point VARCHAR(150) NOT NULL,
    stops TEXT,
    bus_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS shifts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shift_name VARCHAR(50) NOT NULL,
    shift_type ENUM('morning','afternoon','evening','night') NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    route_id INT DEFAULT NULL,
    days VARCHAR(100) DEFAULT 'Mon,Tue,Wed,Thu,Fri',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS staff_shifts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    shift_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS trips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shift_id INT NOT NULL,
    bus_id INT NOT NULL,
    driver_id INT NOT NULL,
    trip_date DATE NOT NULL,
    status ENUM('scheduled','ongoing','completed','cancelled') DEFAULT 'scheduled',
    started_at TIMESTAMP NULL,
    ended_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (shift_id) REFERENCES shifts(id),
    FOREIGN KEY (bus_id) REFERENCES buses(id),
    FOREIGN KEY (driver_id) REFERENCES staff(id)
);

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    staff_id INT NOT NULL,
    scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('present','absent') DEFAULT 'present',
    FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
);

-- Seed Data
INSERT INTO staff (staff_id, full_name, email, phone, role, department) VALUES
('ADM001', 'System Admin', 'admin@campus.edu', '+1234567890', 'admin', 'Administration'),
('DRV001', 'James Okonkwo', 'james.driver@campus.edu', '+1234567891', 'driver', 'Transport'),
('DRV002', 'Sarah Mensah', 'sarah.driver@campus.edu', '+1234567892', 'driver', 'Transport'),
('TCH001', 'Prof. Ahmed Hassan', 'ahmed@campus.edu', '+1234567893', 'teacher', 'Engineering'),
('TCH002', 'Dr. Fatima Ali', 'fatima@campus.edu', '+1234567894', 'teacher', 'Medicine'),
('TCH003', 'Mr. John Doe', 'john@campus.edu', '+1234567895', 'teacher', 'Business'),
('CAF001', 'Mary Tadesse', 'mary@campus.edu', '+1234567896', 'cafe_worker', 'Cafeteria'),
('CAF002', 'Peter Bekele', 'peter@campus.edu', '+1234567897', 'cafe_worker', 'Cafeteria'),
('CLN001', 'Amina Yusuf', 'amina@campus.edu', '+1234567898', 'cleaner', 'Facilities'),
('CLN002', 'David Girma', 'david@campus.edu', '+1234567899', 'cleaner', 'Facilities'),
('SEC001', 'Hassan Omar', 'hassan@campus.edu', '+1234567800', 'security', 'Security');

INSERT INTO buses (bus_number, plate_number, capacity, driver_id) VALUES
('BUS-01', 'ET-001-AA', 35, 2),
('BUS-02', 'ET-002-BB', 30, 3);

INSERT INTO routes (route_name, start_point, end_point, stops, bus_id) VALUES
('Route A - North Campus', 'Main Gate', 'North Residential', 'Library,Engineering Block,Cafeteria', 1),
('Route B - South Campus', 'Main Gate', 'South Residential', 'Admin Block,Medical Faculty,Sports Complex', 2);

INSERT INTO shifts (shift_name, shift_type, departure_time, arrival_time, route_id) VALUES
('Morning Shift A', 'morning',   '06:30:00', '07:15:00', 1),
('Morning Shift B', 'morning',   '06:30:00', '07:15:00', 2),
('Afternoon Shift A', 'afternoon', '13:00:00', '13:45:00', 1),
('Afternoon Shift B', 'afternoon', '13:00:00', '13:45:00', 2),
('Evening Shift A', 'evening',   '17:30:00', '18:15:00', 1),
('Evening Shift B', 'evening',   '17:30:00', '18:15:00', 2);

INSERT INTO staff_shifts (staff_id, shift_id) VALUES
(4, 1), (5, 1), (6, 2),
(7, 3), (8, 3),
(9, 5), (10, 5), (11, 6);