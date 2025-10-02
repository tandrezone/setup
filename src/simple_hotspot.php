<?php

require_once '../vendor/autoload.php';
require_once '../Logger.php';

use Tandrezone\NmcliPhp\Nmcli;
use Tandrezone\NmcliPhp\NmcliException;

/**
 * Simple function to delete all connections and create hotspot
 */
function setupHotspot()
{
    $nmcli = new Nmcli(true);
    
    // Delete all existing connections
    $connections = $nmcli->getConnections();
    foreach ($connections as $connection) {
        $nmcli->delete($connection->getName());
    }
    
    // Create hotspot on wlan0
    return $nmcli->createHotspot('Hotspot', 'hotspot', 'wlan0');
}

// Usage example
try {
    if (setupHotspot()) {
        Logger::info("Hotspot 'Hotspot' created successfully on wlan0!");
        Logger::info("Password: hotspot");
    } else {
        Logger::error("Failed to create hotspot.");
    }
} catch (NmcliException $e) {
    Logger::error("Error: " . $e->getMessage());
}