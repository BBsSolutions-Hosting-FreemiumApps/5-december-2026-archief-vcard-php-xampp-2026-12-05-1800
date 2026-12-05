<?php
/**
 * Digitale Visitekaart — bbss.to
 * ------------------------------------------------------------------
 * Eén bestand, geen dependencies. Werkt met je bestaande data/*.json
 * en groeit mee met nieuwe velden (zie VELDEN.md).
 *
 *   /vb/?u=slug          → de kaart
 *   /vb/?u=slug&vcf=1    → echte .vcf download
 *
 * Vereist PHP 7.4 of hoger.
 */

/* ── polyfill voor PHP 7.4 ─────────────────────────────────────── */
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $h, string $n): bool
    {
        return $n === '' || strpos($h, $n) === 0;
    }
}

/* ── instellingen ──────────────────────────────────────────────── */
define('DATA_DIR', __DIR__ . '/data');
define('DEFAULT_BRAND', '#C9A227');       // messing, als de klant geen kleur opgeeft
define('DEFAULT_TZ', 'Europe/Amsterdam');
define('MAX_PHOTO_BYTE', 400000);         // embed-limiet voor de foto in de .vcf
if (!defined('CARD_BASE')) {
    define('CARD_BASE', 'https://myfreemium.app/vcard/');
}


/* ══════════════════════════════════════════════════════════════════
   1. Helpers
   ══════════════════════════════════════════════════════════════════ */

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Alleen veilige schema's voor klikbare links. */
function safe_url($url)
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^(https?://|mailto:|tel:|sms:|geo:|facetime:)#i', $url)) {
        return $url;
    }
    if ($url[0] === '/' || $url[0] === '#' || str_starts_with($url, './')) {
        return $url;
    }
    if (preg_match('#^[\w.-]+\.[a-z]{2,}(?:[/?#].*)?$#i', $url)) {
        return 'https://' . $url;
    }
    return '';
}

/** Afbeeldingspad: http(s), relatief pad of image-data-uri. */
function asset_url($url)
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^(javascript|vbscript):#i', $url)) {
        return '';
    }
    if (preg_match('#^data:#i', $url) && !preg_match('#^data:image/#i', $url)) {
        return '';
    }
    return $url;
}

/** Veilig genoeg om binnen css url() te zetten. */
function css_url($url)
{
    $url = asset_url($url);
    if ($url === '' || preg_match('/["\'()\\\\\s;]/', $url)) {
        return '';
    }
    return $url;
}

function hex_color($hex, $fallback)
{
    $hex = strtolower(trim((string) $hex));
    if (preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/', $hex, $m)) {
        $h = $m[1];
        if (strlen($h) === 3) {
            $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        return '#' . $h;
    }
    return $fallback;
}

function rgb_of($hex)
{
    $h = ltrim($hex, '#');
    return array(hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2)));
}

/** Mengt richting wit. $a = 0..1 */
function tint($hex, $a)
{
    list($r, $g, $b) = rgb_of($hex);
    return sprintf(
        '#%02x%02x%02x',
        (int) round($r + (255 - $r) * $a),
        (int) round($g + (255 - $g) * $a),
        (int) round($b + (255 - $b) * $a)
    );
}

/** Mengt richting zwart. $a = 0..1 */
function shade($hex, $a)
{
    list($r, $g, $b) = rgb_of($hex);
    return sprintf('#%02x%02x%02x', (int) round($r * (1 - $a)), (int) round($g * (1 - $a)), (int) round($b * (1 - $a)));
}

function rgba_of($hex, $alpha)
{
    list($r, $g, $b) = rgb_of($hex);
    return 'rgba(' . $r . ', ' . $g . ', ' . $b . ', ' . $alpha . ')';
}

/** WCAG-luminantie: bepaalt of tekst op de merkknop licht of donker moet. */
function luminance($hex)
{
    $out = array();
    foreach (rgb_of($hex) as $v) {
        $v = $v / 255;
        $out[] = $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
    }
    return 0.2126 * $out[0] + 0.7152 * $out[1] + 0.0722 * $out[2];
}

function slugify($s)
{
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($t !== false && $t !== null) {
        $s = $t;
    }
    $s = preg_replace('/[^a-zA-Z0-9]+/', '-', $s);
    $s = trim(strtolower((string) $s), '-');
    return $s !== '' ? $s : 'contact';
}

function first_letter($word)
{
    if (function_exists('mb_substr')) {
        return mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return strtoupper(substr($word, 0, 1));
}

/* ══════════════════════════════════════════════════════════════════
   2. Data laden
   ══════════════════════════════════════════════════════════════════ */

$u = isset($_GET['u']) ? $_GET['u'] : '';

/* Geen ?u= in het adres? Dan zit de naam in het subdomein.
   Drie vormen zijn in gebruik:
     jansmit.myfreemium.app         het korte pakket
     jansmit.deals.myfreemium.app   het goedkope pakket
     myfreemium.app/vcard/jansmit   gratis, via .htaccess al als ?u=  */
if (trim((string) $u) === '') {
    $host  = strtolower((string) (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''));
    $host  = (string) preg_replace('/:\d+$/', '', $host);
    $delen = explode('.', $host);
    $niet  = array('www', 'myfreemium', 'bbss', 'deals', 'gids', 'mail', 'ftp', 'cpanel');

    if (count($delen) >= 4 && $delen[1] === 'deals') {
        $u = $delen[0];                       /* jansmit.deals.myfreemium.app */
    } elseif (count($delen) === 3 && !in_array($delen[0], $niet, true)) {
        $u = $delen[0];                       /* jansmit.myfreemium.app */
    }
}

$u = strtolower((string) $u);
$u = preg_replace('/[^a-z0-9_-]/', '', $u);

/* Is dit een vaknaam of de gids zelf in plaats van een klant? Dan
   handelt gids.php deze aanvraag af, niet de kaart. We laden hier
   bewust alleen vakken.php: dat geeft enkel een array terug en kan
   dus niet botsen met de functies hieronder. */
if ($u !== '' && is_file(__DIR__ . '/gids.php')) {
    $isGids = ($u === 'gids' || $u === 'zoek');
    if (!$isGids && is_file(__DIR__ . '/vakken.php')) {
        $GLOBALS['_vakken_data'] = require __DIR__ . '/vakken.php';
        foreach ((array) $GLOBALS['_vakken_data'] as $groep) {
            if (isset($groep[$u])) {
                $isGids = true;
                break;
            }
        }
    }
    if ($isGids) {
        $GLOBALS['gids_vak'] = ($u === 'gids' || $u === 'zoek') ? '' : $u;
        require __DIR__ . '/gids.php';
        exit;
    }
}

$jsonFile = DATA_DIR . '/' . $u . '.json';

if ($u === '' || !is_file($jsonFile)) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Kaart niet gevonden</title>
    <style>
      html{color-scheme:dark}
      body{margin:0;min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:32px;
           font:400 15px/1.65 ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;
           color:#EDE7DC;background:#0A0B0E;text-align:center}
      .rule{width:34px;height:1px;background:#C9A227;margin:0 auto 24px}
      h1{font:500 22px/1.3 ui-serif,Georgia,"Times New Roman",serif;margin:0 0 10px}
      p{margin:0;max-width:24rem;color:#9BA1AB}
    </style></head><body><div>
      <div class="rule"></div>
      <h1>Deze kaart bestaat niet meer</h1>
      <p>Controleer de link, of vraag de eigenaar om een nieuwe te sturen.</p>
    </div></body></html>
    <?php
    exit;
}

$data = json_decode((string) file_get_contents($jsonFile), true);
if (!is_array($data)) {
    $data = array();
}

/* Deze pagina verandert per klant en na elke wijziging. Nooit cachen
   -- niet door de browser, niet door een reverse proxy, en expliciet
   niet door LiteSpeed's eigen paginacache (X-LiteSpeed-Cache-Control). */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-LiteSpeed-Cache-Control: no-cache');
function f($data, $keys, $default = '')
{
    foreach ((array) $keys as $k) {
        if (isset($data[$k]) && $data[$k] !== '') {
            return is_string($data[$k]) ? trim($data[$k]) : $data[$k];
        }
    }
    return $default;
}

/* ══════════════════════════════════════════════════════════════════
   3. Normaliseren — oude json blijft ongewijzigd werken
   ══════════════════════════════════════════════════════════════════ */

/* Kaart op pauze? Dan een nette melding, geen 404 en geen gegevens.
   De eigenaar komt er nog wel bij via zijn bewerklink. */
if (isset($data['zichtbaar']) && !$data['zichtbaar']) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    header('Retry-After: 604800');
    ?>
    <!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex"><title>Tijdelijk offline</title>
    <style>
      html{color-scheme:dark}
      body{margin:0;min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:32px;
           font:400 15px/1.65 ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;
           color:#EDE7DC;background:#0A0B0E;text-align:center}
      .rule{width:34px;height:1px;background:#C9A227;margin:0 auto 24px}
      h1{font:500 22px/1.3 ui-serif,Georgia,"Times New Roman",serif;margin:0 0 10px}
      p{margin:0;max-width:26rem;color:#9BA1AB}
    </style></head><body><div>
      <div class="rule"></div>
      <h1><?php
    $isNl = isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])
        && strpos(strtolower((string)$_SERVER['HTTP_ACCEPT_LANGUAGE']),'nl') !== false
        && strpos(strtolower((string)$_SERVER['HTTP_ACCEPT_LANGUAGE']),'nl') < 6;
    echo $isNl ? 'Tijdelijk offline' : 'Temporarily offline';
?></h1>
      <p><?php echo $isNl ? 'De eigenaar heeft hem even op pauze gezet. Probeer het later opnieuw.' : 'The owner has paused this card for now. Try again later.'; ?></p>
    </div></body></html>
    <?php
    exit;
}

$name      = (string) f($data, 'name', 'Naamloos');
$role      = (string) f($data, array('role', 'functie', 'title'));
$company   = (string) f($data, 'company');
$bio       = (string) f($data, array('bio', 'tagline'));
$avatar    = asset_url(f($data, array('avatar', 'logo', 'photo')));
$cover     = asset_url(f($data, array('background', 'cover')));
$address   = (string) f($data, array('address', 'adres'));
$tz        = (string) f($data, 'timezone', DEFAULT_TZ);
$saveLabel = (string) f($data, 'save_label', 'Opslaan in telefoon');
$saveHint  = (string) f($data, 'save_hint', 'Naam, nummer en e-mailadres in één keer in je contacten.');
$serif     = f($data, 'font', 'serif') !== 'sans';
$showAd    = isset($data['toon_reclame']) ? (bool) $data['toon_reclame'] : true;

$brand   = hex_color(f($data, array('brand', 'accent')), DEFAULT_BRAND);
$brandHi = tint($brand, 0.45);
$brandLo = shade($brand, 0.35);
$onBrand = luminance($brand) > 0.28 ? shade($brand, 0.86) : '#FFFFFF';

/* knoppen opschonen */
$buttons = array();
foreach ((array) f($data, 'buttons', array()) as $b) {
    if (!is_array($b)) {
        continue;
    }
    $url = safe_url(isset($b['url']) ? $b['url'] : '');
    if ($url === '') {
        continue;
    }
    $label = isset($b['label']) ? trim((string) $b['label']) : '';
    $buttons[] = array(
        'url'   => $url,
        'label' => $label !== '' ? $label : 'Openen',
        'icon'  => strtolower(trim((string) (isset($b['icon']) ? $b['icon'] : ''))),
    );
}

/* Contactgegevens afleiden uit de knoppen, zodat bestaande json
   meteen een werkende opslaan-knop krijgt zonder aanpassing. */
$phone    = (string) f($data, array('phone', 'telefoon'));
$email    = (string) f($data, array('email', 'mail'));
$website  = (string) f($data, array('website', 'site'));
$whatsapp = (string) f($data, 'whatsapp');

foreach ($buttons as $b) {
    $url = $b['url'];
    if ($phone === '' && stripos($url, 'tel:') === 0) {
        $phone = rawurldecode(substr($url, 4));
    } elseif ($email === '' && stripos($url, 'mailto:') === 0) {
        $parts = explode('?', substr($url, 7));
        $email = rawurldecode($parts[0]);
    } elseif ($whatsapp === '' && preg_match('#(?:wa\.me/|whatsapp\.com/send\?phone=)(\+?[\d\s-]{6,})#i', $url, $m)) {
        $whatsapp = preg_replace('/\D+/', '', $m[1]);
    } elseif ($website === '' && stripos($url, 'http') === 0
        && !preg_match('#(wa\.me|whatsapp|google\.[a-z.]+/maps|maps\.app|goo\.gl/maps|facebook|instagram|linkedin|tiktok|youtube|calendly)#i', $url)) {
        $website = $url;
    }
}
if ($phone === '' && $whatsapp !== '') {
    $phone = '+' . $whatsapp;
}

/* ══════════════════════════════════════════════════════════════════
   4. Openingstijden
   ══════════════════════════════════════════════════════════════════ */

$DAY_KEYS  = array('mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun');
$DAY_SHORT = array('mon' => 'ma', 'tue' => 'di', 'wed' => 'wo', 'thu' => 'do', 'fri' => 'vr', 'sat' => 'za', 'sun' => 'zo');
$DAY_LONG  = array('mon' => 'maandag', 'tue' => 'dinsdag', 'wed' => 'woensdag', 'thu' => 'donderdag', 'fri' => 'vrijdag', 'sat' => 'zaterdag', 'sun' => 'zondag');

function day_key($raw)
{
    $map = array(
        'mon' => 'mon', 'ma' => 'mon', 'maandag' => 'mon', 'monday' => 'mon', '1' => 'mon',
        'tue' => 'tue', 'di' => 'tue', 'dinsdag' => 'tue', 'tuesday' => 'tue', '2' => 'tue',
        'wed' => 'wed', 'wo' => 'wed', 'woensdag' => 'wed', 'wednesday' => 'wed', '3' => 'wed',
        'thu' => 'thu', 'do' => 'thu', 'donderdag' => 'thu', 'thursday' => 'thu', '4' => 'thu',
        'fri' => 'fri', 'vr' => 'fri', 'vrijdag' => 'fri', 'friday' => 'fri', '5' => 'fri',
        'sat' => 'sat', 'za' => 'sat', 'zaterdag' => 'sat', 'saturday' => 'sat', '6' => 'sat',
        'sun' => 'sun', 'zo' => 'sun', 'zondag' => 'sun', 'sunday' => 'sun', '7' => 'sun', '0' => 'sun',
    );
    $raw = strtolower(trim((string) $raw));
    return isset($map[$raw]) ? $map[$raw] : null;
}

function norm_time($t)
{
    if (preg_match('/^\s*(\d{1,2})[:.](\d{2})\s*$/', (string) $t, $m)) {
        $h = (int) $m[1];
        $i = (int) $m[2];
        if ($h <= 24 && $i < 60) {
            return $h * 60 + $i;
        }
    }
    return null;
}

function fmt_time($min)
{
    return sprintf('%02d:%02d', ((int) floor($min / 60)) % 24, $min % 60);
}

/** Alles wordt [[van, tot], ...] in minuten. Lege array = gesloten. */
function normalize_windows($v)
{
    if (is_string($v)) {
        $v = trim($v);
        if ($v === '' || preg_match('/gesloten|closed|dicht/i', $v)) {
            return array();
        }
        $out = array();
        $chunks = preg_split('/\s*(?:,|&|\ben\b)\s*/i', $v);
        foreach ((array) $chunks as $chunk) {
            $p = preg_split('/\s*[-–—]\s*/u', $chunk);
            if (is_array($p) && count($p) === 2) {
                $a = norm_time($p[0]);
                $b = norm_time($p[1]);
                if ($a !== null && $b !== null && $b > $a) {
                    $out[] = array($a, $b);
                }
            }
        }
        return $out;
    }
    if (!is_array($v)) {
        return array();
    }
    if (count($v) === 2 && isset($v[0], $v[1]) && is_string($v[0]) && is_string($v[1])) {
        $a = norm_time($v[0]);
        $b = norm_time($v[1]);
        return ($a !== null && $b !== null && $b > $a) ? array(array($a, $b)) : array();
    }
    $out = array();
    foreach ($v as $w) {
        foreach (normalize_windows($w) as $win) {
            $out[] = $win;
        }
    }
    return $out;
}

$hours = array();
foreach ((array) f($data, array('hours', 'openingstijden'), array()) as $k => $v) {
    $key = day_key($k);
    if ($key !== null) {
        $hours[$key] = normalize_windows($v);
    }
}

$hoursText  = (string) f($data, array('hours_text', 'openingstijden_tekst'));
$hoursLines = array();
$status     = null;

if (!empty($hours)) {
    /* opeenvolgende identieke dagen samenvoegen: "ma – vr   09:00 – 17:00" */
    $groups = array();
    foreach ($DAY_KEYS as $d) {
        $w   = isset($hours[$d]) ? $hours[$d] : array();
        $sig = json_encode($w);
        $n   = count($groups);
        if ($n > 0 && $groups[$n - 1]['sig'] === $sig) {
            $groups[$n - 1]['to'] = $d;
        } else {
            $groups[] = array('from' => $d, 'to' => $d, 'sig' => $sig, 'win' => $w);
        }
    }
    foreach ($groups as $g) {
        $days = $g['from'] === $g['to']
            ? $DAY_SHORT[$g['from']]
            : $DAY_SHORT[$g['from']] . ' – ' . $DAY_SHORT[$g['to']];
        if (empty($g['win'])) {
            $hoursLines[] = array($days, 'gesloten');
        } else {
            $parts = array();
            foreach ($g['win'] as $w) {
                $parts[] = fmt_time($w[0]) . ' – ' . fmt_time($w[1]);
            }
            $hoursLines[] = array($days, implode(', ', $parts));
        }
    }

    /* live status */
    try {
        $now = new DateTime('now', new DateTimeZone($tz));
    } catch (Exception $ex) {
        $now = new DateTime('now', new DateTimeZone(DEFAULT_TZ));
    }
    $todayIdx = ((int) $now->format('N')) - 1;
    $mins     = ((int) $now->format('G')) * 60 + (int) $now->format('i');
    $status   = array('open' => false, 'label' => 'Gesloten', 'detail' => '');

    $today = isset($hours[$DAY_KEYS[$todayIdx]]) ? $hours[$DAY_KEYS[$todayIdx]] : array();
    foreach ($today as $w) {
        if ($mins >= $w[0] && $mins < $w[1]) {
            $status = array('open' => true, 'label' => 'Nu geopend', 'detail' => 'tot ' . fmt_time($w[1]));
            break;
        }
    }
    if (!$status['open']) {
        for ($i = 0; $i < 8; $i++) {
            $idx  = ($todayIdx + $i) % 7;
            $wins = isset($hours[$DAY_KEYS[$idx]]) ? $hours[$DAY_KEYS[$idx]] : array();
            foreach ($wins as $w) {
                if ($i > 0 || $w[0] > $mins) {
                    $when = $i === 0 ? 'vandaag' : ($i === 1 ? 'morgen' : $DAY_LONG[$DAY_KEYS[$idx]]);
                    $status['detail'] = 'opent ' . $when . ' om ' . fmt_time($w[0]);
                    break 2;
                }
            }
        }
    }
}

/* ══════════════════════════════════════════════════════════════════
   5. vCard-download  (?vcf=1)
   ══════════════════════════════════════════════════════════════════ */

function vcf_escape($s)
{
    return str_replace(
        array('\\', "\r\n", "\n", "\r", ',', ';'),
        array('\\\\', '\\n', '\\n', '', '\\,', '\\;'),
        trim((string) $s)
    );
}

if (isset($_GET['vcf'])) {
    $parts = preg_split('/\s+/', $name);
    $parts = is_array($parts) ? $parts : array($name);
    $last  = count($parts) > 1 ? array_pop($parts) : '';
    $first = implode(' ', $parts);

    $v   = array('BEGIN:VCARD', 'VERSION:3.0');
    $v[] = 'N:' . vcf_escape($last) . ';' . vcf_escape($first) . ';;;';
    $v[] = 'FN:' . vcf_escape($name);
    if ($company !== '') {
        $v[] = 'ORG:' . vcf_escape($company);
    }
    if ($role !== '') {
        $v[] = 'TITLE:' . vcf_escape($role);
    }
    if ($phone !== '') {
        $v[] = 'TEL;TYPE=CELL,VOICE:' . vcf_escape($phone);
    }
    if ($whatsapp !== '' && preg_replace('/\D+/', '', $phone) !== $whatsapp) {
        $v[] = 'TEL;TYPE=CELL:+' . vcf_escape($whatsapp);
    }
    if ($email !== '') {
        $v[] = 'EMAIL;TYPE=INTERNET,PREF:' . vcf_escape($email);
    }
    if ($website !== '') {
        $v[] = 'URL:' . vcf_escape($website);
    }
    if ($address !== '') {
        $v[] = 'ADR;TYPE=WORK:;;' . vcf_escape($address) . ';;;;';
    }
    if ($bio !== '') {
        $v[] = 'NOTE:' . vcf_escape($bio);
    }

    /* Logo meesturen als het lokaal en klein genoeg is — iOS toont het dan direct. */
    if ($avatar !== '' && !preg_match('#^(https?:|data:)#i', $avatar)) {
        $local = realpath(__DIR__ . '/' . ltrim($avatar, '/'));
        $root  = realpath(__DIR__);
        if ($local && $root && str_starts_with($local, $root) && is_file($local) && filesize($local) < MAX_PHOTO_BYTE) {
            $info = @getimagesize($local);
            $mime = isset($info['mime']) ? $info['mime'] : '';
            if ($mime === 'image/jpeg' || $mime === 'image/png') {
                $v[] = 'PHOTO;ENCODING=b;TYPE=' . ($mime === 'image/png' ? 'PNG' : 'JPEG')
                     . ':' . base64_encode((string) file_get_contents($local));
            }
        }
    }

    $v[] = 'REV:' . gmdate('Ymd\THis\Z');
    $v[] = 'END:VCARD';

    header('Content-Type: text/vcard; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . slugify($name) . '.vcf"');
    header('Cache-Control: no-store');
    echo implode("\r\n", $v) . "\r\n";
    exit;
}

/* ══════════════════════════════════════════════════════════════════
   6. Iconen — inline svg; Font Awesome laadt alleen als het moet
   ══════════════════════════════════════════════════════════════════ */

function icon_name($fa, $url, $label)
{
    $map = array(
        'whatsapp'  => 'whatsapp|wa\.me',
        'phone'     => 'phone|mobile|bellen|call|tel:',
        'mail'      => 'envelope|e-?mail',
        'pin'       => 'location|map-marker|marker|route|maps|adres|address|navigeer',
        'doc'       => 'file|offerte|quote|invoice|factuur|pdf|contract|prijs|menu|kaart',
        'calendar'  => 'calendar|afspraak|agenda|boek|book|plan',
        'cart'      => 'cart|shop|webshop|bestel|store',
        'star'      => 'star|review|beoordel',
        'instagram' => 'instagram',
        'facebook'  => 'facebook',
        'linkedin'  => 'linkedin',
        'youtube'   => 'youtube',
        'chat'      => 'comment|chat|messenger|bericht',
        'download'  => 'download|brochure|folder',
        'globe'     => 'globe|website|www|link|site',
    );

    /* Eerst het icoonveld en het label — die zijn expliciet gekozen.
       Pas als daar niets uit komt kijken we naar de url. */
    foreach (array($fa . ' ' . strtolower($label), $url) as $hay) {
        foreach ($map as $key => $pattern) {
            if (preg_match('#' . $pattern . '#i', $hay)) {
                return $key;
            }
        }
    }
    return '';
}

function icon_svg($key)
{
    $s = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">';
    $k = ' fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"';

    switch ($key) {
        case 'phone':
            return $s . '<path' . $k . ' d="M7.2 3.5H4.6A1.6 1.6 0 0 0 3 5.1C3 13.9 10.1 21 18.9 21a1.6 1.6 0 0 0 1.6-1.6v-2.6l-4.2-1.4-1.9 1.9a14.6 14.6 0 0 1-6.7-6.7l1.9-1.9Z"/></svg>';
        case 'mail':
            return $s . '<rect' . $k . ' x="2.8" y="5" width="18.4" height="14" rx="2.4"/><path' . $k . ' d="m3.4 7.6 8.6 5.6 8.6-5.6"/></svg>';
        case 'globe':
            return $s . '<circle' . $k . ' cx="12" cy="12" r="9"/><path' . $k . ' d="M3 12h18"/><path' . $k . ' d="M12 3c2.4 2.5 3.7 5.6 3.7 9S14.4 18.5 12 21c-2.4-2.5-3.7-5.6-3.7-9S9.6 5.5 12 3Z"/></svg>';
        case 'pin':
            return $s . '<path' . $k . ' d="M12 21s7-6.2 7-11.1A7 7 0 0 0 5 9.9C5 14.8 12 21 12 21Z"/><circle' . $k . ' cx="12" cy="9.8" r="2.6"/></svg>';
        case 'doc':
            return $s . '<path' . $k . ' d="M14 3H7.4A2.4 2.4 0 0 0 5 5.4v13.2A2.4 2.4 0 0 0 7.4 21h9.2a2.4 2.4 0 0 0 2.4-2.4V8Z"/><path' . $k . ' d="M14 3v5h5"/><path' . $k . ' d="M9 13.5h6M9 17h4"/></svg>';
        case 'calendar':
            return $s . '<rect' . $k . ' x="3.2" y="5" width="17.6" height="16" rx="2.4"/><path' . $k . ' d="M3.2 10.2h17.6M8 3v4M16 3v4"/></svg>';
        case 'cart':
            return $s . '<path' . $k . ' d="M2.8 4h2.4l2.4 11.2h9.9L19.9 7H6.3"/><circle' . $k . ' cx="9.2" cy="19" r="1.5"/><circle' . $k . ' cx="16.8" cy="19" r="1.5"/></svg>';
        case 'star':
            return $s . '<path' . $k . ' d="m12 3.6 2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.1 5.9-.8Z"/></svg>';
        case 'download':
            return $s . '<path' . $k . ' d="M12 3.5v11m-4.5-4.5L12 14.5l4.5-4.5M4 19.5h16"/></svg>';
        case 'chat':
            return $s . '<path' . $k . ' d="M4 5.5h16a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-8.3L7 21v-4.5H4a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1Z"/></svg>';
        case 'whatsapp':
            return $s . '<path fill="currentColor" d="M12 2.8a9.2 9.2 0 0 0-7.9 13.9L2.9 21.3l4.8-1.2A9.2 9.2 0 1 0 12 2.8Zm0 1.9a7.3 7.3 0 1 1-3.8 13.5l-.3-.2-2.5.6.6-2.4-.2-.3A7.3 7.3 0 0 1 12 4.7Z"/><path fill="currentColor" d="M9.4 7.9c-.2 0-.5.1-.7.4-.3.3-.9 1-.9 2.3s1 2.6 1.1 2.8c.1.2 1.8 3 4.5 4.1 2.2.9 2.7.7 3.2.6.5 0 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.6-.3-1.9-.9c-.3-.1-.5-.2-.7.1l-.9 1.1c-.1.2-.3.2-.6.1s-1.2-.5-2.3-1.5c-.8-.7-1.4-1.6-1.6-1.9-.2-.3 0-.4.1-.5l.5-.6.3-.5c.1-.2 0-.4 0-.5l-.9-2c-.2-.5-.4-.4-.6-.4h-.5Z"/></svg>';
        case 'instagram':
            return $s . '<rect' . $k . ' x="3.2" y="3.2" width="17.6" height="17.6" rx="5"/><circle' . $k . ' cx="12" cy="12" r="3.9"/><circle fill="currentColor" cx="17.1" cy="6.9" r="1.15"/></svg>';
        case 'facebook':
            return $s . '<path fill="currentColor" d="M13.4 21v-7.6H16l.4-3h-3V8.5c0-.9.3-1.5 1.6-1.5h1.5V4.3c-.3 0-1.2-.1-2.3-.1-2.4 0-4 1.5-4 4.1v2.1H7.5v3h2.7V21h3.2Z"/></svg>';
        case 'linkedin':
            return $s . '<path fill="currentColor" d="M6.9 8.7H3.7V21h3.2V8.7ZM5.3 3.1a1.9 1.9 0 1 0 0 3.9 1.9 1.9 0 0 0 0-3.9ZM21 14.1c0-3.4-1.8-5-4.2-5-1.9 0-2.8 1-3.3 1.8V8.7h-3.2v12.3h3.2v-6.8c0-.4 0-.7.1-.9.3-.7.9-1.4 1.9-1.4 1.3 0 1.9 1 1.9 2.5V21H21v-6.9Z"/></svg>';
        case 'youtube':
            return $s . '<rect' . $k . ' x="2.6" y="5.4" width="18.8" height="13.2" rx="4"/><path fill="currentColor" d="m10.4 8.9 5.4 3.1-5.4 3.1z"/></svg>';
        case 'card':
            return $s . '<rect' . $k . ' x="2.6" y="4.8" width="18.8" height="14.4" rx="2.6"/><circle' . $k . ' cx="8.7" cy="10.5" r="1.9"/><path' . $k . ' d="M5.5 16.1c.5-1.5 1.8-2.3 3.2-2.3s2.7.8 3.2 2.3M14.9 9.8h3.7M14.9 13.3h3.7"/></svg>';
        case 'share':
            return $s . '<path' . $k . ' d="M12 15.4V3.6M8.2 7.4 12 3.6l3.8 3.8M5 13.6v5.4A1.5 1.5 0 0 0 6.5 20.5h11A1.5 1.5 0 0 0 19 19v-5.4"/></svg>';
        case 'link':
            return $s . '<path' . $k . ' d="M10.1 13.9a3.6 3.6 0 0 0 5.4.4l2.6-2.6a3.6 3.6 0 1 0-5.1-5.1l-1.5 1.5"/><path' . $k . ' d="M13.9 10.1a3.6 3.6 0 0 0-5.4-.4l-2.6 2.6a3.6 3.6 0 1 0 5.1 5.1l1.5-1.5"/></svg>';
    }
    return '';
}

$needsFA = false;
foreach ($buttons as $i => $b) {
    $key = icon_name($b['icon'], $b['url'], $b['label']);
    $buttons[$i]['key'] = $key;
    if ($key === '' && $b['icon'] !== '') {
        $needsFA = true;
    }
}

/* ══════════════════════════════════════════════════════════════════
   7. Meta
   ══════════════════════════════════════════════════════════════════ */

$pageTitle = $name . ($company !== '' ? ' — ' . $company : '');
$metaDesc  = $bio !== '' ? $bio : trim($role . ($role !== '' && $company !== '' ? ' bij ' : '') . $company);
if ($metaDesc === '') {
    $metaDesc = 'Digitale visitekaart van ' . $name . '.';
}
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'bbss.to';
$selfUrl  = $scheme . '://' . $host . (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/');
$vcfUrl   = '?u=' . rawurlencode($u) . '&vcf=1';
$coverCss = css_url($cover);
$ogImage  = safe_url($cover !== '' ? $cover : $avatar);

$initials = '';
foreach (preg_split('/\s+/', $name) as $w) {
    if ($w !== '' && strlen($initials) < 6) {
        $initials .= first_letter($w);
    }
}
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?php echo e($pageTitle); ?></title>
<meta name="description" content="<?php echo e($metaDesc); ?>">
<meta name="theme-color" content="<?php echo e(shade($brand, 0.955)); ?>">
<meta property="og:type" content="profile">
<meta property="og:title" content="<?php echo e($pageTitle); ?>">
<meta property="og:description" content="<?php echo e($metaDesc); ?>">
<meta property="og:url" content="<?php echo e($selfUrl); ?>">
<?php if ($ogImage !== '') : ?>
<meta property="og:image" content="<?php echo e($ogImage); ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<?php if ($avatar !== '') : ?>
<link rel="icon" href="<?php echo e($avatar); ?>">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&family=Bodoni+Moda:ital,opsz,wght@0,6..96,500;0,6..96,600;1,6..96,500&display=swap">
<?php if ($needsFA) : ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<?php endif; ?>
<style>
:root{
  --brand:<?php echo $brand; ?>;
  --brand-hi:<?php echo $brandHi; ?>;
  --brand-lo:<?php echo $brandLo; ?>;
  --brand-soft:<?php echo tint($brand, 0.42); ?>;
  --brand-text:<?php echo tint($brand, 0.55); ?>;
  --on-brand:<?php echo $onBrand; ?>;
  --brand-18:<?php echo rgba_of($brand, 0.18); ?>;
  --brand-32:<?php echo rgba_of($brand, 0.32); ?>;
  --ink:<?php echo shade($brand, 0.955); ?>;
  --paper:#F1ECE3;
  --muted:#9AA0AA;
  --hair:rgba(255,255,255,.09);
  --font-ui:"Archivo",ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
  --font-name:<?php echo $serif ? '"Bodoni Moda",ui-serif,Georgia,"Times New Roman",serif' : 'var(--font-ui)'; ?>;
}

*,*::before,*::after{box-sizing:border-box}
html{color-scheme:dark;-webkit-text-size-adjust:100%}
body{
  margin:0;min-height:100vh;min-height:100dvh;
  font-family:var(--font-ui);color:var(--paper);background:var(--ink);
  display:flex;align-items:center;justify-content:center;
  padding:clamp(14px,4vw,40px);
  padding-top:max(clamp(14px,4vw,40px),env(safe-area-inset-top));
  padding-bottom:max(clamp(14px,4vw,40px),env(safe-area-inset-bottom));
  overflow-x:hidden;
}

/* ── omgeving: het merkbeeld als licht in de kamer ───────────── */
.stage{position:fixed;inset:0;z-index:0;overflow:hidden;background:var(--ink)}
.stage__img{position:absolute;inset:-14%;background-size:cover;background-position:center;
  filter:blur(48px) saturate(1.25) brightness(.6);transform:scale(1.08)}
.stage__wash{position:absolute;inset:0;background:
  radial-gradient(88% 58% at 50% 0%,var(--brand-18),transparent 70%),
  radial-gradient(120% 90% at 50% 112%,<?php echo rgba_of(shade($brand, 0.72), 0.55); ?>,transparent 66%),
  linear-gradient(180deg,rgba(6,7,9,.52),rgba(6,7,9,.88))}
.grain{position:fixed;inset:0;z-index:4;pointer-events:none;opacity:.045;mix-blend-mode:overlay;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='3'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)'/%3E%3C/svg%3E")}

/* ── de kaart ────────────────────────────────────────────────── */
.card{
  position:relative;z-index:2;width:100%;max-width:392px;
  border-radius:30px;overflow:hidden;
  background:linear-gradient(180deg,rgba(255,255,255,.055),rgba(255,255,255,.014) 26%,rgba(0,0,0,.30));
  -webkit-backdrop-filter:blur(26px) saturate(150%);backdrop-filter:blur(26px) saturate(150%);
  box-shadow:
    inset 0 1px 0 rgba(255,255,255,.14),
    0 1px 2px rgba(0,0,0,.5),
    0 44px 90px -32px rgba(0,0,0,.92),
    0 0 60px -24px var(--brand-32);
  animation:settle .85s cubic-bezier(.2,.8,.25,1) both;
}
@keyframes settle{
  from{opacity:0;transform:translateY(14px) scale(.985);filter:blur(6px)}
  to{opacity:1;transform:none;filter:none}
}
/* foliekant: 1px rand die licht vangt zoals warmfoliedruk op karton */
.card::before{
  content:"";position:absolute;inset:0;border-radius:inherit;padding:1px;z-index:3;
  background:conic-gradient(from 200deg at 50% 40%,
    transparent 0deg,var(--brand-hi) 38deg,var(--brand-32) 74deg,
    transparent 150deg,transparent 220deg,var(--brand-hi) 262deg,transparent 320deg);
  -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);
  -webkit-mask-composite:xor;
  mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);
  mask-composite:exclude;
  opacity:.85;pointer-events:none;
}
/* spiegeling die de muis volgt */
.card::after{
  content:"";position:absolute;inset:0;border-radius:inherit;z-index:2;pointer-events:none;
  background:radial-gradient(240px 190px at var(--mx,50%) var(--my,0%),rgba(255,255,255,.10),transparent 70%);
  opacity:0;transition:opacity .35s;
}
.card.lit::after{opacity:1}

/* ── kop: merkbeeld, logo op de naad ─────────────────────────── */
.head{position:relative;height:152px;background:
  radial-gradient(120% 130% at 50% 0%,var(--brand-18),transparent 62%),
  linear-gradient(160deg,<?php echo rgba_of(tint($brand, 0.25), 0.30); ?>,<?php echo rgba_of(shade($brand, 0.82), 0.55); ?>)}
.head__img{position:absolute;inset:0;background-size:cover;background-position:center}
.head__scrim{position:absolute;inset:0;background:linear-gradient(180deg,
  rgba(8,9,12,.16) 0%,rgba(8,9,12,.32) 44%,rgba(8,9,12,.88) 100%)}
.seam{position:absolute;left:0;right:0;bottom:0;height:1px;background:linear-gradient(90deg,
  transparent,var(--brand-32) 22%,var(--brand-hi) 50%,var(--brand-32) 78%,transparent)}
.avatar{
  position:absolute;left:50%;bottom:-45px;transform:translateX(-50%);
  width:92px;height:92px;border-radius:50%;background:#fff;overflow:hidden;
  display:grid;place-items:center;
  box-shadow:0 0 0 1px var(--brand-32),0 0 0 6px rgba(10,11,14,.88),0 16px 34px -14px rgba(0,0,0,.95);
}
.avatar img{width:100%;height:100%;object-fit:cover;display:block}
.avatar span{font-family:var(--font-name);font-size:31px;font-weight:600;color:<?php echo shade($brand, 0.5); ?>}

/* ── tekstblok ───────────────────────────────────────────────── */
.body{padding:64px 22px 22px;text-align:center;position:relative;z-index:1}
.name{margin:0;font-family:var(--font-name);font-weight:600;
  font-size:clamp(27px,7.4vw,35px);line-height:1.1;
  letter-spacing:<?php echo $serif ? '-.004em' : '-.021em'; ?>;text-wrap:balance}
.meta{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:10px;
  margin:10px 0 0;font-size:13px;color:var(--muted)}
.meta .who{color:var(--brand-text);font-weight:500}
.meta .div{width:1px;height:12px;background:var(--hair);flex:none}
.tagline{margin:15px auto 0;max-width:31ch;font-family:var(--font-name);
  font-style:<?php echo $serif ? 'italic' : 'normal'; ?>;
  font-size:15.5px;line-height:1.5;color:#D8D3C9;text-wrap:pretty}

/* ── hoofdknop: hier zit alle glans ──────────────────────────── */
.save{
  position:relative;overflow:hidden;width:100%;margin:25px 0 0;
  display:flex;align-items:center;justify-content:center;gap:11px;
  padding:17px 20px;border:0;border-radius:18px;
  font-family:var(--font-ui);font-size:16.5px;font-weight:600;letter-spacing:-.011em;
  color:var(--on-brand);text-decoration:none;cursor:pointer;
  background:linear-gradient(168deg,var(--brand-hi),var(--brand) 46%,var(--brand-lo));
  box-shadow:
    inset 0 1px 0 rgba(255,255,255,.5),
    inset 0 -1px 0 rgba(0,0,0,.22),
    0 10px 26px -10px var(--brand-32),
    0 2px 6px rgba(0,0,0,.35);
  transition:transform .12s ease,box-shadow .2s ease,background .3s ease;
  -webkit-tap-highlight-color:transparent;
}
.save svg{width:21px;height:21px;flex:none}
.save:active{transform:scale(.985);box-shadow:inset 0 1px 0 rgba(255,255,255,.35),0 4px 14px -8px var(--brand-32)}
.save__sheen{position:absolute;top:0;bottom:0;left:-45%;width:38%;pointer-events:none;
  background:linear-gradient(100deg,transparent,rgba(255,255,255,.55),transparent);
  animation:sheen 1.5s cubic-bezier(.4,0,.2,1) 1.15s 1 both}
@keyframes sheen{to{left:120%}}
.save.done{background:linear-gradient(168deg,#8ADCAD,#3FA46C 55%,#2A7A4E);color:#05170D}
.hint{margin:11px 0 0;font-size:12.5px;line-height:1.5;color:var(--muted)}

/* ── actietegels: bewust rustig ──────────────────────────────── */
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:22px 0 0}
.tile{
  display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;
  padding:15px 6px 13px;border-radius:15px;text-decoration:none;color:var(--paper);
  background:rgba(255,255,255,.045);
  box-shadow:inset 0 1px 0 rgba(255,255,255,.07),inset 0 0 0 1px rgba(255,255,255,.045);
  font-size:11.5px;font-weight:500;line-height:1.25;text-align:center;
  transition:background .18s ease,transform .12s ease;
  -webkit-tap-highlight-color:transparent;
}
.tile svg{width:19px;height:19px;color:var(--brand-soft);display:block}
.tile i{font-size:17px;line-height:19px;height:19px;color:var(--brand-soft)}
.tile span{opacity:.92}
@media (hover:hover){.tile:hover{background:rgba(255,255,255,.085)}}
.tile:active{transform:scale(.97)}

/* ── openingstijden ──────────────────────────────────────────── */
.hours{margin:22px 0 0;padding:15px 16px;border-radius:15px;text-align:left;
  background:rgba(0,0,0,.26);box-shadow:inset 0 0 0 1px rgba(255,255,255,.05)}
.hours__now{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:0;font-size:13.5px;font-weight:500}
.dot{width:7px;height:7px;border-radius:50%;flex:none;background:#8B909A}
.dot.on{background:#57C98A;box-shadow:0 0 0 3px rgba(87,201,138,.16)}
.hours__now .sub{color:var(--muted);font-weight:400}
.hours__list{margin:12px 0 0;padding:12px 0 0;border-top:1px solid var(--hair);
  display:grid;gap:5px;font-size:12.5px;color:var(--muted)}
.hours__row{display:flex;justify-content:space-between;gap:14px}
.hours__row b{font-weight:500;color:#C4C9D1}
.hours__free{margin:0;font-size:12.5px;line-height:1.65;color:var(--muted);white-space:pre-line}

/* ── voet ────────────────────────────────────────────────────── */
.foot{margin:20px 0 0;padding:16px 0 2px;border-top:1px solid var(--hair);
  display:flex;align-items:center;justify-content:center;gap:8px}
.ghost{display:inline-flex;align-items:center;gap:7px;padding:9px 15px;border:0;border-radius:11px;
  background:rgba(255,255,255,.05);color:#C9CED6;cursor:pointer;
  font-family:var(--font-ui);font-size:12.5px;font-weight:500;
  transition:background .18s ease,transform .12s ease;-webkit-tap-highlight-color:transparent}
.ghost svg{width:15px;height:15px}
@media (hover:hover){.ghost:hover{background:rgba(255,255,255,.1);color:var(--paper)}}
.ghost:active{transform:scale(.97)}
.sticky-lead{
  position:fixed;bottom:0;left:0;right:0;z-index:40;
  padding:12px 20px max(12px,env(safe-area-inset-bottom));
  background:linear-gradient(transparent,rgba(10,11,14,.95));
  display:flex;justify-content:center;
}
.sticky-lead button{
  display:flex;align-items:center;gap:9px;
  padding:14px 28px;border:0;border-radius:14px;cursor:pointer;
  background:linear-gradient(168deg,var(--brand-hi,#f8ce83),var(--brand,#C9A227) 46%,var(--brand-lo,#9d6c13));
  color:var(--on-brand,#1c1705);font-family:var(--font-ui);font-size:15px;font-weight:600;
  box-shadow:0 8px 24px -8px rgba(201,162,39,.6);
  transition:transform .12s ease;-webkit-tap-highlight-color:transparent;
}
.sticky-lead button:active{transform:scale(.98)}
.lead-btn{
  display:flex;align-items:center;justify-content:center;gap:9px;
  width:100%;margin:14px 0 0;padding:15px 20px;border:0;border-radius:15px;cursor:pointer;
  background:linear-gradient(135deg,rgba(201,162,39,.22),rgba(201,162,39,.10));
  border:1px solid rgba(201,162,39,.35);
  color:var(--brand,#C9A227);font-family:var(--font-ui);font-size:15px;font-weight:600;
  letter-spacing:-.01em;transition:background .18s ease,transform .12s ease;
  -webkit-tap-highlight-color:transparent}
.lead-btn svg{width:18px;height:18px;flex:none}
.lead-btn:hover{background:linear-gradient(135deg,rgba(201,162,39,.32),rgba(201,162,39,.18))}
.lead-btn:active{transform:scale(.98)}
.lead-overlay{display:none;position:fixed;inset:0;z-index:50;background:rgba(0,0,0,.72);
  align-items:flex-end;justify-content:center;
  backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);
  animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.lead-modal{width:100%;max-width:420px;max-height:92dvh;overflow-y:auto;
  background:linear-gradient(180deg,#1a1812,#111009);
  border:1px solid rgba(201,162,39,.22);
  border-radius:22px 22px 0 0;padding:28px 22px 36px;
  animation:slideUp .28s cubic-bezier(.2,.8,.25,1)}
@media (min-width:480px){
  .lead-overlay{align-items:center}
  .lead-modal{border-radius:22px}
}
@keyframes slideUp{from{transform:translateY(40px);opacity:0}to{transform:none;opacity:1}}
.lead-sluit{position:absolute;top:16px;right:18px;background:none;border:0;
  color:#9AA0AA;font-size:24px;cursor:pointer;line-height:1;padding:4px 8px}
.lead-modal{position:relative}
.lead-titel{margin:0 0 6px;font-family:"Bodoni Moda",ui-serif,Georgia,serif;
  font-size:22px;font-weight:600;color:#F1ECE3}
.lead-sub{margin:0 0 20px;font-size:13.5px;color:#9AA0AA}
.lead-veld{margin:0 0 14px}
.lead-veld label{display:block;margin:0 0 6px;font-size:13px;font-weight:500;color:#C7CCD4}
.lead-opt{font-weight:400;color:#6E747D}
.lead-veld input,.lead-veld textarea{
  width:100%;padding:12px 14px;border-radius:11px;background:rgba(0,0,0,.3);
  border:1px solid rgba(255,255,255,.1);color:#F1ECE3;
  font-family:inherit;font-size:15px;outline:none;resize:vertical;
  transition:border-color .18s ease;box-sizing:border-box}
.lead-veld input:focus,.lead-veld textarea:focus{border-color:var(--brand,#C9A227)}
.lead-err{margin:0 0 12px;font-size:13px;color:#FF8A8A}
.lead-verstuur{width:100%;padding:15px;border:0;border-radius:13px;cursor:pointer;
  background:linear-gradient(168deg,var(--brand-hi,#f8ce83),var(--brand,#C9A227) 46%,var(--brand-lo,#9d6c13));
  color:var(--on-brand,#1c1705);font-family:inherit;font-size:16px;font-weight:600;
  box-shadow:0 8px 20px -10px rgba(201,162,39,.5);transition:transform .12s ease}
.lead-verstuur:active{transform:scale(.99)}
.credit{margin:16px 0 0;font-size:11px;color:#6E747D}
.credit a{color:<?php echo tint($brand, 0.32); ?>;text-decoration:none}
.info-box{margin:16px 0 0;padding:13px 16px;border-radius:13px;
  background:rgba(0,0,0,.28);border:1px solid rgba(255,255,255,.07);
  transition:background .18s ease;cursor:pointer}
.info-box:hover{background:rgba(0,0,0,.42)}
@media (hover:hover){.credit a:hover{text-decoration:underline}}

/* ── melding ─────────────────────────────────────────────────── */
.toast{position:fixed;left:50%;bottom:calc(24px + env(safe-area-inset-bottom));z-index:9;
  transform:translate(-50%,14px);padding:11px 18px;border-radius:12px;font-size:13px;
  background:rgba(16,17,21,.94);color:var(--paper);
  box-shadow:0 0 0 1px rgba(255,255,255,.09),0 14px 30px -10px rgba(0,0,0,.8);
  opacity:0;pointer-events:none;transition:opacity .22s,transform .22s}
.toast.show{opacity:1;transform:translate(-50%,0)}

:where(a,button):focus-visible{outline:2px solid var(--brand-hi);outline-offset:3px;border-radius:8px}
@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{animation-duration:.001ms!important;animation-iteration-count:1!important;
    transition-duration:.001ms!important}
}
@media (max-width:340px){.grid{grid-template-columns:repeat(2,1fr)}.body{padding-left:16px;padding-right:16px}}
</style>
</head>
<body>

<div class="stage" aria-hidden="true">
  <?php if ($coverCss !== '') : ?><div class="stage__img" style="background-image:url('<?php echo e($coverCss); ?>')"></div><?php endif; ?>
  <div class="stage__wash"></div>
</div>
<div class="grain" aria-hidden="true"></div>

<main class="card" id="card">

  <header class="head">
    <?php if ($coverCss !== '') : ?><div class="head__img" style="background-image:url('<?php echo e($coverCss); ?>')"></div><?php endif; ?>
    <div class="head__scrim"></div>
    <div class="seam"></div>
    <div class="avatar">
      <?php if ($avatar !== '') : ?>
        <img src="<?php echo e($avatar); ?>" width="92" height="92"
             alt="Logo van <?php echo e($company !== '' ? $company : $name); ?>">
      <?php else : ?>
        <span><?php echo e($initials); ?></span>
      <?php endif; ?>
    </div>
  </header>

  <div class="body">

    <h1 class="name"><?php echo e($name); ?></h1>

    <?php if ($role !== '' || $company !== '') : ?>
      <p class="meta">
        <?php if ($role !== '') : ?><span class="who"><?php echo e($role); ?></span><?php endif; ?>
        <?php if ($role !== '' && $company !== '') : ?><span class="div"></span><?php endif; ?>
        <?php if ($company !== '') : ?><span><?php echo e($company); ?></span><?php endif; ?>
      </p>
    <?php endif; ?>

    <?php if ($bio !== '') : ?><p class="tagline"><?php echo e($bio); ?></p><?php endif; ?>

    <a class="save" id="save" href="<?php echo e($vcfUrl); ?>" download="<?php echo e(slugify($name)); ?>.vcf">
      <span class="save__sheen"></span>
      <?php echo icon_svg('card'); ?>
      <span id="saveLabel"><?php echo e($saveLabel); ?></span>
    </a>
    <p class="hint" id="hint"><?php echo e($saveHint); ?></p>

    <?php if (!empty($buttons)) : ?>
      <nav class="grid" aria-label="Contact opnemen">
        <?php foreach ($buttons as $b) :
            $ext = preg_match('#^https?://#i', $b['url']) === 1;
            $svg = $b['key'] !== '' ? icon_svg($b['key']) : '';
        ?>
          <a class="tile" href="<?php echo e($b['url']); ?>"<?php echo $ext ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
            <?php if ($svg !== '') {
                echo $svg;
            } elseif ($b['icon'] !== '') { ?>
              <i class="<?php echo e($b['icon']); ?>" aria-hidden="true"></i>
            <?php } ?>
            <span><?php echo e($b['label']); ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <?php if ($status !== null || $hoursText !== '') : ?>
      <section class="hours" aria-label="Openingstijden">
        <?php if ($status !== null) : ?>
          <p class="hours__now">
            <span class="dot<?php echo $status['open'] ? ' on' : ''; ?>"></span>
            <span><?php echo e($status['label']); ?></span>
            <?php if ($status['detail'] !== '') : ?><span class="sub"><?php echo e($status['detail']); ?></span><?php endif; ?>
          </p>
        <?php endif; ?>
        <?php if (!empty($hoursLines)) : ?>
          <div class="hours__list">
            <?php foreach ($hoursLines as $line) : ?>
              <div class="hours__row"><span><?php echo e($line[0]); ?></span><b><?php echo e($line[1]); ?></b></div>
            <?php endforeach; ?>
          </div>
        <?php elseif ($hoursText !== '') : ?>
          <p class="hours__free"><?php echo e($hoursText); ?></p>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <div class="foot">
      <button class="ghost" type="button" id="share"><?php echo icon_svg('share'); ?><span>Deel kaart</span></button>
      <button class="ghost" type="button" id="copy"><?php echo icon_svg('link'); ?><span>Kopieer link</span></button>
    </div>



    <?php
    /* ── Gids-blok ────────────────────────────────────────────────
       Verschijnt alleen als de eigenaar in_gids heeft aangezet.
       Leest uit het kaartbestand; admin-bestand wordt als terugval
       gelezen zodat bestaande kaarten na fix_gids.php ook werken. */
    $gidsVak = (string) f($data, array('gids_vak', 'vak'), '');
    $gidsAan = !empty($data['in_gids']);

    /* Terugval: admin-bestand */
    if (!$gidsAan || $gidsVak === '') {
        $adminPad = DATA_DIR . '/admin/' . $u . '.json';
        if (is_file($adminPad)) {
            $adminRec = json_decode((string) file_get_contents($adminPad), true);
            if (is_array($adminRec)) {
                if (!$gidsAan)    { $gidsAan = !empty($adminRec['in_gids']); }
                if ($gidsVak === '') { $gidsVak = (string) ($adminRec['vak'] ?? ''); }
            }
        }
    }

    if ($gidsAan && $gidsVak !== '') :
        /* Vaklabel ophalen uit vakken.php */
        $gidsLabel = $gidsVak;
        if (!isset($GLOBALS['_vakken_data']) || !is_array($GLOBALS['_vakken_data'])) {
            $GLOBALS['_vakken_data'] = is_file(__DIR__ . '/vakken.php')
                ? (array) include_once __DIR__ . '/vakken.php'
                : array();
        }
        $vakkenArr = $GLOBALS['_vakken_data'];
        foreach ($vakkenArr as $_groep) {
            if (is_array($_groep) && isset($_groep[$gidsVak])) {
                $gidsLabel = $_groep[$gidsVak];
                break;
            }
        }
        /* Taal: NL of EN op basis van browsertaal */
        $taalNl = isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])
            && stripos((string)$_SERVER['HTTP_ACCEPT_LANGUAGE'], 'nl') !== false
            && stripos((string)$_SERVER['HTTP_ACCEPT_LANGUAGE'], 'nl') < 6;
        $gidsUrl = CARD_BASE . $gidsVak;
    ?>
    <div class="info-box" onclick="window.open('<?php echo htmlspecialchars($gidsUrl, ENT_QUOTES); ?>','_blank','noopener')"
         style="cursor:pointer;text-align:center;margin-top:12px">
        <b style="display:block;font-size:11px;font-weight:500;color:var(--brand,#C9A227);margin-bottom:4px;letter-spacing:.04em;text-transform:uppercase">
            <?php echo $taalNl ? 'IN DE GIDS' : 'Listed in the directory'; ?>
        </b>
        <span style="font-size:14px;color:#D0CCC5">
            <?php echo htmlspecialchars($gidsLabel, ENT_QUOTES, 'UTF-8'); ?>
        </span>
    </div>
    <?php endif; ?>

    <?php if ($showAd) : ?>
      <p class="credit">Gemaakt met <a href="https://myfreemium.app" target="_blank" rel="noopener">MyFreemium</a>. Ook een eigen kaart?</p>
    <?php endif; ?>

  </div>
</main>

<!-- Modal: bezoeker stuurt gegevens naar de kaarthouder -->
<div class="lead-overlay" id="leadOverlay" role="dialog" aria-modal="true"
     aria-labelledby="leadTitel" style="display:none">
  <div class="lead-modal">
    <button class="lead-sluit" type="button" id="leadSluit" aria-label="Sluiten">&times;</button>
    <h2 class="lead-titel" id="leadTitel">Stuur mij jouw gegevens</h2>
    <p class="lead-sub">
      <?php echo e($name); ?> ontvangt je gegevens en neemt contact op.
    </p>
    <div id="leadForm">
      <div class="lead-veld">
        <label for="leadNaam">Naam</label>
        <input type="text" id="leadNaam" placeholder="Jan Smit" autocomplete="name">
      </div>
      <div class="lead-veld">
        <label for="leadEmail">E-mail <span class="lead-opt">optioneel</span></label>
        <input type="email" id="leadEmail" placeholder="jan@smit.nl" autocomplete="email">
      </div>
      <div class="lead-veld">
        <label for="leadTel">Telefoonnummer <span class="lead-opt">optioneel</span></label>
        <input type="tel" id="leadTel" placeholder="06 12 34 56 78" autocomplete="tel">
      </div>
      <div class="lead-veld">
        <label for="leadBericht">Bericht <span class="lead-opt">optioneel</span></label>
        <textarea id="leadBericht" rows="3" placeholder="Waarover wil je contact?"></textarea>
      </div>
      <p class="lead-err" id="leadErr" hidden>Vul je naam in.</p>
      <button class="lead-verstuur" type="button" id="leadVerstuur">Verstuur</button>
    </div>
    <div id="leadOk" hidden style="text-align:center;padding:20px 0">
      <svg viewBox="0 0 24 24" fill="none" stroke="#57C98A" stroke-width="2"
           stroke-linecap="round" stroke-linejoin="round" width="40" height="40">
        <path d="m4.8 12.6 4.6 4.6L19.2 7.4"/>
      </svg>
      <p style="margin:12px 0 0;font-size:15px;color:#B9F3D6">Verzonden! <?php echo e($name); ?> neemt contact op.</p>
    </div>
  </div>
</div>


<!-- Vaste knop onderaan het scherm -->
<div class="sticky-lead" id="stickyLead">
  <button type="button" id="stickyBtn"
          data-slug="<?php echo e($u); ?>"
          data-naam="<?php echo e($name); ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
         stroke-linecap="round" stroke-linejoin="round" width="18" height="18">
      <path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h6"/>
      <path d="M12 12 21 3"/><path d="M16 3h5v5"/>
    </svg>
    Stuur mij jouw gegevens
  </button>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
(function () {
  var card = document.getElementById('card');
  var toast = document.getElementById('toast');
  var timer;

  function say(msg) {
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(timer);
    timer = setTimeout(function () { toast.classList.remove('show'); }, 2800);
  }

  // Licht dat de muis volgt. Alleen op apparaten met een echte aanwijzer.
  if (window.matchMedia('(hover:hover) and (pointer:fine)').matches &&
      !window.matchMedia('(prefers-reduced-motion:reduce)').matches) {
    card.addEventListener('pointermove', function (ev) {
      var r = card.getBoundingClientRect();
      card.style.setProperty('--mx', ((ev.clientX - r.left) / r.width * 100) + '%');
      card.style.setProperty('--my', ((ev.clientY - r.top) / r.height * 100) + '%');
      card.classList.add('lit');
    });
    card.addEventListener('pointerleave', function () { card.classList.remove('lit'); });
  }

  // Opslaan: laat zien dat er daadwerkelijk iets gebeurd is.
  var save = document.getElementById('save');
  var label = document.getElementById('saveLabel');
  var hint = document.getElementById('hint');
  save.addEventListener('click', function () {
    setTimeout(function () {
      save.classList.add('done');
      label.textContent = 'Opgeslagen in telefoon';
      hint.textContent = 'Opent de contactkaart niet vanzelf? Kijk bij je downloads.';
    }, 800);
  });

  var url = location.href.split('#')[0];
  var title = <?php echo json_encode($pageTitle, $jsonFlags); ?>;
  var desc = <?php echo json_encode($metaDesc, $jsonFlags); ?>;

  document.getElementById('share').addEventListener('click', function () {
    if (navigator.share) {
      navigator.share({ title: title, text: desc, url: url }).catch(function () {});
    } else {
      window.open('https://wa.me/?text=' + encodeURIComponent(title + ' — ' + url), '_blank', 'noopener');
    }
  });

  document.getElementById('copy').addEventListener('click', function () {
    if (navigator.clipboard) {
      navigator.clipboard.writeText(url).then(
        function () { say('Link gekopieerd'); },
        function () { say('Kopiëren lukte niet. Selecteer de link in de adresbalk.'); }
      );
    } else {
      say('Kopiëren lukte niet. Selecteer de link in de adresbalk.');
    }
  });
})();

/* ── Lead modal ───────────────────────────────────────────────── */
(function () {
  var overlay  = document.getElementById('leadOverlay');
  var sluit    = document.getElementById('leadSluit');
  var verstuur = document.getElementById('leadVerstuur');
  var err      = document.getElementById('leadErr');
  var form     = document.getElementById('leadForm');
  var ok_div   = document.getElementById('leadOk');
  var btn      = document.getElementById('leadBtn');
  var sticky   = document.getElementById('stickyBtn');

  if (!overlay) return;

  function open_modal() {
    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    var naam = document.getElementById('leadNaam');
    if (naam) { setTimeout(function() { naam.focus(); }, 100); }
  }

  function close_modal() {
    overlay.style.display = 'none';
    document.body.style.overflow = '';
  }

  /* Automatisch na 10 seconden, eenmalig */
  var autoShown = false;
  var autoTimer = setTimeout(function() {
    if (!autoShown) { autoShown = true; open_modal(); }
  }, 10000);

  function open_by_click() {
    clearTimeout(autoTimer);
    autoShown = true;
    open_modal();
  }

  if (btn)    { btn.addEventListener('click', open_by_click); }
  if (sticky) { sticky.addEventListener('click', open_by_click); }

  sluit.addEventListener('click', close_modal);

  overlay.addEventListener('click', function(ev) {
    if (ev.target === overlay) { close_modal(); }
  });

  document.addEventListener('keydown', function(ev) {
    if (ev.key === 'Escape') { close_modal(); }
  });

  verstuur.addEventListener('click', function () {
    var naam    = document.getElementById('leadNaam').value.trim();
    var email   = document.getElementById('leadEmail').value.trim();
    var tel     = document.getElementById('leadTel').value.trim();
    var bericht = document.getElementById('leadBericht').value.trim();

    if (naam === '') {
      err.hidden = false;
      document.getElementById('leadNaam').focus();
      return;
    }
    err.hidden = true;
    verstuur.disabled = true;
    verstuur.textContent = '...';

    var slug = (sticky || btn || {dataset:{}}).dataset.slug || '';
    var body = new URLSearchParams();
    body.append('slug',    slug);
    body.append('naam',    naam);
    body.append('email',   email);
    body.append('tel',     tel);
    body.append('bericht', bericht);

    fetch('save_lead.php', { method: 'POST', body: body })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.ok) {
          form.style.display = 'none';
          ok_div.style.display = 'block';
          setTimeout(close_modal, 3000);
        } else {
          verstuur.disabled = false;
          verstuur.textContent = 'Verstuur';
          err.textContent = d.fout || 'Er ging iets mis. Probeer het opnieuw.';
          err.hidden = false;
        }
      })
      .catch(function () {
        verstuur.disabled = false;
        verstuur.textContent = 'Verstuur';
        err.textContent = 'Verbindingsfout. Probeer het opnieuw.';
        err.hidden = false;
      });
  });
})();
</script>

</body>
</html>