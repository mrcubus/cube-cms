-- Migration 001 (2026-12-18): E-Mail-Adresse in {PREFIX}user eindeutig machen
--
-- Voraussetzung: Es gibt keine doppelten E-Mail-Adressen, sonst schlägt das Anlegen des Index fehl.
-- Prüfen mit:
--   SELECT LOWER(TRIM(`email`)), COUNT(*), GROUP_CONCAT(`id`) FROM `{PREFIX}user`
--   GROUP BY LOWER(TRIM(`email`)) HAVING COUNT(*) > 1;
-- Dubletten zuerst zusammenführen (Zuordnungen in {PREFIX}user_group_client auf einen Benutzer umhängen,
-- den anderen löschen).

-- Einfachen Index durch eindeutigen ersetzen (Sortierung utf8mb4_general_ci: Groß-/Kleinschreibung egal)
ALTER TABLE `{PREFIX}user`
    DROP INDEX `email`,
    ADD UNIQUE KEY `email` (`email`);
