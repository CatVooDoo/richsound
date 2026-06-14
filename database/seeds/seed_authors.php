<?php

declare(strict_types=1);

/**
 * Seeder: популярные исполнители (role=author) + админ-аккаунт.
 *
 * - Аватарки берутся с Wikimedia Commons через Wikipedia API (pageimages),
 *   квадратно кадрируются до 300×300 JPEG. Если фото не найдено — генерируется
 *   плейсхолдер (градиент + инициалы) через GD.
 * - Био — короткие нейтральные описания на русском.
 * - Даты регистрации равномерно распределены с 2026-04-01 по 2026-06-14.
 * - Пароль у всех авторов единый (см. $AUTHOR_PASSWORD); пары email/пароль
 *   выгружаются в database/seeds/seed_authors_credentials.csv.
 *
 * Запуск (внутри php-контейнера):
 *   docker exec richsound_php php /var/www/html/richsound/database/seeds/seed_authors.php
 */

const PROJECT_ROOT = __DIR__ . '/../..';
const AVATAR_DIR   = PROJECT_ROOT . '/public/uploads/avatars';
const AVATAR_URL   = '/uploads/avatars/';

$AUTHOR_PASSWORD = 'richsound2026';

$ADMIN = [
    'name'     => 'Кирилл',
    'email'    => 'catvoodoo0@gmail.com',
    'password' => 'admincatvoodoo1',
    'date'     => '2026-04-01 09:00:00',
];

/**
 * Артисты. lang — раздел Википедии для поиска фото и канонического имени.
 * Каждая запись: [имя, lang, wiki-запрос для поиска, домен email, био].
 */
$RU = 'ru';
$EN = 'en';

$ARTISTS = [
    // ───────── Российские (30) ─────────
    ['Баста', $RU, 'Баста музыкант', 'gmail.com', 'Российский рэп-исполнитель, продюсер и основатель лейбла Gazgolder.'],
    ['Oxxxymiron', $RU, 'Oxxxymiron', 'gmail.com', 'Рэпер и поэт, один из самых влиятельных авторов русского хип-хопа.'],
    ['Скриптонит', $RU, 'Скриптонит', 'gmail.com', 'Музыкант и продюсер, смешивающий хип-хоп, R&B и электронику.'],
    ['Егор Крид', $RU, 'Егор Крид', 'mail.ru', 'Поп-исполнитель, резидент лейбла Black Star.'],
    ['Макс Корж', $RU, 'Макс Корж', 'gmail.com', 'Артист из Беларуси, соединяющий хип-хоп, поп и танцевальную музыку.'],
    ['Zivert', $RU, 'Zivert', 'yandex.ru', 'Российская поп-певица, известная хитами «Life» и «Credo».'],
    ['Полина Гагарина', $RU, 'Гагарина Полина певица', 'mail.ru', 'Певица и актриса, представляла Россию на «Евровидении-2015».'],
    ['Дима Билан', $RU, 'Дима Билан', 'gmail.com', 'Поп-певец, победитель «Евровидения-2008».'],
    ['Леонид Агутин', $RU, 'Леонид Агутин', 'mail.ru', 'Певец, композитор, мастер латино-поп и джаза.'],
    ['Земфира', $RU, 'Земфира', 'gmail.com', 'Рок-певица и автор песен, одна из ключевых фигур русского рока.'],
    ['Сергей Лазарев', $RU, 'Сергей Лазарев певец', 'yandex.ru', 'Поп-певец и актёр, дважды представлял Россию на «Евровидении».'],
    ['Филипп Киркоров', $RU, 'Филипп Киркоров', 'mail.ru', 'Эстрадный артист, один из самых титулованных певцов России.'],
    ['Валерий Меладзе', $RU, 'Валерий Меладзе', 'gmail.com', 'Поп-певец с узнаваемым лирическим репертуаром.'],
    ['Ани Лорак', $RU, 'Ани Лорак', 'gmail.com', 'Эстрадная певица, известная мощным вокалом.'],
    ['Нюша', $RU, 'Нюша певица', 'yandex.ru', 'Поп-певица и автор песен, популярная в 2010-х.'],
    ['Тимати', $RU, 'Тимати', 'gmail.com', 'Рэпер, предприниматель, основатель лейбла Black Star.'],
    ['Гуф', $RU, 'Гуф рэпер', 'mail.ru', 'Один из пионеров российского хип-хопа, экс-участник Centr.'],
    ['Noize MC', $RU, 'Noize MC', 'gmail.com', 'Рэп-рок-исполнитель и автор остросоциальных текстов.'],
    ['Каста', $RU, 'Каста группа', 'gmail.com', 'Легендарная рэп-группа из Ростова-на-Дону.'],
    ['Мот', $RU, 'Мот музыкант', 'yandex.ru', 'Поп-рэп-исполнитель, резидент Black Star.'],
    ['Элджей', $RU, 'Элджей', 'gmail.com', 'Артист в жанрах клауд-рэп и поп, автор хита «Розовое вино».'],
    ['Markul', $RU, 'Markul', 'gmail.com', 'Рэпер и автор песен, известный коллаборациями с Oxxxymiron.'],
    ['Pharaoh', $RU, 'Pharaoh рэпер', 'gmail.com', 'Один из основателей новой волны русского клауд-рэпа.'],
    ['Хаски', $RU, 'Хаски рэпер', 'mail.ru', 'Рэпер и поэт, известный экспериментальным звучанием.'],
    ['Григорий Лепс', $RU, 'Григорий Лепс', 'mail.ru', 'Эстрадный певец с мощным узнаваемым голосом.'],
    ['Валерия', $RU, 'Валерия певица', 'yandex.ru', 'Народная артистка России, поп-исполнительница.'],
    ['Алла Пугачёва', $RU, 'Алла Пугачёва', 'mail.ru', 'Легенда советской и российской эстрады.'],
    ['Виктор Цой', $RU, 'Виктор Цой', 'gmail.com', 'Лидер группы «Кино», культовая фигура русского рока.'],
    ['Сплин', $RU, 'Сплин группа', 'gmail.com', 'Рок-группа во главе с Александром Васильевым.'],
    ['Мумий Тролль', $RU, 'Мумий Тролль', 'gmail.com', 'Рок-группа Ильи Лагутенко, пионеры «рок-н-ролла» 90-х.'],

    // ───────── Зарубежные (20) ─────────
    ['The Weeknd', $EN, 'The Weeknd', 'gmail.com', 'Канадский поп- и R&B-исполнитель, автор хита «Blinding Lights».'],
    ['Drake', $EN, 'Drake musician', 'gmail.com', 'Канадский рэпер и певец, один из самых стримингуемых артистов мира.'],
    ['Billie Eilish', $EN, 'Billie Eilish', 'icloud.com', 'Американская певица, обладательница нескольких премий «Грэмми».'],
    ['Dua Lipa', $EN, 'Dua Lipa', 'gmail.com', 'Британская поп-певица, автор альбома «Future Nostalgia».'],
    ['Ed Sheeran', $EN, 'Ed Sheeran', 'outlook.com', 'Британский певец и автор песен, один из самых успешных артистов десятилетия.'],
    ['Eminem', $EN, 'Eminem', 'gmail.com', 'Американский рэпер, один из самых влиятельных в истории жанра.'],
    ['Rihanna', $EN, 'Rihanna', 'gmail.com', 'Барбадосская певица и предпринимательница.'],
    ['Taylor Swift', $EN, 'Taylor Swift', 'gmail.com', 'Американская певица и автор песен, феномен поп-музыки.'],
    ['Ye', $EN, 'Kanye West', 'gmail.com', 'Американский рэпер и продюсер, ранее известный как Kanye West.'],
    ['Travis Scott', $EN, 'Travis Scott', 'gmail.com', 'Американский рэпер и продюсер, автор альбома «Astroworld».'],
    ['Post Malone', $EN, 'Post Malone', 'icloud.com', 'Американский исполнитель на стыке хип-хопа, попа и рока.'],
    ['Ariana Grande', $EN, 'Ariana Grande', 'gmail.com', 'Американская поп-певица с узнаваемым вокальным диапазоном.'],
    ['Bruno Mars', $EN, 'Bruno Mars', 'gmail.com', 'Американский певец, мастер ретро-попа и фанка.'],
    ['Coldplay', $EN, 'Coldplay', 'outlook.com', 'Британская рок-группа, одна из самых популярных в мире.'],
    ['Imagine Dragons', $EN, 'Imagine Dragons', 'gmail.com', 'Американская поп-рок-группа, известная хитом «Believer».'],
    ['Kendrick Lamar', $EN, 'Kendrick Lamar', 'gmail.com', 'Американский рэпер, лауреат Пулитцеровской премии.'],
    ['SZA', $EN, 'SZA singer', 'gmail.com', 'Американская R&B-певица и автор песен.'],
    ['Bad Bunny', $EN, 'Bad Bunny', 'gmail.com', 'Пуэрто-риканский исполнитель, икона латинского трэпа и реггетона.'],
    ['David Guetta', $EN, 'David Guetta', 'gmail.com', 'Французский диджей и продюсер электронной музыки.'],
    ['Adele', $EN, 'Adele singer', 'outlook.com', 'Британская певица с мировым признанием, автор альбома «21».'],
];

/**
 * Запасной поиск в англоязычной Википедии для российских артистов —
 * там у многих есть свободное фото на Wikimedia Commons, тогда как в
 * ru.wikipedia портрет нередко несвободный (fair-use) и API его не отдаёт.
 */
$EN_FALLBACK = [
    'Баста'           => 'Basta rapper',
    'Oxxxymiron'      => 'Oxxxymiron',
    'Скриптонит'      => 'Scriptonite musician',
    'Егор Крид'       => 'Egor Kreed',
    'Макс Корж'       => 'Max Korzh',
    'Zivert'          => 'Zivert',
    'Полина Гагарина' => 'Polina Gagarina',
    'Дима Билан'      => 'Dima Bilan',
    'Леонид Агутин'   => 'Leonid Agutin',
    'Земфира'         => 'Zemfira',
    'Сергей Лазарев'  => 'Sergey Lazarev',
    'Филипп Киркоров' => 'Philipp Kirkorov',
    'Валерий Меладзе' => 'Valery Meladze',
    'Ани Лорак'       => 'Ani Lorak',
    'Нюша'            => 'Nyusha',
    'Тимати'          => 'Timati',
    'Гуф'             => 'Guf rapper',
    'Noize MC'        => 'Noize MC',
    'Каста'           => 'Kasta band',
    'Мот'             => 'Mot singer',
    'Элджей'          => 'Eldzhey',
    'Markul'          => 'Markul',
    'Pharaoh'         => 'Pharaoh rapper',
    'Хаски'           => 'Husky rapper Russian',
    'Григорий Лепс'   => 'Grigory Leps',
    'Валерия'         => 'Valeriya singer',
    'Алла Пугачёва'   => 'Alla Pugacheva',
    'Виктор Цой'      => 'Viktor Tsoi',
    'Сплин'           => 'Splean band',
    'Мумий Тролль'    => 'Mumiy Troll',
];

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
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_USERAGENT      => 'RichsoundSeeder/1.0 (local dev seeding; contact: catvoodoo0@gmail.com)',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body !== false && $code === 200) {
            return (string) $body;
        }

        // 429/5xx или сетевой сбой — ждём с нарастающим бэкоффом и повторяем.
        usleep((int) ((0.5 * (2 ** $i)) * 1_000_000));
    }

    return null;
}

/** Найти URL фото-превью статьи через pageimages. */
function fetch_wiki_thumb(string $lang, string $query): ?string
{
    $url = "https://{$lang}.wikipedia.org/w/api.php?" . http_build_query([
        'action'      => 'query',
        'format'      => 'json',
        'prop'        => 'pageimages',
        'piprop'      => 'thumbnail',
        'pithumbsize' => 500,
        'generator'   => 'search',
        'gsrsearch'   => $query,
        'gsrlimit'    => 1,
        'redirects'   => 1,
    ]);

    $json = http_get($url);
    if ($json === null) {
        return null;
    }

    $data  = json_decode($json, true);
    $pages = $data['query']['pages'] ?? [];

    foreach ($pages as $page) {
        if (!empty($page['thumbnail']['source'])) {
            return (string) $page['thumbnail']['source'];
        }
    }

    return null;
}

/** Скачать изображение во временный файл. */
function download_image(string $url): ?string
{
    $bytes = http_get($url);
    if ($bytes === null || strlen($bytes) < 500) {
        return null;
    }

    $tmp = tempnam(sys_get_temp_dir(), 'av_');
    file_put_contents($tmp, $bytes);

    return $tmp;
}

/** Кадрировать по центру в квадрат и сохранить JPEG 300×300. */
function save_square_jpeg(string $srcTmp, string $dest, int $size = 300): bool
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
    // Кадрируем по центру по горизонтали, чуть выше центра по вертикали (лица).
    $sx = (int) (($w - $s) / 2);
    $sy = (int) max(0, (($h - $s) / 2) * 0.6);

    $dst = imagecreatetruecolor($size, $size);
    imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $size, $size, $s, $s);
    imagedestroy($src);

    $ok = imagejpeg($dst, $dest, 88);
    imagedestroy($dst);

    return $ok;
}

/** Плейсхолдер: вертикальный градиент + инициалы. */
function make_initials_avatar(string $name, string $dest, int $size = 300): bool
{
    $img = imagecreatetruecolor($size, $size);

    // Цвет из хэша имени.
    $hash = crc32($name);
    $hue  = $hash % 360;
    [$r1, $g1, $b1] = hsl_to_rgb($hue, 0.55, 0.45);
    [$r2, $g2, $b2] = hsl_to_rgb(($hue + 25) % 360, 0.60, 0.28);

    for ($y = 0; $y < $size; $y++) {
        $t = $y / $size;
        $r = (int) ($r1 + ($r2 - $r1) * $t);
        $g = (int) ($g1 + ($g2 - $g1) * $t);
        $b = (int) ($b1 + ($b2 - $b1) * $t);
        $col = imagecolorallocate($img, $r, $g, $b);
        imageline($img, 0, $y, $size, $y, $col);
    }

    // Инициалы.
    $initials = initials_of($name);
    $white    = imagecolorallocate($img, 255, 255, 255);

    // Рисуем на маленьком холсте встроенным шрифтом и масштабируем.
    $fw    = imagefontwidth(5);
    $fh    = imagefontheight(5);
    $tw    = $fw * strlen($initials);
    $tmp   = imagecreatetruecolor($tw + 4, $fh + 4);
    $bg    = imagecolorallocate($tmp, 0, 0, 0);
    imagecolortransparent($tmp, $bg);
    imagefill($tmp, 0, 0, $bg);
    $tWhite = imagecolorallocate($tmp, 255, 255, 255);
    imagestring($tmp, 5, 2, 2, $initials, $tWhite);

    $scale  = (int) ($size * 0.42);
    $scaled = imagescale($tmp, $scale, (int) ($scale * ($fh + 4) / ($tw + 4)), IMG_BICUBIC);
    imagedestroy($tmp);

    if ($scaled !== false) {
        $dx = (int) (($size - imagesx($scaled)) / 2);
        $dy = (int) (($size - imagesy($scaled)) / 2);
        imagecopy($img, $scaled, $dx, $dy, 0, 0, imagesx($scaled), imagesy($scaled));
        imagedestroy($scaled);
    }

    $ok = imagejpeg($img, $dest, 90);
    imagedestroy($img);

    return $ok;
}

function initials_of(string $name): string
{
    $name  = trim($name);
    $parts = preg_split('/\s+/u', $name) ?: [];
    $first = mb_substr($parts[0] ?? '?', 0, 1);
    $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';

    return mb_strtoupper($first . $second);
}

/** @return array{int,int,int} */
function hsl_to_rgb(float $h, float $s, float $l): array
{
    $h /= 360;
    $r = $g = $b = $l;
    if ($s > 0) {
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $r = hue2rgb($p, $q, $h + 1 / 3);
        $g = hue2rgb($p, $q, $h);
        $b = hue2rgb($p, $q, $h - 1 / 3);
    }

    return [(int) round($r * 255), (int) round($g * 255), (int) round($b * 255)];
}

function hue2rgb(float $p, float $q, float $t): float
{
    if ($t < 0) {
        $t += 1;
    }
    if ($t > 1) {
        $t -= 1;
    }
    if ($t < 1 / 6) {
        return $p + ($q - $p) * 6 * $t;
    }
    if ($t < 1 / 2) {
        return $q;
    }
    if ($t < 2 / 3) {
        return $p + ($q - $p) * (2 / 3 - $t) * 6;
    }

    return $p;
}

/** Транслитерация для slug/email. */
function slugify(string $name): string
{
    $map = [
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh',
        'з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o',
        'п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'ts',
        'ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
    ];
    $s = mb_strtolower($name);
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/', '', $s) ?? '';

    return $s !== '' ? $s : ('artist' . substr(md5($name), 0, 6));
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

if (!is_dir(AVATAR_DIR)) {
    mkdir(AVATAR_DIR, 0775, true);
}

// Сброс ранее засеянных авторов (--reset): удаляем их аватарки и строки.
if (in_array('--reset', $argv, true)) {
    $old = $pdo->query("SELECT avatar FROM users WHERE role = 'author'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($old as $av) {
        if (is_string($av) && str_starts_with($av, AVATAR_URL)) {
            @unlink(PROJECT_ROOT . '/public' . $av);
        }
    }
    $deleted = $pdo->exec("DELETE FROM users WHERE role = 'author'");
    echo "reset: удалено авторов — {$deleted}\n";
}

$insert = $pdo->prepare(
    'INSERT INTO users (name, email, password, role, avatar, bio, created_at)
     VALUES (:name, :email, :password, :role, :avatar, :bio, :created_at)'
);
$exists = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');

// Равномерные даты 2026-04-01 → 2026-06-14, перемешанные.
$start = strtotime('2026-04-01 10:00:00');
$end   = strtotime('2026-06-14 18:00:00');
$n     = count($ARTISTS);
$dates = [];
for ($i = 0; $i < $n; $i++) {
    $base = (int) ($start + ($end - $start) * $i / max(1, $n - 1));
    $base += random_int(-18000, 18000); // ±5 ч джиттера
    $dates[] = date('Y-m-d H:i:s', $base);
}
shuffle($dates);

$credentials = [];
$report      = [];

// ── Админ ──
$exists->execute(['email' => $ADMIN['email']]);
if ($exists->fetch()) {
    echo "admin: уже существует ({$ADMIN['email']}), пропуск\n";
} else {
    $insert->execute([
        'name'       => $ADMIN['name'],
        'email'      => $ADMIN['email'],
        'password'   => password_hash($ADMIN['password'], PASSWORD_DEFAULT),
        'role'       => 'admin',
        'avatar'     => null,
        'bio'        => null,
        'created_at' => $ADMIN['date'],
    ]);
    echo "admin: создан ({$ADMIN['email']})\n";
}

// ── Авторы ──
$idx       = 0;
$withPhoto = 0;
$generated = 0;

foreach ($ARTISTS as $a) {
    [$name, $lang, $query, $domain, $bio] = $a;
    $slug  = slugify($name);
    $email = $slug . '@' . $domain;

    $exists->execute(['email' => $email]);
    if ($exists->fetch()) {
        echo "skip (exists): {$name} <{$email}>\n";
        $idx++;
        continue;
    }

    // Аватар.
    $fileName  = bin2hex(random_bytes(16)) . '.jpg';
    $destAbs   = AVATAR_DIR . '/' . $fileName;
    $avatarUrl = AVATAR_URL . $fileName;
    $source    = 'generated';

    // Кандидаты поиска: основной раздел, затем en-fallback для РФ-артистов.
    $candidates = [[$lang, $query]];
    if ($lang !== $EN && isset($EN_FALLBACK[$name])) {
        $candidates[] = [$EN, $EN_FALLBACK[$name]];
    }

    $saved = false;
    foreach ($candidates as [$clang, $cquery]) {
        $thumb = fetch_wiki_thumb($clang, $cquery);
        if ($thumb === null) {
            continue;
        }
        $tmp = download_image($thumb);
        if ($tmp !== null) {
            $saved = save_square_jpeg($tmp, $destAbs);
            @unlink($tmp);
        }
        if ($saved) {
            break;
        }
        usleep(120000);
    }

    if ($saved) {
        $source = 'wiki';
        $withPhoto++;
    } else {
        if (!make_initials_avatar($name, $destAbs)) {
            $avatarUrl = null;
        }
        $generated++;
    }

    $insert->execute([
        'name'       => $name,
        'email'      => $email,
        'password'   => password_hash($AUTHOR_PASSWORD, PASSWORD_DEFAULT),
        'role'       => 'author',
        'avatar'     => $avatarUrl,
        'bio'        => $bio,
        'created_at' => $dates[$idx],
    ]);

    $credentials[] = [$name, $email, $AUTHOR_PASSWORD, $dates[$idx], $source];
    printf("ok  [%-9s] %-22s %-32s %s\n", $source, $name, $email, $dates[$idx]);
    $idx++;

    usleep(150000); // вежливая пауза для Wikipedia API
}

// ── CSV с учётками ──
$csvPath = __DIR__ . '/seed_authors_credentials.csv';
$fh = fopen($csvPath, 'w');
fputcsv($fh, ['name', 'email', 'password', 'registered_at', 'avatar_source'], ',', '"', '\\');
foreach ($credentials as $row) {
    fputcsv($fh, $row, ',', '"', '\\');
}
fclose($fh);

echo "\n================ ИТОГО ================\n";
echo 'Авторов добавлено: ' . count($credentials) . "\n";
echo "С фото Wikimedia:  {$withPhoto}\n";
echo "Сгенерировано:     {$generated}\n";
echo "Единый пароль:     {$AUTHOR_PASSWORD}\n";
echo "CSV учёток:        {$csvPath}\n";
