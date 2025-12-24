CREATE DATABASE IF NOT EXISTS flight_booking;
USE flight_booking;

-- Users table (base for both companies and passengers)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(127) UNIQUE NOT NULL,
    password VARCHAR(127) NOT NULL,
    name VARCHAR(127) NOT NULL,
    tel VARCHAR(50) NOT NULL,
    user_type ENUM('company', 'passenger') NOT NULL,
    account_balance DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Companies table (extended info for company users)
CREATE TABLE companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    bio TEXT,
    address TEXT,
    location VARCHAR(127),
    logo_img VARCHAR(127),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Passengers table (extended info for passenger users)
CREATE TABLE passengers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    photo VARCHAR(127),
    passport_img VARCHAR(127),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Flights table
CREATE TABLE flights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flight_id VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(127) NOT NULL,
    company_id INT NOT NULL,
    itinerary TEXT NOT NULL, -- JSON format: [{city, start_datetime, end_datetime}]
    fees DECIMAL(10, 2) NOT NULL,
    max_passengers INT NOT NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    is_completed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Bookings table (many-to-many relationship between flights and passengers)
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flight_id INT NOT NULL,
    passenger_id INT NOT NULL,
    status ENUM('pending', 'registered', 'completed') DEFAULT 'pending',
    payment_type ENUM('account', 'cash') NOT NULL,
    amount_paid DECIMAL(10, 2) NOT NULL,
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE,
    FOREIGN KEY (passenger_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_booking (flight_id, passenger_id)
);

-- Messages table
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    flight_id INT,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE SET NULL
);

-- Indexes for better performance
CREATE INDEX idx_user_email ON users(email);
CREATE INDEX idx_user_type ON users(user_type);
CREATE INDEX idx_flight_company ON flights(company_id);
CREATE INDEX idx_booking_flight ON bookings(flight_id);
CREATE INDEX idx_booking_passenger ON bookings(passenger_id);
CREATE INDEX idx_messages_sender ON messages(sender_id);
CREATE INDEX idx_messages_receiver ON messages(receiver_id);