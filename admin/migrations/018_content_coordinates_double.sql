-- Migration 018 (2026-12-28): Koordinaten genau speichern
--
-- content.lat und content.lng waren FLOAT. Davon kamen nur sechs gültige Stellen zurück, je nach Ort bis zu 50 Meter daneben.
-- DOUBLE speichert jede Eingabe genau.
-- Bisherige Werte waren etwas genauer gespeichert als angezeigt. Auf fünf Nachkommastellen (etwa ein Meter) gerundet
-- bleibt davon übrig, was stimmt.

ALTER TABLE `{PREFIX}content` MODIFY `lat` double DEFAULT NULL, MODIFY `lng` double DEFAULT NULL;

UPDATE `{PREFIX}content` SET `lat` = ROUND(`lat`, 5), `lng` = ROUND(`lng`, 5) WHERE `lat` IS NOT NULL OR `lng` IS NOT NULL;