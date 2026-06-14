<?php

declare(strict_types=1);

/**
 * Seeder: альбомы и треки для засеянных артистов (role=author).
 *
 * Источник аудио — Internet Archive, коллекция CC-музыки `netlabels`
 * (свободные лицензии). Для каждого артиста берётся 1 альбом: скачиваются
 * 5–8 mp3, обложка релиза, проставляются длительности и даты. Настоящие
 * песни звёзд (копирайт) НЕ используются — это легальный CC-каталог.
 *
 * Флаги:
 *   --reset       удалить ранее засеянные альбомы/треки и их файлы
 *   --limit=N     обработать только первых N артистов (для теста)
 *   --albums=N    альбомов на артиста (по умолчанию 1)
 *
 * Запуск:
 *   docker exec richsound_php php /var/www/html/richsound/database/seeds/seed_catalog.php --limit=2
 */

const PROJECT_ROOT = __DIR__ . '/../..';
const TRACK_DIR     = PROJECT_ROOT . '/public/uploads/tracks';
const COVER_DIR     = PROJECT_ROOT . '/public/uploads/covers';
const TRACK_URL     = '/uploads/tracks/';
const COVER_URL     = '/uploads/covers/';

const MAX_FILE_BYTES = 12 * 1024 * 1024; // не качаем mp3 крупнее 12 МБ
const MIN_TRACKS     = 5;
const MAX_TRACKS     = 8;
const MIN_LEN        = 30;   // сек
const MAX_LEN        = 600;  // сек

// ─── параметры CLI ───────────────────────────────────────────
$opt = getopt('', ['reset', 'limit::', 'albums::']);
$doReset      = isset($opt['reset']);
$limit        = isset($opt['limit'])  ? max(1, (int) $opt['limit'])  : PHP_INT_MAX;
$albumsPerArt = isset($opt['albums']) ? max(1, (int) $opt['albums']) : 1;

$STATE_FILE = __DIR__ . '/.seed_catalog_used.json';

// ─────────────────────────────────────────────────────────────
// Утилиты
// ─────────────────────────────────────────────────────────────

function http_get(string $url, int $attempts = 4): ?string
{
    for ($i = 0; $i < $attempts; $i++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_USERAGENT      => 'RichsoundSeeder/1.0 (local dev seeding; contact: catvoodoo0@gmail.com)',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body !== false && $code === 200) {
            return (string) $body;
        }
        usleep((int) (0.5 * (2 ** $i) * 1_000_000));
    }

    return null;
}

function download_to(string $url, string $dest): bool
{
    $fp = fopen($dest, 'wb');
    if ($fp === false) {
        return false;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FILE           => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_USERAGENT      => 'RichsoundSeeder/1.0 (local dev seeding)',
    ]);
    $ok   = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fp);

    if ($ok === false || $code !== 200 || filesize($dest) < 1024) {
        @unlink($dest);
        return false;
    }

    return true;
}

/** Кадрировать по центру в квадрат и сохранить JPEG size×size. */
function save_square_jpeg(string $srcTmp, string $dest, int $size = 600): bool
{
    $mime = @mime_content_type($srcTmp);
    $src  = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($srcTmp),
        'image/png'  => @imagecreatefrompng($srcTmp),
        'image/webp' => @imagecreatefromwebp($srcTmp),
        'image/gif'  => @imagecreatefromgif($srcTmp),
        default      => false,
    };
    if ($src === false) {
        return false;
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $s = min($w, $h);
    $sx = (int) (($w - $s) / 2);
    $sy = (int) (($h - $s) / 2);
    $dst = imagecreatetruecolor($size, $size);
    imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $size, $size, $s, $s);
    imagedestroy($src);
    $ok = imagejpeg($dst, $dest, 86);
    imagedestroy($dst);

    return $ok;
}

/** Фолбэк-обложка: градиент + название альбома. */
function make_cover(string $title, string $dest, int $size = 600): bool
{
    $img  = imagecreatetruecolor($size, $size);
    $hash = crc32($title);
    $hue  = $hash % 360;
    [$r1, $g1, $b1] = hsl_rgb($hue, 0.5, 0.45);
    [$r2, $g2, $b2] = hsl_rgb(($hue + 40) % 360, 0.55, 0.25);
    for ($y = 0; $y < $size; $y++) {
        $t = $y / $size;
        $c = imagecolorallocate($img, (int) ($r1 + ($r2 - $r1) * $t), (int) ($g1 + ($g2 - $g1) * $t), (int) ($b1 + ($b2 - $b1) * $t));
        imageline($img, 0, $y, $size, $y, $c);
    }
    $ok = imagejpeg($img, $dest, 88);
    imagedestroy($img);

    return $ok;
}

/** @return array{int,int,int} */
function hsl_rgb(float $h, float $s, float $l): array
{
    $h /= 360;
    $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
    $p = 2 * $l - $q;
    $f = static function (float $t) use ($p, $q): float {
        if ($t < 0) { $t += 1; }
        if ($t > 1) { $t -= 1; }
        if ($t < 1 / 6) { return $p + ($q - $p) * 6 * $t; }
        if ($t < 1 / 2) { return $q; }
        if ($t < 2 / 3) { return $p + ($q - $p) * (2 / 3 - $t) * 6; }
        return $p;
    };
    return [(int) round($f($h + 1 / 3) * 255), (int) round($f($h) * 255), (int) round($f($h - 1 / 3) * 255)];
}

function clean_title(string $s): string
{
    $s = preg_replace('/\.[a-z0-9]{2,4}$/i', '', $s) ?? $s; // убрать расширение
    $s = str_replace(['_'], ' ', $s);
    $s = preg_replace('/\s*\[[^\]]*\]\s*/', ' ', $s) ?? $s;  // убрать [catalog]
    $s = preg_replace('/^\s*\d{1,2}\s*[-.]?\s*/', '', $s) ?? $s; // ведущий номер трека
    $s = preg_replace('/\s+/', ' ', $s) ?? $s;
    $s = trim($s);
    if ($s === '') {
        return 'Untitled';
    }
    // Аккуратный регистр.
    $s = mb_convert_case($s, MB_CASE_TITLE, 'UTF-8');

    return mb_substr($s, 0, 200);
}

function parse_date(?string $date, ?string $year): ?string
{
    if (is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $m)) {
        if ($m[1] !== '0000' && (int) $m[2] >= 1 && (int) $m[3] >= 1) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
    }
    if (is_string($year) && preg_match('/^\d{4}$/', $year) && $year !== '0000') {
        return "{$year}-01-01";
    }

    return null;
}

// ─────────────────────────────────────────────────────────────
// Пул альбомов с Internet Archive (collection: netlabels, CC)
// ─────────────────────────────────────────────────────────────

function fetch_album_pool(int $need): array
{
    $ids   = [];
    $rows  = 100;
    $page  = 1;
    $guard = 0;
    while (count($ids) < $need && $guard++ < 30) {
        $url = 'https://archive.org/advancedsearch.php?' . http_build_query([
            'q'      => 'collection:netlabels AND mediatype:audio AND licenseurl:*creativecommons*',
            'fl[]'   => 'identifier',
            'rows'   => $rows,
            'page'   => $page,
            'output' => 'json',
        ]);
        // http_build_query кодирует fl[] криво для повторов — соберём вручную нужные поля.
        $url = 'https://archive.org/advancedsearch.php'
            . '?q=' . rawurlencode('collection:netlabels AND mediatype:audio AND licenseurl:*creativecommons*')
            . '&fl[]=identifier&sort[]=downloads+desc'
            . '&rows=' . $rows . '&page=' . $page . '&output=json';

        $json = http_get($url);
        if ($json === null) {
            break;
        }
        $data = json_decode($json, true);
        $docs = $data['response']['docs'] ?? [];
        if ($docs === []) {
            break;
        }
        foreach ($docs as $d) {
            if (!empty($d['identifier'])) {
                $ids[] = (string) $d['identifier'];
            }
        }
        $page++;
        usleep(200000);
    }

    return array_values(array_unique($ids));
}

/** Метаданные альбома → [title, date, cover_id, tracks[]] или null. */
function fetch_album(string $id): ?array
{
    $json = http_get('https://archive.org/metadata/' . rawurlencode($id));
    if ($json === null) {
        return null;
    }
    $data = json_decode($json, true);
    if (!is_array($data) || empty($data['files'])) {
        return null;
    }
    $md = $data['metadata'] ?? [];

    $tracks = [];
    foreach ($data['files'] as $f) {
        $name = (string) ($f['name'] ?? '');
        if (!preg_match('/\.mp3$/i', $name)) {
            continue;
        }
        $size = (int) ($f['size'] ?? 0);
        $len  = (float) ($f['length'] ?? 0);
        if ($len <= 0 && isset($f['length']) && str_contains((string) $f['length'], ':')) {
            [$mm, $ss] = array_pad(explode(':', (string) $f['length']), 2, '0');
            $len = (int) $mm * 60 + (int) $ss;
        }
        if ($size <= 0 || $size > MAX_FILE_BYTES) {
            continue;
        }
        if ($len < MIN_LEN || $len > MAX_LEN) {
            continue;
        }
        $tracks[] = [
            'name'     => $name,
            'title'    => clean_title((string) ($f['title'] ?? pathinfo($name, PATHINFO_FILENAME))),
            'duration' => (int) round($len),
        ];
    }

    if (count($tracks) < MIN_TRACKS) {
        return null;
    }

    return [
        'title'    => clean_title((string) ($md['title'] ?? $id)),
        'released' => parse_date($md['date'] ?? null, $md['year'] ?? null),
        'cover_id' => $id,
        'tracks'   => array_slice($tracks, 0, random_int(MIN_TRACKS, MAX_TRACKS)),
    ];
}

// ─────────────────────────────────────────────────────────────
// Основной процесс
// ─────────────────────────────────────────────────────────────

$pdo = new PDO(
    'mysql:host=' . (getenv('DB_HOST') ?: 'mariadb') . ';dbname=' . (getenv('DB_DATABASE') ?: 'template') . ';charset=utf8mb4',
    getenv('DB_USERNAME') ?: 'template',
    getenv('DB_PASSWORD') ?: 'template',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

foreach ([TRACK_DIR, COVER_DIR] as $d) {
    if (!is_dir($d)) {
        mkdir($d, 0775, true);
    }
}

if ($doReset) {
    // Удаляем файлы треков и обложек, затем строки.
    foreach ($pdo->query('SELECT file_path, cover_path FROM tracks')->fetchAll(PDO::FETCH_ASSOC) as $r) {
        foreach ([$r['file_path'], $r['cover_path']] as $p) {
            if (is_string($p) && (str_starts_with($p, TRACK_URL) || str_starts_with($p, COVER_URL))) {
                @unlink(PROJECT_ROOT . '/public' . $p);
            }
        }
    }
    foreach ($pdo->query('SELECT cover_path FROM albums')->fetchAll(PDO::FETCH_COLUMN) as $p) {
        if (is_string($p) && str_starts_with($p, COVER_URL)) {
            @unlink(PROJECT_ROOT . '/public' . $p);
        }
    }
    $pdo->exec('DELETE FROM tracks');
    $pdo->exec('DELETE FROM albums');
    @unlink($STATE_FILE);
    echo "reset: альбомы и треки удалены\n";
}

$used = (is_file($STATE_FILE) ? json_decode((string) file_get_contents($STATE_FILE), true) : []) ?: [];

$authors = $pdo->query("SELECT id, name, avatar, created_at FROM users WHERE role='author' ORDER BY created_at ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$authors = array_slice($authors, 0, $limit);

$needAlbums = count($authors) * $albumsPerArt + 20; // запас
$pool = fetch_album_pool($needAlbums);
$pool = array_values(array_filter($pool, static fn($id) => !in_array($id, $used, true)));
echo 'Пул альбомов IA: ' . count($pool) . "\n";

$insAlbum = $pdo->prepare(
    'INSERT INTO albums (author_id, title, cover_path, released_at, created_at)
     VALUES (:author_id, :title, :cover_path, :released_at, :created_at)'
);
$insTrack = $pdo->prepare(
    'INSERT INTO tracks (author_id, album_id, title, file_path, cover_path, duration, plays_count, created_at)
     VALUES (:author_id, :album_id, :title, :file_path, :cover_path, :duration, :plays_count, :created_at)'
);

$poolIdx      = 0;
$albumsMade   = 0;
$tracksMade   = 0;
$endTs        = strtotime('2026-06-14 18:00:00');

foreach ($authors as $author) {
    $authorId  = (int) $author['id'];
    $regTs     = strtotime((string) $author['created_at']);

    for ($k = 0; $k < $albumsPerArt; $k++) {
        // Берём следующий валидный альбом из пула.
        $album = null;
        while ($poolIdx < count($pool)) {
            $id = $pool[$poolIdx++];
            $candidate = fetch_album($id);
            usleep(150000);
            if ($candidate !== null) {
                $album = $candidate;
                $album['id'] = $id;
                break;
            }
        }
        if ($album === null) {
            echo "!! пул исчерпан, остановка на {$author['name']}\n";
            break 2;
        }

        // Обложка альбома.
        $coverName = bin2hex(random_bytes(16)) . '.jpg';
        $coverAbs  = COVER_DIR . '/' . $coverName;
        $coverUrl  = COVER_URL . $coverName;
        $tmp = tempnam(sys_get_temp_dir(), 'cov_');
        if (download_to('https://archive.org/services/img/' . rawurlencode($album['id']), $tmp) && save_square_jpeg($tmp, $coverAbs)) {
            // ок
        } else {
            make_cover($album['title'], $coverAbs);
        }
        @unlink($tmp);

        // Дата релиза и created_at (после регистрации артиста).
        $albumCreatedTs = random_int($regTs, max($regTs + 3600, $endTs));
        $albumCreated   = date('Y-m-d H:i:s', $albumCreatedTs);
        $released       = $album['released'] ?? date('Y-m-d', $albumCreatedTs);

        $insAlbum->execute([
            'author_id'   => $authorId,
            'title'       => $album['title'],
            'cover_path'  => $coverUrl,
            'released_at' => $released,
            'created_at'  => $albumCreated,
        ]);
        $albumId = (int) $pdo->lastInsertId();
        $albumsMade++;

        // Треки.
        $okTracks = 0;
        foreach ($album['tracks'] as $i => $t) {
            $fileName = bin2hex(random_bytes(16)) . '.mp3';
            $fileAbs  = TRACK_DIR . '/' . $fileName;
            $dlUrl    = 'https://archive.org/download/' . rawurlencode($album['id']) . '/' . rawurlencode($t['name']);
            if (!download_to($dlUrl, $fileAbs)) {
                continue;
            }
            $insTrack->execute([
                'author_id'   => $authorId,
                'album_id'    => $albumId,
                'title'       => $t['title'],
                'file_path'   => TRACK_URL . $fileName,
                'cover_path'  => $coverUrl,
                'duration'    => $t['duration'],
                'plays_count' => random_int(0, 30) ** 3 % 80000, // перекос к небольшим значениям
                'created_at'  => date('Y-m-d H:i:s', min($endTs, $albumCreatedTs + ($i + 1) * 120)),
            ]);
            $okTracks++;
            $tracksMade++;
            usleep(120000);
        }

        $used[] = $album['id'];
        file_put_contents($STATE_FILE, json_encode($used));
        printf("ok  %-22s ← %-40s [%d треков]\n", mb_substr($author['name'], 0, 22), mb_substr($album['title'], 0, 40), $okTracks);
    }
}

echo "\n================ ИТОГО ================\n";
echo "Альбомов создано: {$albumsMade}\n";
echo "Треков создано:   {$tracksMade}\n";
