-- Migration 019 (2026-12-28): Grenzwerte der Zahlenfelder genau speichern
--
-- fields.valueMin und fields.valueMax waren FLOAT. Davon kamen nur sechs gültige Stellen zurück, aus 123456789 wurde 123457000.
-- DOUBLE speichert jede Eingabe mit bis zu 15 Stellen genau.
-- Bisherige Werte waren etwas genauer gespeichert als angezeigt: ganze Zahlen bis 16777216 vollständig, sie bleiben. Alle
-- anderen werden auf sieben gültige Stellen gerundet, mehr hatte FLOAT nicht.

ALTER TABLE `{PREFIX}fields` MODIFY `valueMin` double DEFAULT NULL, MODIFY `valueMax` double DEFAULT NULL;

UPDATE `{PREFIX}fields` SET `valueMin` = ROUND(`valueMin`, 6 - FLOOR(LOG10(ABS(`valueMin`)))) WHERE `valueMin` != ROUND(`valueMin`) OR ABS(`valueMin`) > 16777216;

UPDATE `{PREFIX}fields` SET `valueMax` = ROUND(`valueMax`, 6 - FLOOR(LOG10(ABS(`valueMax`)))) WHERE `valueMax` != ROUND(`valueMax`) OR ABS(`valueMax`) > 16777216;