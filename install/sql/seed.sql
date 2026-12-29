-- CUBE CMS – Startdaten für Neuinstallationen
-- {PREFIX} wird vom Installer durch das gewählte Tabellenpräfix ersetzt.
-- Jede Anweisung endet mit ';' am Zeilenende (der Installer trennt danach).
--
-- Nicht hier, sondern vom Installer mit den Eingaben angelegt:
--   - Superadmin ({PREFIX}user + {PREFIX}user_group_client mit type = 'superadmin', ohne Gruppe/Mandant)
--   - erster Mandant ({PREFIX}client) mit Gruppe „Administratoren“ ({PREFIX}group) und einem Administrator
--     ({PREFIX}user + {PREFIX}user_group_client mit type = 'admin')
--   - {PREFIX}system.schemaVersion = höchste Nummer in admin/migrations/

-- Sprachen der Benutzeroberfläche (IDs werden in {PREFIX}user.language verwendet)
INSERT INTO `{PREFIX}languages` (`id`, `htmlLang`, `name`, `status`) VALUES
  (1, 'de-DE', 'Deutsch', 1),
  (2, 'en-GB', 'English', 1),
  (3, 'fr-FR', 'Français', 1);
