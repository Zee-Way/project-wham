<?php

namespace ZeeWay\Services;

use WHMCS\Database\Capsule;

class BaseService
{
    protected function logActivity($message)
    {
        if (function_exists('logActivity')) {
            logActivity($message);
        }
    }

    protected function getModuleSetting($key)
    {
        return Capsule::table('tbladdonmodules')
            ->where('module', 'zeeway')
            ->where('setting', $key)
            ->value('value');
    }

    protected function setModuleSetting($key, $value)
    {
        return Capsule::table('tbladdonmodules')
            ->where('module', 'zeeway')
            ->where('setting', $key)
            ->update(['value' => $value]);
    }

    protected function generateToken()
    {
        return hash('sha256', uniqid() . time() . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    }

    protected function validateToken($token, $storedToken)
    {
        return !empty($token) && !empty($storedToken) && hash_equals($storedToken, $token);
    }
}
