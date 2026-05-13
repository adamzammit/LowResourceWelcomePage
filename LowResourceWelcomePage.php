<?php
/**
 * LowResourceWelcomePage plugin for LimeSurvey
 *  - Provides a URL for an alternate welcome page
 *  - Original welcome page text is displayed, but a new session is not created
 *  - Avoid unnecessary load on the server from non survey completion views
 *
 * @author Adam Zammit <adam@acspri.org.au>
 * @copyright 2026 ACSPRI <https://www.acspri.org.au>
 * @license GPL v3
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

class LowResourceWelcomePage extends PluginBase {

    protected $storage = 'DbStorage';
    static protected $description = 'Low Resource Welcome Page';
    static protected $name = 'LowResourceWelcomePage';

    public function init() {
        $this->subscribe('beforeSurveySettings');
        $this->subscribe('newSurveySettings');
        $this->subscribe('newDirectRequest'); //for call to API
        $this->subscribe('newUnsecureRequest','newDirectRequest'); //for call to API
        $this->subscribe('beforeSurveyAdminView');
        $this->subscribe('beforeTokenEmail');
    }


    protected $settings = array(
            'bUse' => array (
                'type' => 'select',
                'options' => array (
                    0 => 'No',
                    1 => 'Yes'
                    ),
                'default' => 1,
                'label' => 'Use for every survey on this installation by default?',
                'help' => 'Overwritable in each Survey setting'
                ),
            );

    public function beforeTokenEmail()
    {
        $oEvent = $this->getEvent();
        $emailbody=$oEvent->get("body");
        if(empty($emailbody)) {
            return;
        }
        $surveyid = $oEvent->get('survey');
        if ($this->shouldUse($surveyid)) {
            $token = $oEvent->get("token");
            $url = Yii::app()->createAbsoluteUrl('plugins/direct', array('plugin' => "LowResourceWelcomePage", 'surveyId' => $surveyid, "token" => $token["token"], "lang" => 'en'));
            $this->event->set("body",str_replace("LOWRESOURCESURVEYURL",$url,$emailbody));
        }
        return;
    }



    public function beforeSurveyAdminView()
    {
        //find base URL and replace with new URL
        //
        $oEvent = $this->getEvent();
        $surveyid = $oEvent->get('surveyId');
        if ($this->shouldUse($surveyid)) {
            $replace = Yii::app()->createAbsoluteUrl('plugins/direct', array('plugin' => "LowResourceWelcomePage", 'surveyId' => $surveyid, "lang" => 'en'));
            $find = Yii::app()->createAbsoluteUrl($surveyid);


            App()->getClientScript()->registerScript(
                    "lowresourcewelcomepage-replace", 
                    "var replaceShareUrl = function() {
                    $('div.survey-summary div.ls-card-grid__description > a').each(function() {
                            var href = $(this).attr('href');
                            if (href.includes('$find')) {
                            $(this).attr('href','$replace');
                            $(this).text('$replace');
                            }
                            });
                    }; ",
                    LSYii_ClientScript::POS_BEGIN
                    );

            App()->getClientScript()->registerScript("lowresourcewelcomepage-run", "replaceShareUrl(); ", LSYii_ClientScript::POS_POSTSCRIPT);
        }
    }


    public function newDirectRequest()
    {
        $oEvent = $this->getEvent();

        if ($oEvent->get('target') != $this->getName())
            return;


        if ((Yii::app()->request->getQuery('surveyId') == NULL) || (Yii::app()->request->getQuery('lang') == NULL))
            return;


        $sSurveyId = Yii::app()->request->getQuery('surveyId');
        $sLang = Yii::app()->request->getQuery('lang');
        $surveyidExists = false;

        if (!empty($sSurveyId)) {
            $iSurveyId = intval($sSurveyId);
            $surveyidExists = Survey::model()->findByPk($iSurveyId);
        }

        if ($surveyidExists === false) {
            die("Survey does not exist");
        }

        if (!empty($sLang) && $this->shouldUse($iSurveyId)) {
            //if enabled for this survey
            $survey = Survey::model()->findByPk($iSurveyId);
            $aSurveyinfo = [];
            $oTemplate = Template::model()->getInstance('', $iSurveyId);
            $aSurveyinfo = getSurveyInfo($iSurveyId, $sLang);
            $aSurveyinfo['include_content'] = 'firstpage';
            $aSurveyinfo['aNavigator']   = ['show' => true, 'aMoveNext' => ['show' => true, 'value' => 'movenext']];
            $token = Yii::app()->request->getQuery('token');
            $reqs = ["sid" => $iSurveyId];
            if (!empty($token)) {
                $reqs["token"] = $token;
            }
            $aSurveyinfo['surveyUrl'] = Yii::app()->getController()->createUrl("survey/index", $reqs); // For form action (will remove newtest)
            Yii::app()->clientScript->registerScriptFile(Yii::app()->getConfig("generalscripts") . 'nojs.js', CClientScript::POS_HEAD);
            Yii::app()->twigRenderer->renderTemplateFromFile("layout_global.twig", array('oSurvey' => $survey, 'aSurveyInfo' => $aSurveyinfo), false);
        } else {
            die("Unavailable");
        }
    }


    /**
     * Survey level settings - require the setting of an API key before displaying the API URL
     */
    public function beforeSurveySettings()
    {
        $oEvent = $this->event;
        $message =  Yii::app()->createAbsoluteUrl('plugins/direct', array('plugin' => "LowResourceWelcomePage", 'surveyId' => $oEvent->get('survey'), "lang" => 'en'));
        $aSets = array (
                'bUse' => array (
                    'type' => 'select',
                    'label' => 'Enable the Low Resource Welcome Page for this survey?',
                    'options' => array (
                        0 => 'No',
                        1 => 'Yes',
                        2 => 'Use site settings (default)'
                        ),
                    'default' => 2,
                    'help' => 'Leave default to use global setting',
                    'current' => $this->get ( 'bUse', 'Survey', $oEvent->get ( 'survey' ) )
                    ),
                'sInfo' => array (
                    'type' => 'info',
                    'label' => 'The URL to access this survey welcome page',
                    'help' =>  $message
                    ),
                );

        $aSettings = array(
                'name' => get_class ( $this ),
                'settings' => $aSets,
                );
        $oEvent->set("surveysettings.{$this->id}", $aSettings);

    }

    /**
     * Save the settings
     */
    public function newSurveySettings()
    {
        $event = $this->event;
        foreach ($event->get('settings') as $name => $value)
        {
            $default=$event->get($name,null,null,isset($this->settings[$name]['default'])?$this->settings[$name]['default']:NULL);
            $this->set($name, $value, 'Survey', $event->get('survey'),$default);
        }
    }

    private function shouldUse($surveyId) 
    {
        $system = $this->get('bUse');
        $quest = $this->get('bUse', 'Survey', $surveyId);

        if ($system == 1 && ($quest == "" || $quest == 1 ||  $quest == 2)) {
            // enabled at system and enabled at survey or not set at survey level
            return true;
        }
        if ($system == 2 && $quest == 1) { //disabled at system, enabled at survey
            return true;
        }
        return false;
    }

}
