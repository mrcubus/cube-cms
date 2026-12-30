-- Migration 020 (2026-12-30): Index für die Adresse von Beiträgen
-- Die Website sucht bei jedem Aufruf den Beitrag zur Adresse, das Speichern prüft, ob sie schon vergeben ist.

ALTER TABLE `{PREFIX}posts`
  ADD KEY `idx_posts_client_url` (`clientId`, `url`);
