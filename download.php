<?php
require __DIR__ . '/config.php';

$job = $_GET['id'] ?? '';
if (!preg_match('~^[a-f0-9]{16}$~', $job)) { http_response_code(400); exit('bad id'); }

$work = WORK_BASE . DIRECTORY_SEPARATOR . "job_$job";
$file = $work . DIRECTORY_SEPARATOR . 'output.mp4';
if (!is_file($file)) { http_response_code(404); exit('not ready'); }
$currentTime = new DateTimeImmutable("now");
header('Content-Type: video/mp4');
header('Content-Length: ' . filesize($file));
//header('Content-Disposition: attachment; filename="output.mp4"');
header('Content-Disposition: attachment; filename="' . $currentTime->format('Y-m-d_H-i-s') . '.mp4"');
header('X-Accel-Buffering: no');

$fp = fopen($file, 'rb');
while (!feof($fp)) {
    echo fread($fp, 8192);
    flush();
}
fclose($fp);
