<?php
define('FFMPEG',  '/usr/bin/ffmpeg');
define('FFPROBE', '/usr/bin/ffprobe');
define('WORK_BASE', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ffjobs');

if (!is_dir(WORK_BASE) && !@mkdir(WORK_BASE, 0770, true)) {
    throw new RuntimeException('Cannot create work dir: ' . WORK_BASE);
}

foreach ([FFMPEG, FFPROBE] as $bin) {
    if (!is_file($bin) || !is_executable($bin)) {
        throw new RuntimeException("Binary not found or not executable: $bin");
    }
}