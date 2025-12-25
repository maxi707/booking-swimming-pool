базы данных.  
Приложение разворачивается локально с использованием OpenServer и phpMyAdmin.

 	Требования

Для работы приложения необходимо:

- OpenServer (любой актуальной версии)
- PHP (версия, установленная в OpenServer)
- MySQL / MariaDB
- phpMyAdmin (идёт в составе OpenServer)

Структура проекта

/project
│── app.php # основной файл приложения
│── database.sql # файл базы данных

yaml
Copy code

Установка и запуск

1. Установка OpenServer
1. Скачайте и установите OpenServer с официального сайта.
2. Запустите OpenServer и убедитесь, что серверы Apache и MySQL работают.

 Размещение проекта
1. Скопируйте папку проекта в каталог:
OpenServer/domains/

markdown
Copy code
2. Например:
OpenServer/domains/my-app/

yaml

Импорт базы данных
1. Откройте phpMyAdmin через меню OpenServer.
2. Создайте новую базу данных (например `my_app_db`).
3. Перейдите во вкладку Импорт.
4. Загрузите файл `database.sql`.
5. Выполните импорт.

Настройка подключения к БД
В файле `app.php` укажите параметры подключения к базе данных:

```php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'my_app_db';
<img width="467" height="724" alt="image" src="https://github.com/user-attachments/assets/e04eea46-dc8a-4310-864a-e4d8a7642398" />
