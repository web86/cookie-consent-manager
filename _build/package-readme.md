# CookieConsentManager

## RU — Инструкции и руководство

Краткая инструкция по настройке CookieConsentManager. Откройте «Компоненты → CookieConsentManager», выберите категории и сервисы, затем нажмите «Сохранить». Посетители выбирают категории, а не отдельные сервисы.

> Важно: в Legacy-режиме сторонние сервисы могут запускаться до согласия посетителя. Включайте его только после проверки требований к конфиденциальности для вашего сайта.

### 1. Два режима работы

Строгий режим (по умолчанию): необязательные сервисы и карты ждут разрешения своей категории. Категории и сервисы включаются на вкладке «Сервисы», а доступные посетителю категории должны быть видимы в настройках cookie.

Legacy-режим: включите «Показывать старую кнопку „Принять“» на вкладке «Настройки». При первом посещении без сохранённого выбора включённые сервисы видимых категорий запускаются до клика. Кнопка «Принять» сохраняет согласие на все видимые категории, «Отклонить» — отказ. Сохранённые отказы, частичный выбор и устаревшее согласие не обходятся.

### 2. Подключение в шаблоне MODX

Добавьте [[!CookieConsentAssets]] один раз в <head>, а [[!CookieConsentBanner]] — один раз перед </body>. Кнопку открытия настроек можно разместить в любом удобном месте страницы:

```html
<head>
    [[!CookieConsentAssets]]
</head>
<body>
    <!-- Содержимое страницы -->
    <button type="button" data-cookie-settings-open>Настройки cookie</button>
    [[!CookieConsentBanner]]
</body>
```

Для старых шаблонов можно оставить один [[!CookieConsent]] вместо двух вызовов. Не используйте оба варианта одновременно. Уберите прямые подключения счётчиков и пикселей, которые обходят CMP.

Runtime находится в `assets/components/cookieconsentmanager3/`, приватный код — в `core/components/cookieconsentmanager3/`. Если assets находятся внутри сайта, файл bootstrap.php находит config.core.php относительно своей папки. При переносе сохраните структуру каталогов и обновите пути самого MODX. Если assets вынесены за пределы сайта или изменилась вложенность папок, до открытия сайта посетителям очистите кеш через Manager или откройте CookieConsentManager. Компонент автоматически обновит созданный им файл при наличии прав на запись.

### 3. Как добавить свой JavaScript

Откройте «Сервисы» → «+ Добавить сервис» → «+ Создать пользовательский сервис». Укажите название, назначение, категорию и путь к .js-файлу, например /assets/js/my-widget.js, или полный HTTPS-адрес. Включите сервис, убедитесь, что категория видима, и сохраните настройки.

CMP сам загрузит файл, когда запуск разрешён выбранным режимом. Не вставляйте для этого же файла отдельный <script> в шаблон. Код и безопасность внешнего источника проверяет разработчик.

### 4. Как запустить собственный код через onAllowed()

Если нужно запускать собственный JavaScript программно, используйте onAllowed('категория', callback). В примере external_content — это категория; замените её на назначенную в настройках. Callback работает и в строгом, и в Legacy-режиме:

```javascript
document.addEventListener('DOMContentLoaded', function () {
    const cmp = window.web86CookieConsent;
    if (!cmp?.onAllowed) return;

    cmp.onAllowed('external_content', async function (stillAllowed) {
        if (!stillAllowed()) return;

        const module = await import('/assets/js/custom-map.js');
        if (!stillAllowed()) return;

        await module.initMap(stillAllowed);
    });
});
```

Метод stillAllowed() проверяет, разрешено ли продолжать работу; проверяйте его и после await. Файл custom-map.js — пример вашего модуля: он не должен сам запускать сторонние запросы при import. Можно указать { service: 'yandex_maps' }, чтобы дополнительно проверить включённый экземпляр с таким ключом и той же категорией (это не отдельное согласие).

### 5. Изменение JS-адаптеров

Адаптер — встроенный JavaScript, который подключает сервис с учётом разрешений посетителя. Путь указан в настройках сервиса рядом с «Исходный код адаптера». Измените этот файл на сервере и очистите кеш MODX в административной панели: CookieConsentManager автоматически обновит общий минифицированный JavaScript-файл.

Для принудительной пересборки откройте «Настройки → Дополнительные настройки → Сборка адаптеров → Пересобрать адаптеры». Здесь видны статус и время успешной сборки. При ошибке остаётся прежний рабочий файл: исправьте код или права записи и повторите. Отдельный JS-файл пользовательского сервиса в общую сборку не входит.

Обновление сохраняет изменённые файлы из services/ и не восстанавливает удалённые вами адаптеры. Если изменён и оригинал пакета, ваш вариант остаётся без автоматического слияния. Дополнительные файлы не включаются в сборку автоматически. При удалении обязательного исходника исправьте код или восстановите файл вручную: прежняя рабочая сборка продолжает обслуживать сайт.

Обновление переносит JS-файлы из старого services/ без изменения байтов и сохраняет историю SHA-256. Удалённые адаптеры не восстанавливаются. Конфликт разных файлов останавливает перенос без перезаписи. Очистка после успешной сборки удаляет только известные старые файлы с точным совпадением SHA-256; чужие и изменённые файлы сохраняются.

### 6. Видео и встраивания

В «Сервисах» включите YouTube, RUTUBE или VK Видео и назначьте видимую необязательную категорию. В Strict видео ждёт её разрешения. В Legacy действует политика режима: первый визит без сохранённого выбора может загрузить видео до клика; сохранённый отказ, частичный выбор и устаревшее согласие не обходятся.

Для карт используйте CookieConsentMap: provider — ключ сервиса в «Сервисах» (по умолчанию google_maps или yandex_maps), src — официальный адрес iframe карты. Для дополнительного экземпляра передайте его ключ в provider; карта ждёт разрешения назначенной категории. Старые вызовы сниппета продолжают работать.

В «Текстах» редактируются общий текст внешнего содержимого, отдельные тексты Google Maps и Яндекс Карт и единая кнопка «Настройки cookie». Шаблон {provider} подставляет название сервиса. Пустой индивидуальный текст карты использует общий. Пользовательские переводы сохраняются.

1. Через CookieConsentVideo. Замените ID своими. Для VK скопируйте значение src из официального «Поделиться → Код для встраивания», включая hash, если он выдан. Обычная ссылка на страницу VK не подходит; OWNER_ID и VIDEO_ID ниже замените числами.

```modx
[[!CookieConsentVideo? &provider=`youtube` &url=`https://youtu.be/M7lc1UVf-VE` &title=`YouTube`]]
[[!CookieConsentVideo? &provider=`rutube` &url=`https://rutube.ru/video/7716bd3e665725c3c008ae7ab4ff02e2/` &title=`RUTUBE`]]
[[!CookieConsentVideo? &provider=`vk_video` &url=`https://vkvideo.ru/video_ext.php?oid=-OWNER_ID&id=VIDEO_ID&hd=2` &title=`VK`]]
[[!CookieConsentMap? &provider=`google_maps` &src=`https://www.google.com/maps/embed?pb=REPLACE_ME` &width=`640` &aspectRatio=`16:9`]]
[[!CookieConsentMap? &provider=`yandex_maps` &src=`https://yandex.ru/map-widget/v1/?um=REPLACE_ME`]]
```

2. Через собственный template с iframe. Укажите ключ включённого сервиса; iframe остаётся инертным до разрешённого запуска. Для RUTUBE/VK замените ключ и iframe официальным кодом сервиса. Безопасность доверенного HTML обеспечивает разработчик.

```html
<div data-cc-embed="youtube">
  <template>
    <iframe src="https://www.youtube-nocookie.com/embed/M7lc1UVf-VE"
      title="YouTube" allowfullscreen></iframe>
  </template>
</div>
```

3. Через onAllowed для собственного плеера. Замените категорию и ключ сервиса на назначенные; модуль company-video.js не должен делать внешние запросы при import. Проверяйте stillAllowed() после await и внутри init перед запросами.

```javascript
document.addEventListener('DOMContentLoaded', function () {
    const cmp = window.web86CookieConsent;
    if (!cmp?.onAllowed) return;
    cmp.onAllowed('external_content', async function (stillAllowed) {
        if (!stillAllowed()) return;
        const module = await import('/assets/js/company-video.js');
        if (!stillAllowed()) return;
        await module.init(stillAllowed);
    }, { service: 'youtube' });
});
```

После AJAX-вставки template вызовите web86CookieConsent.mountEmbeds(root). Кнопка заглушки открывает настройки категории. Локальный poster загружается до выбора; внешний не загружается даже после согласия. aspectRatio задаёт пропорцию (16:9 по умолчанию, возможна 9:16), width — максимальную ширину в пикселях. height не отменяет адаптивную пропорцию. Для template используйте data-cc-poster, data-cc-aspect-ratio и data-cc-width; фиксированные width/height можно оставить на iframe.

### Custom JS: дополнительные HTML-атрибуты

Пример Ahrefs Web Analytics: в «Сервисах» создайте Custom JS, назначьте категорию Analytics («Аналитика»), укажите URL https://analytics.ahrefs.com/analytics.js. Под URL нажмите «Добавить атрибут»: имя data-key, значение — публичный ключ сайта из настроек Ahrefs. Включите сервис и сохраните настройки. Промежуточный JS-файл не нужен. В Strict скрипт ждёт согласия на назначенную категорию; Legacy сохраняет поведение своего режима.

Можно добавлять несколько строк, например data-key, data-domain и data-mode. Редактор доступен при создании и изменении сервиса; строки можно удалять. Предпросмотр script tag показывает только текст и не загружает скрипт.

Разрешены только имена по шаблону ^data-[a-z0-9][a-z0-9_-]*$ в нижнем регистре, не более 20 на сервис и до 64 байт на имя. Значения — только строки до 2048 байт UTF-8, включая пустую строку, без управляющих символов. Дубликаты, заглавные буквы, src, async, defer, type, on*, nonce, integrity, crossorigin, id, class, style и прочие атрибуты вне data-* запрещены. Общий registry ограничен 32768 байтами.

Значения HTML-атрибутов доступны посетителям сайта в браузере. Они не предназначены для хранения приватных API-ключей, паролей или серверных токенов.

Добавление, изменение и удаление атрибута меняет privacy fingerprint сервиса и запускает существующую проверку повторного согласия. Порядок атрибутов ничего не меняет. Отсутствие attributes и пустой объект эквивалентны: неизменённые старые сервисы сохраняют fingerprint и согласия. В рамках существующей модели согласия категория с изменённым сервисом может запросить новый выбор; другие категории не сбрасываются.

Один URL Custom JS нельзя повторять в нескольких сервисах. Если общий runtime уже запросил тот же URL с другим набором атрибутов, он отклоняет конфликт без повторного исполнения. После изменения конфигурации перезагрузите страницу; отзыв согласия действует по прежним правилам и не отменяет уже выполненный JS.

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

### Windows: OPcache и JIT

Известное ограничение: JIT 1235 может вызывать сбои native lifecycle пакетов MODX/xPDO в Windows. Причина не установлена. Оставьте OPcache включённым и JIT выключенным (opcache.jit=disable, opcache.jit_buffer_size=0), перезапустите обслуживающий PHP-процесс и проверьте его фактическую конфигурацию. Компонент не меняет PHP INI автоматически. OSPanel, IIS/FastCGI, PHP ZTS и настоящие UNC shares не входят в существующую Windows acceptance-матрицу.

### Электронная коммерция в Яндекс Метрике

В Manager откройте «Сервисы» → «Яндекс.Метрика», включите «Электронная коммерция (Ecommerce)» и сохраните. По умолчанию флажок снят. Существующий выбор посетителя сохраняется при обновлении. Включение опции у активного счётчика обновляет версию его категории. В строгом режиме счётчик ждёт согласия.

Счётчик использует общий массив window.dataLayer. Существующие записи сохраняются. Если контейнер имеет несовместимый тип, счётчик запускается с обычными параметрами. События товаров, корзины и покупок формирует сайт. Используйте onAllowed() с категорией и ключом сервиса и проверяйте stillAllowed() перед каждой записью, в том числе после асинхронной работы.

Установите transport для вашей версии MODX поверх 1.0.9-pl1 через управление пакетами. Если вы меняли yandex.js, сравните свой адаптер с core/components/cookieconsentmanager3/adapters/services/yandex.js. Перенесите условную подготовку dataLayer и параметр ecommerce в существующий вызов init. Сохраните свои изменения и пересоберите адаптеры в Manager. Проверьте статус сборки перед включением опции.

---

## EN — Instructions and guide

A quick guide to CookieConsentManager. Open Extras → CookieConsentManager, choose categories and services, then click Save. Visitors consent to categories, not individual services.

> Important: in Legacy mode, third-party services may run before visitors give consent. Enable it only after checking the privacy requirements for your website.

### 1. Choose a mode

Strict mode (default): optional services and maps wait for permission for their category. Enable the categories and services you need on Services, and make the relevant categories visible in cookie settings.

Legacy mode: enable Show legacy Accept on Settings. On a first visit with no saved choice, enabled services in visible categories start before a click. Accept records consent for all visible categories; Reject records a refusal. Previously saved refusals, partial choices and outdated consent are not bypassed.

### 2. Add to your MODX template

Place [[!CookieConsentAssets]] once in <head>, and [[!CookieConsentBanner]] once before </body>. You can put the button for reopening preferences anywhere on the page:

```html
<head>
    [[!CookieConsentAssets]]
</head>
<body>
    <!-- Page content -->
    <button type="button" data-cookie-settings-open>Cookie settings</button>
    [[!CookieConsentBanner]]
</body>
```

Existing templates may keep a single [[!CookieConsent]] call instead of the two snippets. Never use both methods together. Remove direct counter and pixel scripts that bypass the CMP.

Runtime lives under `assets/components/cookieconsentmanager3/`; private code remains under `core/components/cookieconsentmanager3/`. When assets are inside the site, bootstrap.php locates config.core.php relative to its own directory. Keep the folder layout and update MODX paths when moving the site. For external assets or a change in directory depth, clear the cache in Manager or open CookieConsentManager before serving visitors. The component automatically updates its generated file if writable.

### 3. Add your own JavaScript

Go to Services → + Add service → + Create custom service. Enter a name, purpose, category and a .js path such as /assets/js/my-widget.js, or a full HTTPS URL. Enable the service, make its category visible and Save.

The CMP loads the file when the selected mode permits it. Do not add a second <script> tag for the same file in your template. A developer is responsible for reviewing custom code and external sources.

### 4. Start custom code with onAllowed()

For code that you start yourself, register onAllowed('category', callback). In the example external_content is a category; replace it with the category you configured. The callback works in both Strict and Legacy modes:

```javascript
document.addEventListener('DOMContentLoaded', function () {
    const cmp = window.web86CookieConsent;
    if (!cmp?.onAllowed) return;

    cmp.onAllowed('external_content', async function (stillAllowed) {
        if (!stillAllowed()) return;

        const module = await import('/assets/js/custom-map.js');
        if (!stillAllowed()) return;

        await module.initMap(stillAllowed);
    });
});
```

stillAllowed() tells your code whether work may continue; check it again after await. custom-map.js is an example of your own module and must not start third-party requests merely from being imported. You may add { service: 'yandex_maps' } to also require an enabled instance with that key in the same category (not separate service consent).

### 5. Edit JS adapters

An adapter is built-in JavaScript that connects a service according to visitor permissions. Find its file path next to Adapter source in the service settings. Edit that file on the server, then clear the MODX cache in Manager: CookieConsentManager automatically updates the shared minified JavaScript file.

To force a rebuild, open Settings → Advanced settings → Adapters build → Rebuild adapters. This block shows the status and successful build time. A failed build keeps the previous working file: fix the code or write permissions and retry. A custom service’s separate JS file is not part of this shared build.

Updates retain edited files in services/ and do not restore adapters you deleted. If the package original also changed, your file is kept without an automatic merge. Extra files are not added to the bundle automatically. If a required input is missing, fix the code or restore the file manually; the previous working bundle continues serving the site.

Upgrades move user JS adapters unchanged and retain SHA-256 history. Deleted adapters stay deleted; conflicting destination files stop migration without overwriting either version. After a successful build, cleanup removes only exact known legacy hashes; unknown/changed files remain.

### 6. Videos and embeds

Enable YouTube, RUTUBE or VK Video in Services and assign a visible optional category. Strict waits for category permission. Legacy follows its mode policy: a first visit with no saved choice may load video before a click; saved refusals, partial choices and outdated consent are not bypassed.

For maps use CookieConsentMap: provider is the service key from Services (google_maps or yandex_maps by default), and src is the official map iframe URL. For an additional instance pass its key as provider; the map waits for its assigned category. Existing snippet calls continue to work.

Texts provides a shared external content message, separate Google Maps and Yandex Maps messages, and one “Cookie settings” button label. The {provider} token inserts the service name. An empty individual map text uses the common message. Custom translations are preserved.

1. Use CookieConsentVideo. Replace the sample IDs. For VK copy the src value from the official Share → Embed code, keeping hash if supplied. A regular VK page URL is not supported; replace OWNER_ID and VIDEO_ID below with numbers.

```modx
[[!CookieConsentVideo? &provider=`youtube` &url=`https://youtu.be/M7lc1UVf-VE` &title=`YouTube`]]
[[!CookieConsentVideo? &provider=`rutube` &url=`https://rutube.ru/video/7716bd3e665725c3c008ae7ab4ff02e2/` &title=`RUTUBE`]]
[[!CookieConsentVideo? &provider=`vk_video` &url=`https://vkvideo.ru/video_ext.php?oid=-OWNER_ID&id=VIDEO_ID&hd=2` &title=`VK`]]
[[!CookieConsentMap? &provider=`google_maps` &src=`https://www.google.com/maps/embed?pb=REPLACE_ME` &width=`640` &aspectRatio=`16:9`]]
[[!CookieConsentMap? &provider=`yandex_maps` &src=`https://yandex.ru/map-widget/v1/?um=REPLACE_ME`]]
```

2. Use your own template with an iframe. Set an enabled service key; the iframe stays inert until its mode permits loading. For RUTUBE/VK replace the key and iframe with the service’s official code. A developer is responsible for trusted HTML security.

```html
<div data-cc-embed="youtube">
  <template>
    <iframe src="https://www.youtube-nocookie.com/embed/M7lc1UVf-VE"
      title="YouTube" allowfullscreen></iframe>
  </template>
</div>
```

3. Use onAllowed for your own player. Use the assigned category and service key; your company-video.js module must not make external requests when imported. Check stillAllowed() after await and inside init before requests.

```javascript
document.addEventListener('DOMContentLoaded', function () {
    const cmp = window.web86CookieConsent;
    if (!cmp?.onAllowed) return;
    cmp.onAllowed('external_content', async function (stillAllowed) {
        if (!stillAllowed()) return;
        const module = await import('/assets/js/company-video.js');
        if (!stillAllowed()) return;
        await module.init(stillAllowed);
    }, { service: 'youtube' });
});
```

After inserting a template via AJAX call web86CookieConsent.mountEmbeds(root). The placeholder button opens category settings. A local poster loads before choice; an external poster is not fetched even after consent. aspectRatio sets the ratio (16:9 by default, also 9:16); width caps the pixel width. height does not override responsive sizing. For templates use data-cc-poster, data-cc-aspect-ratio and data-cc-width; fixed width/height may remain on the iframe.

### Custom JS: additional HTML attributes

Ahrefs Web Analytics example: create a Custom JS service in Services, choose Analytics, and set the script URL to https://analytics.ahrefs.com/analytics.js. Below the URL, click Add attribute: name data-key, value the public site key from Ahrefs settings. Enable the service and save. No intermediate JS file is needed. Strict waits for permission for the assigned category; Legacy keeps its existing mode policy.

Add multiple rows, for example data-key, data-domain and data-mode. The editor is available when creating and editing a service; rows can be removed. The script tag preview displays text only and never loads the script.

Names must match ^data-[a-z0-9][a-z0-9_-]*$ in lowercase, with at most 20 attributes per service and 64 bytes per name. Values must be UTF-8 strings of at most 2048 bytes, including empty strings, without control characters. Duplicates, uppercase names, src, async, defer, type, on*, nonce, integrity, crossorigin, id, class, style and any attributes outside data-* are forbidden. The complete registry is limited to 32768 bytes.

HTML attribute values are visible to site visitors in their browser. They are not intended for private API keys, passwords or server tokens.

Adding, changing or removing an attribute changes the service privacy fingerprint and uses the existing reconsent checks. Attribute order has no effect. Missing attributes and an empty object are equivalent: unchanged existing services retain their fingerprints and consents. Under the existing consent model, the category containing a changed service may need a new choice; other categories are retained.

Do not reuse a Custom JS URL across services. If the shared runtime already requested that URL with different attributes, it rejects the conflict without executing it again. Reload the page after configuration changes; withdrawal follows the existing rules and cannot undo executed JavaScript.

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

### Windows: OPcache and JIT

Known limitation: JIT 1235 can fail in the native MODX/xPDO package lifecycle on Windows. Its root cause is not established. Keep OPcache ON and JIT OFF (opcache.jit=disable, opcache.jit_buffer_size=0), restart the serving PHP process and verify its effective configuration. The component does not change PHP INI automatically. OSPanel, IIS/FastCGI, PHP ZTS and real UNC shares are not covered by the existing Windows acceptance matrix.

### Yandex Metrika Ecommerce

In Manager, open Services → Yandex Metrika, select Ecommerce and save. The checkbox defaults to off. Upgrading retains the visitor’s existing choice. Enabling the option on an active counter updates its category version. In Strict mode the counter waits for consent.

The counter uses the shared window.dataLayer array and preserves queued entries. With an incompatible container, the counter starts with its ordinary options. The site supplies product, cart and purchase events. Use onAllowed() with the service category and key, and check stillAllowed() before every write, including after asynchronous work.

Install the transport for your MODX version over 1.0.9-pl1 using Package Management. If you customized yandex.js, compare your adapter with core/components/cookieconsentmanager3/adapters/services/yandex.js. Merge the conditional dataLayer setup and ecommerce option into your existing init call. Keep your local changes, rebuild adapters in Manager and verify build status before enabling the option.
