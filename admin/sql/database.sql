-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS child;
USE child;

-- Create admin table
CREATE TABLE IF NOT EXISTS admin (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create parents table
CREATE TABLE IF NOT EXISTS parents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create children table
CREATE TABLE IF NOT EXISTS children (
    id INT PRIMARY KEY AUTO_INCREMENT,
    parent_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    blood_group VARCHAR(5) NOT NULL,
    birth_weight DECIMAL(4,2) NOT NULL,
    medical_conditions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE
);

-- Create vaccine_info table
CREATE TABLE IF NOT EXISTS vaccine_info (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    details TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create vaccination_schedule table
CREATE TABLE IF NOT EXISTS vaccination_schedule (
    id INT PRIMARY KEY AUTO_INCREMENT,
    vaccine_name VARCHAR(100) NOT NULL,
    vaccine_code VARCHAR(20) NOT NULL,
    age_group VARCHAR(50) NOT NULL,
    schedule_order INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create child_vaccination_record table
CREATE TABLE IF NOT EXISTS child_vaccination_record (
    id INT PRIMARY KEY AUTO_INCREMENT,
    child_id INT NOT NULL,
    schedule_id INT NOT NULL,
    scheduled_date DATE NOT NULL,
    actual_date DATE,
    status ENUM('pending', 'completed', 'missed', 'rescheduled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES vaccination_schedule(id)
);

-- Create appointments table
CREATE TABLE IF NOT EXISTS appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    parent_id INT NOT NULL,
    child_id INT NOT NULL,
    vaccine_id INT NOT NULL,
    baby_name VARCHAR(100) NOT NULL,
    vaccine_name VARCHAR(100) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    notes TEXT,
    status ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (vaccine_id) REFERENCES vaccine_info(id)
);

-- Create reminders table
CREATE TABLE IF NOT EXISTS reminders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    child_id INT NOT NULL,
    parent_email VARCHAR(100) NOT NULL,
    vaccine_name VARCHAR(100) NOT NULL,
    due_date DATE NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123)
INSERT INTO admin (username, password) VALUES 
('admin', '$2y$10$8tPjsUwvqYzQqfH5TrxPz.ZqkH1QYXw.LHu3x0s/3KhC2PtcB5Y1y');

-- Insert sample vaccine information
INSERT INTO vaccine_info (name, details) VALUES
('BCG', 'Bacillus Calmette–Guérin vaccine for tuberculosis prevention'),
('OPV', 'Oral Polio Vaccine for polio prevention'),
('DPT', 'Diphtheria, Pertussis, and Tetanus vaccine'),
('MMR', 'Measles, Mumps, and Rubella vaccine'),
('Hepatitis B', 'Vaccine for prevention of hepatitis B infection');

-- Insert vaccination schedule
INSERT INTO vaccination_schedule (vaccine_name, vaccine_code, age_group, schedule_order) VALUES
('BCG', 'BCG-01', 'At birth', 1),
('OPV-0', 'OPV-00', 'At birth', 2),
('Hepatitis B-1', 'HEP-B1', 'At birth', 3),
('OPV-1', 'OPV-01', '6 weeks', 4),
('DPT-1', 'DPT-01', '6 weeks', 5),
('Hepatitis B-2', 'HEP-B2', '6 weeks', 6),
('OPV-2', 'OPV-02', '10 weeks', 7),
('DPT-2', 'DPT-02', '10 weeks', 8),
('OPV-3', 'OPV-03', '14 weeks', 9),
('DPT-3', 'DPT-03', '14 weeks', 10),
('Hepatitis B-3', 'HEP-B3', '14 weeks', 11),
('MMR-1', 'MMR-01', '9 months', 12),
('MMR-2', 'MMR-02', '15 months', 13); 