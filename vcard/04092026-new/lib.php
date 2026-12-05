<?php
/**
 * MyFreemium — gedeelde logica
 * ------------------------------------------------------------------
 * Eén plek voor pakketten, prijzen en de aanbrengkorting.
 * create.php, save_card.php en klanten.php halen alles hier op,
 * zodat formulier en verwerking nooit uit elkaar kunnen lopen.
 *
 * Vereist PHP 7.4 of hoger.
 */

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $h, string $n): bool
    {
        return $n === '' || strpos($h, $n) === 0;
    }
}

/* ══════════════════════════════════════════════════════════════════
   INSTELLINGEN — hier pas je aan
   ══════════════════════════════════════════════════════════════════ */

/* Map met de kaart-json's. index.php van de kaart moet naar
   dezelfde map wijzen. */
define('CARD_DIR', __DIR__ . '/data');

/* Map met je administratie: pakket, prijs, aanbrenger, vervaldatum.
   Zet deze bij voorkeur buiten je webroot, bijvoorbeeld
   dirname(__DIR__) . '/mf-admin'. */
define('ADMIN_DIR', __DIR__ . '/admin');

/* Basis-url waar de kaarten op staan. */
define('CARD_BASE', 'https://myfreemium.app/vcard/');

/* Wachtwoordhash voor klanten.php. Maak een nieuwe met:
   php -r "echo password_hash('jouwwachtwoord', PASSWORD_DEFAULT);" */
define('ADMIN_HASH', '$2y$10$VERVANG.DEZE.HASH.ANDERS.KOMT.IEDEREEN.BINNEN.xxxxxxxxxxxx');

/* Aanbrengkorting */
define('REFERRAL_STEP', 35);   // procent per betaalde aanbreng
define('REFERRAL_MAX', 2);     // maximaal aantal dat meetelt (2 x 35 = 70%)

/* Namen die niemand mag claimen */
$RESERVED = array(
    'admin', 'api', 'app', 'assets', 'beheer', 'blog', 'cdn', 'contact', 'create',
    'css', 'data', 'dashboard', 'demo', 'docs', 'email', 'ftp', 'help', 'img',
    'index', 'info', 'js', 'klanten', 'login', 'mail', 'myfreemium', 'new',
    'nieuw', 'over', 'pricing', 'prijzen', 'privacy', 'root', 'save', 'save_card',
    'static', 'support', 'test', 'upload', 'user', 'vb', 'vcard', 'voorbeeld',
    'voorwaarden', 'www',
);

/* ══════════════════════════════════════════════════════════════════
   PAKKETTEN
   ══════════════════════════════════════════════════════════════════ */

function packages()
{
    return array(
        'gratis' => array(
            'naam'         => 'Gratis',
            'jaar1'        => 0.00,
            'jaar2'        => 0.00,
            'url_vorm'     => 'myfreemium.app/vcard/jouwnaam',
            'reclame'      => 'altijd',
            'omschrijving' => 'Je kaart staat op een adres van MyFreemium en houdt onderaan een regel met mijn naam.',
        ),
        'twee_namen' => array(
            'naam'         => 'Eigen subdomein, twee namen',
            'jaar1'        => 1.00,
            'jaar2'        => 2.00,
            'url_vorm'     => 'jan-smit.myfreemium.app',
            'reclame'      => 'jaar1',
            'omschrijving' => 'Een eigen adres met een streepje ertussen. Vanaf het tweede jaar mag de regel onderaan eraf, zonder extra kosten.',
        ),
        'een_naam' => array(
            'naam'         => 'Eigen subdomein, één naam',
            'jaar1'        => 2.00,
            'jaar2'        => 4.00,
            'url_vorm'     => 'smitmedia.myfreemium.app',
            'reclame'      => 'jaar1',
            'omschrijving' => 'Het kortste en netste adres. Vanaf het tweede jaar mag de regel onderaan eraf, zonder extra kosten.',
        ),
    );
}

function package_get($key)
{
    $p = packages();
    return isset($p[$key]) ? $p[$key] : null;
}

function euro($amount)
{
    return $amount <= 0 ? 'gratis' : '€ ' . number_format((float) $amount, 2, ',', '.');
}

/* ══════════════════════════════════════════════════════════════════
   SLUGS
   ══════════════════════════════════════════════════════════════════ */

function make_slug($raw)
{
    $s = strtolower(trim((string) $raw));
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($t !== false && $t !== null) {
        $s = $t;
    }
    $s = preg_replace('/[^a-z0-9-]+/', '-', $s);
    $s = preg_replace('/-{2,}/', '-', (string) $s);
    return trim((string) $s, '-');
}

/** Geeft null terug als hij bruikbaar is, anders de reden. */
function slug_problem($slug)
{
    global $RESERVED;
    if ($slug === '') {
        return 'Vul een naam voor je adres in.';
    }
    if (strlen($slug) < 3) {
        return 'Kies een naam van minstens 3 tekens.';
    }
    if (strlen($slug) > 40) {
        return 'Kies een naam van maximaal 40 tekens.';
    }
    if (in_array($slug, $RESERVED, true)) {
        return 'Deze naam is bezet. Kies iets anders.';
    }
    if (is_file(CARD_DIR . '/' . $slug . '.json') || is_file(ADMIN_DIR . '/' . $slug . '.json')) {
        return 'Deze naam is al in gebruik. Kies iets anders.';
    }
    return null;
}

/** Aantal namen "voor de punt", om de pakketkeuze te controleren. */
function slug_woorden($slug)
{
    $delen = array_filter(explode('-', $slug), 'strlen');
    return count($delen);
}

/* ══════════════════════════════════════════════════════════════════
   OPSLAG
   ══════════════════════════════════════════════════════════════════ */

function ensure_dirs()
{
    foreach (array(CARD_DIR, ADMIN_DIR) as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
    /* administratie niet publiek laten uitlezen */
    $ht = ADMIN_DIR . '/.htaccess';
    if (is_dir(ADMIN_DIR) && !is_file($ht)) {
        @file_put_contents($ht, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
}

function json_save($path, array $data)
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    return file_put_contents($path, $json, LOCK_EX) !== false;
}

function json_load($path)
{
    if (!is_file($path)) {
        return null;
    }
    $d = json_decode((string) file_get_contents($path), true);
    return is_array($d) ? $d : null;
}

function admin_load($slug)
{
    return json_load(ADMIN_DIR . '/' . $slug . '.json');
}

function admin_save($slug, array $rec)
{
    return json_save(ADMIN_DIR . '/' . $slug . '.json', $rec);
}

function admin_all()
{
    $out = array();
    foreach ((array) glob(ADMIN_DIR . '/*.json') as $file) {
        $rec = json_load($file);
        if ($rec !== null && isset($rec['slug'])) {
            $out[$rec['slug']] = $rec;
        }
    }
    ksort($out);
    return $out;
}

/* ══════════════════════════════════════════════════════════════════
   AANBRENGKORTING
   ══════════════════════════════════════════════════════════════════ */

/**
 * Telt de aanbrengingen van één klant.
 * Een aanbreng telt alleen mee als de nieuwe klant een betaald
 * pakket heeft én daadwerkelijk heeft betaald. Zonder die twee
 * voorwaarden geef je korting weg voor klanten die niets opleveren.
 */
function referrals_of($slug)
{
    $geldig = array();
    $open   = array();

    foreach (admin_all() as $rec) {
        if (($rec['aangebracht_door'] ?? '') !== $slug) {
            continue;
        }
        $pak = package_get($rec['pakket'] ?? '');
        $isBetaaldPakket = $pak !== null && $pak['jaar1'] > 0;

        if ($isBetaaldPakket && !empty($rec['betaald'])) {
            $geldig[] = $rec;
        } else {
            $open[] = $rec;
        }
    }

    return array('geldig' => $geldig, 'open' => $open);
}

/** Kortingspercentage voor het komende verlengjaar. */
function referral_discount($slug)
{
    $r = referrals_of($slug);
    $n = min(count($r['geldig']), REFERRAL_MAX);
    return $n * REFERRAL_STEP;
}

/** Verlengprijs met korting, afgerond op centen. */
function renewal_price($slug)
{
    $rec = admin_load($slug);
    if ($rec === null) {
        return null;
    }
    $pak = package_get($rec['pakket'] ?? '');
    if ($pak === null) {
        return null;
    }
    $basis   = (float) $pak['jaar2'];
    $korting = referral_discount($slug);
    $te_betalen = round($basis * (100 - $korting) / 100, 2);

    return array(
        'basis'      => $basis,
        'korting'    => $korting,
        'te_betalen' => $te_betalen,
    );
}

/* ══════════════════════════════════════════════════════════════════
   DATUMS
   ══════════════════════════════════════════════════════════════════ */

function expiry_of(array $rec)
{
    $start = isset($rec['start']) ? $rec['start'] : null;
    if ($start === null) {
        return null;
    }
    try {
        $d = new DateTime($start, new DateTimeZone('Europe/Amsterdam'));
    } catch (Exception $e) {
        return null;
    }
    $jaren = max(1, (int) ($rec['jaren'] ?? 1));
    $d->modify('+' . $jaren . ' year');
    return $d;
}

function days_left(array $rec)
{
    $eind = expiry_of($rec);
    if ($eind === null) {
        return null;
    }
    $nu = new DateTime('now', new DateTimeZone('Europe/Amsterdam'));
    return (int) $nu->diff($eind)->format('%r%a');
}
