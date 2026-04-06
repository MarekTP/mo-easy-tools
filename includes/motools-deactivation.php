<?php
/**
 * Spuštěno při deaktivaci pluginu.
 *
 * @package motools
 */

class motools_deactivation {

    public static function deactivate(): void {
        // Při deaktivaci data ponecháme — mažeme jen při odinstalaci (uninstall.php)
    }
}
