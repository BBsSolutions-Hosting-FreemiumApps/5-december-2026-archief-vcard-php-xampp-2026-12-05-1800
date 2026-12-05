<?php
$f = __DIR__ . '/save_card.php';
$s = file_get_contents($f);
echo "<pre style='font:14px monospace;background:#111;color:#eee;padding:20px'>";
echo "save_card.php: " . number_format(filesize($f)/1000, 2) . " KB\n\n";
echo "in_gids in card: "  . (strpos($s, "\$card['in_gids']")  !== false ? "JA" : "NEE") . "\n";
echo "gids_vak in card: " . (strpos($s, "\$card['gids_vak']") !== false ? "JA" : "NEE") . "\n";
echo "post('vak'): "      . (strpos($s, "post('vak')")        !== false ? "JA" : "NEE") . "\n";
echo "post('in_gids'): "  . (strpos($s, "post('in_gids')")    !== false ? "JA" : "NEE") . "\n\n";

// Toon de exacte regels 48-70
$lines = explode("\n", $s);
echo "=== regels 48-70 ===\n";
for ($i = 47; $i < min(70, count($lines)); $i++) {
    echo ($i+1) . ": " . $lines[$i] . "\n";
}

// Check benniedom.json
$j = DATA_DIR ?? __DIR__ . '/data';
$jf = $j . '/benniedom.json';
if (is_file($jf)) {
    $d = json_decode(file_get_contents($jf), true);
    echo "\n=== benniedom.json ===\n";
    echo json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
echo "</pre>";
