<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$pdo->exec("
CREATE TABLE IF NOT EXISTS `campus_map_pins` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(120) NOT NULL,
    `zone_label` VARCHAR(80) NOT NULL,
    `description` TEXT NULL,
    `x_percent` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    `y_percent` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    `icon_type` VARCHAR(40) NOT NULL DEFAULT 'building',
    `photo_path` VARCHAR(255) NULL,
    `video_path` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$count = (int)$pdo->query('SELECT COUNT(*) FROM campus_map_pins')->fetchColumn();
if ($count === 0) {
    // Pick real downloaded photos from gallery_items so every pin has a unique real photo!
    $photos = $pdo->query('SELECT image_path FROM gallery_items ORDER BY id ASC LIMIT 8')->fetchAll(PDO::FETCH_COLUMN);
    $p = fn(int $i) => $photos[$i] ?? ($photos[0] ?? '');

    $pins = [
        ['Main Academic Block', 'SmartClasses & CBSE Wing', 'Interactive SmartClasses, spacious sunlit classrooms, and child-centric learning spaces for Grades I to XII.', 42.0, 56.0, 'graduation', $p(0), ''],
        ['Library & Philosophy Wing', 'Knowledge Sanctuary', 'Quiet reading sanctuary housing thousands of books, Sri Aurobindo & The Mother literature, and digital resources.', 28.0, 44.0, 'book', $p(1), ''],
        ['Science & STEM Labs', 'Discovery & Innovation', 'Well-equipped Physics, Chemistry, Biology, and Computer laboratories for hands-on experiential learning.', 52.0, 26.0, 'flask', $p(2), ''],
        ['Central Green Courtyard', 'Integral Assembly & Yoga', 'Lush eco-friendly lawn where students gather for morning meditation, yoga, and outdoor cultural assemblies.', 54.0, 50.0, 'leaf', $p(3), ''],
        ['Activity Hall & Theatre', 'Music, Dance & Nukkad Natak', 'Vibrant space for music, fine arts, theatre, and Nukkad Natak performances by SACNE students.', 76.0, 54.0, 'video', $p(4), 'sacne/2026/02/Nukkad-Natak-1.mp4'],
        ['Dynamic Sports Hub', 'Basketball, Cricket & Athletics', 'Expansive courts and grounds for Basketball, Cricket, Kabaddi, Badminton, Skating, and Athletics.', 72.0, 72.0, 'trophy', $p(5), ''],
        ['Montessori & Pre-Primary', '3 to 5 Years Wing', 'Sensorial learning studio designed for joyful early childhood development and life skills.', 38.0, 32.0, 'smile', $p(6), ''],
    ];

    $stmt = $pdo->prepare('INSERT INTO campus_map_pins (title, zone_label, description, x_percent, y_percent, icon_type, photo_path, video_path, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,1)');
    foreach ($pins as $idx => $pin) {
        $stmt->execute([$pin[0], $pin[1], $pin[2], $pin[3], $pin[4], $pin[5], $pin[6], $pin[7], $idx + 1]);
    }
    echo "Seeded " . count($pins) . " campus map pins.\n";
}
