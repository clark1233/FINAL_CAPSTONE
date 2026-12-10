<?php
require_once __DIR__ . '/config.php';

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    exit('Administrator access required.');
}

$reportIdInput = $_GET['id'] ?? '';
$reportId = is_string($reportIdInput) ? $reportIdInput : '';
$data = loadData();
$evidenceFile = '';
$evidenceMime = '';
foreach ($data['user_reports'] ?? [] as $report) {
    if ((string)($report['id'] ?? '') === $reportId) {
        $evidenceFile = (string)($report['evidence_file'] ?? '');
        $evidenceMime = (string)($report['evidence_mime'] ?? '');
        break;
    }
}

$path = reportEvidencePath($evidenceFile);
$allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
if ($path === null || !is_file($path) || !in_array($evidenceMime, $allowedMimes, true)) {
    http_response_code(404);
    exit('Evidence not found.');
}

$extension = pathinfo($path, PATHINFO_EXTENSION);
header('Content-Type: ' . $evidenceMime);
header('Content-Disposition: attachment; filename="report-evidence.' . $extension . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: sandbox");
readfile($path);
