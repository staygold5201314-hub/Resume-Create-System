-- Quick Fix SQL - Run this if you get errors
-- This version only adds the column, doesn't try to drop index

USE resume;

-- Just add the resume_title column (ignore if it already exists)
ALTER TABLE resumes ADD COLUMN resume_title VARCHAR(255) DEFAULT 'My Resume' AFTER user_id;

-- If you get "Duplicate column name" error, that's OK - the column already exists
-- Just run the update statement below

-- Update existing resumes to have a default title
UPDATE resumes SET resume_title = CONCAT('Resume - ', DATE_FORMAT(created_at, '%Y-%m-%d')) WHERE resume_title IS NULL OR resume_title = '';

