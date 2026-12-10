# Yandex Metrika Ecommerce regression

Run the registry and adapter checks from the branch root with `node tests/modstore/local.mjs`. The adapter test records the counter call and loader URL in memory.

For the native upgrade test, provision a fresh disposable Modstore case as described in [the native fixture instructions](../button-translations/README.md). Use a pristine 1.0.9-pl1 transport and the verified candidate for the same MODX platform. Pass paths visible inside the container.

```sh
node tests/yandex-ecommerce/upgrade.mjs CASE_DIR PREVIOUS_ZIP CANDIDATE_ZIP
```

The test installs the previous package, grants consent, customizes the site's Yandex adapter and upgrades. It checks stored settings, audit records, package and local hashes, then exercises the documented adapter merge. The real Manager enables Ecommerce and the public page checks category invalidation, one permitted counter start and revocation. Chromium intercepts external requests.
