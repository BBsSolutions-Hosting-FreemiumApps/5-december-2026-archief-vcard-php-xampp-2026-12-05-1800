<?php
/**
 * Schrijft het gids-blok direct als hardcoded HTML in index.php.
 * Geen PHP-logica, gewoon vaste HTML tussen de knoppen en de credit.
 * Verwijder na gebruik.
 */
$pad = __DIR__ . '/index.php';
$s = file_get_contents($pad);

// Zoek de exacte credit-regel
$zoek = '    <?php if ($showAd) : ?>';
$pos = strpos($s, $zoek);

if ($pos === false) {
    die("Niet gevonden. Grootte: " . filesize($pad));
}

// Verwijder eerst alle eerdere gids-pogingen
$s = preg_replace('/\s*<\?php\s*\/\*[^*]*Gids-blok.*?endif;\s*\?>/s', '', $s);
$s = preg_replace('/\s*<div[^>]*gidsKop[^>]*>.*?<\/div>\s*/s', '', $s);

// Zoek de positie opnieuw na cleanup
$pos = strpos($s, $zoek);

$html = '
    <?php if (!empty($data[\'in_gids\']) && !empty($data[\'gids_vak\'])) :
        $gv = $data[\'gids_vak\'];
        $gl = $gv;
        static $vd = null;
        if ($vd === null) $vd = is_file(__DIR__.\'/vakken.php\') ? require __DIR__.\'/vakken.php\' : [];
        foreach((array)$vd as $g) { if(is_array($g)&&isset($g[$gv])){$gl=$g[$gv];break;} }
    ?>
    <div style="margin:16px 0 0;padding:13px 16px;border-radius:13px;background:rgba(0,0,0,.3);border:1px solid rgba(255,255,255,.09);text-align:center;cursor:pointer"
         onclick="window.open(\'https://myfreemium.app/vcard/<?php echo htmlspecialchars($gv,ENT_QUOTES); ?>\',\'_blank\',\'noopener\')">
        <b style="display:block;font-size:11px;font-weight:500;color:var(--brand,#C9A227);margin-bottom:4px;letter-spacing:.04em;text-transform:uppercase">In de gids</b>
        <span style="font-size:14px;color:#D0CCC5"><?php echo htmlspecialchars($gl,ENT_QUOTES,\'UTF-8\'); ?></span>
    </div>
    <?php endif; ?>

';

$s = substr($s, 0, $pos) . $html . substr($s, $pos);
file_put_contents($pad, $s);

echo "<p style='font:16px sans-serif;padding:20px;color:green'>Gedaan. Grootte nu: " . number_format(filesize($pad)/1000,2) . " KB</p>";
echo "<p style='font:14px sans-serif;padding:0 20px'><a href='bmob'>Open bmob</a> &nbsp; <a href='bensmetlist'>Open bensmetlist</a></p>";
