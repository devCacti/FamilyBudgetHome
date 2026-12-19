<?php

namespace api\modules\v1;

/**
 * api module definition class
 */
class Module extends \yii\base\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'api\modules\v1\controllers';

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();
        
        // Desativar a sessão do Yii para API REST
        \Yii::$app->user->enableSession = false;
    }
}
