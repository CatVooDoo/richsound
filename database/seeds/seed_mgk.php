<?php

declare(strict_types=1);

/**
 * Точечный сидер: артист Machine Gun Kelly + альбом «Tickets To My Downfall».
 * Аватар — с Wikimedia, треки — официальные 30-сек превью iTunes (легально).
 *
 * Запуск:
 *   docker exec richsound_php php /var/www/html/richsound/database/seeds/seed_mgk.php
 */

const PROJECT_ROOT = __DIR__ . '/../..';
const AVATAR_DIR    = PROJECT_ROOT . '/public/uploads/avatars';
const TRACK_DIR     = PROJECT_ROOT . '/public/uploads/tracks';
const COVER_DIR     = PROJECT_ROOT . '/public/uploads/covers';

$ARTIST_NAME  = 'Machine Gun Kelly';
$ARTIST_EMAIL = 'mgk@gmail.com';
$ARTIST_PASS  = 'richsound2026';
$ARTIST_BIO   = 'Американский рэпер, рок-музыкант и актёр (mgk). Альбом «Tickets to My Downfall» (2020) ознаменовал его поворот к поп-панку и возглавил Billboard 200.';
$WIKI_QUERY   = 'Machine Gun Kelly musician';
$ALBUM_TITLE  = 'Tickets To My Downfall';

function http_get(string $url, int $attempts = 4): ?string
{
    for ($i = 0; $i < $attempts; $i++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 40,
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
        CURLOPT_TIMEOUT        => 60,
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

function save_square_jpeg(string $srcTmp, string $dest, int $size): bool
{
    $mime = @mime_content_type($srcTmp);
    $src  = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($srcTmp),
        'image/png'  => @imagecreatefrompng($srcTmp),
        'image/webp' => @imagecreatefromwebp($srcTmp),
        default      => false,
    };
    if ($src === false) {
        return false;
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $s = min($w, $h);
    $dst = imagecreatetruecolor($size, $size);
    imagecopyresampled($dst, $src, 0, 0, (int) (($w - $s) / 2), (int) (($h - $s) / 2), $size, $size, $s, $s);
    imagedestroy($src);
    $ok = imagejpeg($dst, $dest, 88);
    imagedestroy($dst);

    return $ok;
}

function fetch_wiki_thumb(string $query): ?string
{
    $url = 'https://en.wikipedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'prop' => 'pageimages',
        'piprop' => 'thumbnail', 'pithumbsize' => 500,
        'generator' => 'search', 'gsrsearch' => $query, 'gsrlimit' => 1, 'redirects' => 1,
    ]);
    $json = http_get($url);
    if ($json === null) {
        return null;
    }
    foreach (($json ? json_decode($json, true)['query']['pages'] ?? [] : []) as $p) {
        if (!empty($p['thumbnail']['source'])) {
            return (string) $p['thumbnail']['source'];
        }
    }

    return null;
}

// ─────────────────────────────────────────────────────────────

$pdo = new PDO(
    'mysql:host=' . (getenv('DB_HOST') ?: 'mariadb') . ';dbname=' . (getenv('DB_DATABASE') ?: 'template') . ';charset=utf8mb4',
    getenv('DB_USERNAME') ?: 'template',
    getenv('DB_PASSWORD') ?: 'template',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

foreach ([AVATAR_DIR, TRACK_DIR, COVER_DIR] as $d) {
    if (!is_dir($d)) {
        mkdir($d, 0775, true);
    }
}

// ── 1. Артист ──
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :e LIMIT 1');
$stmt->execute(['e' => $ARTIST_EMAIL]);
$artistId = (int) ($stmt->fetchColumn() ?: 0);

if ($artistId === 0) {
    // Аватар.
    $avatarUrl = null;
    $thumb = fetch_wiki_thumb($WIKI_QUERY);
    if ($thumb !== null) {
        $name = bin2hex(random_bytes(16)) . '.jpg';
        $tmp  = tempnam(sys_get_temp_dir(), 'av_');
        if (download_to($thumb, $tmp) && save_square_jpeg($tmp, AVATAR_DIR . '/' . $name, 300)) {
            $avatarUrl = '/uploads/avatars/' . $name;
        }
        @unlink($tmp);
    }

    $createdAt = date('Y-m-d H:i:s', random_int(strtotime('2026-04-01 10:00:00'), strtotime('2026-06-14 18:00:00')));
    $ins = $pdo->prepare(
        'INSERT INTO users (name, email, password, role, avatar, bio, created_at)
         VALUES (:n, :e, :p, "author", :a, :b, :c)'
    );
    $ins->execute([
        'n' => $ARTIST_NAME, 'e' => $ARTIST_EMAIL,
        'p' => password_hash($ARTIST_PASS, PASSWORD_DEFAULT),
        'a' => $avatarUrl, 'b' => $ARTIST_BIO, 'c' => $createdAt,
    ]);
    $artistId = (int) $pdo->lastInsertId();
    echo "артист создан: {$ARTIST_NAME} (id={$artistId}, avatar=" . ($avatarUrl ? 'wiki' : 'none') . ", {$createdAt})\n";
} else {
    echo "артист уже существует: {$ARTIST_NAME} (id={$artistId})\n";
    $createdAt = (string) $pdo->query("SELECT created_at FROM users WHERE id={$artistId}")->fetchColumn();
}

// Идемпотентность: если альбом уже есть — выходим.
$chk = $pdo->prepare('SELECT id FROM albums WHERE author_id = :a AND title = :t LIMIT 1');
$chk->execute(['a' => $artistId, 't' => $ALBUM_TITLE]);
if ($chk->fetchColumn()) {
    echo "альбом «{$ALBUM_TITLE}» уже загружен — пропуск.\n";
    exit;
}

// ── 2. Альбом из iTunes ──
$url = 'https://itunes.apple.com/search?' . http_build_query([
    'term' => 'Machine Gun Kelly Tickets to my downfall',
    'entity' => 'song', 'media' => 'music', 'limit' => 50, 'country' => 'US',
]);
$results = json_decode((string) http_get($url), true)['results'] ?? [];

$picked = [];
$seen   = [];
$meta   = null;
foreach ($results as $r) {
    if (empty($r['previewUrl']) || empty($r['trackName'])) {
        continue;
    }
    if (strcasecmp((string) ($r['collectionName'] ?? ''), $ALBUM_TITLE) !== 0) {
        continue;
    }
    if (strcasecmp((string) ($r['artistName'] ?? ''), 'mgk') !== 0) {
        continue; // отсечь коллаб-варианты (mgk & ...)
    }
    $key = mb_strtolower((string) $r['trackName']);
    if (isset($seen[$key])) {
        continue;
    }
    $seen[$key] = true;
    $meta ??= $r;
    $picked[(int) ($r['trackNumber'] ?? count($picked) + 1)] = $r;
}
ksort($picked);

if ($picked === []) {
    fwrite(STDERR, "Не нашёл треков альбома «{$ALBUM_TITLE}» в iTunes.\n");
    exit(1);
}

// Обложка.
$art = str_replace('100x100bb', '600x600bb', (string) ($meta['artworkUrl100'] ?? ''));
$coverUrl = null;
if ($art !== '') {
    $cname = bin2hex(random_bytes(16)) . '.jpg';
    $tmp   = tempnam(sys_get_temp_dir(), 'cov_');
    if (download_to($art, $tmp) && save_square_jpeg($tmp, COVER_DIR . '/' . $cname, 600)) {
        $coverUrl = '/uploads/covers/' . $cname;
    }
    @unlink($tmp);
}

$released = '2026-06-14';
if (preg_match('/^(\d{4}-\d{2}-\d{2})/', (string) ($meta['releaseDate'] ?? ''), $m)) {
    $released = $m[1];
}
$albumCreated = date('Y-m-d H:i:s', random_int(strtotime($createdAt), strtotime('2026-06-14 18:00:00')));

$insAlbum = $pdo->prepare(
    'INSERT INTO albums (author_id, title, cover_path, released_at, created_at)
     VALUES (:a, :t, :c, :r, :ca)'
);
$insAlbum->execute(['a' => $artistId, 't' => $ALBUM_TITLE, 'c' => $coverUrl, 'r' => $released, 'ca' => $albumCreated]);
$albumId = (int) $pdo->lastInsertId();

$insTrack = $pdo->prepare(
    'INSERT INTO tracks (author_id, album_id, title, file_path, cover_path, duration, plays_count, created_at)
     VALUES (:a, :al, :t, :f, :c, 30, :p, :ca)'
);

$ok = 0;
$i  = 0;
foreach ($picked as $r) {
    $preview = (string) $r['previewUrl'];
    $ext = strtolower(pathinfo((string) parse_url($preview, PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'm4a';
    if (!in_array($ext, ['m4a', 'mp4', 'aac', 'mp3'], true)) {
        $ext = 'm4a';
    }
    $fname = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!download_to($preview, TRACK_DIR . '/' . $fname)) {
        echo "  ! не скачался: {$r['trackName']}\n";
        continue;
    }
    $insTrack->execute([
        'a' => $artistId, 'al' => $albumId, 't' => mb_substr((string) $r['trackName'], 0, 200),
        'f' => '/uploads/tracks/' . $fname, 'c' => $coverUrl,
        'p' => random_int(0, 30) ** 3 % 90000,
        'ca' => date('Y-m-d H:i:s', min(strtotime('2026-06-14 18:00:00'), strtotime($albumCreated) + ($i + 1) * 120)),
    ]);
    printf("  ok  %2d. %s\n", (int) ($r['trackNumber'] ?? $i + 1), $r['trackName']);
    $ok++;
    $i++;
    usleep(120000);
}

echo "\nАльбом «{$ALBUM_TITLE}» загружен: {$ok} треков, обложка=" . ($coverUrl ? 'iTunes' : 'нет') . ", релиз {$released}.\n";
