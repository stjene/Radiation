<?php
header('Content-Type: application/json');

// 1. Bestandsnamen instellen
$bronBestand = 'sensor.json';      // Het bestand of de URL met {"state":"...", "avg":"..."}
$historiekBestand = 'historiek.json'; // Hierin wordt de geschiedenis bewaard
$maxPunten = 1440;                    // 1440 minuten = 24 uur aan data

// 2. Bestaande historiek inladen (of een lege structuur maken als het bestand nog niet bestaat)
if (file_exists($historiekBestand)) {
    $historiek = json_decode(file_get_contents($historiekBestand), true);
} else {
    $historiek = ['labels' => [], 'state' => [], 'avg' => []];
}

// 3. Nieuwe data ophalen en toevoegen (alleen als er minstens 55 sec voorbij zijn sinds de laatste update)
$huidigeTimestamp = time();
$laatsteUpdate = $historiek['laatste_update'] ?? 0;

if (($huidigeTimestamp - $laatsteUpdate) >= 55) {
    $ruweData = @file_get_contents($bronBestand);
    
    if ($ruweData !== false) {
        $nieuweData = json_decode($ruweData, true);
        
        if (isset($nieuweData['state']) && isset($nieuweData['avg'])) {
            date_default_timezone_set('Europe/Brussels');
            
            $historiek['labels'][] = date('H:i');
            $historiek['state'][] = (float)$nieuweData['state'];
            $historiek['avg'][] = (float)$nieuweData['avg'];
            $historiek['laatste_update'] = $huidigeTimestamp;

            // Oudste meetpunten verwijderen als we boven het maximum zitten
            if (count($historiek['labels']) > $maxPunten) {
                array_shift($historiek['labels']);
                array_shift($historiek['state']);
                array_shift($historiek['avg']);
            }

            // Opslaan op de server (LOCK_EX voorkomt dat twee gelijktijdige bezoekers het bestand beschadigen)
            file_put_contents($historiekBestand, json_encode($historiek), LOCK_EX);
        }
    }
}

// 4. Geef de volledige historiek terug aan de webpagina
echo json_encode($historiek);
?>
