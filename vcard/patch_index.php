<?php
/**
 * Patch index.php direct op de server.
 * Verwijder na gebruik.
 */
$pad = __DIR__ . '/index.php';
$s = file_get_contents($pad);

// Controleer wat er al in zit
echo "<pre style='font:13px monospace;background:#111;color:#eee;padding:20px'>";
echo "index.php: " . number_format(filesize($pad)/1000,2) . " KB\n";
echo "GLOBALS aanwezig: " . (strpos($s,'_vakken_data') !== false ? "JA" : "NEE") . "\n";
echo "info-box aanwezig: " . (strpos($s,'info-box') !== false ? "JA" : "NEE") . "\n\n";

// Het stuk dat we zoeken
$zoek = "    <?php if (\$showAd) : ?>\n      <p class=\"credit\">";

$pos = strpos($s, $zoek);
echo "Credit-blok gevonden: " . ($pos !== false ? "JA op pos $pos" : "NEE") . "\n\n";

if ($pos !== false && strpos($s, 'gidsAan') === false) {
    // Voeg het gids-blok toe
    $blok = '    <?php
    $gidsVak = isset($data[\'gids_vak\']) ? (string)$data[\'gids_vak\'] : \'\';
    $gidsAan = !empty($data[\'in_gids\']);
    if ($gidsAan && $gidsVak !== \'\') :
        $gidsLabel = $gidsVak;
        if (isset($GLOBALS[\'_vakken_data\'])) {
            foreach ($GLOBALS[\'_vakken_data\'] as $_g) {
                if (is_array($_g) && isset($_g[$gidsVak])) { $gidsLabel = $_g[$gidsVak]; break; }
            }
        } elseif (is_file(__DIR__ . \'/vakken.php\')) {
            $GLOBALS[\'_vakken_data\'] = require __DIR__ . \'/vakken.php\';
            foreach ($GLOBALS[\'_vakken_data\'] as $_g) {
                if (is_array($_g) && isset($_g[$gidsVak])) { $gidsLabel = $_g[$gidsVak]; break; }
            }
        }
        $taalNl = isset($_SERVER[\'HTTP_ACCEPT_LANGUAGE\'])
            && stripos($_SERVER[\'HTTP_ACCEPT_LANGUAGE\'],\'nl\') !== false
            && stripos($_SERVER[\'HTTP_ACCEPT_LANGUAGE\'],\'nl\') < 6;
    ?>
    <div style="margin:16px 0 0;padding:13px 16px;border-radius:13px;background:rgba(0,0,0,.3);border:1px solid rgba(255,255,255,.09);text-align:center;cursor:pointer"
         onclick="window.open(\'<?php echo htmlspecialchars(\'https://myfreemium.app/vcard/\'.$gidsVak,ENT_QUOTES); ?>\',\'_blank\',\'noopener\')">
        <b style="display:block;font-size:11px;font-weight:500;color:var(--brand,#C9A227);margin-bottom:4px;letter-spacing:.04em;text-transform:uppercase">
            <?php echo $taalNl ? \'In de gids\' : \'Listed in the directory\'; ?>
        </b>
        <span style="font-size:14px;color:#D0CCC5"><?php echo htmlspecialchars($gidsLabel,ENT_QUOTES,\'UTF-8\'); ?></span>
    </div>
    <?php endif; ?>

';
    $s = substr($s, 0, $pos) . $blok . substr($s, $pos);
    file_put_contents($pad, $s);
    echo "GEPATCH. Nieuwe grootte: " . number_format(filesize($pad)/1000,2) . " KB\n";
    echo "<a href='bmob' style='color:#39E09B'>Open bmob om te controleren</a>\n";
} elseif (strpos($s, 'gidsAan') !== false) {
    echo "Gids-blok staat er al in maar werkt niet.\n";
    echo "Meest waarschijnlijke oorzaak: de PHP wordt niet uitgevoerd.\n";
    // Zoek het gids-blok en toon het
    $gi = strpos($s, 'gidsAan');
    echo "\nGids-code:\n" . htmlspecialchars(substr($s, max(0,$gi-50), 500));
} else {
    echo "Credit-blok niet gevonden. index.php heeft een onverwachte structuur.\n";
    // Toon het einde van het bestand
    echo "\nLaatste 500 tekens:\n" . htmlspecialchars(substr($s, -500));
}
echo "</pre>";
