Android-приложение «Реестр AQNIET» (Trusted Web Activity): открывает https://new.zdravunion.kz/ в Chrome без адресной строки.
Пакет: kz.zdravunion.reestr. Сборка: положите keystore.properties (storeFile, storePassword, keyAlias, keyPassword) и выполните
  ANDROID_HOME=<путь к SDK> gradle assembleRelease bundleRelease
Результат: app/build/outputs/apk/release/app-release.apk и app/build/outputs/bundle/release/app-release.aab.
Ключ подписи и пароль в репозиторий не добавляются: храните их отдельно. Без того же ключа обновить приложение нельзя.
Файл assetlinks.json должен открываться по https://new.zdravunion.kz/.well-known/assetlinks.json (плагин отдаёт его сам, версия 2.39.1+).

Версия 1.4:
- Push-уведомления с сайта приходят как уведомления приложения (со значком колокольчика). На Android 13+ приложение
  само спросит разрешение, когда участник нажмёт «Включить» в окне на сайте.
- Приложение открывает сайт с меткой ?zau_app=1: сайт понимает, что открыт из приложения (используется для уведомлений).
Ключ подписи должен быть тот же, что у версии 1.3, иначе обновление поверх не установится.
