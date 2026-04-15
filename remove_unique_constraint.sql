-- Remove unique constraint to allow multiple resumes per user
-- Run this in phpMyAdmin

USE resume;

-- Method 1: Try to drop the index directly (if it exists)
-- If you get an error, the index doesn't exist and you can skip this
ALTER TABLE resumes DROP INDEX unique_user_resume;

-- If the above fails, try this alternative method:
-- First check what indexes exist:
-- SHOW INDEXES FROM resumes;

-- Then drop the specific index by name (replace 'unique_user_resume' with actual index name if different)
-- ALTER TABLE resumes DROP INDEX unique_user_resume;

