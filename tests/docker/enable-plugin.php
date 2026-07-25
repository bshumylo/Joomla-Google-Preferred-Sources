<?php

/**
 * Enables the preferredsources plugin in a test container.
 * Run inside the joomla container AFTER the extension is installed:
 *   php /plugin-src/tests/docker/enable-plugin.php
 *
 * Reads DB credentials and table prefix from configuration.php,
 * no Joomla bootstrap needed.
 */

// CLI-only helper; never shipped in the installable package.
\defined('_JEXEC') || PHP_SAPI === 'cli' || die;

$configFile = '/var/www/html/configuration.php';

if (!is_file($configFile)) {
    fwrite(STDERR, "configuration.php not found — is Joomla installed?\n");
    exit(1);
}

require $configFile;

$config = new JConfig();

$mysqli = mysqli_connect($config->host, $config->user, $config->password, $config->db);

if (!$mysqli) {
    fwrite(STDERR, 'DB connection failed: ' . mysqli_connect_error() . "\n");
    exit(1);
}

$prefix = $config->dbprefix;

$stmt = $mysqli->prepare(
    "UPDATE `{$prefix}extensions` SET enabled = 1 WHERE type = 'plugin' AND folder = 'content' AND element = 'preferredsources'"
);
$stmt->execute();

echo $stmt->affected_rows >= 0 ? "Plugin enabled.\n" : "Nothing updated.\n";

$result = $mysqli->query(
    "SELECT extension_id, enabled FROM `{$prefix}extensions` WHERE element = 'preferredsources'"
);

$row = $result->fetch_assoc();

if (!$row) {
    fwrite(STDERR, "Plugin not found in #__extensions — install failed?\n");
    exit(1);
}

echo "extension_id={$row['extension_id']} enabled={$row['enabled']}\n";
exit((int) $row['enabled'] === 1 ? 0 : 1);
