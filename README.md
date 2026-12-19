# CookieConsentManager — 1.0.11-pl1

## Электронная коммерция в Яндекс Метрике

В Manager откройте «Сервисы» → «Яндекс.Метрика», включите «Электронная коммерция (Ecommerce)» и сохраните. По умолчанию флажок снят. Существующий выбор посетителя сохраняется при обновлении. Включение опции у активного счётчика обновляет версию его категории. В строгом режиме счётчик ждёт согласия.

Счётчик использует общий массив window.dataLayer. Существующие записи сохраняются. Если контейнер имеет несовместимый тип, счётчик запускается с обычными параметрами. События товаров, корзины и покупок формирует сайт. Используйте onAllowed() с категорией и ключом сервиса и проверяйте stillAllowed() перед каждой записью, в том числе после асинхронной работы.

Установите transport для вашей версии MODX поверх 1.0.10-pl1 через управление пакетами. Если вы меняли yandex.js, сравните свой адаптер с core/components/cookieconsentmanager/adapters/services/yandex.js. Перенесите условную подготовку dataLayer и параметр ecommerce в существующий вызов init. Сохраните свои изменения и пересоберите адаптеры в Manager. Проверьте статус сборки перед включением опции.

## Yandex Metrika Ecommerce

In Manager, open Services → Yandex Metrika, select Ecommerce and save. The checkbox defaults to off. Upgrading retains the visitor’s existing choice. Enabling the option on an active counter updates its category version. In Strict mode the counter waits for consent.

The counter uses the shared window.dataLayer array and preserves queued entries. With an incompatible container, the counter starts with its ordinary options. The site supplies product, cart and purchase events. Use onAllowed() with the service category and key, and check stillAllowed() before every write, including after asynchronous work.

Install the transport for your MODX version over 1.0.10-pl1 using Package Management. If you customized yandex.js, compare your adapter with core/components/cookieconsentmanager/adapters/services/yandex.js. Merge the conditional dataLayer setup and ecommerce option into your existing init call. Keep your local changes, rebuild adapters in Manager and verify build status before enabling the option.

RU: Runtime находится в `assets/components/cookieconsentmanager/`, приватный код — в `core/components/cookieconsentmanager/`. Если assets находятся внутри сайта, файл bootstrap.php находит config.core.php относительно своей папки. При переносе сохраните структуру каталогов и обновите пути самого MODX. Если assets вынесены за пределы сайта или изменилась вложенность папок, до открытия сайта посетителям очистите кеш через Manager или откройте CookieConsentManager. Компонент автоматически обновит созданный им файл при наличии прав на запись.

EN: Runtime lives under `assets/components/cookieconsentmanager/`; private code remains under `core/components/cookieconsentmanager/`. When assets are inside the site, bootstrap.php locates config.core.php relative to its own directory. Keep the folder layout and update MODX paths when moving the site. For external assets or a change in directory depth, clear the cache in Manager or open CookieConsentManager before serving visitors. The component automatically updates its generated file if writable.

RU: Обновление переносит JS-файлы из старого services/ без изменения байтов и сохраняет историю SHA-256. Удалённые адаптеры не восстанавливаются. Конфликт разных файлов останавливает перенос без перезаписи. Очистка после успешной сборки удаляет только известные старые файлы с точным совпадением SHA-256; чужие и изменённые файлы сохраняются.

EN: Upgrades move user JS adapters unchanged and retain SHA-256 history. Deleted adapters stay deleted; conflicting destination files stop migration without overwriting either version. After a successful build, cleanup removes only exact known legacy hashes; unknown/changed files remain.

RU: Сборка выполняется установщиком, вручную в Manager и при очистке кеша Manager. Frontend загружает готовый bundle без проверки SHA адаптеров. Ошибка сборки сохраняет прежний bundle и версию. Docker-маршрут удалён; тестовый mock-marketing хранится только в tests/.

EN: Builds remain in installation and authenticated Manager actions (manual rebuild and cache clear). Visitors load the prepared bundle without adapter hashing. Failed builds retain the working bundle/version. Docker-only routing was removed; mock-marketing is confined to tests/.

RU: restore-elements использует шесть фактических элементов transport-пакета, существующие ID, транзакцию и dry-run по умолчанию. Настройки не меняются.

EN: restore-elements uses the six actual transport elements, existing IDs, a transaction and a default dry run. Settings remain unchanged.


## Установка и обновление

1. Сделайте backup DB, runtime, пользовательских/static исходников элементов, audit-конфигурации и журналов.
2. Выберите опубликованный стабильный 1.0.0 или beta-кандидат 1.0.3-beta1 для staging. Проверьте SHA256 точного ZIP по соответствующему отчёту выше; не переименовывайте пакеты.
3. В MODX Manager → Package Management загрузите ZIP, найдите локальный пакет и выполните Install/Upgrade. Setup Options отсутствуют.
4. Откройте Components → Cookie Consent Manager. Включите нужные сервисы с принадлежащими вам IDs и отметьте «Показывать в настройках cookie» для используемых категорий. На новой установке сервисы и необязательные категории выключены.
5. На вкладке «Основные» задайте каталог журнала и нажмите общий Save. Предлагается `MODX_CORE_PATH . 'cache/logs/'`, даже при core вне webroot. Локальная проверка записи/чтения не требует HTTP self-request. Если путь очищен — новые записи выключены; старые журналы остаются. Ошибка каталога сохраняет остальные корректные настройки и прежний рабочий путь.
6. Подключите один из способов ниже, очистите штатный кэш MODX и кэш HTML/CDN, проверьте сайт на staging.

Журналы могут содержать IP-адреса и технические сведения о посетителях. Ограничение HTTP-доступа к каталогу обеспечивает администратор сайта. Компонент не создаёт `.htaccess` и не проверяет тип веб-сервера. При ручной очистке всего `core/cache/` сохраните журналы; включайте их в backup. Файлы `YYYY-MM-cookie-consent.log` отделены от `error.log`; автоматического удаления нет.

При обновлении код шести canonical элементов заменяется на месте с предупреждением: `CookiesPopup`, `CookieConsent`, `CookieConsentAssets`, `CookieConsentBanner`, `CookieConsentMap`, `CookieConsentVideo`. ID, category, properties и пользовательские метаданные сохраняются; stock-копии не создаются. Настройки, переводы, HTML, IDs сервисов, ключи и прежние журналы сохраняются. Старый `CookieConsentRegistry` может остаться на сайте, но больше не устанавливается и не вызывается. Uninstall удаляет поставляемые runtime-файлы и сохраняет DB-настройки, элементы, категории, ACL и пользовательские данные; предварительно уберите подключения из шаблонов. Не выполняйте uninstall старого пакета поверх обновлённой версии. Полный purge — отдельное решение владельца. При поздних файловых сбоях возможно частичное состояние; универсальный атомарный rollback не обещается, нужен backup/restore.

## Изменение встроенных адаптеров

Путь к исходнику виден в настройках сервиса. Измените `.js` на сервере и очистите кеш через Manager: сборщик использует тот же упорядоченный `_build/frontend-manifest.json`, что и Node release-builder. В «Основные → Сборка адаптеров» видны результат, время последней успешной сборки и принудительная кнопка. Пользовательские `custom_js` загружаются отдельно.

PHP/Peast 1.17.6 разбирает ES2020 в AST и минифицирует без переименования переменных; Node/npm/Composer на хостинге не нужны. Готовый `assets/components/cookieconsentmanager/js/cookie-consent/cached-cookie-consent.min.js` публикуется атомарным rename под flock, вне `core/cache`. После успешной публикации в `cookie_consent.bundle_version` сохраняется Unix timestamp. С версии 1.0.7-beta1 transport не содержит prebuilt JS: первая установка обязана собрать рабочий файл, иначе Package Management сообщает об ошибке. При ошибке обновления прежние JS и timestamp сохраняются. Frontend выбирает путь и `?v=` только по уже загруженной настройке MODX, без чтения/проверок JS, SQL, fingerprint или сборки. Удаление активного файла вручную не отслеживается посетителями: восстановите его административной пересборкой.

Источники адаптеров и PHP-зависимость включены в transport. Установка/reinstall прогревает кеш; настройки и согласия не меняются. Uninstall удаляет служебный plugin, но сохраняет созданный кеш как непоставляемый файл. При ручном удалении runtime уберите и этот кеш. CDN/HTML-кеш, игнорирующий query `v`, администратор обновляет отдельно.

English: edit the built-in adapter file shown in its service settings, then clear the MODX cache in Manager. General → Adapters build → Rebuild adapters forces a rebuild. Updates retain local service edits/deletions using previous-version SHA256. The package ships private adapter originals and its PHP minifier; production JS is built on installation. Visitors receive only ready static JS. A failed upgrade keeps the previous bundle; a fresh install without a working bundle fails. Custom service scripts load separately.

## Публичное подключение

Рекомендуемый split-контракт: **один** Assets в head и **один** Banner перед закрытием body.

```html
<head>
    [[!CookieConsentAssets]]
</head>
<body>
    ...
    <button type="button" data-cookie-settings-open data-cc-text="reopen">Настройки cookie</button>
    [[!CookieConsentBanner]]
</body>
```

Assets регистрирует минимальный JSON через `regClientStartupHTMLBlock()` после разбора resource/Fenom и возвращает один CSS и один JS с `defer` и сохранённой timestamp-версией (prebuilt — версия пакета); Banner — уже локализованный HTML. Тексты берутся из вкладки «Тексты», cultureKey и stock-лексиконов с fallback; JS не переписывает статические переводы. Настройки открываются пользовательской ссылкой/кнопкой в любом месте или `window.web86CookieConsent.openSettings()`; автоматической кнопки нет.

Для прежней интеграции оставьте единственный `[[!CookieConsent]]` вместо обоих новых сниппетов. **Не смешивайте legacy и split и не повторяйте теги.** Автоматическое исправление ошибочной интеграции не входит в контракт. Frontend подключают только сниппеты. Служебный plugin OnSiteRefresh проверяет контекст Manager; OnParseDocument не используется.

English integration: place `[[!CookieConsentAssets]]` once in `<head>` and `[[!CookieConsentBanner]]` once before `</body>`. Add your own `<button type="button" data-cookie-settings-open data-cc-text="reopen">Cookie settings</button>`. Alternatively retain one legacy `[[!CookieConsent]]`; never combine the methods. Static translations are resolved in PHP using saved overrides and stock fallbacks.

Во вкладке «Тексты» выберите язык или добавьте его код (например, `nl-NL`), заполните поля и сохраните. Предпросмотр показывает выбранный язык сразу. На сайте язык берётся из `cultureKey` контекста. Для кнопки в шаблоне добавьте `data-cc-text="reopen"` к элементу с `data-cookie-settings-open` или к вложенному `span`, если рядом с подписью есть иконка.

In Texts, select a language or add its code (for example, `nl-NL`), edit the labels and save. The live preview uses the selected language. The public site uses the context `cultureKey`. To translate a settings button in your template, add `data-cc-text="reopen"` to the element with `data-cookie-settings-open`, or to a child `span` if the button also has an icon.

Старая кнопка «Принять» (`buttons.accept`) включает legacy auto-load: при первом визите включённые сервисы видимых назначенных категорий запускаются до клика. Сохранённый выбор, просрочка и устаревшие версии не обходятся; `getConsent()` и аудит отражают только выбор посетителя. По умолчанию действует строгий режим. До выбора в legacy-режиме CMP не отправляет Google consent-команды, не урезает параметры Google и не переопределяет Consent Mode другого кода сайта/GTM. Это запуск до согласия, а не consent-first. [Ограничения и проверка](docs/modx2-1.0.4-beta3-acceptance.md).

## Категории, callbacks и карты

Necessary всегда присутствует. Видимость analytics/marketing/external_content **не зависит от наличия интеграций**. На вкладке «Сервисы» каждый раздел имеет отдельный флаг видимости и независимую кнопку сворачивания. При upgrade beta32 старое правило наличия включённых сервисов однократно определяет начальные флаги. Затем используются сохранённые значения. Скрытие/повторное включение инвалидирует разрешение только этой категории, включая посетителей, отсутствовавших между изменениями; скрытая категория не разрешается автоматически.

Пользовательские интеграции можно вынести в свой чанк после Banner:

```html
<script>
window.web86CookieConsent.onAllowed('external_content', async function (stillAllowed) {
    if (!stillAllowed()) return;
    // Load your own reviewed local integration here.
    // Check stillAllowed() again after each await before SDK calls/network work.
});
</script>
```

Без опции `service` достаточно видимой разрешённой категории, даже без зарегистрированных сервисов. С `{service:'yandex_maps'}` требуется включённый экземпляр в назначенной категории. Callback выполняется один раз на регистрацию за страницу, включая сохранённое согласие, legacy auto-load и позднюю регистрацию. Возвращаемая `unsubscribe()` отменяет ожидание и делает `stillAllowed()` false; исключения изолированы. Draft Manager и audit не запускают callbacks. Перед reload при отзыве guard прекращает работу; он не отменяет уже отправленные запросы. Не подменяйте consent сохранённым внешним boolean.

[Пример пользовательского CustomScripts](examples/chunks/CookieConsentCustomScripts.html), [адаптация присланных JavaScript-карт](examples/client/yonder-map-many.consent.js), [нейтральная заглушка](examples/chunks/YandexMapPlaceholder.html), [подробный контракт onAllowed и карты](docs/modx2-beta32-callbacks.md). Эти файлы не управляются transport; владелец применяет их отдельно. Реальный клиентский TV/backend/API key в приёмке отсутствовал.

Для штатных iframe-карт используйте `CookieConsentMap` и поддерживаемые Google/Yandex HTTPS embed URLs. В строгом режиме до согласия iframe отсутствует. При скрытой external_content кнопка карты не обходит запрет. Отзыв выполняется через общие настройки; отдельной кнопки отзыва у карты нет.

## Сервисы и безопасность

Поддерживаются Яндекс.Метрика, Top.Mail.Ru, GA4, GTM, Google Ads, VK Ads Pixel, Meta Pixel, Google Maps и Яндекс.Карты; можно добавить дополнительные экземпляры с постоянными ключами. Только проверенные SDK URLs, без редактора произвольного JS. VK и Meta — маркетинг; одинаковые включённые ID Mail.Ru/VK в разных категориях отвергаются. Meta использует per-ID init/trackSingle PageView, autoConfig off, consent revoke; без Advanced Matching/CAPI/email/phone. Доставка событий в реальные рекламные кабинеты не заявляется.

GTM запускается по назначенной категории, без требования всех категорий. До SDK передаются отдельные Google Consent Mode v2 значения. Администратор обязан настроить consent checks тегов внутри контейнера: Consent Mode сам по себе не ограничивает произвольный Custom HTML. Аналитические теги должны требовать analytics_storage. [Ручной тест VK с действительным ID](docs/modx2-beta31-integration.md).

Интеграция Метрика → `#clientid`/Битрикс24 удалена из ядра. Legacy `clientId: true/false` безопасно удаляется при миграции; неверные типы отвергаются. Новый fingerprint Метрики требует явного повторного разрешения; остальные сервисы не получают автоматических новых прав. При необходимости создайте свой чанк по [YandexMetrikaClientId.html](examples/chunks/YandexMetrikaClientId.html). Он использует конкретный сервис и live guard, не загружает SDK сам и не мешает отправке формы без ClientID. [Описание миграции категорий и ClientID](docs/modx2-beta33-categories.md).

Аудит сохраняет schema 1/2, Origin validation, HMAC, rate limiting, replay protection, event_id/consent_id, IP/User-Agent, серверное время и ACK с event_id. Локальная файловая готовность не подтверждает приём событий: проверяйте реальный браузерный ACK и соответствующую запись. Вкладка «Журнал» и CSV доступны с `cookie_consent_view_logs` независимо от права изменения настроек.

## Вопросы и ошибки: CSP, аналитика и карты

### Нужно ли настраивать Content Security Policy (CSP), если установлен Cookie Consent Manager?

Да, если сайт использует CSP. Это **разные механизмы**: Cookie Consent Manager контролирует согласие посетителя и запуск сервисов, а CSP задаёт, с каких адресов браузер *в принципе* вправе загружать скрипты, изображения, iframe и отправлять запросы. После согласия CSP всё равно может заблокировать ресурс. Компонент **не изменяет CSP и не редактирует `.htaccess`**.

CSP полезна как дополнительная защита от внедрения скриптов, но слишком строгая политика может нарушить работу карт, аналитики и форм. Рекомендуется начинать с проверенной рабочей политики и тестировать ужесточения через `Content-Security-Policy-Report-Only`. Не добавляйте непроверенные домены только ради устранения предупреждений в консоли. `'unsafe-inline'` и `'unsafe-eval'` существенно ослабляют ограничения JavaScript; их необходимость следует проверять отдельно.

### Какие разрешения могут понадобиться поддерживаемым сервисам?

Это **ориентиры для настройки** (не готовый полный HTTP-заголовок и не исчерпывающие списки всех запросов SDK). Добавляйте адреса к *существующим* директивам только для реально включённых сервисов. Конкретные адреса зависят от версии SDK и дополнительных функций.

| Сервис | Основные источники и директивы |
| --- | --- |
| Яндекс.Метрика / Вебвизор | `script-src`: `https://mc.yandex.ru`, `https://mc.yandex.com`; `img-src`: `https://mc.yandex.ru`, `https://mc.yandex.com`; `connect-src`: те же источники |
| Top.Mail.Ru / VK Ads Pixel | `script-src`: `https://top-fwz1.mail.ru`; `img-src`: `https://top-fwz1.mail.ru`, при необходимости `https://top.mail.ru`; сетевые endpoints проверять в Network |
| Google Analytics 4 | `script-src`: `https://www.googletagmanager.com`; `img-src` и `connect-src`: `https://www.googletagmanager.com`, `https://*.google-analytics.com`; дополнительные Google-домены — по активным функциям |
| Google Tag Manager | `script-src`: `https://www.googletagmanager.com`; дополнительные домены определяются **содержимым контейнера**, а не только самим GTM; отдельные интеграции могут использовать iframe |
| Google Ads | `script-src`: `https://www.googletagmanager.com`, `https://www.googleadservices.com`, `https://www.google.com`; `img-src`/`connect-src` могут потребовать `https://googleads.g.doubleclick.net`, `https://pagead2.googlesyndication.com` и другие адреса Google |
| Meta Pixel | `script-src`: `https://connect.facebook.net`; `img-src`/`connect-src`: `https://www.facebook.com` |
| Google Maps (штатный iframe) | `frame-src`: `https://www.google.com`; для **отдельно подключаемого Maps JavaScript API** нужен другой, расширенный CSP-профиль |
| Яндекс.Карты (штатный iframe) | `frame-src`: `https://yandex.ru`; для **отдельного JavaScript API 2.1** — см. следующий вопрос |

Встроенный VK Ads Pixel использует тот же загрузчик `top-fwz1.mail.ru/js/code.js`, что и Top.Mail.Ru: автоматически разрешать все домены VK не нужно. Для GTM одного разрешения загрузки контейнера недостаточно: администратор обязан настроить consent checks для каждого тега. При строгой CSP потребуется учесть сетевые endpoints тегов отдельно.

### Почему Яндекс.Карты запрашивают скрипты и изображения с разных доменов?

Полноценный **Yandex Maps JavaScript API 2.1**, подключённый кодом сайта, отличается от штатного iframe в `CookieConsentMap`. API использует JavaScript/JSONP, изображения тайлов, курсоры и иногда дополнительные iframe. Возможные источники:

- `script-src`: `https://api-maps.yandex.ru`, `https://*.api-maps.yandex.ru`, `https://suggest-maps.yandex.ru`, `https://*.maps.yandex.net`, `https://yandex.ru`, `https://yastatic.net`.
- `img-src`: `data:`, `https://api-maps.yandex.ru` (например, `/images/cursor/grab.cur`), `https://*.api-maps.yandex.ru`, `https://*.maps.yandex.net`, `https://yandex.ru` (например, `/clck/counter/`).
- `connect-src`: соответствующие фактически используемые API-endpoints.
- `frame-src`: `https://api-maps.yandex.ru` для встроенных компонентов API.

Запрос `https://core-renderer-tiles.maps.yandex.net/tiles?l=mapj&callback=...` обрабатывается как *скрипт*, несмотря на слово «tiles», поэтому одного `img-src` недостаточно. Для режима совместимости CSP документация JavaScript API 2.1 предусматривает параметр `csp=true` и дополнительные требования к стилям/шаблонам. Не переносите эти разрешения на обычный iframe без необходимости.

### Почему `mc.yandex.com/clmap` блокируется по `img-src`?

Метрика может отправлять информацию о кликах через URL, который браузер классифицирует как изображение. Если счётчик уже разрешён посетителем, проверьте наличие `https://mc.yandex.com` в **`img-src`**, а не только в `script-src`. Это отдельная CSP-блокировка, не ошибка записи согласия.

### Почему Вебвизор показывает CORS-ошибку при HTTP 204?

Например: `Access-Control-Allow-Origin` отсутствует в ответе `https://mc.yandex.com/webvisor/...` при статусе `204`. Это **CORS**, а не CSP. Добавление `Access-Control-Allow-Origin` в `.htaccess` *вашего* сайта не изменит ответ **сервера Яндекса**. HTTP 204 подтверждает ответ сервера, но сам по себе не доказывает успешное сохранение записи. Проверьте появление и воспроизведение визита в кабинете Метрики; если не работает — передайте пример запроса в поддержку Яндекса.

### Почему `mdd.yandex.net` сообщает о недействительном сертификате?

Это ошибка проверки **TLS-сертификата**, а не CSP. Нельзя исправить её добавлением домена в `script-src` или отключением проверки сертификатов. Проверьте дату/время устройства, воспроизведение в других сетях/браузерах и при необходимости обратитесь к поставщику ресурса.

### Нужно ли разрешать `ymbmlf55en.ru/wsync/`?

Если браузер сообщает об отсутствии домена в `script-src`, технически разрешение этого адреса может убрать **именно эту** блокировку. Но это даёт домену право выполнять JavaScript на сайте. Пока назначение домена не подтверждено надёжными данными поставщика, **не добавляйте его в постоянную CSP**. Даже экспериментальное разрешение не исправит независимые ошибки CORS или TLS. Не используйте `script-src https:` или `script-src *` как обход проблемы.

### Как проверять CSP после подключения сервиса?

1. В новом профиле браузера отклоните необязательные категории: в Network не должно быть запросов сервисов без согласия.
2. Разрешите нужную категорию и конкретный сервис. Проверяйте **Network**, статус запросов, журнал согласий (`audit.php`/ACK и JSONL), а также фактическую работу сервиса в его кабинете.
3. Если блокируется `script-src-elem`, проверьте сначала явную директиву `script-src-elem`, а при её отсутствии — `script-src`. Для карт/пикселей отдельно проверяйте `img-src`, `connect-src` и `frame-src`.
4. Добавляйте лишь проверенные адреса; после правки сбрасывайте HTTP/CDN-кэш и проверяйте фактический заголовок ответа. CSP действует и при восстановленном согласии после перезагрузки.
5. Для дальнейшего усиления используйте `Content-Security-Policy-Report-Only` и отдельно тестируйте отказ от `'unsafe-inline'` / `'unsafe-eval'`; без проверки не отключайте работающие интеграции.

Полезные первоисточники: [Yandex Maps JavaScript API 2.1 — CSP](https://yandex.com/dev/jsapi-v2-1/doc/en/v2-1/dg/concepts/load), [Google Tag Platform — CSP (GTM, GA4, Ads)](https://developers.google.com/tag-platform/security/guides/csp), [MDN — CSP](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/CSP).

## Сборка и проверка

`npm ci` устанавливает зафиксированные esbuild 0.28.2 и Playwright 1.62.1. `npm run build:frontend` собирает раздельные исходники в один публичный минифицированный JS и CSS. `_build/build.php` использует настоящий MODX 2 modPackageBuilder; `_build/normalize.py` нормализует ZIP metadata, `_build/verify.php` проверяет vehicles, hashes и отсутствие приватных данных. Release prebuilt по-прежнему собирает Node/esbuild; установленный PHP-сборщик работает только в административном процессе и при установке.

[Полный release harness](tests/release/run.mjs), [новые focused тесты](tests/beta33/README.md), [transport tests](tests/transport/). Только локальные именованные disposable DB и loopback fixtures. Shared main suites запускаются последовательно. Независимые beta-отчёты и immutable архивы сохранены в `docs/`; они описывают соответствующие исторические версии. Production deployment выполняется владельцем отдельно после staging.
## Публичный реестр

В текущей версии браузер получает только технические данные сервисов; локализованные названия и описания остаются в PHP HTML. Fingerprint сохранённых согласий не меняется. [Контракт публичного реестра и обновление](docs/public-service-registry.md).


Frontend MODX 2: `runtime.js` → `script-url.js` → `provider-registry.js` → `service-runtime.js` → `services/*.js` → `service-loaders.js` → `embeds.js` → `consent-manager.js`, собранные в один `cookie-consent.min.js`. SDK adapters: отдельные файлы в `services/`; dispatcher: `service-loaders.js`, карты: `embeds.js`, consent/runtime permissions: `consent-manager.js`. [Приёмка рефакторинга beta4](docs/modx2-frontend-refactor-acceptance.md).


## Видео и универсальные встраивания (MODX 2, 1.0.6)

Новые типы `youtube`, `rutube`, `vk_video` выключены по умолчанию. Назначьте им любую видимую необязательную категорию в Manager. При upgrade существующий реестр сохраняется; добавьте новый тип из каталога. Категорийные согласия `categories_v2`, Strict/Legacy и audit schema 3 сохраняются.

Три способа подключения:

1. `[[!CookieConsentVideo? &provider=`youtube` &url=`https://youtu.be/M7lc1UVf-VE` &title=`Наше видео`]]` — iframe с серверной проверкой URL, инертный до разрешения.
2. `<div data-cc-embed="youtube"><template><!-- Доверенный официальный iframe --></template></div>` — HTML вебмастера, который CMP не проверяет и не переписывает. Без собственной заглушки появится локализованная кнопка настроек категории.
3. `web86CookieConsent.onAllowed('external_content', async stillAllowed => { /* собственная интеграция */ }, {service:'youtube'})` — проверяйте `stillAllowed()` после await и перед внешним запросом.

После AJAX-вставки вызовите `web86CookieConsent.mountEmbeds(root)`; без аргумента метод ищет новые обёртки в document. Повторный вызов безопасен. Уже активные обычные iframe автоматически не оборачиваются.

`CookieConsentMap` сохраняет прежний вызов и получает необязательные `title`, `cssClass`, `width`, `height`, `aspectRatio`, `loading`, `poster`, `allowFullscreen`, `referrerPolicy`. До разрешения допускается только same-origin poster; внешняя обложка не запрашивается.

[Полные RU примеры трёх способов, форматы YouTube/RUTUBE/VK, таблица параметров, AJAX, карты и CSP FAQ](docs/modx2-video-embeds.md). [Native acceptance и ограничения](docs/modx2-video-embeds-acceptance.md). Краткое руководство Manager RU/EN содержит шестой раздел «Видео и встраивания»; его источник — `_build/user-guide.json`.


# 1.0.8-pl7 — исправления modstore / modstore corrections

RU: Runtime находится в `assets/components/cookieconsentmanager/`, приватный код — в `core/components/cookieconsentmanager/`. Если assets находятся внутри сайта, файл bootstrap.php находит config.core.php относительно своей папки. При переносе сохраните структуру каталогов и обновите пути самого MODX. Если assets вынесены за пределы сайта или изменилась вложенность папок, до открытия сайта посетителям очистите кеш через Manager или откройте CookieConsentManager. Компонент автоматически обновит созданный им файл при наличии прав на запись.

EN: Runtime lives under `assets/components/cookieconsentmanager/`; private code remains under `core/components/cookieconsentmanager/`. When assets are inside the site, bootstrap.php locates config.core.php relative to its own directory. Keep the folder layout and update MODX paths when moving the site. For external assets or a change in directory depth, clear the cache in Manager or open CookieConsentManager before serving visitors. The component automatically updates its generated file if writable.

RU: Обновление переносит JS-файлы из старого services/ без изменения байтов и сохраняет историю SHA-256. Удалённые адаптеры не восстанавливаются. Конфликт разных файлов останавливает перенос без перезаписи. Очистка после успешной сборки удаляет только известные старые файлы с точным совпадением SHA-256; чужие и изменённые файлы сохраняются.

EN: Upgrades move user JS adapters unchanged and retain SHA-256 history. Deleted adapters stay deleted; conflicting destination files stop migration without overwriting either version. After a successful build, cleanup removes only exact known legacy hashes; unknown/changed files remain.

RU: Сборка выполняется установщиком, вручную в Manager и при очистке кеша Manager. Frontend загружает готовый bundle без проверки SHA адаптеров. Ошибка сборки сохраняет прежний bundle и версию. Docker-маршрут удалён; тестовый mock-marketing хранится только в tests/.

EN: Builds remain in installation and authenticated Manager actions (manual rebuild and cache clear). Visitors load the prepared bundle without adapter hashing. Failed builds retain the working bundle/version. Docker-only routing was removed; mock-marketing is confined to tests/.

RU: restore-elements использует шесть фактических элементов transport-пакета, существующие ID, транзакцию и dry-run по умолчанию. Настройки не меняются.

EN: restore-elements uses the six actual transport elements, existing IDs, a transaction and a default dry run. Settings remain unchanged.


## Custom JS: HTML attributes / HTML-атрибуты

Configure Ahrefs Web Analytics entirely in the Manager: **Custom JS → Analytics**,
URL `https://analytics.ahrefs.com/analytics.js`, attribute `data-key` with the
**public site key** from Ahrefs settings. Enable the service and save.
Use **Add attribute** for additional rows. The script preview is text only.

Ahrefs можно подключить целиком в менеджере: **Custom JS → Аналитика**,
URL `https://analytics.ahrefs.com/analytics.js`, атрибут `data-key` со значением
**публичного ключа сайта** из настроек Ahrefs. Включите сервис и сохраните.
Кнопка «Добавить атрибут» добавляет строки; предпросмотр показывает только текст.

```json
{
  "path": "https://analytics.ahrefs.com/analytics.js",
  "attributes": {
    "data-key": "YOUR_AHREFS_KEY",
    "data-domain": "example.com",
    "data-mode": "production"
  }
}
```

`attributes` is optional. Missing and `{}` preserve the old fingerprint. Nonempty
attributes are sorted by name and included in the existing service privacy
fingerprint: adding, editing or removing one invokes the existing category consent
checks. Order changes have no effect. Strict waits for consent; Legacy and
withdrawal keep their existing behavior. Other categories retain their permissions.
The last attribute's removal returns to the original configuration identity.

Only lowercase `^data-[a-z0-9][a-z0-9_-]*$` names are accepted: at most 20 per
service, 64 bytes per name, string values up to 2048 UTF-8 bytes (empty allowed).
Control characters, duplicate names, uppercase spelling, non-string values and
attributes outside `data-*` are rejected by PHP, Manager and public runtime.
The registry still has a 32768-byte limit. URL validation and the prohibition on
duplicate Custom JS paths are unchanged. A shared-runtime URL/attribute conflict
fails explicitly without a second execution; reload after configuration changes.

HTML attribute values are visible to visitors in their browser. **Do not store
private API keys, passwords or server tokens in them.**

Поле `attributes` необязательно; отсутствие и `{}` сохраняют прежний fingerprint.
Добавление, изменение и удаление атрибута запускает существующую проверку повторного
согласия для категории сервиса. Порядок атрибутов ничего не меняет. Ограничения:
до 20 атрибутов, имя до 64 байт в нижнем регистре по шаблону выше, строковое значение
до 2048 байт UTF-8, включая пустую строку. Управляющие символы и дубликаты запрещены.
Весь registry — до 32768 байт. Допускаются только `data-*`; остальные HTML-атрибуты
недоступны. **Значения видны посетителям: приватные API-ключи, пароли и серверные
токены хранить здесь нельзя.** Подробности — во встроенном руководстве RU/EN.
