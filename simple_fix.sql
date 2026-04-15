-- Simple fix - Remove unique constraint
-- Run this step by step in phpMyAdmin

USE resume;

-- Step 1: Check what constraints exist
SHOW CREATE TABLE resumes;

-- Step 2: If you see a FOREIGN KEY constraint, note its name and drop it first
-- Replace 'constraint_name' with the actual constraint name from Step 1
-- Example: ALTER TABLE resumes DROP FOREIGN KEY resumes_ibfk_1;

-- Step 3: Drop the unique index
ALTER TABLE resumes DROP INDEX unique_user_resume;

-- Step 4: (Optional) Re-add foreign key without unique constraint
-- ALTER TABLE resumes ADD CONSTRAINT fk_resume_user 
--     FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

