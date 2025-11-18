CREATE DATABASE student_db;
USE student_db;
CREATE TABLE students(
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100),
subject1 INT,
subject2 INT,
subject3 INT,
total INT,
average FLOAT
);