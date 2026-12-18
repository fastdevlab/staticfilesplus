# staticfilesplus
Automatic static element creation for MODX 3. Saves chunks, snippets, and templates to files preserving category structure. (Автоматическое создание статических элементов для MODX 3. Сохраняет чанки, сниппеты и шаблоны в файлы с сохранением структуры категорий)

## 1.0.1 (MODX 3, PHP 8+)

В разделе «Дополнения → StaticFilesPlus» sudo-пользователь может перевести
существующие чанки, шаблоны, сниппеты и плагины в статические. Сначала сделайте
бэкап базы и файлов и проверьте на тестовой копии. Существующие статические
элементы и файлы не перезаписываются, плагин StaticFilesPlus пропускается.
Ошибки выводятся на странице; при `save_uncertain` проверьте элемент и файл
вручную. Автоматического отката нет. После проверки очистите кеш MODX.

Используются абсолютные пути и медиаисточник «Нет». Расположение берётся из
`pdotools_elements_path` или по умолчанию `core/elements/`. Если путь находится
внутри общедоступного каталога, необходимо отдельно запретить HTTP-доступ к
PHP-файлам. Предпочтителен путь за пределами web root.

Страница обрабатывает до 1000 успешных преобразований за запрос. Конфликты
нужно устранить вручную. Для больших сайтов время выполнения PHP может быть
недостаточным — запускайте по отдельным типам и повторяйте. Одновременное
редактирование элементов во время переноса не поддерживается.

### Проверка и сборка

`php tests/bulk_test.php` и `php tests/installer_test.php` — изолированные
тесты с заглушками, не заменяющие проверку в установленном MODX. Для сборки
нужен установленный MODX 3 с доступом к базе. Поместите исходники внутрь
корня MODX и запустите `php _build/build.transport.php` — скрипт найдёт
`core/config/config.inc.php` в родительских каталогах. Для нестандартного
расположения ядра задайте переменную окружения `MODX_CORE_PATH` или определите
одноимённую константу в необязательном `_build/build.config.php` (с завершающим
слешем). Исходный архив сам по себе не является transport-пакетом.

The manager bulk tool is available to sudo users under Extras → StaticFilesPlus.
Back up and test on staging first. Static elements and existing files are
never overwritten. Source None and absolute paths are used; protect PHP files
from direct HTTP access. There is no automatic rollback. Clear MODX cache after
checking the result. See the package readme for further details.
