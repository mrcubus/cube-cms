-- Migration 013 (2026-12-24): Versionsverlauf für Beiträge
--
-- post_version: früherer Stand eines Beitrags, gesichert vor jedem Überschreiben (cbPostVersionSave).
-- data:    Beitrag mit Feldern, Absätzen und Verknüpfungen als JSON. Enthält auch Name, Bezeichnung und Typ der Felder,
--          damit die Version lesbar bleibt, wenn es ein Feld nicht mehr gibt. Deshalb kein Fremdschlüssel auf fields.
-- changed: Zeitpunkt der Änderung, die zu diesem Stand geführt hat, changedBy: von wem (user_group_client.id)
-- created: Zeitpunkt, zu dem der Stand ersetzt wurde

CREATE TABLE IF NOT EXISTS `{PREFIX}post_version` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clientId` int(11) NOT NULL,
  `postId` int(11) NOT NULL,
  `containerId` int(11) DEFAULT NULL,
  `version` int(11) NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `data` longtext NOT NULL,
  `changed` datetime DEFAULT NULL,
  `changedBy` int(11) DEFAULT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `postId_version` (`postId`,`version`),
  KEY `clientId` (`clientId`),
  KEY `containerId` (`containerId`),
  KEY `changedBy` (`changedBy`),
  CONSTRAINT `{PREFIX}post_version_ibfk_1` FOREIGN KEY (`clientId`) REFERENCES `{PREFIX}client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}post_version_ibfk_2` FOREIGN KEY (`postId`) REFERENCES `{PREFIX}posts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}post_version_ibfk_3` FOREIGN KEY (`containerId`) REFERENCES `{PREFIX}content_container` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}post_version_ibfk_4` FOREIGN KEY (`changedBy`) REFERENCES `{PREFIX}user_group_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
