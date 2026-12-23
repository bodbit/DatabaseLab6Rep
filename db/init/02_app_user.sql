CREATE USER IF NOT EXISTS 'app_sec'@'%' IDENTIFIED BY 'appsecret';

GRANT SELECT, UPDATE (balance) ON secdemo.users TO 'app_sec'@'%';
GRANT SELECT ON secdemo.students TO 'app_sec'@'%';
GRANT SELECT, INSERT ON secdemo.messages TO 'app_sec'@'%';

FLUSH PRIVILEGES;