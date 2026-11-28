Android-приложение «Реестр AQNIET» (Trusted Web Activity): открывает https://new.zdravunion.kz/ в Chrome без адресной строки.
Пакет: kz.zdravunion.reestr. Сборка: положите keystore.properties (storeFile, storePassword, keyAlias, keyPassword) и выполните
  ANDROID_HOME=<путь к SDK> gradle assembleRelease bundleRelease
Результат: app/build/outputs/apk/release/app-release.apk и app/build/outputs/bundle/release/app-release.aab.
Ключ подписи и пароль в репозиторий не добавляются: храните их отдельно. Без того же ключа обновить приложение нельзя.
Файл assetlinks.json должен открываться по https://new.zdravunion.kz/.well-known/assetlinks.json (плагин отдаёт его сам, версия 2.39.1+).
