-- Migration 021 (2026-12-31): Keine Angaben über Besucher im Cache-Verzeichnis
-- Zu jeder Cachedatei standen Browserkennung und Herkunft des Besuchers in der Datenbank, benutzt wurden sie nirgends.

ALTER TABLE `{PREFIX}cache`
  DROP COLUMN `agent`,
  DROP COLUMN `referrer`;
