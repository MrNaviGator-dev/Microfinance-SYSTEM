CREATE TABLE IF NOT EXISTS sms_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    message TEXT NOT NULL,
    sent_date DATETIME NOT NULL,
    FOREIGN KEY (client_id) REFERENCES clients1(Id)
);
