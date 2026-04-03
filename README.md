Маленький бесплатный модификатор автоматически создаёт артикул (поле model) для каждого нового товара в формате: MMM-NNNNNN

где:
MMM - ID производителя, дополненный ведущими нулями до 3 символов (если производитель не задан, то 000)
NNNNNN - ID товара, дополненный нулями до 6 символов

Модель формируется сразу после ручного добавления товара в админке. При редактировании товара модель автоматически не меняется, поле model больше не является обязательным для заполнения.

Работает практически во всех сборках OpenCart и ocStore, не требует настройки, возможно будет несовместим с модулями редактирования товаров.
После установки через админку очистите кэш модификаций. 

Запуск по cron для заполнения пустых model

Скрипт заполняет только пустые значения model (`NULL` или пустая строка), существующие непустые значения не меняет.

Формат тот же: MMM-NNNNNN

1. Скопируйте live_automodel_cron.php в корень магазина (рядом с config.php).
2. Укажите ключ прямо в файле live_automodel_cron.php в переменной `$embeddedCronKey`.

Проверка без изменений (dry-run):

php /site/live_automodel_cron.php --dry-run --key="ВАШ_КЛЮЧ"

Реальный запуск:

php /site/live_automodel_cron.php --key="ВАШ_КЛЮЧ"

Запуск по HTTP (если нужен):

https://site.ru/live_automodel_cron.php?key=ВАШ_КЛЮЧ

Пример cron (каждые 15 минут):

*/15 * * * * /usr/bin/php /site/live_automodel_cron.php --key="ВАШ_КЛЮЧ" >> /var/log/live_automodel_cron.log 2>&1

https://liveopencart.ru/opencart-moduli-shablony/moduli/adminka/avtogeneratsiya-modeli-tovara-pri-sozdanii
