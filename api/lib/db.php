<?php
/**
 * Tiny JSON "database" layer, with file locking so concurrent requests
 * don't corrupt data/db.json. Swap this file out for a real MySQL layer
 * later without touching any routing logic in index.php.
 */

function db_read(): array {
    $fp = fopen(DB_PATH, 'r');
    if (!$fp) {
        throw new RuntimeException('Could not open database file');
    }
    flock($fp, LOCK_SH);
    $contents = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return json_decode($contents, true);
}

function db_write(array $data): void {
    $fp = fopen(DB_PATH, 'c+');
    if (!$fp) {
        throw new RuntimeException('Could not open database file');
    }
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function generate_id(): string {
    return 'n' . bin2hex(random_bytes(4));
}

function iso_now(): string {
    return gmdate('Y-m-d\TH:i:s.v\Z');
}
