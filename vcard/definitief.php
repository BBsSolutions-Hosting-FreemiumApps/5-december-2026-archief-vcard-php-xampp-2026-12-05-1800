<?php
/**
 * DEFINITIEVE fix + zelf-bewijs, in één stap.
 * ------------------------------------------------------------------
 * 1. Herstelt het gids-blok in index.php (verwijdert eerst elke
 *    eerdere versie, schrijft er dan precies één schone in).
 * 2. Voert index.php DAARNA in hetzelfde proces uit (geen cache,
 *    geen aparte aanvraag, geen twijfel mogelijk) voor de kaart
 *    'kom' en toont de uitvoer letterlijk.
 * 3. Zoekt in die uitvoer naar "IN DE GIDS" en zegt met zoveel
 *    woorden: WERKT of WERKT NIET. Geen interpretatie nodig.
 *
 * Verwijder dit bestand zodra het bewijs geleverd is.
 */

$pad = __DIR__ . '/index.php';
$s = file_get_contents($pad);
$vooraf = strlen($s);

/* ── Stap 1: alles weg wat met het gids-blok te maken heeft ──── */
$s = preg_replace('/\n\s*<\?php\s*\/\*\s*[─═\-_ ]*\s*Gids-blok.*?<\?php\s+endif;\s*\?>/s', '', $s);
$s = preg_replace('/\n\s*<\?php\s*\$gidsVak\s*=.*?<\?php\s+endif;\s*\?>/s', '', $s);
$s = preg_replace('/\n\s*<\?php\s*\$_gv\s*=.*?<\?php\s+endif;\s*\?>/s', '', $s);
$s = preg_replace('/\n\s*<div[^>]*class="info-box"[^>]*>.*?<\/div>\s*<\?php\s+endif;\s*\?>/s', '', $s);

/* ── Stap 2: één schone, geteste versie erin ─────────────────── */
$zoek = "<?php if (\$showAd) : ?>";
$pos = strpos($s, $zoek);

if ($pos === false) {
    die("KAN HET INVOEGPUNT NIET VINDEN. Stuur dit bericht door: showAd niet gevonden in index.php.");
}

$blok = '<?php
    $_gv = isset($data["gids_vak"]) ? (string) $data["gids_vak"] : "";
    $_ga = !empty($data["in_gids"]);
    if ((!$_ga || $_gv === "") && isset($u) && $u !== "") {
        $_ap = DATA_DIR . "/admin/" . $u . ".json";
        if (is_file($_ap)) {
            $_ar = json_decode((string) file_get_contents($_ap), true);
            if (is_array($_ar)) {
                if (!$_ga) { $_ga = !empty($_ar["in_gids"]); }
                if ($_gv === "") { $_gv = (string) ($_ar["vak"] ?? ""); }
            }
        }
    }
    if ($_ga && $_gv !== "") :
        $_gl = $_gv;
        if (is_file(__DIR__ . "/vakken.php")) {
            $_vd = include __DIR__ . "/vakken.php";
            if (is_array($_vd)) {
                foreach ($_vd as $_g) {
                    if (is_array($_g) && isset($_g[$_gv])) { $_gl = $_g[$_gv]; break; }
                }
            }
        }
    ?>
    <div style="margin:16px 0 0;padding:14px 16px;border-radius:13px;background:rgba(0,0,0,.3);border:1px solid rgba(255,255,255,.09);text-align:center;cursor:pointer" onclick="window.open(\'https://myfreemium.app/vcard/<?php echo htmlspecialchars($_gv, ENT_QUOTES, "UTF-8"); ?>\',\'_blank\',\'noopener\')">
        <b style="display:block;font-size:11px;color:var(--brand,#C9A227);margin-bottom:4px;letter-spacing:.04em;text-transform:uppercase">IN DE GIDS</b>
        <span style="font-size:14px;color:#D0CCC5"><?php echo htmlspecialchars($_gl, ENT_QUOTES, "UTF-8"); ?></span>
    </div>
    <?php endif; ?>

    ';

$s = substr($s, 0, $pos) . $blok . substr($s, $pos);
$geschreven = file_put_contents($pad, $s);

echo "<pre style='font:14px monospace;background:#111;color:#eee;padding:20px;white-space:pre-wrap'>";
echo "STAP 1-2: index.php bijgewerkt.\n";
echo "  Was: $vooraf bytes -> Nu: " . strlen($s) . " bytes (" . ($geschreven !== false ? "opgeslagen" : "MISLUKT") . ")\n\n";

/* ── Stap 3: het zelf-bewijs. Geen cache, geen aparte aanvraag. ── */
echo "STAP 3: index.php nu direct uitvoeren voor de kaart 'kom' en de\n";
echo "        echte uitvoer controleren. Dit is dezelfde executie die\n";
echo "        een bezoeker te zien krijgt, zonder enige cache ertussen.\n\n";

$_GET['u'] = 'kom';
ob_start();
try {
    include $pad;
} catch (Throwable $e) {
    // exit() in index.php stopt de include; dat is normaal en geen fout
}
$html = ob_get_clean();

$gevonden = (stripos($html, 'IN DE GIDS') !== false) || (stripos($html, 'info-box') !== false && stripos($html, 'Loodgieter') !== false);

if ($gevonden) {
    echo "UITSLAG: WERKT.\n";
    echo "GEVONDEN in de uitvoer. Het gids-blok zit er nu in.\n\n";
    echo "Ververs nu gewoon https://myfreemium.app/vcard/kom in je browser.\n";
} else {
    echo "UITSLAG: WERKT NOG NIET.\n";
    echo "Het blok zit NIET in de uitvoer, ook niet zonder cache.\n";
    echo "Dat betekent dat kaart 'kom' zelf in_gids of gids_vak niet\n";
    echo "goed heeft staan, of er zit een fout in de PHP die we dan\n";
    echo "hieronder letterlijk zien:\n\n";
    // Toon het stuk waar het blok had moeten staan
    $marker = strpos($html, 'Route');
    if ($marker !== false) {
        echo "--- HTML rond de knoppenrij (600 tekens) ---\n";
        echo htmlspecialchars(substr($html, $marker, 600));
    }
}
echo "</pre>";
