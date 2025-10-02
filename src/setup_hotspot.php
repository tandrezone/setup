<?php

require_once '../vendor/autoload.php';
require_once '../Logger.php';

use Tandrezone\NmcliPhp\Nmcli;
use Tandrezone\NmcliPhp\NmcliException;

/**
 * Script to delete all existing connections and create a hotspot
 * SSID: Hotspot
 * Password: hotspot
 * Device: wlan0
 */

function deleteAllConnectionsAndCreateHotspot()
{
    try {
        // Initialize nmcli with sudo
        $nmcli = new Nmcli(true);
        
        Logger::info("=== NetworkManager Connection Manager ===");
        Logger::info("This script will:");
        Logger::info("1. Delete all existing connections");
        Logger::info("2. Create hotspot 'Hotspot' with password 'hotspot' on wlan0");
        
        // Step 1: Get all existing connections
        Logger::info("Step 1: Retrieving all connections...");
        $connections = $nmcli->getConnections();
        
        if (empty($connections)) {
            Logger::info("No existing connections found.");
        } else {
            Logger::info("Found " . count($connections) . " connection(s):");
            foreach ($connections as $connection) {
                Logger::info("  - " . $connection->getName() . " (" . $connection->getType() . ")");
            }
            
            // Step 2: Delete all connections
            Logger::info("Step 2: Deleting all connections...");
            $deleteCount = 0;
            $failedDeletes = [];
            
            foreach ($connections as $connection) {
                $connectionName = $connection->getName();
                Logger::info("  Deleting: $connectionName...");
                
                if ($nmcli->delete($connectionName)) {
                    Logger::info("  Deleting: $connectionName... Success");
                    $deleteCount++;
                } else {
                    Logger::error("  Deleting: $connectionName... Failed");
                    $failedDeletes[] = $connectionName;
                }
            }
            
            Logger::info("Deleted $deleteCount out of " . count($connections) . " connections.");
            
            if (!empty($failedDeletes)) {
                Logger::error("Failed to delete: " . implode(', ', $failedDeletes));
            }
        }
        
        // Step 3: Create hotspot
        Logger::info("Step 3: Creating hotspot...");
        Logger::info("  SSID: Hotspot");
        Logger::info("  Password: hotspot");
        Logger::info("  Device: wlan0");
        Logger::info("  Creating...");
        
        if ($nmcli->createHotspot('Hotspot', 'hotspot', 'wlan0')) {
            Logger::info("  Creating... Success");
            Logger::info("Hotspot 'Hotspot' has been created successfully!");
            Logger::info("Connect to it using password: hotspot");
        } else {
            Logger::error("  Creating... Failed");
            Logger::error("Failed to create hotspot. Check if:");
            Logger::error("- wlan0 device exists and supports AP mode");
            Logger::error("- No other hotspot is already running");
            Logger::error("- You have sufficient permissions");
            
            // Show last error for debugging
            Logger::error("Last command output:");
            $output = $nmcli->getLastOutput();
            if (!empty($output)) {
                foreach ($output as $line) {
                    Logger::error("  $line");
                }
            }
            return false;
        }
        
        // Step 4: Verify the setup
        Logger::info("Step 4: Verifying setup...");
        $devices = $nmcli->getDevices();
        foreach ($devices as $device) {
            if ($device->getName() === 'wlan0') {
                Logger::info("  wlan0 status: " . $device->getState());
                Logger::info("  wlan0 connection: " . $device->getConnection());
                break;
            }
        }
        
        $newConnections = $nmcli->getConnections();
        Logger::info("  Current connections: " . count($newConnections));
        foreach ($newConnections as $conn) {
            Logger::info("    - " . $conn->getName() . " (" . $conn->getType() . ")");
        }
        
        Logger::info("=== Process Complete ===");
        return true;
        
    } catch (NmcliException $e) {
        Logger::error("Error: " . $e->getMessage());
        Logger::error("This might happen if:");
        Logger::error("- NetworkManager is not running");
        Logger::error("- nmcli command is not available");
        Logger::error("- Insufficient permissions (try running as root)");
        return false;
    } catch (Exception $e) {
        Logger::error("Unexpected error: " . $e->getMessage());
        return false;
    }
}

// Execute the function
if (deleteAllConnectionsAndCreateHotspot()) {
    exit(0); // Success
} else {
    exit(1); // Failure
}