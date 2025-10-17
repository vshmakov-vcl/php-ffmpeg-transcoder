<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

define('WORK_BASE', sys_get_temp_dir() . '/ffjobs');

$job = $_GET['id'] ?? '';
if (!preg_match('~^[a-f0-9]{16}$~', $job)) { http_response_code(400); echo json_encode(['error'=>'bad id']); exit; }

$work = WORK_BASE . "/job_$job";
if (!is_dir($work)) { http_response_code(404); echo json_encode(['error'=>'not found']); exit; }

$meta = "$work/meta.json";
$prog = "$work/progress.txt";
$out  = "$work/output.mp4";

$duration = null;
if (is_file($meta)) {
    $m = json_decode(@file_get_contents($meta), true);
    if (isset($m['format']['duration'])) $duration = (float)$m['format']['duration'];
}

/* читаем только хвост файла (достаточно, чтобы поймать последние ключи) */
$txt = '';
if (is_file($prog)) {
    clearstatcache(true, $prog);
    $size = filesize($prog);
    $fp = fopen($prog, 'rb');
    if ($fp) {
        if ($size > 65536) fseek($fp, -65536, SEEK_END); // 64 КБ хвоста
        $txt = stream_get_contents($fp);
        fclose($fp);
    }
}

/* вытаскиваем ИМЕННО ПОСЛЕДНИЕ значения */
$time = null; $fps = null; $done = false;

if ($txt !== '') {
    if (preg_match_all('~^out_time_ms=(\d+)~m', $txt, $mm) && !empty($mm[1])) {
        $time = (int)end($mm[1]) / 1e6;
    } elseif (preg_match_all('~^out_time=(\d+):(\d+):([0-9.]+)~m', $txt, $mm) && !empty($mm[0])) {
        $h = (int)end($mm[1]); $mn = (int)end($mm[2]); $s = (float)end($mm[3]);
        $time = $h * 3600 + $mn * 60 + $s;
    }
    if (preg_match_all('~^fps=([0-9.]+)~m', $txt, $mm) && !empty($mm[1])) {
        $fps = end($mm[1]);
    }
    if (preg_match_all('~^progress=(\w+)~m', $txt, $mm) && !empty($mm[1])) {
        $done = (end($mm[1]) === 'end');
    }
}

$percent = null;
if ($duration !== null && $time !== null) {
    $percent = min(100, round($time / $duration * 100, 1));
} elseif ($done) {
    $percent = 100.0;
}

echo json_encode([
    'percent'  => $percent,
    'time'     => $time !== null ? round($time,2) : null,
    'duration' => $duration !== null ? round($duration,2) : null,
    'fps'      => $fps,
    'done'     => $done,
    'download' => ($done && is_file($out)) ? ("download.php?id=".$job) : null,
], JSON_UNESCAPED_SLASHES);
