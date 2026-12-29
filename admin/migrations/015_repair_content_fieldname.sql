-- Migration 015 (2026-12-25): Feldnamen der Inhalte an ihr Feld angleichen
--
-- Repariert nur Daten, die Tabellen bleiben gleich. Kann gefahrlos mehrfach laufen.
-- In content steht der Feldname zusätzlich zur Feld-ID, Templates und Abfragen suchen nach dem Namen. Bei älteren
-- Einträgen weicht er ab: „online“ statt „onlinedate“, bei Vorschaubildern teils der Name des Upload-Felds.
-- Geändert wird nur der Name. Hat der Beitrag schon einen Eintrag mit dem richtigen Namen, bleibt der alte, wie er ist.

UPDATE `{PREFIX}content` AS c
INNER JOIN `{PREFIX}fields` AS f ON f.`id` = c.`fieldId` AND f.`clientId` = c.`clientId`
LEFT JOIN `{PREFIX}content` AS k ON k.`postId` = c.`postId` AND k.`fieldname` = f.`fieldname`
SET c.`fieldname` = f.`fieldname`
WHERE f.`fieldname` IS NOT NULL AND NOT (c.`fieldname` <=> f.`fieldname`) AND k.`id` IS NULL;
