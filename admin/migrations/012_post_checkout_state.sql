-- Migration 012 (2026-12-24): Stand des Beitrags bei Arbeitskopien
--
-- post_checkout.state: Prüfsumme des Beitrags, auf dem die Arbeitskopie beruht (cbPostState). Weicht der Beitrag beim
-- Einchecken oder bei der letzten Freigabe davon ab, wird nichts übernommen, bis jemand das bewusst bestätigt.
-- NULL: noch nichts gespeichert oder Arbeitskopie von vor dieser Migration (Stand unbekannt).

ALTER TABLE `{PREFIX}post_checkout` ADD COLUMN IF NOT EXISTS `state` varchar(100) DEFAULT NULL AFTER `data`;
