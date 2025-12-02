<?php

require_once 'config/database.php';

try {
    $sql = file_get_contents('database/schema.sql');
    
    $statements = explode(';', $sql);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, is_active) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['Admin User', 'admin@bookstore.com', '1234567890', $admin_password, 1]);
    
    echo "Database setup completed successfully!\n";
    echo "Default admin credentials:\n";
    echo "Email: admin@bookstore.com\n";
    echo "Password: admin123\n";
    echo "Please change these credentials after first login!\n";
    
} catch (Exception $e) {
    echo "Error setting up database: " . $e->getMessage() . "\n";
}
?>
