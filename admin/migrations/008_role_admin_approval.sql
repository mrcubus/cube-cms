-- Migration 008 (2026-12-20): Rollenrechte für die Verwaltung der Freigabe-Prozesse

ALTER TABLE `{PREFIX}role`
    ADD COLUMN IF NOT EXISTS `adminApprovalNew` tinyint(4) DEFAULT NULL AFTER `adminWorkflowDelete`,
    ADD COLUMN IF NOT EXISTS `adminApprovalEdit` tinyint(4) DEFAULT NULL AFTER `adminApprovalNew`,
    ADD COLUMN IF NOT EXISTS `adminApprovalDelete` tinyint(4) DEFAULT NULL AFTER `adminApprovalEdit`;
