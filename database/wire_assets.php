<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$pdo->prepare('UPDATE site_settings SET setting_value = ? WHERE setting_key = ?')
    ->execute(['sacne/2025/12/cropped-logo-school-e1761587696704-270x270.jpeg', 'logo_path']);

$pdfs = [
    ['CBSE Affiliation Letter (2025-2031)', 'affiliation', 'sacne/2025/12/AFFILIATION-2025-2031-1.pdf'],
    ['Fee Structure (2026-2027)', 'fee_structure', 'sacne/2026/02/FEE-STRUCTURE-20262027.pdf'],
    ['SACNE School Background & Prospectus', 'prospectus', 'sacne/2025/12/SACNE_Background_compressed.pdf'],
    ['Land Certificate (Annexure X)', 'mandatory_disclosure', 'sacne/2025/12/Annexture-X-Land-Certificate-1.pdf'],
    ['Building Safety Certificate', 'mandatory_disclosure', 'sacne/2025/12/BUILDING-SFETY.pdf'],
    ['Society Registration Certificate', 'mandatory_disclosure', 'sacne/2025/12/certificate-of-registration-of-society.pdf'],
    ['Fire Safety Certificate', 'mandatory_disclosure', 'sacne/2025/12/Fire-Safety-Certificate-New-Formate.pdf'],
    ['Fire NOC (2026-28)', 'mandatory_disclosure', 'sacne/2026/02/fire-NOC-2026-28.pdf'],
    ['List of School Managing Committee Members', 'mandatory_disclosure', 'sacne/2025/12/List-of-School-managing-commit-member.pdf'],
    ['NOC from RBSE', 'mandatory_disclosure', 'sacne/2025/12/NOC-from-RBSE_compressed.pdf'],
    ['RTE Recognition (Manyata)', 'mandatory_disclosure', 'sacne/2025/12/RTE-MANYATA.pdf'],
];

$pdo->exec('TRUNCATE TABLE documents');
$stmt = $pdo->prepare('INSERT INTO documents (title, doc_type, academic_year, file_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)');
foreach ($pdfs as $i => $p) {
    $stmt->execute([$p[0], $p[1], '2026-27', $p[2], $i + 1]);
}

echo 'Wired logo and ' . count($pdfs) . " PDFs into database.\n";
