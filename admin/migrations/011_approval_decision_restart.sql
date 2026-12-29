-- Migration 011 (2026-12-22): Neustart offener Freigaben bei geänderten Stufen
--
-- Ändern sich Ablauf, Prüfer oder Regeln eines Freigabe-Prozesses, beginnen offene Anfragen wieder bei Stufe 1.
-- approval_decision.decision = 'restart': Eintrag im Verlauf, frühere Zustimmungen zählen danach nicht mehr.

ALTER TABLE `{PREFIX}approval_decision` MODIFY COLUMN `decision` enum('approve','reject','return','restart') NOT NULL;
