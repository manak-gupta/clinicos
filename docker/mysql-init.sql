-- Separate database for the test suite, so tests never touch development data.
CREATE DATABASE IF NOT EXISTS clinicos_test;
GRANT ALL PRIVILEGES ON clinicos_test.* TO 'clinicos'@'%';
