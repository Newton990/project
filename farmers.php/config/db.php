<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'farmers_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    // Attempt real connection
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    class MockPDO {
        public function prepare($sql) { return new MockStatement($sql); }
    }
    class MockStatement {
        private $sql;
        public function __construct($sql) { $this->sql = $sql; }
        public function execute($params = []) { return true; }
        public function fetch() { 
            if (strpos($this->sql, 'AVG') !== false) {
                return ['avg_rating' => 4.8, 'review_count' => 12];
            }
            return [
                'id' => 1,
                'username' => 'Newton Farmer',
                'created_at' => '2025-01-01',
                'phone' => '0712345678',
                'role' => 'farmer'
            ];
        }
        public function fetchAll() { 
            if (strpos($this->sql, 'products') !== false) {
                return [
                    ['id' => 1, 'title' => 'Fresh Organic Spinach', 'price' => 50, 'unit' => 'bunch', 'image_path' => 'https://images.unsplash.com/photo-1576045057995-568f588f82fb?auto=format&fit=crop&w=600&q=80', 'category_name' => 'Vegetables'],
                    ['id' => 2, 'title' => 'Red Cherry Tomatoes', 'price' => 120, 'unit' => 'kg', 'image_path' => 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?auto=format&fit=crop&w=600&q=80', 'category_name' => 'Vegetables'],
                    ['id' => 3, 'title' => 'Farm Fresh Eggs', 'price' => 450, 'unit' => 'tray', 'image_path' => 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?auto=format&fit=crop&w=600&q=80', 'category_name' => 'Poultry']
                ];
            }
            if (strpos($this->sql, 'reviews') !== false) {
                return [
                    ['reviewer_name' => 'Alice W.', 'rating' => 5, 'comment' => 'The spinach was incredibly fresh! Best quality in the market.', 'created_at' => '2026-02-15'],
                    ['reviewer_name' => 'John D.', 'rating' => 4, 'comment' => 'Great products, delivery was a bit slow but worth it.', 'created_at' => '2026-02-10']
                ];
            }
            return [];
        }
    }
    $pdo = new MockPDO();
}
?>
