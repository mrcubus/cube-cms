-- Migration 009 (2026-12-21): Sperre der Arbeitskopien als normale Spalte
--
-- Bis Migration 005 vom 2026-12-21 war post_checkout.lockPostId eine berechnete Spalte (GENERATED). Neuere
-- MariaDB-Versionen lehnen das ab (Fehler 1901), weil postId einen Fremdschlüssel mit CASCADE hat. Die
-- Spalte wird deshalb als normale Spalte neu angelegt und aus dem Status befüllt; die Anwendung setzt sie
-- seitdem selbst. Auf Systemen, die 005 schon in der neuen Form eingespielt haben, ändert sich nichts
-- außer dem erneuten Anlegen der Spalte. Jeder Schritt ist wiederholbar, falls ein Lauf abbricht.

ALTER TABLE `{PREFIX}post_checkout` DROP INDEX IF EXISTS `lockPostId`;

ALTER TABLE `{PREFIX}post_checkout` DROP COLUMN IF EXISTS `lockPostId`;

ALTER TABLE `{PREFIX}post_checkout` ADD COLUMN IF NOT EXISTS `lockPostId` int(11) DEFAULT NULL AFTER `status`;

UPDATE `{PREFIX}post_checkout` SET `lockPostId` = IF(`status` IN ('open', 'submitted'), `postId`, NULL);

ALTER TABLE `{PREFIX}post_checkout` ADD UNIQUE KEY IF NOT EXISTS `lockPostId` (`lockPostId`);
