<?php
$f = __DIR__ . '/index.php';
$s = file_get_contents($f);
echo "<pre style='font:14px monospace;padding:20px'>";
echo "index.php: " . number_format(filesize($f)/1000, 2) . " KB\n\n";
echo "gidsAan:              " . (strpos($s, 'gidsAan')              !== false ? "JA" : "NEE -- UPLOAD NIEUWE") . "\n";
echo "gids-blok aanwezig:   " . (strpos($s, 'In de gids')           !== false ? "JA" : "NEE -- UPLOAD NIEUWE") . "\n";
echo "Listed in directory:  " . (strpos($s, 'Listed in the direct') !== false ? "JA" : "NEE -- UPLOAD NIEUWE") . "\n";
echo "vakken.php geladen:   " . (strpos($s, 'vakken.php')           !== false ? "JA" : "NEE") . "\n";
echo "admin terugval:       " . (strpos($s, 'data/admin/')          !== false ? "JA" : "NEE") . "\n";

// Lees ook het kaartbestand van b514 als het bestaat
$json = __DIR__ . '/data/b514.json';
if (is_file($json)) {
    $d = json_decode(file_get_contents($json), true);
    echo "\nb514.json:\n";
    echo "  in_gids:  " . (isset($d['in_gids'])  ? var_export($d['in_gids'], true)  : "ONTBREEKT") . "\n";
    echo "  gids_vak: " . (isset($d['gids_vak']) ? var_export($d['gids_vak'], true) : "ONTBREEKT") . "\n";
} else {
    echo "\nb514.json: niet gevonden\n";
}
echo "</pre>";
