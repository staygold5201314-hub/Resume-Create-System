-- Simple SQL to update database
-- Run this in phpMyAdmin or MySQL command line

USE resume;

-- Remove unique constraint (if exists) - Safe version
-- First check if index exists, then drop it
SET @index_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE table_schema = DATABASE() 
    AND table_name = 'resumes' 
    AND index_name = 'unique_user_resume'
);

SET @sql = IF(@index_exists > 0, 
    'ALTER TABLE resumes DROP INDEX unique_user_resume', 
    'SELECT "Index does not exist, skipping..."'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add resume_title column (if not exists)
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE table_schema = DATABASE() 
    AND table_name = 'resumes' 
    AND column_name = 'resume_title'
);

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE resumes ADD COLUMN resume_title VARCHAR(255) DEFAULT "My Resume" AFTER user_id', 
    'SELECT "Column already exists, skipping..."'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update existing resumes
UPDATE resumes SET resume_title = CONCAT('Resume - ', DATE_FORMAT(created_at, '%Y-%m-%d')) WHERE resume_title IS NULL OR resume_title = '';

