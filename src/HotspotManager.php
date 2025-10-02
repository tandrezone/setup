<?php

require_once '../vendor/autoload.php';
require_once '../Logger.php';

use Tandrezone\NmcliPhp\Nmcli;
use Tandrezone\NmcliPhp\NmcliException;

/**
 * NetworkManager Hotspot Manager
 * 
 * This class provides functionality to manage network connections
 * and create WiFi hotspots using the nmcli-php package.
 */
class HotspotManager
{
    private $nmcli;
    private $useLogging;
    
    public function __construct($useSudo = true, $useLogging = true)
    {
        $this->nmcli = new Nmcli($useSudo);
        $this->useLogging = $useLogging;
    }
    
    /**
     * Delete all existing network connections
     * 
     * @return array Array with 'success' count and 'failed' connection names
     */
    public function deleteAllConnections()
    {
        $result = ['success' => 0, 'failed' => []];
        
        try {
            $connections = $this->nmcli->getConnections();
            
            if ($this->useLogging) {
                Logger::info("Found " . count($connections) . " connection(s) to delete.");
            }
            
            foreach ($connections as $connection) {
                $connectionName = $connection->getName();
                
                if ($this->useLogging) {
                    Logger::info("Deleting: $connectionName...");
                }
                
                if ($this->nmcli->delete($connectionName)) {
                    $result['success']++;
                    if ($this->useLogging) {
                        Logger::info("Deleting: $connectionName... Success");
                    }
                } else {
                    $result['failed'][] = $connectionName;
                    if ($this->useLogging) {
                        Logger::error("Deleting: $connectionName... Failed");
                    }
                }
            }
            
        } catch (NmcliException $e) {
            if ($this->useLogging) {
                Logger::error("Error getting connections: " . $e->getMessage());
            }
        }
        
        return $result;
    }
    
    /**
     * Create a WiFi hotspot
     * 
     * @param string $ssid Network name
     * @param string $password Network password
     * @param string $device Network device (e.g., wlan0)
     * @return bool Success status
     */
    public function createHotspot($ssid, $password, $device = null)
    {
        try {
            if ($this->useLogging) {
                Logger::info("Creating hotspot '$ssid' on device '$device'...");
            }
            
            return $this->nmcli->createHotspot($ssid, $password, $device);
            
        } catch (NmcliException $e) {
            if ($this->useLogging) {
                Logger::error("Error creating hotspot: " . $e->getMessage());
            }
            return false;
        }
    }
    
    /**
     * Complete setup: delete all connections and create hotspot
     * 
     * @param string $ssid Network name
     * @param string $password Network password
     * @param string $device Network device
     * @return array Result with status and details
     */
    public function setupHotspot($ssid = 'Hotspot', $password = 'hotspot', $device = 'wlan0')
    {
        $result = [
            'success' => false,
            'deleted_connections' => 0,
            'failed_deletions' => [],
            'hotspot_created' => false,
            'message' => ''
        ];
        
        // Step 1: Delete all connections
        $deleteResult = $this->deleteAllConnections();
        $result['deleted_connections'] = $deleteResult['success'];
        $result['failed_deletions'] = $deleteResult['failed'];
        
        // Step 2: Create hotspot
        $result['hotspot_created'] = $this->createHotspot($ssid, $password, $device);
        
        // Determine overall success
        $result['success'] = $result['hotspot_created'];
        
        if ($result['success']) {
            $result['message'] = "Hotspot '$ssid' created successfully on $device";
        } else {
            $result['message'] = "Failed to create hotspot";
        }
        
        return $result;
    }
    
    /**
     * Get current network connections
     * 
     * @return array Array of connection information
     */
    public function getConnections()
    {
        try {
            $connections = $this->nmcli->getConnections();
            $result = [];
            
            foreach ($connections as $connection) {
                $result[] = [
                    'name' => $connection->getName(),
                    'type' => $connection->getType(),
                    'device' => $connection->getDevice(),
                    'state' => $connection->getState(),
                    'active' => $connection->isActive()
                ];
            }
            
            return $result;
            
        } catch (NmcliException $e) {
            if ($this->useLogging) {
                Logger::error("Error getting connections: " . $e->getMessage());
            }
            return [];
        }
    }
    
    /**
     * Get current network devices
     * 
     * @return array Array of device information
     */
    public function getDevices()
    {
        try {
            $devices = $this->nmcli->getDevices();
            $result = [];
            
            foreach ($devices as $device) {
                $result[] = [
                    'name' => $device->getName(),
                    'type' => $device->getType(),
                    'state' => $device->getState(),
                    'connection' => $device->getConnection(),
                    'connected' => $device->isConnected(),
                    'wifi' => $device->isWifi()
                ];
            }
            
            return $result;
            
        } catch (NmcliException $e) {
            if ($this->useLogging) {
                Logger::error("Error getting devices: " . $e->getMessage());
            }
            return [];
        }
    }
    
    /**
     * Get last command output for debugging
     * 
     * @return array
     */
    public function getLastOutput()
    {
        return $this->nmcli->getLastOutput();
    }
}

// Example usage:
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'] ?? '')) {
    Logger::info("=== Hotspot Manager Demo ===");
    
    // Create manager instance with logging enabled
    $manager = new HotspotManager(true, true);
    
    // Show current state
    Logger::info("Current connections:");
    $connections = $manager->getConnections();
    if (empty($connections)) {
        Logger::info("  No connections found.");
    } else {
        foreach ($connections as $conn) {
            Logger::info("  - {$conn['name']} ({$conn['type']}) - {$conn['state']}");
        }
    }
    
    Logger::info("Current devices:");
    $devices = $manager->getDevices();
    foreach ($devices as $device) {
        Logger::info("  - {$device['name']} ({$device['type']}) - {$device['state']}");
    }
    
    // Setup hotspot
    $result = $manager->setupHotspot('Hotspot', 'hotspot', 'wlan0');
    
    Logger::info("=== Results ===");
    Logger::info("Success: " . ($result['success'] ? 'Yes' : 'No'));
    Logger::info("Message: " . $result['message']);
    Logger::info("Deleted connections: " . $result['deleted_connections']);
    
    if (!empty($result['failed_deletions'])) {
        Logger::error("Failed to delete: " . implode(', ', $result['failed_deletions']));
    }
    
    if (!$result['success']) {
        Logger::error("Last command output:");
        $output = $manager->getLastOutput();
        foreach ($output as $line) {
            Logger::error("  $line");
        }
    }
}