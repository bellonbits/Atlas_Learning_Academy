<?php

namespace modules\atlas;

use Craft;
use craft\events\RegisterUrlRulesEvent;
use craft\web\UrlManager;
use yii\base\Event;
use yii\base\Module;

/**
 * Atlas Learning Academy custom module.
 *
 * Provides secure form processing, enquiry persistence, and custom routes.
 */
class AtlasModule extends Module
{
    public function init(): void
    {
        parent::init();

        Craft::setAlias('@modules/atlas', __DIR__);

        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            $this->controllerNamespace = 'modules\\atlas\\console\\controllers';
        } else {
            $this->controllerNamespace = 'modules\\atlas\\controllers';
        }

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_SITE_URL_RULES,
            function (RegisterUrlRulesEvent $event) {
                $event->rules['POST atlas/enquiry/submit'] = 'atlas/enquiry/submit';
            }
        );
    }
}
