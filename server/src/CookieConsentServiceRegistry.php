<?php
declare(strict_types=1);
/** Full server registry; publicRegistry projects only reviewed runtime data. */
final class CookieConsentServiceRegistry
{
    public const CATALOG = [
        'yandex' => ['recommended_category'=>'analytics', 'hosts'=>['mc.yandex.ru','mc.yandex.com']],
        'mailru' => ['recommended_category'=>'analytics', 'hosts'=>['top-fwz1.mail.ru','top.mail.ru']],
        'vk_ads' => ['recommended_category'=>'marketing', 'hosts'=>['top-fwz1.mail.ru','top.mail.ru']],
        'meta_pixel' => ['recommended_category'=>'marketing', 'hosts'=>['connect.facebook.net','www.facebook.com']],
        'google_ga4' => ['recommended_category'=>'analytics', 'hosts'=>['www.googletagmanager.com','www.google-analytics.com','region1.google-analytics.com']],
        // Category recommends a default only; the administrator must configure tag-level consent checks.
        'google_gtm' => ['recommended_category'=>'marketing', 'hosts'=>['www.googletagmanager.com']],
        'google_ads' => ['recommended_category'=>'marketing', 'hosts'=>['www.googletagmanager.com','www.googleadservices.com','googleads.g.doubleclick.net','www.google.com']],
        'custom_js' => ['recommended_category'=>'marketing', 'hosts'=>[]],
        'google_maps' => ['recommended_category'=>'external_content', 'hosts'=>['www.google.com','maps.googleapis.com','maps.gstatic.com']],
        'youtube' => ['recommended_category'=>'external_content', 'hosts'=>['www.youtube-nocookie.com','www.youtube.com']],
        'rutube' => ['recommended_category'=>'external_content', 'hosts'=>['rutube.ru']],
        'vk_video' => ['recommended_category'=>'external_content', 'hosts'=>['vk.com','vkvideo.ru']],
        'yandex_maps' => ['recommended_category'=>'external_content', 'hosts'=>['yandex.ru','api-maps.yandex.ru','maps.yandex.net']],
    ];
    public const BOOL_OPTIONS = [
        'yandex'=>['webvisor'=>true,'clickmap'=>true,'trackLinks'=>true,'accurateTrackBounce'=>true,'ecommerce'=>false],
        'google_ga4'=>['send_page_view'=>true,'allow_google_signals'=>false,'allow_ad_personalization_signals'=>false],
        'google_ads'=>['allow_ad_personalization_signals'=>true,'restricted_data_processing'=>false],
        'google_maps'=>['show_title'=>true], 'yandex_maps'=>['show_title'=>true],
    ];
    /** Legacy visibility rule used only for the one-time category migration. */
    public static function visibleCategories(array $services): array
    {
        $visible=['necessary'=>true,'analytics'=>false,'marketing'=>false,'external_content'=>false];
        foreach($services as $service) if(($service['enabled']??false)===true && array_key_exists($service['category']??'',$visible)) $visible[$service['category']]=true;
        return $visible;
    }
    public static function defaults(): array
    {
        $services=[];
        foreach ([
            ['yandex','Яндекс.Метрика','Статистика посещений',false,['id'=>'23643118','webvisor'=>true,'clickmap'=>true,'trackLinks'=>true,'accurateTrackBounce'=>true,'ecommerce'=>false]],
            ['mailru','Top.Mail.Ru','Статистика посещений',false,['id'=>'3265404']],
            ['google_ga4','Google Analytics 4','Статистика посещений',false,[]],
            ['google_gtm','Google Tag Manager','Контейнер тегов с отдельными consent checks для тегов',false,[]],
            ['google_ads','Google Ads','Рекламные измерения',false,[]],
            ['vk_ads','VK Реклама — пиксель','Рекламные измерения VK',false,[]],
            ['meta_pixel','Meta Pixel (Facebook / Instagram)','Рекламные измерения Meta',false,[]],
            ['google_maps','Google Maps','Внешние интерактивные карты',false,[]],
            ['youtube','YouTube','Внешние видеовстраивания YouTube',false,[]],
            ['rutube','RUTUBE','Внешние видеовстраивания RUTUBE',false,[]],
            ['vk_video','VK Видео','Внешние видеовстраивания VK',false,[]],
            ['yandex_maps','Яндекс.Карты','Внешние интерактивные карты',false,[]],
        ] as [$loader,$name,$purpose,$enabled,$config]) {
            $services[]=['key'=>$loader,'name'=>$name,'purpose'=>$purpose,'category'=>self::CATALOG[$loader]['recommended_category'],
                'enabled'=>$enabled,'loader'=>$loader,'config'=>$config ?: new stdClass()];
        }
        return ['schema'=>1,'services'=>$services];
    }
    /** Root-relative JS or explicit HTTPS JS URL. Validation never fetches remote data. */
    public static function validScriptPath(mixed $path): bool
    {
        if(!is_string($path)||strlen($path)>2048||preg_match('/[\x00-\x20\x7f<>"\'`\\\\]/',$path))return false;
        $local=static fn(string $value): bool=>preg_match('~^/(?:[A-Za-z0-9_-][A-Za-z0-9_.-]*/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*\.js$~D',$value)===1;
        if(str_starts_with($path,'/'))return $local($path);
        if(!str_starts_with($path,'https://'))return false;
        $parts=parse_url($path);
        if(!$parts||($parts['scheme']??'')!=='https'||isset($parts['user'])||isset($parts['pass'])||isset($parts['fragment'])||!$local($parts['path']??''))return false;
        $host=$parts['host']??'';if($host===''||strlen($host)>253||($parts['port']??null)===0)return false;
        $labels=explode('.',$host);if(ctype_digit(end($labels))&&!filter_var($host,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4))return false;
        foreach(explode('.',$host) as $label)if(!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD',$label))return false;
        $query=$parts['query']??'';
        return preg_match('~^[A-Za-z0-9._!$&()*+,;=:@/?%\[\]\x7e-]*$~D',$query)===1&&!preg_match('/%(?![0-9a-f]{2})/i',$query);
    }
    public static function scriptIdentity(string $path): string
    {
        if(str_starts_with($path,'/'))return $path;
        $parts=parse_url($path);$port=isset($parts['port'])&&$parts['port']!==443?':'.$parts['port']:'';
        return 'https://'.strtolower($parts['host']).$port.$parts['path'].(array_key_exists('query',$parts)?'?'.$parts['query']:'');
    }
    /** Decode valid JSON without silently accepting duplicate object members. */
    public static function decodeJson(string $json, int $depth = 16): mixed
    {
        $value=json_decode($json,false,$depth,JSON_THROW_ON_ERROR);
        $stack=[];$length=strlen($json);
        // JSON grammar/UTF-8 were checked above. Scan strings linearly: PCRE's JIT
        // stack can be exhausted by a long valid draft, hiding later duplicate keys.
        for($offset=0;$offset<$length;$offset++){
            $token=$json[$offset];
            if($token==='"'){
                $start=$offset++;
                while($json[$offset]!=='"'){
                    if($json[$offset]==='\\')$offset++;
                    $offset++;
                }
                $token=substr($json,$start,$offset-$start+1);
            }
            if($token==='{' || $token==='['){$stack[]=['object'=>$token==='{','key'=>true,'names'=>[]];continue;}
            if($token==='}' || $token===']'){array_pop($stack);continue;}
            $i=count($stack)-1;if($i<0 || !$stack[$i]['object'])continue;
            if($token===','){$stack[$i]['key']=true;continue;}
            if($token[0]==='"' && $stack[$i]['key']){
                $name='k:'.json_decode($token,false,2,JSON_THROW_ON_ERROR);
                if(isset($stack[$i]['names'][$name]))throw new InvalidArgumentException('Duplicate JSON member');
                $stack[$i]['names'][$name]=true;$stack[$i]['key']=false;
            }
        }
        return $value;
    }
    /** Canonical lowercase data-* only; values are public UTF-8 text, never code. */
    public static function attributes(mixed $attributes): stdClass
    {
        if(!$attributes instanceof stdClass)throw new InvalidArgumentException('Attributes must be an object');
        $values=get_object_vars($attributes);
        if(count($values)>20)throw new InvalidArgumentException('Too many attributes');
        foreach($values as $name=>$value){
            if(strlen($name)>64 || preg_match('/^data-[a-z0-9][a-z0-9_-]*$/D',$name)!==1)throw new InvalidArgumentException('Invalid attribute name');
            if(!is_string($value) || strlen($value)>2048 || preg_match('//u',$value)!==1 || preg_match('/\\p{Cc}/u',$value))throw new InvalidArgumentException('Invalid attribute value');
        }
        ksort($values,SORT_STRING);
        return (object)$values;
    }
    public static function validateJson(string $json): array
    {
        if (strlen($json)>32768) throw new InvalidArgumentException('Registry too large');
        $objects=self::decodeJson($json);
        $data=json_decode($json,true,16,JSON_THROW_ON_ERROR);
        if (!is_array($data) || array_diff(array_keys($data),['schema','services']) ||
            ($data['schema']??null)!==1 || !isset($data['services']) || !is_array($data['services']) ||
            !array_is_list($data['services']) || count($data['services'])>32) throw new InvalidArgumentException('Invalid registry');
        $keys=[];
        foreach ($data['services'] as $index=>&$s) {
            $fields=['key','name','purpose','category','enabled','loader','config'];
            if (!is_array($s) || array_diff($fields,array_keys($s)) || array_diff(array_keys($s),array_merge($fields,['purpose_id']))) throw new InvalidArgumentException('Invalid service fields');
            if (!is_string($s['key']) || !preg_match('/^[a-z][a-z0-9_]{0,31}$/D',$s['key']) || isset($keys[$s['key']])) throw new InvalidArgumentException('Invalid service key');
            $keys[$s['key']]=true;
            if (array_key_exists('purpose_id',$s) && (!is_string($s['purpose_id']) || !preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D',$s['purpose_id']))) throw new InvalidArgumentException('Invalid stable purpose');
            foreach (['name'=>100,'purpose'=>500] as $field=>$max) {
                if (!is_string($s[$field]) || $s[$field]==='' || strlen($s[$field])>$max || preg_match('/[\x00-\x1f\x7f<>]/',$s[$field])) throw new InvalidArgumentException('Invalid service text');
            }
            if (!is_string($s['loader']) || !isset(self::CATALOG[$s['loader']]) || !in_array($s['category'],['analytics','marketing','external_content'],true) || !is_bool($s['enabled']) || !is_array($s['config'])) throw new InvalidArgumentException('Invalid loader/category');
            // Retired integration option: accept only its historic boolean shape, then remove.
            // No fingerprint alias: browsers must explicitly approve the changed Yandex config.
            if ($s['loader']==='yandex' && array_key_exists('clientId',$s['config'])) {
                if (!is_bool($s['config']['clientId'])) throw new InvalidArgumentException('Invalid legacy boolean option');
                unset($s['config']['clientId']);
            }
            $allowed=array_merge($s['loader']==='custom_js' ? ['path','attributes'] : [],in_array($s['loader'],['yandex','mailru','google_ga4','google_gtm','google_ads','vk_ads','meta_pixel'],true) ? ['id'] : [],array_keys(self::BOOL_OPTIONS[$s['loader']]??[]));
            if (array_diff(array_keys($s['config']),$allowed)) throw new InvalidArgumentException('Unknown config');
            $pattern=match($s['loader']) {
                'google_ga4'=>'/^G-[A-Z0-9]{4,20}$/D', 'google_gtm'=>'/^GTM-[A-Z0-9]{4,20}$/D',
                'google_ads'=>'/^AW-[0-9]{4,20}$/D', default=>'/^[0-9]{1,20}$/D'
            };
            if (array_key_exists('id',$s['config']) && (!is_string($s['config']['id']) || !preg_match($pattern,$s['config']['id']))) throw new InvalidArgumentException('Invalid provider ID');
            if (in_array('id',$allowed,true) && $s['enabled'] && !array_key_exists('id',$s['config'])) throw new InvalidArgumentException('Enabled provider needs ID');
            foreach (self::BOOL_OPTIONS[$s['loader']]??[] as $key=>$default) if (array_key_exists($key,$s['config']) && !is_bool($s['config'][$key])) throw new InvalidArgumentException('Invalid boolean option');
            if ($s['loader']==='custom_js' && (!self::validScriptPath($s['config']['path']??null))) throw new InvalidArgumentException('Invalid script path');
            if (array_key_exists('attributes',$s['config'])) {
                $attributes=self::attributes($objects->services[$index]->config->attributes);
                if(get_object_vars($attributes))$s['config']['attributes']=$attributes;
                else unset($s['config']['attributes']);
            }
            $s['config']=$s['config'] ?: new stdClass();
        }
        unset($s);
        $paths=[];
        foreach($data['services'] as $service){
            $service['config']=(array)$service['config'];
            if($service['loader']==='custom_js'){
                $path=self::scriptIdentity($service['config']['path']);
                if(isset($paths[$path]))throw new InvalidArgumentException('Duplicate script path');
                $paths[$path]=true;
            }
        }
        $analyticsIds=[];foreach($data['services'] as $service)if($service['enabled']&&$service['loader']==='mailru')$analyticsIds[ltrim($service['config']['id'],'0')?:'0']=true;
        foreach($data['services'] as $service)if($service['enabled']&&$service['loader']==='vk_ads'&&isset($analyticsIds[ltrim($service['config']['id'],'0')?:'0']))throw new InvalidArgumentException('pixel_id_conflict');
        return $data;
    }
    /** Project validated server data without changing stored settings or consent identity. */
    public static function publicRegistry(array $registry): array
    {
        $services=[];
        foreach ($registry['services'] as $service) {
            $public=[];
            foreach (['key','category','enabled','loader','config','purpose_id'] as $field) {
                if (array_key_exists($field,$service)) $public[$field]=$service[$field];
            }
            // A custom integration's declared purpose is part of its permission identity.
            if($service['loader']==='custom_js')$public['purpose']=$service['purpose'];
            $services[]=$public;
        }
        return ['schema'=>$registry['schema'],'services'=>$services];
    }
    public static function publicJson(string $json): string
    {
        return json_encode(self::publicRegistry(self::validateJson($json)),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
    }
}
