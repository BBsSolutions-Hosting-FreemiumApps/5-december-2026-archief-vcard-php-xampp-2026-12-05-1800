<?php
/**
 * Patcht index.php direct op de server.
 * Verwijder na gebruik.
 */
$pad = __DIR__ . '/index.php';
$s   = file_get_contents($pad);
$log = [];

/* ── Fix 1: CSS conflict ─────────────────────────────────────────
   .lead-overlay heeft display:none én display:flex in dezelfde
   CSS-regel. display:flex wint altijd, waardoor de overlay
   permanent over de kaart ligt en alle klikken blokkeert. */
$voor = substr_count($s, 'display:');
$idx  = strpos($s, '.lead-overlay{');
$eind = strpos($s, '}', $idx);
$blok = substr($s, $idx, $eind - $idx + 1);
if (substr_count($blok, 'display:') > 1) {
    // Verwijder display:flex uit het CSS-blok, display:none blijft
    $nieuw_blok = preg_replace('/[\s]*display:flex;/', '', $blok, 1);
    $s = substr($s, 0, $idx) . $nieuw_blok . substr($s, $eind + 1);
    $log[] = 'CSS fix: display:flex verwijderd uit .lead-overlay';
} else {
    $log[] = 'CSS: al goed (' . substr_count($blok, 'display:') . ' display)';
}

/* ── Fix 2: ok.hidden ────────────────────────────────────────────
   Variabele heet ok_div maar code roept ok.hidden aan → JS-fout */
$n = 0;
$s = str_replace(
    "          form.hidden = true;\n          ok.hidden   = false;",
    "          form.style.display = 'none';\n          ok_div.style.display = 'block';",
    $s, $n
);
$log[] = 'JS fix ok_div: ' . ($n ? 'gedaan' : 'al goed of niet gevonden');

/* Variant met \r\n */
$n2 = 0;
$s = str_replace(
    "          form.hidden = true;\r\n          ok.hidden   = false;",
    "          form.style.display = 'none';\r\n          ok_div.style.display = 'block';",
    $s, $n2
);
if ($n2) $log[] = 'JS fix ok_div (CRLF): gedaan';

/* ── Fix 3: gids-blok ────────────────────────────────────────────
   Controleer of het blok er al in zit. Zo niet, invoegen. */
if (strpos($s, '$gidsAan2') !== false || strpos($s, '$gidsAan &&') !== false) {
    $log[] = 'Gids: al aanwezig in index.php';
} else {
    // Zoek het invoegpunt: vóór de credit-regel
    $marker = '<?php if ($showAd) : ?>';
    $pos    = strpos($s, $marker);
    if ($pos !== false) {
        $blok_gids = '<?php
    $gidsVak2 = isset($data[\'gids_vak\']) ? (string)$data[\'gids_vak\'] : \'\';
    $gidsAan2 = !empty($data[\'in_gids\']);
    if (!$gidsAan2 || $gidsVak2 === \'\') {
        $ap2 = DATA_DIR . \'/admin/\' . $u . \'.json\';
        if (is_file($ap2)) {
            $ar2 = json_decode((string)file_get_contents($ap2), true);
            if (is_array($ar2)) {
                if (!$gidsAan2) $gidsAan2 = !empty($ar2[\'in_gids\']);
                if ($gidsVak2 === \'\') $gidsVak2 = (string)($ar2[\'vak\'] ?? \'\');
            }
        }
    }
    if ($gidsAan2 && $gidsVak2 !== \'\') :
        $gl2 = $gidsVak2;
        if (is_file(__DIR__.\'/vakken.php\')) {
            $vd2 = include __DIR__.\'/vakken.php\';
            if (is_array($vd2)) {
                foreach ($vd2 as $g2) {
                    if (is_array($g2) && isset($g2[$gidsVak2])) { $gl2 = $g2[$gidsVak2]; break; }
                }
            }
        }
        $isNl2 = isset($_SERVER[\'HTTP_ACCEPT_LANGUAGE\'])
            && stripos((string)$_SERVER[\'HTTP_ACCEPT_LANGUAGE\'],\'nl\') !== false
            && stripos((string)$_SERVER[\'HTTP_ACCEPT_LANGUAGE\'],\'nl\') < 8;
    ?>
    <div style="margin:16px 0 0;padding:14px 16px;border-radius:13px;
                background:rgba(0,0,0,.3);border:1px solid rgba(255,255,255,.09);
                text-align:center;cursor:pointer"
         onclick="window.open(\'https://myfreemium.app/vcard/<?php echo htmlspecialchars($gidsVak2,ENT_QUOTES,\'UTF-8\'); ?>\',\'_blank\',\'noopener\')">
      <b style="display:block;font-size:11px;color:var(--brand,#C9A227);
                margin-bottom:4px;letter-spacing:.04em;text-transform:uppercase">
        <?php echo $isNl2 ? \'In de gids\' : \'In the directory\'; ?>
      </b>
      <span style="font-size:14px;color:#D0CCC5">
        <?php echo htmlspecialchars($gl2, ENT_QUOTES, \'UTF-8\'); ?>
      </span>
    </div>
    <?php endif; ?>

    ';
        $s = substr($s, 0, $pos) . $blok_gids . substr($s, $pos);
        $log[] = 'Gids: toegevoegd';
    } else {
        $log[] = 'Gids: invoegpunt niet gevonden';
    }
}

/* ── Opslaan ─────────────────────────────────────────────────────*/
$bytes = file_put_contents($pad, $s);

/* ── Rapport ─────────────────────────────────────────────────────*/
echo "<pre style='font:14px monospace;background:#111;color:#eee;padding:24px;line-height:1.8'>";
echo "<b>patch.php — resultaat</b>\n\n";
foreach ($log as $regel) {
    echo "✓ $regel\n";
}
echo "\nindex.php: " . number_format($bytes) . " bytes opgeslagen\n\n";

/* Verifieer CSS */
$css_idx  = strpos($s, '.lead-overlay{');
$css_eind = strpos($s, '}', $css_idx);
$css_blok = substr($s, $css_idx, $css_eind - $css_idx + 1);
$displays = substr_count($css_blok, 'display:');
echo "CSS display-count in .lead-overlay: $displays " . ($displays === 1 ? "✓ goed" : "✗ FOUT") . "\n";
echo "JS ok_div: " . (strpos($s, 'ok_div.style') !== false ? "✓ goed" : "✗ nog steeds ok.hidden") . "\n";
echo "Gids-blok: " . (strpos($s, 'gidsAan2') !== false || strpos($s, '$gidsAan &&') !== false ? "✓ aanwezig" : "✗ ontbreekt") . "\n";

echo "\n<a href='kom' style='color:#39E09B;font-size:16px'>→ Open de kaart van kom</a>";
echo "</pre>";