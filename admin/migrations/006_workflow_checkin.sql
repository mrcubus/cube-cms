-- Migration 006 (2026-12-20): Workflow-Übergang „Einchecken“
--
-- Werte wie bei den übrigen Übergängen: NULL = nicht erlaubt, 1 = direkt, 2 = mit Freigabe.
-- Bestehende Workflows erlauben das Einchecken direkt (bisher konnte man ohne Auschecken direkt speichern).

ALTER TABLE `{PREFIX}workflow` ADD COLUMN IF NOT EXISTS `checkin` int(11) DEFAULT NULL AFTER `inactiveActive`;

UPDATE `{PREFIX}workflow` SET `checkin` = 1 WHERE `checkin` IS NULL;
