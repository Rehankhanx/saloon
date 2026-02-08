<?php
// Setup Script - Automatically creates database and tables

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'salon_system';

$messages = [];
$errors = [];

// Connect without database
$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("<div style='color:red; padding:20px;'>Connection failed: " . $conn->connect_error . "</div>");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Create database
    $sql = "CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($conn->query($sql)) {
        $messages[] = "Database '$dbname' created successfully";
    } else {
        $errors[] = "Error creating database: " . $conn->error;
    }

    // Select database
    $conn->select_db($dbname);

    // Drop existing tables in correct order (foreign key constraints)
    $dropTables = ['bookings', 'chairs', 'services', 'customers', 'users', 'settings'];
    foreach ($dropTables as $table) {
        $conn->query("DROP TABLE IF EXISTS $table");
    }
    $messages[] = "Old tables dropped";

    // Create users table
    $sql = "CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) DEFAULT NULL,
        role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    if ($conn->query($sql)) {
        $messages[] = "Users table created";
    } else {
        $errors[] = "Error creating users table: " . $conn->error;
    }

    // Create customers table
    $sql = "CREATE TABLE customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(100) DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    if ($conn->query($sql)) {
        $messages[] = "Customers table created";
    } else {
        $errors[] = "Error creating customers table: " . $conn->error;
    }

    // Create services table
    $sql = "CREATE TABLE services (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        duration INT NOT NULL COMMENT 'Duration in minutes',
        description TEXT DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    if ($conn->query($sql)) {
        $messages[] = "Services table created";
    } else {
        $errors[] = "Error creating services table: " . $conn->error;
    }

    // Create chairs table with barber_name
    $sql = "CREATE TABLE chairs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        chair_number INT NOT NULL UNIQUE,
        barber_name VARCHAR(100) DEFAULT 'Barber',
        status ENUM('free', 'busy') DEFAULT 'free',
        current_booking_id INT DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    if ($conn->query($sql)) {
        $messages[] = "Chairs table created";
    } else {
        $errors[] = "Error creating chairs table: " . $conn->error;
    }

    // Create bookings table with preferred_chair_id
    $sql = "CREATE TABLE bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ticket_no VARCHAR(10) NOT NULL,
        customer_id INT DEFAULT NULL,
        customer_name VARCHAR(100) NOT NULL,
        customer_phone VARCHAR(20) NOT NULL,
        service_id INT NOT NULL,
        service_name VARCHAR(100) NOT NULL,
        service_price DECIMAL(10,2) NOT NULL,
        service_duration INT NOT NULL,
        preferred_chair_id INT DEFAULT NULL,
        chair_id INT DEFAULT NULL,
        status ENUM('waiting', 'serving', 'done', 'cancelled') DEFAULT 'waiting',
        estimated_time DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        started_at DATETIME DEFAULT NULL,
        completed_at DATETIME DEFAULT NULL,
        INDEX idx_status (status),
        INDEX idx_date (created_at),
        INDEX idx_preferred_chair (preferred_chair_id)
    ) ENGINE=InnoDB";
    if ($conn->query($sql)) {
        $messages[] = "Bookings table created";
    } else {
        $errors[] = "Error creating bookings table: " . $conn->error;
    }

    // Create settings table with more options
    $sql = "CREATE TABLE settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        salon_name VARCHAR(100) DEFAULT 'Smart Salon',
        address TEXT DEFAULT NULL,
        phone VARCHAR(20) DEFAULT NULL,
        email VARCHAR(100) DEFAULT NULL,
        currency VARCHAR(10) DEFAULT 'PKR',
        ticket_counter INT DEFAULT 0,
        opening_time TIME DEFAULT '09:00:00',
        closing_time TIME DEFAULT '22:00:00',
        logo_url VARCHAR(255) DEFAULT NULL
    ) ENGINE=InnoDB";
    if ($conn->query($sql)) {
        $messages[] = "Settings table created";
    } else {
        $errors[] = "Error creating settings table: " . $conn->error;
    }

    // Insert default admin user (password: admin123)
    $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
    $staffPass = password_hash('staff123', PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO users (username, password, name, phone, role) VALUES 
        ('admin', '$adminPass', 'Administrator', '0300-1111111', 'admin'),
        ('staff', '$staffPass', 'Staff Member', '0300-2222222', 'staff')";
    if ($conn->query($sql)) {
        $messages[] = "Default users created (admin/admin123, staff/staff123)";
    } else {
        $errors[] = "Error creating users: " . $conn->error;
    }

    // Insert demo customer (password: customer123)
    $customerPass = password_hash('customer123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO customers (username, password, name, phone, email) VALUES 
        ('customer', '$customerPass', 'Demo Customer', '0300-1234567', 'customer@example.com')";
    if ($conn->query($sql)) {
        $messages[] = "Demo customer created (customer/customer123)";
    } else {
        $errors[] = "Error creating demo customer: " . $conn->error;
    }

    // Insert default services with PKR prices
    $sql = "INSERT INTO services (name, price, duration, description) VALUES 
        ('Haircut', 500, 30, 'Professional haircut service'),
        ('Beard Trim', 300, 15, 'Beard trimming and shaping'),
        ('Hair + Beard', 700, 45, 'Complete hair and beard service'),
        ('Facial', 1500, 45, 'Relaxing facial treatment'),
        ('Hair Color', 2500, 60, 'Hair coloring service'),
        ('Kids Haircut', 350, 20, 'Haircut for children'),
        ('Head Massage', 400, 20, 'Relaxing head massage'),
        ('Shave', 250, 15, 'Clean shave service')";
    if ($conn->query($sql)) {
        $messages[] = "Default services created with PKR prices";
    } else {
        $errors[] = "Error creating services: " . $conn->error;
    }

    // Insert default chairs with barber names
    $sql = "INSERT INTO chairs (chair_number, barber_name, status) VALUES 
        (1, 'Ali', 'free'), 
        (2, 'Ahmed', 'free'), 
        (3, 'Hassan', 'free')";
    if ($conn->query($sql)) {
        $messages[] = "Default chairs created with barber names (Ali, Ahmed, Hassan)";
    } else {
        $errors[] = "Error creating chairs: " . $conn->error;
    }

    // Insert default settings
    $sql = "INSERT INTO settings (salon_name, address, phone, email, currency, ticket_counter) VALUES 
        ('Smart Salon', 'Main Boulevard, Gulberg III, Lahore', '0300-1234567', 'info@smartsalon.pk', 'PKR', 0)";
    if ($conn->query($sql)) {
        $messages[] = "Default settings created";
    } else {
        $errors[] = "Error creating settings: " . $conn->error;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Salon System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-purple-600 to-indigo-700 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl p-6 md:p-8 max-w-lg w-full">
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <div class="text-center mb-6">
                <?php if (empty($errors)): ?>
                <div class="w-20 h-20 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check text-4xl text-white"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-800">Setup Complete!</h1>
                <p class="text-gray-600">Salon System has been installed successfully</p>
                <?php else: ?>
                <div class="w-20 h-20 bg-red-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-times text-4xl text-white"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-800">Setup Had Errors</h1>
                <?php endif; ?>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4 mb-6 max-h-64 overflow-y-auto text-sm">
                <?php foreach ($messages as $msg): ?>
                    <p class="py-1 text-green-600"><i class="fas fa-check-circle mr-2"></i><?php echo $msg; ?></p>
                <?php endforeach; ?>
                <?php foreach ($errors as $err): ?>
                    <p class="py-1 text-red-600"><i class="fas fa-times-circle mr-2"></i><?php echo $err; ?></p>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($errors)): ?>
            <div class="bg-blue-50 rounded-lg p-4 mb-6">
                <h3 class="font-bold text-blue-800 mb-3">Login Credentials:</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-blue-700">
                        <span><i class="fas fa-user-shield mr-2"></i>Admin:</span>
                        <span class="font-mono">admin / admin123</span>
                    </div>
                    <div class="flex justify-between text-blue-700">
                        <span><i class="fas fa-user-tie mr-2"></i>Staff:</span>
                        <span class="font-mono">staff / staff123</span>
                    </div>
                    <div class="flex justify-between text-blue-700">
                        <span><i class="fas fa-user mr-2"></i>Customer:</span>
                        <span class="font-mono">customer / customer123</span>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 rounded-lg p-4 mb-6">
                <h3 class="font-bold text-green-800 mb-2">Default Barbers:</h3>
                <div class="flex justify-around text-green-700 text-sm">
                    <span><i class="fas fa-chair mr-1"></i>Chair 1: Ali</span>
                    <span><i class="fas fa-chair mr-1"></i>Chair 2: Ahmed</span>
                    <span><i class="fas fa-chair mr-1"></i>Chair 3: Hassan</span>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-3">
                <a href="index.php" class="bg-purple-600 text-white text-center py-3 rounded-lg font-medium hover:bg-purple-700 transition">
                    <i class="fas fa-calendar-plus mr-2"></i>Book Now
                </a>
                <a href="login.php" class="bg-gray-200 text-gray-700 text-center py-3 rounded-lg font-medium hover:bg-gray-300 transition">
                    <i class="fas fa-sign-in-alt mr-2"></i>Staff Login
                </a>
            </div>
            <?php else: ?>
            <form method="POST">
                <button type="submit" class="w-full bg-purple-600 text-white py-3 rounded-lg font-bold hover:bg-purple-700">
                    <i class="fas fa-redo mr-2"></i>Try Again
                </button>
            </form>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="text-center mb-8">
                <div class="w-20 h-20 bg-gradient-to-r from-purple-600 to-indigo-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-cut text-3xl text-white"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-800">Salon System Setup</h1>
                <p class="text-gray-600">Click below to install the database</p>
            </div>
            
            <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 mb-6">
                <h3 class="font-bold text-amber-800 mb-2"><i class="fas fa-exclamation-triangle mr-2"></i>Warning</h3>
                <p class="text-amber-700 text-sm">This will create a new database and reset all data. Make sure XAMPP MySQL is running.</p>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <h3 class="font-bold text-gray-800 mb-2">This will create:</h3>
                <ul class="text-sm text-gray-600 space-y-1">
                    <li><i class="fas fa-database text-purple-500 mr-2"></i>Database: salon_system</li>
                    <li><i class="fas fa-table text-purple-500 mr-2"></i>Tables: users, customers, services, chairs, bookings, settings</li>
                    <li><i class="fas fa-users text-purple-500 mr-2"></i>Default admin, staff & customer accounts</li>
                    <li><i class="fas fa-scissors text-purple-500 mr-2"></i>Sample services with PKR prices</li>
                    <li><i class="fas fa-chair text-purple-500 mr-2"></i>3 chairs with barbers: Ali, Ahmed, Hassan</li>
                    <li><i class="fas fa-cog text-purple-500 mr-2"></i>Shop settings (name, address, phone)</li>
                </ul>
            </div>
            
            <form method="POST">
                <button type="submit" class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-4 rounded-lg font-bold text-lg hover:opacity-90 transition">
                    <i class="fas fa-download mr-2"></i>Install Now
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
