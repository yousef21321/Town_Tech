-- Create a new database user for sahl_space
-- Replace 'sahl_user' and 'YourSecurePassword123!' with your desired username and password

CREATE USER IF NOT EXISTS 'sahl_user'@'%' IDENTIFIED BY 'YourSecurePassword123!';

-- Grant privileges on the sahl_space database only
GRANT ALL PRIVILEGES ON sahl_space.* TO 'sahl_user'@'%';

FLUSH PRIVILEGES;

-- Show the created user
SELECT user, host FROM mysql.user WHERE user = 'sahl_user';
