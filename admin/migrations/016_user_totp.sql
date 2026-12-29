-- Migration 016 (2026-12-26): Zwei-Faktor-Anmeldung
--
-- user_totp: Ein Eintrag bedeutet, dass die Zwei-Faktor-Anmeldung für das Konto eingeschaltet ist.
-- secret:   Schlüssel der Authenticator-App, verschlüsselt mit C_SALT aus der config.php (cbTotpEncrypt)
-- lastStep: Zeitabschnitt des zuletzt benutzten Codes. Damit gilt jeder Code nur einmal.
-- created:  eingeschaltet am

CREATE TABLE IF NOT EXISTS `{PREFIX}user_totp` (
  `userId` int(11) NOT NULL,
  `secret` varchar(255) NOT NULL,
  `lastStep` bigint(20) NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`userId`),
  CONSTRAINT `{PREFIX}user_totp_ibfk_1` FOREIGN KEY (`userId`) REFERENCES `{PREFIX}user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
