-- Fix unique constraint issue
-- This script removes foreign key constraints first, then the index

USE resume;

-- Step 1: Find and drop foreign key constraints that use the unique index
-- First, let's see what foreign keys exist
-- SHOW CREATE TABLE resumes;

-- Drop foreign key constraints (if any exist)
-- Note: You may need to check the actual constraint names in your database
-- Common constraint names might be: fk_resume_user, resumes_ibfk_1, etc.

-- Try to find foreign key constraints
SELECT 
    CONSTRAINT_NAME,
    TABLE_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM 
    INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE 
    TABLE_SCHEMA = 'resume'
    AND TABLE_NAME = 'resumes'
    AND REFERENCED_TABLE_NAME IS NOT NULL;

-- After finding the constraint name, drop it:
-- ALTER TABLE resumes DROP FOREIGN KEY constraint_name;

-- Step 2: Drop the unique index
ALTER TABLE resumes DROP INDEX unique_user_resume;

-- Step 3: Re-add foreign key if needed (optional, only if you had one)
-- ALTER TABLE resumes ADD CONSTRAINT fk_resume_user 
--     FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

