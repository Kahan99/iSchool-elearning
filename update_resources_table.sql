-- Create resources table if it doesn't exist
CREATE TABLE IF NOT EXISTS resources (
    resource_id INT AUTO_INCREMENT PRIMARY KEY,
    resource_name VARCHAR(255) NOT NULL,
    resource_path VARCHAR(255) NOT NULL,
    uploaded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Update the resources table to add new fields
ALTER TABLE resources
ADD COLUMN resource_type ENUM('lecture', 'assignment', 'ebook', 'other') DEFAULT 'other' AFTER resource_name,
ADD COLUMN resource_desc TEXT NULL AFTER resource_type,
ADD COLUMN course_id INT NULL AFTER resource_desc,
ADD COLUMN download_count INT DEFAULT 0 AFTER uploaded_by,
ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Add foreign key constraint (if not already exists)
ALTER TABLE resources
ADD CONSTRAINT fk_resources_course
FOREIGN KEY (course_id) REFERENCES course(course_id)
ON DELETE SET NULL;

-- Create a new table to track user downloads (optional for future use)
CREATE TABLE IF NOT EXISTS resource_downloads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resource_id INT NOT NULL,
    stu_id INT NOT NULL,
    download_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resource_id) REFERENCES resources(resource_id) ON DELETE CASCADE,
    FOREIGN KEY (stu_id) REFERENCES student(stu_id) ON DELETE CASCADE,
    INDEX (stu_id),
    INDEX (resource_id)
);

-- Insert some sample data into resources table (if empty)
INSERT INTO resources (resource_name, resource_type, resource_desc, course_id, resource_path, uploaded_by)
SELECT 'Introduction to PHP - Lecture Notes', 'lecture', 'Comprehensive notes covering PHP basics', c.course_id, '../downloads/php_intro_notes.pdf', 1
FROM course c
WHERE c.course_name LIKE '%PHP%' 
LIMIT 1
ON DUPLICATE KEY UPDATE resource_name = resource_name;

INSERT INTO resources (resource_name, resource_type, resource_desc, course_id, resource_path, uploaded_by)
SELECT 'JavaScript Fundamentals E-Book', 'ebook', 'Complete reference guide for JavaScript', c.course_id, '../downloads/js_fundamentals.pdf', 1
FROM course c
WHERE c.course_name LIKE '%JavaScript%'
LIMIT 1
ON DUPLICATE KEY UPDATE resource_name = resource_name;

INSERT INTO resources (resource_name, resource_type, resource_desc, course_id, resource_path, uploaded_by)
SELECT 'Database Design Assignment', 'assignment', 'Practice exercises for database normalization', c.course_id, '../downloads/db_assignment.pdf', 1
FROM course c
WHERE c.course_name LIKE '%Database%'
LIMIT 1
ON DUPLICATE KEY UPDATE resource_name = resource_name; 