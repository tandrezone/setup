<?php

/**
 * Simple logging utility for hotspot management scripts
 */
class Logger
{
    private static $infoLogFile = 'info.log';
    private static $errorLogFile = 'errors.log';
    
    /**
     * Log an info message
     */
    public static function info($message)
    {
        self::writeLog(self::$infoLogFile, 'INFO', $message);
    }
    
    /**
     * Log an error message
     */
    public static function error($message)
    {
        self::writeLog(self::$errorLogFile, 'ERROR', $message);
    }
    
    /**
     * Write log entry to file
     */
    private static function writeLog($file, $level, $message)
    {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] [$level] $message" . PHP_EOL;
        file_put_contents($file, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Set custom log file paths
     */
    public static function setLogFiles($infoFile, $errorFile)
    {
        self::$infoLogFile = $infoFile;
        self::$errorLogFile = $errorFile;
    }
}