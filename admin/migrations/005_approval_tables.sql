-- Migration 005 (2026-12-20): Tabellen für Freigabe-Prozesse und Auschecken
--
-- Neue Tabellen (keine Änderung an bestehenden):
--   approval_process         Freigabe-Prozess (Vorlage) je Mandant
--   approval_step            Stufen eines Prozesses
--   approval_step_approver   Prüfer einer Stufe (Gruppe oder einzelner Benutzer)
--   workflow_approval        Welcher Prozess gilt für welchen Übergang eines Workflows
--   approval_request         Laufende/abgeschlossene Freigabe-Anfragen
--   approval_decision        Entscheidungen (Protokoll)
--   post_checkout            Arbeitskopien ausgecheckter Beiträge (validierte Formulardaten als JSON)
-- Alle mit IF NOT EXISTS, damit ein erneuter Lauf nach einem Abbruch keinen Fehler auslöst.
--
-- post_checkout.lockPostId ist eine normale Spalte (setzt die Anwendung): postId, solange die Arbeitskopie
-- offen oder eingereicht ist, sonst NULL. Der eindeutige Schlüssel erlaubt so nur eine aktive Arbeitskopie je
-- Beitrag. Eine berechnete Spalte (GENERATED) lehnen neuere MariaDB-Versionen ab, weil postId einen
-- Fremdschlüssel mit CASCADE hat (Fehler 1901).

CREATE TABLE IF NOT EXISTS `{PREFIX}approval_process` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clientId` int(11) NOT NULL,
  `deleted` tinyint(1) DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `createdBy` int(11) DEFAULT NULL,
  `changed` datetime DEFAULT NULL,
  `changedBy` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `clientId` (`clientId`),
  KEY `createdBy` (`createdBy`),
  KEY `changedBy` (`changedBy`),
  CONSTRAINT `{PREFIX}approval_process_ibfk_1` FOREIGN KEY (`clientId`) REFERENCES `{PREFIX}client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_process_ibfk_2` FOREIGN KEY (`createdBy`) REFERENCES `{PREFIX}user_group_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_process_ibfk_3` FOREIGN KEY (`changedBy`) REFERENCES `{PREFIX}user_group_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}approval_step` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `processId` int(11) NOT NULL,
  `sort` int(11) NOT NULL DEFAULT 1,
  `name` varchar(200) DEFAULT NULL,
  `mode` enum('any','all','min') NOT NULL DEFAULT 'any',
  `minApprovals` int(11) DEFAULT NULL,
  `selfApproval` tinyint(1) DEFAULT NULL,
  `onReject` enum('author','previousStep') NOT NULL DEFAULT 'author',
  PRIMARY KEY (`id`),
  KEY `processId` (`processId`),
  CONSTRAINT `{PREFIX}approval_step_ibfk_1` FOREIGN KEY (`processId`) REFERENCES `{PREFIX}approval_process` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}approval_step_approver` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stepId` int(11) NOT NULL,
  `type` enum('group','user') NOT NULL,
  `groupId` int(11) DEFAULT NULL,
  `userId` int(11) DEFAULT NULL,
  `includeSubgroups` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stepId` (`stepId`),
  KEY `groupId` (`groupId`),
  KEY `userId` (`userId`),
  CONSTRAINT `{PREFIX}approval_step_approver_ibfk_1` FOREIGN KEY (`stepId`) REFERENCES `{PREFIX}approval_step` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_step_approver_ibfk_2` FOREIGN KEY (`groupId`) REFERENCES `{PREFIX}group` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_step_approver_ibfk_3` FOREIGN KEY (`userId`) REFERENCES `{PREFIX}user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}workflow_approval` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `workflowId` int(11) NOT NULL,
  `transition` varchar(30) NOT NULL,
  `processId` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `workflowTransition` (`workflowId`,`transition`),
  KEY `processId` (`processId`),
  CONSTRAINT `{PREFIX}workflow_approval_ibfk_1` FOREIGN KEY (`workflowId`) REFERENCES `{PREFIX}workflow` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}workflow_approval_ibfk_2` FOREIGN KEY (`processId`) REFERENCES `{PREFIX}approval_process` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}post_checkout` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clientId` int(11) NOT NULL,
  `postId` int(11) NOT NULL,
  `containerId` int(11) DEFAULT NULL,
  `data` longtext DEFAULT NULL,
  `status` enum('open','submitted','applied','rejected','discarded') NOT NULL DEFAULT 'open',
  `lockPostId` int(11) DEFAULT NULL,
  `checkedOut` datetime DEFAULT NULL,
  `checkedOutBy` int(11) DEFAULT NULL,
  `userId` int(11) DEFAULT NULL,
  `changed` datetime DEFAULT NULL,
  `finished` datetime DEFAULT NULL,
  `finishedBy` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lockPostId` (`lockPostId`),
  KEY `clientId` (`clientId`),
  KEY `postId` (`postId`),
  KEY `containerId` (`containerId`),
  KEY `checkedOutBy` (`checkedOutBy`),
  KEY `finishedBy` (`finishedBy`),
  KEY `userId` (`userId`),
  CONSTRAINT `{PREFIX}post_checkout_ibfk_1` FOREIGN KEY (`clientId`) REFERENCES `{PREFIX}client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}post_checkout_ibfk_2` FOREIGN KEY (`postId`) REFERENCES `{PREFIX}posts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}post_checkout_ibfk_3` FOREIGN KEY (`containerId`) REFERENCES `{PREFIX}content_container` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}post_checkout_ibfk_4` FOREIGN KEY (`checkedOutBy`) REFERENCES `{PREFIX}user_group_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}post_checkout_ibfk_5` FOREIGN KEY (`finishedBy`) REFERENCES `{PREFIX}user_group_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}post_checkout_ibfk_6` FOREIGN KEY (`userId`) REFERENCES `{PREFIX}user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}approval_request` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clientId` int(11) NOT NULL,
  `postId` int(11) NOT NULL,
  `checkoutId` int(11) DEFAULT NULL,
  `processId` int(11) DEFAULT NULL,
  `transition` varchar(30) NOT NULL,
  `fromStatus` varchar(20) DEFAULT NULL,
  `toStatus` varchar(20) DEFAULT NULL,
  `stepNumber` int(11) NOT NULL DEFAULT 1,
  `status` enum('open','approved','rejected','returned','withdrawn') NOT NULL DEFAULT 'open',
  `comment` text DEFAULT NULL,
  `requested` datetime DEFAULT NULL,
  `requestedBy` int(11) DEFAULT NULL,
  `requestedByUserId` int(11) DEFAULT NULL,
  `finished` datetime DEFAULT NULL,
  `finishedBy` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `clientId` (`clientId`),
  KEY `postStatus` (`postId`,`status`),
  KEY `checkoutId` (`checkoutId`),
  KEY `processId` (`processId`),
  KEY `requestedBy` (`requestedBy`),
  KEY `requestedByUserId` (`requestedByUserId`),
  KEY `finishedBy` (`finishedBy`),
  CONSTRAINT `{PREFIX}approval_request_ibfk_1` FOREIGN KEY (`clientId`) REFERENCES `{PREFIX}client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_request_ibfk_2` FOREIGN KEY (`postId`) REFERENCES `{PREFIX}posts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_request_ibfk_3` FOREIGN KEY (`checkoutId`) REFERENCES `{PREFIX}post_checkout` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_request_ibfk_4` FOREIGN KEY (`processId`) REFERENCES `{PREFIX}approval_process` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_request_ibfk_5` FOREIGN KEY (`requestedBy`) REFERENCES `{PREFIX}user_group_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_request_ibfk_6` FOREIGN KEY (`requestedByUserId`) REFERENCES `{PREFIX}user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_request_ibfk_7` FOREIGN KEY (`finishedBy`) REFERENCES `{PREFIX}user_group_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `{PREFIX}approval_decision` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `requestId` int(11) NOT NULL,
  `stepNumber` int(11) NOT NULL,
  `decision` enum('approve','reject','return') NOT NULL,
  `comment` text DEFAULT NULL,
  `ugcId` int(11) DEFAULT NULL,
  `userId` int(11) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `requestStep` (`requestId`,`stepNumber`),
  KEY `ugcId` (`ugcId`),
  KEY `userId` (`userId`),
  CONSTRAINT `{PREFIX}approval_decision_ibfk_1` FOREIGN KEY (`requestId`) REFERENCES `{PREFIX}approval_request` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_decision_ibfk_2` FOREIGN KEY (`ugcId`) REFERENCES `{PREFIX}user_group_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `{PREFIX}approval_decision_ibfk_3` FOREIGN KEY (`userId`) REFERENCES `{PREFIX}user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
