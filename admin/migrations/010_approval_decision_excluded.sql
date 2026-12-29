-- Migration 010 (2026-12-22): Abgewählte Felder je Freigabe-Entscheidung
--
-- Prüfer können beim Zustimmen einzelne Felder einer Arbeitskopie abwählen.
-- approval_decision.excluded: JSON {Feld-ID: Bezeichnung des Feldes} oder NULL (nichts abgewählt).

ALTER TABLE `{PREFIX}approval_decision` ADD COLUMN IF NOT EXISTS `excluded` text DEFAULT NULL AFTER `comment`;
