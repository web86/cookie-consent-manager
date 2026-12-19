<?php
class CookieconsentIndexManagerController extends \MODX\Revolution\modExtraManagerController
{
    public function getPageTitle(){return 'CookieConsentManager';}
    public function getLanguageTopics(){return ['cookie_consent:default'];}
    public function checkPermissions(){return $this->modx->hasPermission('cookie_consent_manage')||$this->modx->hasPermission('cookie_consent_view_logs');}
    public function loadCustomCssJs(){
        require_once dirname(__DIR__).'/src/CookieConsentBundleInstall.php';
        CookieConsentBundleInstall::refreshBootstrap($this->modx);
        $assets=$this->modx->getOption('assets_url').'components/cookieconsentmanager3/';
        $url=static function(string $name)use($assets): string {$path=MODX_ASSETS_PATH.'components/cookieconsentmanager3/'.$name;return $assets.$name.(is_file($path)?'?v='.substr(hash_file('sha256',$path),0,20):'');};
        $this->addCss($url('manager.css'));$this->addJavascript($url('audit-viewer.js'));$this->addJavascript($url('script-url.js'));$this->addJavascript($url('custom-js-config.js'));$this->addJavascript($url('manager.js'));
        $this->addHtml('<script>window.CookieConsentManagerBootstrap='.json_encode(['connector'=>$assets.'connector.php','auth'=>$this->modx->user->getUserToken('mgr'),'errorMessage'=>$this->modx->lexicon('m.error')],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';</script>');
    }
    public function getTemplateFile(){return dirname(__DIR__).'/templates/home.tpl';}
}
return 'CookieconsentIndexManagerController';
