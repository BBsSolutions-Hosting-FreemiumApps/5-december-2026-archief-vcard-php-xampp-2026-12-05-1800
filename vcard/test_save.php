<?php
$f = __DIR__ . '/save_card.php';
$s = file_get_contents($f);
$kb = number_format(filesize($f)/1000, 2);
echo "<pre style='font:14px monospace;padding:20px'>";
echo "save_card.php: {$kb} KB\n\n";
echo "in_gids in card: "  . (strpos($s, "\$card['in_gids']")       !== false ? "JA" : "NEE -- OUDE VERSIE") . "\n";
echo "gids_vak in card: " . (strpos($s, "\$card['gids_vak']")      !== false ? "JA" : "NEE -- OUDE VERSIE") . "\n";
echo "taalfuncties: "     . (strpos($s, "t('create.expired')")      !== false ? "JA" : "NEE -- OUDE VERSIE") . "\n";
echo "card_url: "         . (strpos($s, 'card_url(')                !== false ? "JA" : "NEE -- OUDE VERSIE") . "\n";
echo "</pre>";
