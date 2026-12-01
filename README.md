# CompanyInfo

HTTP API, которое по ИНН или ОГРН отдаёт данные о компании или ИП и её бухгалтерскую отчётность. Данные берутся из API [Checko](https://checko.ru). Доступ к эндпоинтам по токену, пользователи и токены хранятся в SQLite.

## Требования

- PHP 8.5 с расширениями curl, pdo и pdo_sqlite
- Composer
- API-ключ Checko

## Установка и запуск

```bash
composer install
cp .env.example .env
```

В `.env` нужно указать ключ Checko:

```
CHECKO_API_KEY=ваш_ключ
DB_PATH=var/database.sqlite
TOKEN_TTL=86400
```

`DB_PATH` это путь к файлу базы (относительно корня проекта), `TOKEN_TTL` это время жизни токена в секундах. База и таблицы создаются сами при первом запросе.

Запуск встроенным сервером PHP:

```bash
php -S localhost:8000 -t public
```

Swagger UI доступен по адресу http://localhost:8000/docs/, спецификация лежит в `public/openapi.yaml`.

## Эндпоинты

| Метод | Путь | Что делает |
|---|---|---|
| POST | `/auth/register` | регистрация по email и паролю (от 8 символов) |
| POST | `/auth/login` | выдаёт Bearer-токен |
| GET | `/companies/{inn или ogrn}` | название, ИНН, ОГРН, статус, юридический адрес |
| GET | `/finances/{inn или ogrn}` | отчётность по годам и ссылки на отчёты в bo.nalog.ru |

Что передано, ИНН или ОГРН, определяется по длине: 10 или 12 цифр это ИНН, 13 или 15 это ОГРН. 12 и 15 цифр означают ИП. Контрольные цифры проверяются до запроса в Checko.

Пример:

```bash
curl -X POST localhost:8000/auth/register \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "password": "password123"}'

curl -X POST localhost:8000/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "password": "password123"}'
# {"token": "...", "tokenType": "Bearer", "expiresAt": "..."}

curl localhost:8000/companies/7707083893 \
  -H "Authorization: Bearer <token>"
```

Ответ:

```json
{
  "name": "...",
  "inn": "7707083893",
  "ogrn": "...",
  "status": "...",
  "legalAddress": "..."
}
```

Ошибки возвращаются в виде `{"error": "..."}`: 400 при неверном ИНН/ОГРН, 401 без токена, 404 если компания не найдена, 502 если Checko недоступен.

## Тесты и проверки

```bash
composer test      # PHPUnit
composer stan      # PHPStan, уровень 6
composer cs        # проверка стиля (php-cs-fixer)
```

## Структура

```
config/      сборка зависимостей и маршруты
database/    схема SQLite
public/      точка входа, openapi.yaml и Swagger UI
src/
  Domain/          ИНН, ОГРН и разбор идентификатора
  Application/     сервисы, DTO и интерфейсы (провайдер данных, репозитории)
  Infrastructure/  клиент Checko, HTTP через curl, SQLite, загрузка .env
  Presentation/    контроллеры, Request, Response, Router
tests/Unit/  тесты по тем же слоям
```

Слой Application ничего не знает про Checko: он работает через `CompanyProviderInterface`, а `CheckoProvider` из Infrastructure его реализует.
