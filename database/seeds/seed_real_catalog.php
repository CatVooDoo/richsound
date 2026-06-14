<?php

declare(strict_types=1);

/**
 * Seeder: реальный каталог из официальных 30-секундных превью iTunes.
 *
 * Для каждого засеянного артиста (role=author) ищем его песни в iTunes Search
 * API, определяем каноничное имя артиста (мода по топу выдачи), группируем
 * треки по альбомам и берём 1–2 альбома по 5–8 треков. Скачиваем превью
 * (.m4a/AAC) и обложку альбома локально. Длительность = 30с (превью).
 *
 * Полные оригиналы НЕ используются — только официальные превью (легально).
 *
 * Флаги:
 *   --reset      удалить ранее засеянные альбомы/треки и их файлы
 *   --limit=N    обработать только первых N артистов (для теста)
 *   --albums=N   альбомов на артиста (по умолчанию 1)
 *   --country=XX магазин iTunes (по умолчанию US)
 *
 * Запуск:
 *   docker exec richsound_php php /var/www/html/richsound/database/seeds/seed_real_catalog.php --limit=2
 */

const PROJECT_ROOT = __DIR__ . '/../..';
const TRACK_DIR     = PROJECT_ROOT . '/public/uploads/tracks';
const COVER_DIR     = PROJECT_ROOT . '/public/uploads/covers';
const TRACK_URL     = '/uploads/tracks/';
const COVER_URL     = '/uploads/covers/';

const MAX_TRACKS = 8;

$opt = getopt('', ['reset', 'limit::', 'albums::', 'country::', 'mintracks::']);
$MIN_TRACKS = isset($opt['mintracks']) ? max(2, (int) $opt['mintracks']) : 5;
$doReset      = isset($opt['reset']);
$limit        = isset($opt['limit'])   ? max(1, (int) $opt['limit'])   : PHP_INT_MAX;
$albumsPerArt = isset($opt['albums'])  ? max(1, (int) $opt['albums'])  : 1;
$country      = isset($opt['country']) ? (string) $opt['country']      : 'US';

// ─────────────────────────────────────────────────────────────
// HTTP
// ─────────────────────────────────────────────────────────────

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

/** Кадрировать по центру в квадрат и сохранить JPEG. */
function save_square_jpeg(string $srcTmp, string $dest, int $size = 600): bool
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
    $ok = imagejpeg($dst, $dest, 86);
    imagedestroy($dst);

    return $ok;
}

function norm(string $s): string
{
    return trim(mb_strtolower(preg_replace('/\s+/u', ' ', $s) ?? $s));
}

function parse_release(?string $iso): ?string
{
    if (is_string($iso) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $iso, $m) && $m[1] !== '0000') {
        return "{$m[1]}-{$m[2]}-{$m[3]}";
    }

    return null;
}

/**
 * Запрос к iTunes Search API: вернуть песни для артиста.
 * @return array<int, array<string, mixed>>
 */
function itunes_songs(string $artist, string $country): array
{
    $url = 'https://itunes.apple.com/search?' . http_build_query([
        'term'    => $artist,
        'entity'  => 'song',
        'media'   => 'music',
        'limit'   => 60,
        'country' => $country,
    ]);
    $json = http_get($url);
    if ($json === null) {
        return [];
    }
    $data = json_decode($json, true);

    return is_array($data['results'] ?? null) ? $data['results'] : [];
}

/** Каноничное имя артиста = мода artistName среди топа выдачи. */
function dominant_artist(array $results): ?string
{
    $counts = [];
    foreach (array_slice($results, 0, 18) as $r) {
        $name = (string) ($r['artistName'] ?? '');
        if ($name === '') {
            continue;
        }
        $counts[$name] = ($counts[$name] ?? 0) + 1;
    }
    if ($counts === []) {
        return null;
    }
    arsort($counts);

    return (string) array_key_first($counts);
}

// ─────────────────────────────────────────────────────────────
// БД и подготовка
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
    echo "reset: альбомы и треки удалены\n";
}

$authors = $pdo->query("SELECT id, name, created_at FROM users WHERE role='author' ORDER BY created_at ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$authors = array_slice($authors, 0, $limit);

$insAlbum = $pdo->prepare(
    'INSERT INTO albums (author_id, title, cover_path, released_at, created_at)
     VALUES (:author_id, :title, :cover_path, :released_at, :created_at)'
);
$insTrack = $pdo->prepare(
    'INSERT INTO tracks (author_id, album_id, title, file_path, cover_path, duration, plays_count, created_at)
     VALUES (:author_id, :album_id, :title, :file_path, :cover_path, :duration, :plays_count, :created_at)'
);

$endTs      = strtotime('2026-06-14 18:00:00');
$albumsMade = 0;
$tracksMade = 0;
$noData     = [];

$hasAlbums = $pdo->prepare('SELECT 1 FROM albums WHERE author_id = :id LIMIT 1');

foreach ($authors as $author) {
    $authorId = (int) $author['id'];
    $regTs    = strtotime((string) $author['created_at']);
    $name     = (string) $author['name'];

    // Бэкфилл: артистов с уже существующими альбомами не трогаем.
    $hasAlbums->execute(['id' => $authorId]);
    if ($hasAlbums->fetchColumn() !== false) {
        continue;
    }

    $results = itunes_songs($name, $country);
    usleep(300000);

    // Только треки с превью и от каноничного исполнителя.
    $canon = dominant_artist($results);
    $songs = [];
    foreach ($results as $r) {
        if (empty($r['previewUrl']) || empty($r['trackName']) || empty($r['collectionName'])) {
            continue;
        }
        if ($canon !== null && norm((string) $r['artistName']) !== norm($canon)) {
            continue;
        }
        $songs[] = $r;
    }
    // Если фильтр по артисту слишком строгий — берём все с превью.
    if (count($songs) < $MIN_TRACKS) {
        $songs = array_values(array_filter($results, static fn($r) => !empty($r['previewUrl']) && !empty($r['trackName']) && !empty($r['collectionName'])));
    }
    if (count($songs) < $MIN_TRACKS) {
        $noData[] = $name;
        echo "skip (мало превью): {$name}\n";
        continue;
    }

    // Группируем по альбомам.
    $albums = [];
    foreach ($songs as $r) {
        $col = (string) $r['collectionName'];
        $albums[$col]['meta'] ??= $r;
        $albums[$col]['tracks'][] = $r;
    }
    // Сортируем альбомы по числу треков (полноценные сверху).
    uasort($albums, static fn($a, $b) => count($b['tracks']) <=> count($a['tracks']));

    $made = 0;
    foreach ($albums as $colName => $album) {
        $colName = (string) $colName; // числовые названия («21») PHP кастит в int-ключ
        if ($made >= $albumsPerArt) {
            break;
        }
        $tracks = $album['tracks'];
        if (count($tracks) < $MIN_TRACKS) {
            continue; // слишком короткий «альбом» (часто сборник синглов) — пропускаем
        }
        // Уникальные треки по названию, ограничиваем.
        $seen = [];
        $picked = [];
        foreach ($tracks as $t) {
            $key = norm((string) $t['trackName']);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $picked[] = $t;
            if (count($picked) >= MAX_TRACKS) {
                break;
            }
        }
        if (count($picked) < $MIN_TRACKS) {
            continue;
        }

        $meta = $album['meta'];

        // Обложка альбома (hi-res).
        $art = (string) ($meta['artworkUrl100'] ?? $meta['artworkUrl60'] ?? '');
        $art = str_replace(['100x100bb', '60x60bb'], '600x600bb', $art);
        $coverName = bin2hex(random_bytes(16)) . '.jpg';
        $coverAbs  = COVER_DIR . '/' . $coverName;
        $coverUrl  = COVER_URL . $coverName;
        $tmp = tempnam(sys_get_temp_dir(), 'cov_');
        $coverOk = $art !== '' && download_to($art, $tmp) && save_square_jpeg($tmp, $coverAbs);
        @unlink($tmp);
        if (!$coverOk) {
            $coverUrl = null;
        }

        $albumCreatedTs = random_int($regTs, max($regTs + 3600, $endTs));
        $albumCreated   = date('Y-m-d H:i:s', $albumCreatedTs);
        $released       = parse_release($meta['releaseDate'] ?? null) ?? date('Y-m-d', $albumCreatedTs);

        $insAlbum->execute([
            'author_id'   => $authorId,
            'title'       => mb_substr($colName, 0, 200),
            'cover_path'  => $coverUrl,
            'released_at' => $released,
            'created_at'  => $albumCreated,
        ]);
        $albumId = (int) $pdo->lastInsertId();
        $albumsMade++;
        $made++;

        $okTracks = 0;
        foreach ($picked as $i => $t) {
            $previewUrl = (string) $t['previewUrl'];
            $ext = strtolower(pathinfo(parse_url($previewUrl, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) ?: 'm4a';
            if (!in_array($ext, ['m4a', 'mp4', 'aac', 'mp3'], true)) {
                $ext = 'm4a';
            }
            $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
            $fileAbs  = TRACK_DIR . '/' . $fileName;
            if (!download_to($previewUrl, $fileAbs)) {
                continue;
            }
            $insTrack->execute([
                'author_id'   => $authorId,
                'album_id'    => $albumId,
                'title'       => mb_substr((string) $t['trackName'], 0, 200),
                'file_path'   => TRACK_URL . $fileName,
                'cover_path'  => $coverUrl,
                'duration'    => 30, // длительность превью iTunes
                'plays_count' => random_int(0, 30) ** 3 % 90000,
                'created_at'  => date('Y-m-d H:i:s', min($endTs, $albumCreatedTs + ($i + 1) * 120)),
            ]);
            $okTracks++;
            $tracksMade++;
            usleep(120000);
        }

        printf("ok  %-20s ← %-34s [%d/%d] %s\n",
            mb_substr($name, 0, 20), mb_substr($colName, 0, 34), $okTracks, count($picked),
            $canon ? "({$canon})" : '');
    }

    if ($made === 0) {
        $noData[] = $name;
        echo "skip (нет полноценного альбома): {$name}\n";
    }
}

echo "\n================ ИТОГО ================\n";
echo "Альбомов создано: {$albumsMade}\n";
echo "Треков создано:   {$tracksMade}\n";
if ($noData !== []) {
    echo 'Без каталога (' . count($noData) . '): ' . implode(', ', $noData) . "\n";
}
