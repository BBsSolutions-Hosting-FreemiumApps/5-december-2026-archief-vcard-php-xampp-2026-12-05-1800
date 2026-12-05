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
   Staat nu op data/admin, zoals jij hem hebt aangemaakt. Je .htaccess
   blokkeert alle .json daar, dus hij is niet publiek leesbaar.
   Netter is buiten de webroot; dan wordt het:
   define('ADMIN_DIR', dirname(dirname(__DIR__)) . '/mf-admin'); */
define('ADMIN_DIR', __DIR__ . '/data/admin');

/* Basis-url waar de kaarten op staan. */
define('CARD_BASE', 'https://myfreemium.app/vcard/');

/* Wachtwoordhash voor klanten.php en import.php.
   Wil je een ander wachtwoord? Upload wachtwoord.php opnieuw,
   maak daar een nieuwe hash en vervang de regel hieronder. */
define('ADMIN_HASH', '$2y$10$V54pQtBedC4c/LqGZJHzVu1ONeA7O5OdhwzPeT8Lv42G52UokUkUK');

/* Talen. Engels is de standaard en de terugval. Een taal toevoegen:
   kopieer lang/en.php naar lang/de.php, vertaal, en zet 'de' hier
   in de lijst. Meer is er niet. */
define('LANG_DEFAULT', 'en');
$LANGS = array('en', 'nl');

/* Aanbrengkorting */
define('REFERRAL_STEP', 35);   // procent per betaalde aanbreng
define('REFERRAL_MAX', 2);     // maximaal aantal dat meetelt (2 x 35 = 70%)

/* Namen die niemand mag claimen */
$RESERVED = array(
    /* systeem */
    'admin', 'api', 'app', 'assets', 'beheer', 'bewerk', 'blog', 'cdn', 'check',
    'contact', 'create', 'css', 'data', 'dashboard', 'deals', 'demo', 'docs',
    'email', 'ftp', 'gids', 'help', 'img', 'import', 'index', 'js', 'klanten',
    'login', 'mail', 'myfreemium', 'new', 'nieuw', 'over', 'pricing', 'prijzen',
    'privacy', 'root', 'save', 'save_card', 'static', 'support', 'test', 'upload',
    'user', 'vak', 'vb', 'vcard', 'voorbeeld', 'voorwaarden', 'wachtwoord', 'www',
    'zoek', 'zoeken',
);

/* ══════════════════════════════════════════════════════════════════
   PAKKETTEN
   ══════════════════════════════════════════════════════════════════ */

function packages()
{
    return array(
        'gratis' => array(
            'naam'         => t('pack.gratis.name'),
            'jaar1'        => 0.00,
            'jaar2'        => 0.00,
            'url_vorm'     => 'myfreemium.app/vcard/jouwnaam',
            'voorbeeld'    => 'myfreemium.app/vcard/jansmit',
            'reclame'      => 'altijd',
            'omschrijving' => t('pack.gratis.desc'),
        ),
        'twee_namen' => array(
            'naam'         => t('pack.twee_namen.name'),
            'jaar1'        => 2.50,
            'jaar2'        => 5.00,
            'url_vorm'     => 'jouwnaam.deals.myfreemium.app',
            'voorbeeld'    => 'jansmit.deals.myfreemium.app',
            'reclame'      => 'jaar1',
            'omschrijving' => t('pack.twee_namen.desc'),
        ),
        'een_naam' => array(
            'naam'         => t('pack.een_naam.name'),
            'jaar1'        => 7.50,
            'jaar2'        => 15.00,
            'url_vorm'     => 'jouwnaam.myfreemium.app',
            'voorbeeld'    => 'jansmit.myfreemium.app',
            'reclame'      => 'jaar1',
            'omschrijving' => t('pack.een_naam.desc'),
        ),
    );
}


/** Het publieke adres van een kaart, afgeleid van het pakket. */
function card_url($slug, $pakketKey)
{
    if ($pakketKey === 'een_naam') {
        return 'https://' . $slug . '.myfreemium.app';
    }
    if ($pakketKey === 'twee_namen') {
        return 'https://' . $slug . '.deals.myfreemium.app';
    }
    return CARD_BASE . $slug;
}

function package_get($key)
{
    $p = packages();
    return isset($p[$key]) ? $p[$key] : null;
}

function euro($amount)
{
    if ($amount <= 0) {
        return t('shared.free');
    }
    return lang_current() === 'nl'
        ? '€ ' . number_format((float) $amount, 2, ',', '.')
        : '€' . number_format((float) $amount, 2, '.', ',');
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
        return t('err.slug_empty');
    }
    if (strlen($slug) < 3) {
        return t('err.slug_short');
    }
    if (strlen($slug) > 40) {
        return t('err.slug_long');
    }
    if (in_array($slug, $RESERVED, true) || is_vak($slug)) {
        return t('err.slug_taken');
    }
    if (is_file(CARD_DIR . '/' . $slug . '.json') || is_file(ADMIN_DIR . '/' . $slug . '.json')) {
        return t('err.slug_used');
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

/* ══════════════════════════════════════════════════════════════════
   BEWERKLINK
   ══════════════════════════════════════════════════════════════════
   In plaats van accounts krijgt elke klant één geheime link.
   Die link is het wachtwoord. Wie hem heeft, mag wijzigen.
*/

function make_token()
{
    return bin2hex(random_bytes(16));
}

function edit_url($slug, $token)
{
    return CARD_BASE . 'bewerk.php?u=' . rawurlencode($slug) . '&k=' . rawurlencode($token);
}

/** Vergelijkt in constante tijd, zodat je token niet te raden is. */
function token_ok($slug, $token)
{
    $rec = admin_load($slug);
    if ($rec === null || empty($rec['bewerk_token']) || $token === '') {
        return false;
    }
    return hash_equals((string) $rec['bewerk_token'], (string) $token);
}

/* ══════════════════════════════════════════════════════════════════
   VELDEN OPSCHONEN — gedeeld door save_card.php en bewerk.php,
   zodat een wijziging nooit anders wordt behandeld dan een aanmelding
   ══════════════════════════════════════════════════════════════════ */

function norm_tel($raw)
{
    $t = preg_replace('/[^\d+]/', '', (string) $raw);
    if ($t === '' || $t === null) {
        return '';
    }
    if (str_starts_with($t, '00')) {
        $t = '+' . substr($t, 2);
    } elseif (str_starts_with($t, '0')) {
        $t = '+31' . substr($t, 1);
    } elseif (!str_starts_with($t, '+')) {
        $t = '+31' . $t;
    }
    return $t;
}

/** Geeft '' terug bij leeg, false bij onzin, anders de url. */
function norm_url($raw)
{
    $u = trim((string) $raw);
    if ($u === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $u)) {
        $u = 'https://' . ltrim($u, '/');
    }
    return filter_var($u, FILTER_VALIDATE_URL) ? $u : false;
}

function norm_hex($raw)
{
    $h = strtolower(trim((string) $raw));
    if (preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/', $h, $m)) {
        $c = $m[1];
        if (strlen($c) === 3) {
            $c = $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
        }
        return '#' . $c;
    }
    return '';
}

/**
 * Maakt van ruwe formuliervelden een kaart-array.
 * Vult $fout met meldingen per veld. Bij fouten is de teruggave
 * nog steeds bruikbaar, zodat het formulier ingevuld terugkomt.
 */
function build_card(array $in, array &$fout)
{
    $v = function ($k) use ($in) {
        return isset($in[$k]) ? trim((string) $in[$k]) : '';
    };

    $card = array();

    $name = $v('name');
    if ($name === '') {
        $fout['name'] = t('err.name');
    } elseif (mb_strlen($name) > 70) {
        $fout['name'] = t('err.name_long');
    }
    $card['name'] = $name;

    if ($v('role') !== '') {
        $card['role'] = mb_substr($v('role'), 0, 60);
    }
    if ($v('company') !== '') {
        $card['company'] = mb_substr($v('company'), 0, 70);
    }
    if ($v('bio') !== '') {
        $card['bio'] = mb_substr($v('bio'), 0, 120);
    }

    $brand = norm_hex($v('brand'));
    if ($brand !== '') {
        $card['brand'] = $brand;
    } elseif ($v('brand') !== '') {
        $fout['brand'] = t('err.brand');
    }

    $email = $v('email');
    if ($email === '') {
        $fout['email'] = t('err.email');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fout['email'] = t('err.email_bad');
    }
    $card['email'] = $email;

    $phone = $v('phone');
    if ($phone !== '') {
        $phone = norm_tel($phone);
        if (strlen((string) preg_replace('/\D/', '', $phone)) < 9) {
            $fout['phone'] = t('err.phone');
            $phone = '';
        } else {
            $card['phone'] = $phone;
        }
    }

    $whatsapp = $v('whatsapp');
    if ($whatsapp !== '') {
        $whatsapp = ltrim(norm_tel($whatsapp), '+');
        if (strlen($whatsapp) >= 9) {
            $card['whatsapp'] = $whatsapp;
        } else {
            $fout['whatsapp'] = t('err.whatsapp');
            $whatsapp = '';
        }
    }

    $website = norm_url($v('website'));
    if ($website === false) {
        $fout['website'] = t('err.website');
        $website = '';
    } elseif ($website !== '') {
        $card['website'] = $website;
    }

    $address = $v('address');
    if ($address !== '') {
        $card['address'] = mb_substr($address, 0, 120);
    }

    /* Plaats staat los van het adres: alleen die gebruikt de gids. */
    if ($v('plaats') !== '') {
        $card['city'] = mb_substr($v('plaats'), 0, 40);
    }

    $extraLabel = $v('extra_label');
    $extraLink  = norm_url($v('extra_link'));
    if ($extraLink === false) {
        $fout['extra_link'] = t('err.link');
        $extraLink = '';
    }
    if ($extraLabel !== '' && $extraLink === '' && empty($fout['extra_link'])) {
        $fout['extra_link'] = t('err.link_missing');
    }
    if ($extraLink !== '' && $extraLabel === '') {
        $extraLabel = t('field.extra_label');
    }

    /* Knoppen opbouwen uit wat er is ingevuld */
    $buttons = array();
    if (!empty($card['phone'])) {
        $buttons[] = array('label' => 'Bellen', 'icon' => 'fas fa-phone', 'url' => 'tel:' . $card['phone']);
    }
    if ($email !== '' && empty($fout['email'])) {
        $buttons[] = array('label' => 'Mail', 'icon' => 'fas fa-envelope', 'url' => 'mailto:' . $email);
    }
    if (!empty($card['website'])) {
        $buttons[] = array('label' => 'Website', 'icon' => 'fas fa-globe', 'url' => $card['website']);
    }
    if (!empty($card['address'])) {
        $buttons[] = array(
            'label' => 'Route',
            'icon'  => 'fas fa-map-marker-alt',
            'url'   => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($card['address']),
        );
    }
    if (!empty($card['whatsapp'])) {
        $buttons[] = array('label' => 'WhatsApp', 'icon' => 'fab fa-whatsapp', 'url' => 'https://wa.me/' . $card['whatsapp']);
    }
    if ($extraLink !== '') {
        $buttons[] = array('label' => mb_substr($extraLabel, 0, 24), 'icon' => 'fas fa-file', 'url' => $extraLink);
    }
    $card['buttons'] = $buttons;

    return $card;
}

/** Formuliervelden terughalen uit een bestaande kaart. */
function card_to_form(array $card)
{
    $extra = array('label' => '', 'url' => '');
    $vast  = array('Bellen', 'Mail', 'Website', 'Route', 'WhatsApp');
    foreach ((array) ($card['buttons'] ?? array()) as $b) {
        if (!in_array($b['label'] ?? '', $vast, true)) {
            $extra = array('label' => $b['label'] ?? '', 'url' => $b['url'] ?? '');
            break;
        }
    }
    return array(
        'name'        => $card['name'] ?? '',
        'role'        => $card['role'] ?? '',
        'company'     => $card['company'] ?? '',
        'bio'         => $card['bio'] ?? '',
        'brand'       => $card['brand'] ?? '',
        'phone'       => $card['phone'] ?? '',
        'email'       => $card['email'] ?? '',
        'whatsapp'    => $card['whatsapp'] ?? '',
        'website'     => $card['website'] ?? '',
        'address'     => $card['address'] ?? '',
        'plaats'      => $card['city'] ?? '',
        'extra_label' => $extra['label'],
        'extra_link'  => $extra['url'],
    );
}


/* ══════════════════════════════════════════════════════════════════
   VAKKEN — de categorieen van de gids
   ══════════════════════════════════════════════════════════════════
   De sleutel is de url. Elke sleutel hier is automatisch ook een
   gereserveerde naam, zodat geen enkele klant hem kan claimen.
*/

function vakken()
{
    static $lijst = null;
    if ($lijst === null) {
        $pad   = __DIR__ . '/vakken.php';
        $lijst = is_file($pad) ? (array) require $pad : array();
    }
    return $lijst;
}

/** Alle vakslugs plat, als lijst. */
function vak_slugs()
{
    $uit = array();
    foreach (vakken() as $groep) {
        foreach ($groep as $slug => $label) {
            $uit[] = $slug;
        }
    }
    return $uit;
}

function is_vak($slug)
{
    return in_array((string) $slug, vak_slugs(), true);
}

function vak_label($slug)
{
    foreach (vakken() as $groep) {
        if (isset($groep[$slug])) {
            return $groep[$slug];
        }
    }
    return '';
}

/** Meervoud voor de kop van een vakpagina: "timmermannen" → "Timmermannen". */
function vak_kop($slug)
{
    return ucfirst(str_replace('-', ' ', (string) $slug));
}

/* ══════════════════════════════════════════════════════════════════
   ZICHTBAARHEID EN GIDS
   ══════════════════════════════════════════════════════════════════ */

/** Staat de kaart publiek aan? Ontbreekt de sleutel, dan ja. */
function kaart_zichtbaar(array $rec)
{
    return !isset($rec['zichtbaar']) || (bool) $rec['zichtbaar'];
}

/** Mag deze klant in de gids? Standaard nee, dat moet hij aanvinken. */
function in_gids(array $rec)
{
    return !empty($rec['in_gids']) && kaart_zichtbaar($rec) && !empty($rec['vak']);
}

/**
 * Verzamelt alle profielen (uit kaart én admin) die in de gids mogen.
 */
function gids_alle_records()
{
    $slugs = array();
    foreach ((array) glob(CARD_DIR . '/*.json') as $f) {
        $s = basename($f, '.json');
        if ($s !== '') $slugs[$s] = true;
    }
    foreach ((array) glob(ADMIN_DIR . '/*.json') as $f) {
        $s = basename($f, '.json');
        if ($s !== '') $slugs[$s] = true;
    }

    $out = array();
    foreach (array_keys($slugs) as $slug) {
        $k = json_load(CARD_DIR . '/' . $slug . '.json');
        $k = is_array($k) ? $k : array();
        
        $a = json_load(ADMIN_DIR . '/' . $slug . '.json');
        $a = is_array($a) ? $a : array();

        $gidsAan = !empty($k['in_gids']) || !empty($a['in_gids']);
        $vak = (string) ($k['gids_vak'] ?? $k['vak'] ?? $a['vak'] ?? '');
        
        $zichtbaar = !isset($k['zichtbaar']) || (bool)$k['zichtbaar'];
        if ($zichtbaar && isset($a['zichtbaar'])) {
            $zichtbaar = (bool)$a['zichtbaar'];
        }

        if ($gidsAan && $zichtbaar && $vak !== '') {
            $url = (string) ($a['url'] ?? '');
            if ($url === '') {
                $pakket = (string) ($a['pakket'] ?? 'gratis');
                $url = card_url($slug, $pakket);
            }

            $out[] = array(
                'slug'    => $slug,
                'vak'     => $vak,
                'naam'    => (string) ($k['name'] ?? $a['naam'] ?? ''),
                'bedrijf' => (string) ($k['company'] ?? $a['bedrijf'] ?? ''),
                'plaats'  => (string) ($k['city'] ?? $k['plaats'] ?? $a['plaats'] ?? ''),
                'url'     => $url,
                'kaart'   => $k
            );
        }
    }
    return $out;
}

/**
 * De vermeldingen voor de gids. Geef een vakslug mee voor één
 * categorie, of een zoekterm om alles te doorzoeken.
 * Levert bewust geen telefoonnummers of e-mailadressen op.
 */
function gids_lijst($vak = '', $zoek = '')
{
    $zoek = trim(mb_strtolower($zoek));
    $uit  = array();

    foreach (gids_alle_records() as $rec) {
        if ($vak !== '' && $rec['vak'] !== $vak) {
            continue;
        }

        $kaart = $rec['kaart'];
        $foto = '';
        foreach (array('avatar', 'logo', 'photo') as $k) {
            if (!empty($kaart[$k])) {
                $foto = (string) $kaart[$k];
                break;
            }
        }

        $regel = array(
            'slug'    => $rec['slug'],
            'naam'    => $rec['naam'],
            'bedrijf' => $rec['bedrijf'],
            'plaats'  => $rec['plaats'],
            'vak'     => $rec['vak'],
            'url'     => $rec['url'],
            'foto'    => $foto,
            'kort'    => (string) ($kaart['bio'] ?? ''),
            'kleur'   => (string) ($kaart['brand'] ?? ''),
            'functie' => (string) ($kaart['role'] ?? ''),
        );

        if ($zoek !== '') {
            $hooi = mb_strtolower(implode(' ', array(
                $regel['naam'], $regel['bedrijf'], $regel['plaats'],
                vak_label($regel['vak']), $regel['vak'],
            )));
            if (strpos($hooi, $zoek) === false) {
                continue;
            }
        }
        $uit[] = $regel;
    }

    usort($uit, function ($a, $b) {
        $c = strcasecmp($a['plaats'], $b['plaats']);
        return $c !== 0 ? $c : strcasecmp($a['bedrijf'] . $a['naam'], $b['bedrijf'] . $b['naam']);
    });
    return $uit;
}

/** Hoeveel vermeldingen per vak. Voor de startpagina. */
function gids_tellingen()
{
    $t = array();
    foreach (gids_alle_records() as $rec) {
        $v = $rec['vak'];
        $t[$v] = (isset($t[$v]) ? $t[$v] : 0) + 1;
    }
    return $t;
}

/* Een vakpagina gaat pas live als er genoeg in staat. Een lege
   categorie is slecht voor Google en nog slechter voor je bezoeker. */
define('GIDS_DREMPEL', 3);


/** Initialen voor wie geen foto heeft geupload. */
function initialen($tekst)
{
    $uit = '';
    foreach (preg_split('/\s+/', trim((string) $tekst)) as $woord) {
        if ($woord !== '' && mb_strlen($uit) < 2) {
            $uit .= mb_strtoupper(mb_substr($woord, 0, 1, 'UTF-8'), 'UTF-8');
        }
    }
    return $uit !== '' ? $uit : '?';
}


/* ══════════════════════════════════════════════════════════════════
   TALEN
   ══════════════════════════════════════════════════════════════════
   De taal van de interface volgt de bezoeker: eerst ?lang= in het
   adres, dan zijn eerdere keuze uit de cookie, dan zijn browsertaal,
   en anders Engels.

   Let op: dit gaat NIET over de taal van een kaart. De kaart van een
   Nederlandse hovenier hoort Nederlands te blijven, ook als een Duitser
   hem opent. Dat is zijn visitekaart, niet onze website.
*/

function langs()
{
    global $LANGS;
    return is_array($LANGS) ? $LANGS : array(LANG_DEFAULT);
}

/** Welke taal krijgt deze bezoeker? */
function lang_current()
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }
    $geldig = langs();

    /* 1. keuze in het adres, die onthouden we een jaar */
    if (isset($_GET['lang'])) {
        $keuze = strtolower(substr((string) $_GET['lang'], 0, 5));
        if (in_array($keuze, $geldig, true)) {
            @setcookie('mf_lang', $keuze, time() + 31536000, '/', '', !empty($_SERVER['HTTPS']), false);
            $_COOKIE['mf_lang'] = $keuze;
            return $lang = $keuze;
        }
    }

    /* 2. eerdere keuze */
    if (isset($_COOKIE['mf_lang']) && in_array($_COOKIE['mf_lang'], $geldig, true)) {
        return $lang = $_COOKIE['mf_lang'];
    }

    /* 3. browsertaal, in volgorde van voorkeur */
    $kop = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? (string) $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
    if ($kop !== '') {
        $wensen = array();
        foreach (explode(',', $kop) as $deel) {
            $stuk = explode(';q=', trim($deel));
            $code = strtolower(substr(trim($stuk[0]), 0, 2));
            $gew  = isset($stuk[1]) ? (float) $stuk[1] : 1.0;
            if ($code !== '' && (!isset($wensen[$code]) || $wensen[$code] < $gew)) {
                $wensen[$code] = $gew;
            }
        }
        arsort($wensen);
        foreach (array_keys($wensen) as $code) {
            if (in_array($code, $geldig, true)) {
                return $lang = $code;
            }
        }
    }

    return $lang = LANG_DEFAULT;
}

/** De teksten van één taal, met Engels eronder als terugval. */
function lang_table($code = null)
{
    static $cache = array();
    $code = $code !== null ? $code : lang_current();
    if (isset($cache[$code])) {
        return $cache[$code];
    }

    $laad = function ($c) {
        $pad = __DIR__ . '/lang/' . preg_replace('/[^a-z]/', '', $c) . '.php';
        return is_file($pad) ? (array) require $pad : array();
    };

    $basis = $laad(LANG_DEFAULT);
    $eigen = $code === LANG_DEFAULT ? array() : $laad($code);

    /* Ontbrekende sleutels vallen terug op Engels, zodat een half
       afgemaakte vertaling nog steeds een werkende pagina geeft. */
    return $cache[$code] = array_merge($basis, $eigen);
}

/**
 * Eén tekst opvragen.
 * $vars vult plaatshouders: t('ref.sub', array('pct' => 35))
 * Onbekende sleutel? Dan komt de sleutel zelf terug, zodat je
 * tijdens het bouwen meteen ziet wat je vergat.
 */
function t($sleutel, array $vars = array())
{
    $tabel = lang_table();
    $tekst = isset($tabel[$sleutel]) ? $tabel[$sleutel] : $sleutel;
    foreach ($vars as $naam => $waarde) {
        $tekst = str_replace('{' . $naam . '}', (string) $waarde, $tekst);
    }
    return $tekst;
}

/** Zelfde als t(), maar meteen veilig voor html. */
function th($sleutel, array $vars = array())
{
    return htmlspecialchars(t($sleutel, $vars), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Het huidige adres met een andere taal erin. */
function lang_url($code)
{
    $vars = $_GET;
    $vars['lang'] = $code;
    $pad = strtok((string) (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : ''), '?');
    return $pad . '?' . http_build_query($vars);
}

/** De naam van een taal in die taal zelf. */
function lang_naam($code)
{
    $tabel = lang_table($code);
    return isset($tabel['lang.name']) ? $tabel['lang.name'] : strtoupper($code);
}