<?php
/**
 * General Configuration
 *
 * @see \craft\config\GeneralConfig
 * @link https://craftcms.com/docs/5.x/reference/config/general.html
 */

use craft\config\GeneralConfig;
use craft\helpers\App;

return GeneralConfig::create()
    ->defaultWeekStartDay(1)
    ->omitScriptNameInUrls()
    ->preloadSingles()
    ->preventUserEnumeration()
    ->loginPath(false)
    ->enableTwigSandbox()
    ->sendPoweredByHeader(false)
    ->enableCsrfProtection(true)
    ->devMode((bool)(App::env('CRAFT_DEV_MODE') ?? false))
    ->allowAdminChanges((bool)(App::env('CRAFT_ALLOW_ADMIN_CHANGES') ?? false))
    ->disallowRobots((bool)(App::env('CRAFT_DISALLOW_ROBOTS') ?? false))
    ->defaultSearchTermOptions([
        'subLeft' => true,
        'subRight' => true,
    ])
    ->aliases([
        '@webroot' => dirname(__DIR__) . '/web',
        '@web' => App::env('PRIMARY_SITE_URL') ?: '',
    ])
;
