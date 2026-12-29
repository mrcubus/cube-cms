<?php

/* Anmelde-Versuch zählen (Brute-Force-Schutz) */

// VOR der Prüfung aufrufen. Das Hochzählen per INSERT ... ON DUPLICATE KEY UPDATE ist atomar: Auch bei vielen
// gleichzeitigen Anfragen bekommt jede ihren eigenen Zählerstand, sodass nicht mehr geprüft wird, als erlaubt ist.
// Festes Zeitfenster: Es zählen nur Versuche seit `firstAttempt`. Ist das Fenster älter als die
// Sperrdauer, beginnt ein neues – egal wie viele Versuche (auch erfolgreiche) dazwischen lagen.
// Damit verfallen alte Fehlversuche zuverlässig und sammeln sich nicht über den Tag an.
// Reihenfolge der Zuweisungen beachten: MariaDB/MySQL werten sie von links nach rechts aus,
// spätere Zuweisungen sehen bereits die neuen Werte (firstAttempt/lockedUntil sehen das neue attempts).
// - noch gesperrt:                         Zähler, Fenster und Sperre unverändert lassen
// - Sperre abgelaufen oder Fenster
//   älter als die Sperrdauer:              Zähler neu bei 1 beginnen, neues Fenster ab jetzt
// - sonst:                                 Zähler +1, sperren sobald das Maximum überschritten ist
// `attempts` = 1 nach dem Hochzählen bedeutet: neues Fenster (oder der Zähler stand auf 0, weil
// Login\LoginThrottle::succeeded() einen erfolgreichen Versuch zurückgenommen hat – dann darf das Fenster ebenfalls
// neu beginnen). `lastAttempt` dient nur noch zur Information.
// Gibt true zurück, wenn gesperrt ist: dann gar nicht erst prüfen. DB-Fehler behandelt der Aufrufer.
function cbLoginAttemptCount(
    PDO $pdo,               # DB-Verbindung
    string $identifier,     # Name des Zählers
    int $maxAttempts,       # Erlaubte Versuche
    int $lockMinutes        # Dauer der Sperre und des Zeitfensters
): bool
{
    $sql = "INSERT INTO `". C_TABLEPREFIX ."login_attempts` (`identifier`, `attempts`, `firstAttempt`, `lastAttempt`, `lockedUntil`)
            VALUES (:identifier, 1, NOW(), NOW(), NULL)
            ON DUPLICATE KEY UPDATE
                `attempts` = CASE
                    WHEN `lockedUntil` IS NOT NULL AND `lockedUntil` > NOW() THEN `attempts`
                    WHEN `lockedUntil` IS NOT NULL OR `firstAttempt` < NOW() - INTERVAL :windowMinutes MINUTE THEN 1
                    ELSE `attempts` + 1
                END,
                `firstAttempt` = IF(`attempts` = 1, NOW(), `firstAttempt`),
                `lockedUntil` = CASE
                    WHEN `lockedUntil` IS NOT NULL AND `lockedUntil` > NOW() THEN `lockedUntil`
                    WHEN `attempts` > :maxAttempts THEN NOW() + INTERVAL :lockMinutes MINUTE
                    ELSE NULL
                END,
                `lastAttempt` = NOW()";
    // __pre($sql, 'insert', '#01 - Versuch zählen');
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':identifier' => $identifier,
        ':windowMinutes' => $lockMinutes,
        ':maxAttempts' => $maxAttempts,
        ':lockMinutes' => $lockMinutes
    ]);

    // Stand nach dem Hochzählen auslesen (Zeitvergleich in der DB, nicht in PHP,
    // damit unterschiedliche Zeitzonen von PHP und DB keine Rolle spielen)
    $sql = "SELECT (`lockedUntil` IS NOT NULL AND `lockedUntil` > NOW()) FROM `". C_TABLEPREFIX ."login_attempts` WHERE `identifier` = :identifier";
    // __pre($sql, 'select', '#02 - Gesperrt?');
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':identifier' => $identifier]);

    return (int)$stmt->fetchColumn() === 1;
}

?>