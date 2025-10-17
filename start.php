<?php
// start.php — принимает файл, создаёт задачу, запускает ffmpeg в фоне, всегда отвечает JSON

while (ob_get_level() > 0) { ob_end_clean(); }
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');         // чтобы варнинги не лезли в JSON
ini_set('log_errors', '1');             // ошибки пишем в системный лог
error_reporting(E_ALL);

// === CONFIG ===
define('FFMPEG',  '/usr/bin/ffmpeg');
define('FFPROBE', '/usr/bin/ffprobe');
define('WORK_BASE', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ffjobs');

// === УТИЛИТЫ ===
function jexit($code, $data) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}
function ensure_setup() {
    if (!is_dir(WORK_BASE) && !@mkdir(WORK_BASE, 0770, true)) {
        jexit(500, ['error' => 'Cannot create work dir: '.WORK_BASE]);
    }
    foreach ([FFMPEG, FFPROBE] as $bin) {
        if (!is_file($bin) || !is_executable($bin)) {
            jexit(500, ['error' => "Binary not found or not executable: $bin"]);
        }
    }
}

// === PING для теста соединения/прав ===
if (isset($_GET['ping'])) {
    ensure_setup();
    jexit(200, ['ok' => true, 'ffmpeg' => FFMPEG, 'ffprobe' => FFPROBE]);
}

try {
    ensure_setup();

    // Проверяем метод и файл
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) {
        jexit(400, ['error' => 'No file (POST multipart/form-data with "file")']);
    }
    if (!is_uploaded_file($_FILES['file']['tmp_name'])) {
        jexit(400, ['error' => 'Bad upload tmp_name']);
    }

    // Создаём job
    $job  = bin2hex(random_bytes(8));
    $work = WORK_BASE . DIRECTORY_SEPARATOR . "job_$job";
    if (!@mkdir($work, 0770, true)) {
        jexit(500, ['error' => 'Cannot create job dir']);
    }

    $in   = $work . DIRECTORY_SEPARATOR . 'input';
    $out  = $work . DIRECTORY_SEPARATOR . 'output.mp4';
    $meta = $work . DIRECTORY_SEPARATOR . 'meta.json';
    $prog = $work . DIRECTORY_SEPARATOR . 'progress.txt';
    $log  = $work . DIRECTORY_SEPARATOR . 'ffmpeg.log';
    $pidf = $work . DIRECTORY_SEPARATOR . 'pid';
    $req  = $work . DIRECTORY_SEPARATOR . 'request.json';

    // Сохраняем краткую инфу о запросе (на всякий случай)
    file_put_contents($req, json_encode([
        'time' => date('c'),
        'ip'   => $_SERVER['REMOTE_ADDR'] ?? null,
        'ua'   => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'size' => $_FILES['file']['size'] ?? null,
        'name' => $_FILES['file']['name'] ?? null,
    ], JSON_UNESCAPED_SLASHES));

    // Перемещаем загрузку
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $in)) {
        jexit(500, ['error' => 'Cannot move uploaded file']);
    }

    // Узнаём длительность (для процентов)
    $cmdProbe = sprintf('%s -v error -show_format -of json %s',
        escapeshellarg(FFPROBE),
        escapeshellarg($in)
    );
    $probeJson = shell_exec($cmdProbe);
    file_put_contents($meta, $probeJson ?: '{}');

    $cmd = sprintf(
        '%s -y -hide_banner -loglevel error -i %s ' .
        '-c:v hevc_qsv -preset fast -pix_fmt nv12 -b:v 2M ' .
        '-c:a aac -b:a 96k ' .
        '%s -progress file:%s',
        escapeshellarg(FFMPEG),
        escapeshellarg($in),
        escapeshellarg($out),
        escapeshellarg($prog)
    );

    // Запуск в фоне: stdout/stderr -> ffmpeg.log, PID -> pid
    $nohup = sprintf('nohup %s > %s 2>&1 & echo $! > %s',
        $cmd,
        escapeshellarg($log),
        escapeshellarg($pidf)
    );

    $cwd = getcwd();
    chdir($work);
    exec($nohup, $outLines, $rc);
    chdir($cwd);

    // Быстрая проверка: создался ли PID
    $pid = @trim(@file_get_contents($pidf));
    if ($pid === '') {
        // Если PID не записался — вернём лог для диагностики
        $fflog = is_file($log) ? substr(file_get_contents($log), 0, 2000) : null;
        jexit(500, ['error' => 'Failed to start ffmpeg', 'log' => $fflog, 'cmd' => $cmd]);
    }

    jexit(200, ['job' => $job]);

} catch (Throwable $e) {
    // Гарантированный JSON на любой фатал
    jexit(500, ['error' => $e->getMessage()]);
}
