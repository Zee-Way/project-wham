<?php
/**
 * WHMCS Framework Classes Stubs for IDE Support
 * This file provides type definitions for WHMCS namespaced classes
 * that are available at runtime but not during static analysis.
 * 
 * @package ZeeWay
 * @version 1.0.0
 */

namespace WHMCS\Application\Support\Facades {
    /**
     * WHMCS View Facade
     */
    class View {
        /**
         * Get the facade root instance
         * @return \Smarty|object
         */
        public static function getFacadeRoot() {
            return new \stdClass();
        }
        
        /**
         * Render a view
         * @param string $view
         * @param array $data
         * @return string
         */
        public static function make($view, $data = []) {
            return '';
        }
        
        /**
         * Share data with all views
         * @param string|array $key
         * @param mixed $value
         * @return void
         */
        public static function share($key, $value = null) {}
        
        /**
         * Check if view exists
         * @param string $view
         * @return bool
         */
        public static function exists($view) {
            return false;
        }
    }
}

namespace WHMCS\View\Template {
    /**
     * WHMCS Smarty Template Engine
     */
    class Smarty {
        /**
         * Set template directory
         * @param string $dir
         * @return void
         */
        public function setTemplateDir($dir) {}
        
        /**
         * Set compile directory
         * @param string $dir
         * @return void
         */
        public function setCompileDir($dir) {}
        
        /**
         * Set cache directory
         * @param string $dir
         * @return void
         */
        public function setCacheDir($dir) {}
        
        /**
         * Assign variable to template
         * @param string $key
         * @param mixed $value
         * @return void
         */
        public function assign($key, $value) {}
        
        /**
         * Fetch template output
         * @param string $template
         * @return string
         */
        public function fetch($template) {
            return '';
        }
        
        /**
         * Display template
         * @param string $template
         * @return void
         */
        public function display($template) {}
        
        /**
         * Clear cache
         * @param string|null $template
         * @return void
         */
        public function clearCache($template = null) {}
        
        /**
         * Clear compiled templates
         * @param string|null $template
         * @return void
         */
        public function clearCompiledTemplate($template = null) {}
    }
}

namespace WHMCS\Module {
    /**
     * Abstract Widget class
     */
    abstract class AbstractWidget {
        /**
         * Get widget data
         * @return array
         */
        abstract public function getData();
        
        /**
         * Get widget name
         * @return string
         */
        abstract public function getName();
        
        /**
         * Get widget title
         * @return string
         */
        public function getTitle() {
            return '';
        }
        
        /**
         * Get widget template
         * @return string
         */
        public function getTemplate() {
            return '';
        }
        
        /**
         * Get widget cache time
         * @return int
         */
        public function getCacheExpiry() {
            return 0;
        }
    }
}

namespace WHMCS\Module\Registrar {
    /**
     * LogicBoxes Registrar Module
     */
    class LogicBoxes {
        /**
         * Get domain registration status
         * @param array $params
         * @return array
         */
        public static function getRegistrationStatus($params) {
            return [];
        }
        
        /**
         * Register domain
         * @param array $params
         * @return array
         */
        public static function registerDomain($params) {
            return [];
        }
        
        /**
         * Transfer domain
         * @param array $params
         * @return array
         */
        public static function transferDomain($params) {
            return [];
        }
        
        /**
         * Renew domain
         * @param array $params
         * @return array
         */
        public static function renewDomain($params) {
            return [];
        }
        
        /**
         * Get domain info
         * @param array $params
         * @return array
         */
        public static function getDomainInformation($params) {
            return [];
        }
    }
}

namespace WHMCS {
    /**
     * Carbon date class
     */
    class Carbon {
        /**
         * Create carbon instance
         * @param string|null $time
         * @return static
         */
        public static function parse($time = null) {
            return new static();
        }
        
        /**
         * Create carbon instance from format
         * @param string $format
         * @param string $time
         * @return static
         */
        public static function createFromFormat($format, $time) {
            return new static();
        }
        
        /**
         * Create carbon instance for now
         * @return static
         */
        public static function now() {
            return new static();
        }
        
        /**
         * Create carbon instance for today
         * @return static
         */
        public static function today() {
            return new static();
        }
        
        /**
         * Create carbon instance for yesterday
         * @return static
         */
        public static function yesterday() {
            return new static();
        }
        
        /**
         * Create carbon instance for tomorrow
         * @return static
         */
        public static function tomorrow() {
            return new static();
        }
        
        /**
         * Format date
         * @param string $format
         * @return string
         */
        public function format($format) {
            return '';
        }
        
        /**
         * Add days
         * @param int $days
         * @return static
         */
        public function addDays($days) {
            return $this;
        }
        
        /**
         * Subtract days
         * @param int $days
         * @return static
         */
        public function subDays($days) {
            return $this;
        }
        
        /**
         * Add hours
         * @param int $hours
         * @return static
         */
        public function addHours($hours) {
            return $this;
        }
        
        /**
         * Subtract hours
         * @param int $hours
         * @return static
         */
        public function subHours($hours) {
            return $this;
        }
        
        /**
         * Add minutes
         * @param int $minutes
         * @return static
         */
        public function addMinutes($minutes) {
            return $this;
        }
        
        /**
         * Subtract minutes
         * @param int $minutes
         * @return static
         */
        public function subMinutes($minutes) {
            return $this;
        }
        
        /**
         * Check if date is past
         * @return bool
         */
        public function isPast() {
            return false;
        }
        
        /**
         * Check if date is future
         * @return bool
         */
        public function isFuture() {
            return false;
        }
        
        /**
         * Get timestamp
         * @return int
         */
        public function timestamp() {
            return 0;
        }
        
        /**
         * Convert to string
         * @return string
         */
        public function __toString() {
            return '';
        }
    }
}