-- Runs once, when the database server's volume is new. The same file serves MariaDB and MySQL.
-- dbaas: the site.  dbaas_test: Pest, emptied on every run.  dbaas_e2e: browser tests.
-- dbaas_trial and dbaas_trial_restore: the backup part of the hosting trial (deploy/trial), tried here first.
CREATE DATABASE IF NOT EXISTS dbaas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS dbaas_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS dbaas_e2e CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS dbaas_trial CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS dbaas_trial_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON dbaas.* TO 'dbaas'@'%';
GRANT ALL PRIVILEGES ON dbaas_test.* TO 'dbaas'@'%';
GRANT ALL PRIVILEGES ON dbaas_e2e.* TO 'dbaas'@'%';
GRANT ALL PRIVILEGES ON dbaas_trial.* TO 'dbaas'@'%';
GRANT ALL PRIVILEGES ON dbaas_trial_restore.* TO 'dbaas'@'%';
FLUSH PRIVILEGES;
