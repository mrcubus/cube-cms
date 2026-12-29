-- Migration 004 (2026-12-19): Hilfetext für Felder
--
-- Rich-Text, der in der Bearbeiten-Maske über ein Info-Icon neben dem Label in einem Modal angezeigt wird.

ALTER TABLE `{PREFIX}fields` ADD COLUMN `help` TEXT NULL DEFAULT NULL AFTER `comment`;
