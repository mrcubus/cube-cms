-- Migration 017 (2026-12-26): Notfall-Codes der Zwei-Faktor-Anmeldung
--
-- user_recovery: unbenutzte Notfall-Codes eines Kontos. Ein benutzter Code wird gelöscht.
-- codeHash: Prüfwert des Codes (cbRecoveryHash), der Code selbst wird nicht gespeichert

CREATE TABLE IF NOT EXISTS `{PREFIX}user_recovery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `userId` int(11) NOT NULL,
  `codeHash` char(64) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `userId_codeHash` (`userId`,`codeHash`),
  CONSTRAINT `{PREFIX}user_recovery_ibfk_1` FOREIGN KEY (`userId`) REFERENCES `{PREFIX}user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
