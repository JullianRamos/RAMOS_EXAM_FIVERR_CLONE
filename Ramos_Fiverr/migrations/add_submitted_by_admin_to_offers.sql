-- First, make sure the users table exists and has an id column
-- Then add the new column without the foreign key constraint first
ALTER TABLE offers
ADD COLUMN submitted_by_admin INT NULL;

-- Now add the foreign key constraint
-- Make sure the referenced column has the same data type and is a primary key or has a unique constraint
ALTER TABLE offers
ADD CONSTRAINT fk_offers_submitted_by_admin
FOREIGN KEY (submitted_by_admin) REFERENCES users(id)
ON DELETE SET NULL
ON UPDATE CASCADE;
