-- Migration 002 (2026-12-19): Systemtabelle für installationsweite Werte
--
-- Schlüssel/Wert-Tabelle. Erster Eintrag: `schemaVersion` = Nummer der zuletzt eingespielten Migration.
-- Die Update-Routine liest diesen Wert und spielt alle Migrationen mit höherer Nummer ein.

CREATE TABLE IF NOT EXISTS `{PREFIX}system` (
  `name` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `changed` datetime DEFAULT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `{PREFIX}system` (`name`, `value`, `changed`) VALUES ('schemaVersion', '2', NOW())
    ON DUPLICATE KEY UPDATE `value` = '2', `changed` = NOW();
