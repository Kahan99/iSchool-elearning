<?php
$servername = "localhost";
$username = "root";
$password = "";

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS lms_db";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db("lms_db");

// Create course table
$sql = "CREATE TABLE IF NOT EXISTS course (
    course_id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(255) NOT NULL,
    course_desc TEXT,
    course_author VARCHAR(255),
    course_img VARCHAR(255),
    course_duration VARCHAR(50),
    course_price DECIMAL(10,2),
    course_original_price DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Course table created successfully<br>";
} else {
    echo "Error creating course table: " . $conn->error . "<br>";
}

// Create student table
$sql = "CREATE TABLE IF NOT EXISTS student (
    stu_id INT AUTO_INCREMENT PRIMARY KEY,
    stu_name VARCHAR(255) NOT NULL,
    stu_email VARCHAR(255) NOT NULL UNIQUE,
    stu_pass VARCHAR(255) NOT NULL,
    stu_occ VARCHAR(255),
    stu_img VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Student table created successfully<br>";
} else {
    echo "Error creating student table: " . $conn->error . "<br>";
}

// Create courseorder table
$sql = "CREATE TABLE IF NOT EXISTS courseorder (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    stu_email VARCHAR(255) NOT NULL,
    course_id INT NOT NULL,
    status VARCHAR(50),
    respmsg TEXT,
    amount DECIMAL(10,2),
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (course_id),
    INDEX (stu_email)
)";

if ($conn->query($sql) === TRUE) {
    echo "Courseorder table created successfully<br>";
} else {
    echo "Error creating courseorder table: " . $conn->error . "<br>";
}

// Create quiz_results table
$sql = "CREATE TABLE IF NOT EXISTS quiz_results (
    result_id INT AUTO_INCREMENT PRIMARY KEY,
    stu_email VARCHAR(255) NOT NULL,
    course_id INT NOT NULL,
    score INT NOT NULL,
    total_questions INT NOT NULL,
    quiz_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (course_id),
    INDEX (stu_email)
)";

if ($conn->query($sql) === TRUE) {
    echo "Quiz results table created successfully<br>";
} else {
    echo "Error creating quiz results table: " . $conn->error . "<br>";
}

$conn->close();
echo "Database setup completed!";
?> 