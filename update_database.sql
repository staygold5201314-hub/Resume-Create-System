-- Update database to support multiple resumes per user
-- Run this SQL if you already have the database created

USE resume;

-- Remove unique constraint to allow multiple resumes per user
-- Check if index exists first (for MySQL 5.7+)
SET @dbname = DATABASE();
SET @tablename = 'resumes';
SET @indexname = 'unique_user_resume';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE table_schema = @dbname
    AND table_name = @tablename
    AND index_name = @indexname
  ) > 0,
  'ALTER TABLE resumes DROP INDEX unique_user_resume',
  'SELECT "Index does not exist"'
));
PREPARE alterIfExists FROM @preparedStatement;
EXECUTE alterIfExists;
DEALLOCATE PREPARE alterIfExists;

-- Add resume_title column if it doesn't exist
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE table_schema = @dbname
    AND table_name = @tablename
    AND column_name = 'resume_title'
  ) > 0,
  'SELECT "Column already exists"',
  'ALTER TABLE resumes ADD COLUMN resume_title VARCHAR(255) DEFAULT "My Resume" AFTER user_id'
));
PREPARE alterIfExists FROM @preparedStatement;
EXECUTE alterIfExists;
DEALLOCATE PREPARE alterIfExists;

-- Update existing resumes to have a default title
UPDATE resumes SET resume_title = CONCAT('Resume - ', DATE_FORMAT(created_at, '%Y-%m-%d')) WHERE resume_title IS NULL OR resume_title = '';

