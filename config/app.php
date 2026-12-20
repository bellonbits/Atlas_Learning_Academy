<?php
/**
 * Yii Application Config
 */

use craft\helpers\App;
use modules\atlas\AtlasModule;

return [
    'id' => App::env('CRAFT_APP_ID') ?: 'AtlasLearningAcademy',
    'modules' => [
        'atlas' => AtlasModule::class,
    ],
    'bootstrap' => ['atlas'],
];
