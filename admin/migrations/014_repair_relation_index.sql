-- Migration 014 (2026-12-25): Doppelte Verknüpfungen entfernen, leere Index-Felder füllen
--
-- Repariert nur Daten, die Tabellen bleiben gleich. Kann gefahrlos mehrfach laufen.
-- 1. relation: dieselbe Verknüpfung (Feld, Beitrag, Ziel) nur einmal, die älteste Zeile bleibt.
-- 2. content:  Bei Verknüpfungsfeldern steht hier nur ein leerer Eintrag je Beitrag und Feld. Überzählige entfernen.
-- 3. content:  Index-Felder blieben früher beim Speichern leer. Gleicher Inhalt wie in cbPostSave(): Werte der
--              Felder aus fields.index in Reihenfolge der Feld-ID, nur für Index-Felder in der Struktur des Containers.

DELETE r FROM `{PREFIX}relation` AS r INNER JOIN `{PREFIX}relation` AS k ON k.`postId` = r.`postId` AND k.`fieldId` = r.`fieldId` AND k.`targetId` = r.`targetId` AND k.`id` < r.`id`;

DELETE c FROM `{PREFIX}content` AS c INNER JOIN `{PREFIX}content` AS k ON k.`postId` = c.`postId` AND k.`fieldId` = c.`fieldId` AND k.`id` < c.`id` WHERE c.`type` IN ('link', 'relation') AND k.`type` = c.`type` AND c.`content` IS NULL;

SET SESSION group_concat_max_len = 16777215;

CREATE TEMPORARY TABLE `{PREFIX}tmp_index` AS
SELECT i.`clientId`, i.`containerId`, c.`postId`, i.`id` AS `fieldId`, i.`fieldname`,
  GROUP_CONCAT(NULLIF(CONCAT_WS(' ', NULLIF(c.`content`, ''), c.`lat`, c.`lng`), '') ORDER BY c.`fieldId` SEPARATOR ' ') AS `content`
FROM `{PREFIX}fields` AS i
INNER JOIN `{PREFIX}content_container` AS cc ON cc.`id` = i.`containerId`
INNER JOIN `{PREFIX}fields` AS f ON f.`containerId` = i.`containerId` AND (JSON_CONTAINS(i.`index`, CAST(f.`id` AS CHAR)) OR JSON_CONTAINS(i.`index`, CONCAT('"', f.`id`, '"')))
INNER JOIN `{PREFIX}content` AS c ON c.`fieldId` = f.`id` AND c.`containerId` = i.`containerId` AND c.`clientId` = i.`clientId`
WHERE i.`type` = 'index' AND i.`index` LIKE '[%'
  AND LOCATE(CONCAT(',', i.`id`, ','), REPLACE(REPLACE(REPLACE(REPLACE(cc.`structure`, ' ', ''), '[', ','), ']', ','), '"', ',')) > 0
GROUP BY i.`clientId`, i.`containerId`, c.`postId`, i.`id`, i.`fieldname`;

UPDATE `{PREFIX}content` AS c INNER JOIN `{PREFIX}tmp_index` AS t ON t.`postId` = c.`postId` AND t.`fieldId` = c.`fieldId` SET c.`content` = t.`content` WHERE NOT (c.`content` <=> t.`content`);

INSERT INTO `{PREFIX}content` (`clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type`, `content`)
SELECT t.`clientId`, t.`containerId`, t.`postId`, t.`fieldId`, t.`fieldname`, 'index', t.`content` FROM `{PREFIX}tmp_index` AS t
LEFT JOIN `{PREFIX}content` AS c ON c.`postId` = t.`postId` AND c.`fieldId` = t.`fieldId`
WHERE c.`id` IS NULL AND t.`content` IS NOT NULL;

DROP TEMPORARY TABLE `{PREFIX}tmp_index`;
