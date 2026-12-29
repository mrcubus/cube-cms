-- Migration 003 (2026-12-19): Backend-Sprache Französisch
--
-- Legt die Sprache nur an, wenn sie noch nicht vorhanden ist (Sprachdatei: admin/lang/fr-FR/language.php).

INSERT INTO `{PREFIX}languages` (`htmlLang`, `name`, `status`)
    SELECT 'fr-FR', 'Français', 1 FROM DUAL
    WHERE NOT EXISTS ( SELECT 1 FROM `{PREFIX}languages` WHERE `htmlLang` = 'fr-FR' );
