CREATE DATABASE IF NOT EXISTS eddekhar_wallet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS eddekhar_wallet_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON eddekhar_wallet.* TO 'eddekhar'@'%';
GRANT ALL PRIVILEGES ON eddekhar_wallet_test.* TO 'eddekhar'@'%';
FLUSH PRIVILEGES;
