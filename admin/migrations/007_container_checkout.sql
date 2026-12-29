-- Migration 007 (2026-12-20): Container-Einstellung „Auschecken erforderlich“
--
-- 1 = bestehende Beiträge müssen vor dem Bearbeiten ausgecheckt werden, NULL = direkt bearbeiten (bisher).

ALTER TABLE `{PREFIX}content_container` ADD COLUMN IF NOT EXISTS `checkout` tinyint(1) DEFAULT NULL AFTER `defaultWorkflow`;
