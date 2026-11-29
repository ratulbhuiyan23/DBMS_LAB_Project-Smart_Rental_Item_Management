DROP DATABASE IF EXISTS project_dbms;
CREATE DATABASE project_dbms CHARACTER SET utf8mb4;
USE project_dbms;

CREATE TABLE users (
    user_id    INT AUTO_INCREMENT PRIMARY KEY,     
    full_name  VARCHAR(100) NOT NULL,              
    email      VARCHAR(120) NOT NULL UNIQUE,       -- required, two users can't share an email
    phone      VARCHAR(15),                        
    role       VARCHAR(20) NOT NULL DEFAULT 'customer',  --customer or admin
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, 
    CHECK (role IN ('customer', 'admin')),        
    CHECK (CHAR_LENGTH(TRIM(full_name)) > 0)    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
