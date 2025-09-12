<?php
/**
 * ZeeWay Helper Stubs for IDE Support
 */

namespace ZeeWay\Helpers;

/**
 * Path Helper Stub
 */
class PathHelper {
    public static function getAdminPath() { return '/admin'; }
    public static function getInstance() { return new self(); }
}

namespace ZeeWay\Controllers;

/**
 * Admin Controller Stub
 */
class Controller {
    public function handleAjaxRequest() {}
}

namespace ZeeWay\Services;

/**
 * Template Service Stub
 */
class TemplateService {
    public function render($template, $data = []) { return ''; }
}

namespace ZeeWay\Hook;

/**
 * Hook Manager Stub
 */
class HookManager {
    public static function getInstance() { return new self(); }
}