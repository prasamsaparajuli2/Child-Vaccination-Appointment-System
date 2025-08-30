-- Create vaccination_age_schedule table
CREATE TABLE IF NOT EXISTS vaccination_age_schedule (
    id INT PRIMARY KEY AUTO_INCREMENT,
    vaccine_name VARCHAR(100) NOT NULL,
    age_in_months DECIMAL(5,2) NOT NULL,
    vaccine_code VARCHAR(20) NOT NULL,
    route VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert vaccination schedule based on national guidelines
INSERT INTO vaccination_age_schedule (vaccine_name, age_in_months, vaccine_code, route, description) VALUES
('BCG', 0, 'BCG-01', 'Intradermal', 'At birth'),
('OPV-0', 0, 'OPV-00', 'Oral', 'At birth'),
('DPT-1', 1.5, 'DPT-01', 'Intramuscular', '6 weeks'),
('OPV-1', 1.5, 'OPV-01', 'Oral', '6 weeks'),
('DPT-2', 2.5, 'DPT-02', 'Intramuscular', '10 weeks'),
('OPV-2', 2.5, 'OPV-02', 'Oral', '10 weeks'),
('DPT-3', 3.5, 'DPT-03', 'Intramuscular', '14 weeks'),
('OPV-3', 3.5, 'OPV-03', 'Oral', '14 weeks'),
('Measles-1', 9, 'MEA-01', 'Subcutaneous', '9 months'),
('DPT Booster', 16, 'DPT-B1', 'Intramuscular', '16 months'),
('OPV Booster', 16, 'OPV-B1', 'Oral', '16 months'),
('Measles-2', 16, 'MEA-02', 'Subcutaneous', '16 months'),
('DT', 60, 'DT-01', 'Intramuscular', '5 years'),
('TT', 120, 'TT-01', 'Intramuscular', '10 years'); 