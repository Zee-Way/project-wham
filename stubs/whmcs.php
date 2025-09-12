<?php
/**
 * WHMCS Framework Stubs for IDE Support
 * This file provides type definitions for WHMCS functions and classes
 * that are available at runtime but not during static analysis.
 * 
 * @package ZeeWay
 * @version 1.0.0
 */

// Global WHMCS functions
if (!function_exists('add_hook')) {
    /**
     * Register a WHMCS hook
     * @param string $hook Hook name
     * @param int $priority Priority
     * @param callable $callback Callback function
     * @return void
     */
    function add_hook($hook, $priority, $callback) {}
}

if (!function_exists('getclientsdetails')) {
    /**
     * Get client details
     * @param int $clientId Client ID
     * @return array Client data
     */
    function getclientsdetails($clientId) { return []; }
}

if (!function_exists('getadminpermsarray')) {
    /**
     * Get admin permissions array
     * @return array Permissions
     */
    function getadminpermsarray() { return []; }
}

if (!function_exists('logActivity')) {
    /**
     * Log activity to WHMCS
     * @param string $description Activity description
     * @param int|null $userId User ID
     * @return void
     */
    function logActivity($description, $userId = null) {}
}

if (!function_exists('encrypt')) {
    /**
     * Encrypt data using WHMCS encryption
     * @param string $data Data to encrypt
     * @return string Encrypted data
     */
    function encrypt($data) { return ''; }
}

if (!function_exists('decrypt')) {
    /**
     * Decrypt data using WHMCS encryption
     * @param string $data Encrypted data
     * @return string Decrypted data
     */
    function decrypt($data) { return ''; }
}

if (!function_exists('collect')) {
    /**
     * Laravel collect helper
     * @param array $items
     * @return array
     */
    function collect($items = []) { return $items; }
}

if (!function_exists('runZeeWayDailyCron')) {
    /**
     * Run ZeeWay daily cron job
     * @return void
     */
    function runZeeWayDailyCron() {}
}