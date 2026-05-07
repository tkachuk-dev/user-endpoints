# Genesis REST API

REST API для управління користувачами на базі Symfony 8. Приймає та віддає дані у форматі JSON, підтримує асинхронну обробку запитів та геолокацію за IP.

## Стек

| Компонент | Технологія |
|---|---|
| Framework | Symfony 8.0 |
| Database | PostgreSQL 16 |
| Queue | Redis + Symfony Messenger |
| Web server | Nginx |
| Runtime | PHP 8.4 |

## Вимоги

- Docker + Docker Compose

## Запуск

```bash
# Клонувати та перейти в директорію
git clone <repo-url> && cd genesis

# Налаштувати змінні середовища
cp .env.example .env
# Відредагувати .env: виставити APP_SECRET, POSTGRES_PASSWORD

# Запустити контейнери
make docker-up-build

# Створити БД та виконати міграції
make db-create
make db-migrate
```

API доступне за адресою: `http://localhost`

## API

### POST /user — створити користувача

```bash
curl -X POST http://localhost/user \
  -H 'Content-Type: application/json' \
  -d '{
    "firstName": "Іван",
    "lastName": "Франко",
    "phoneNumbers": ["+380971234567", "+380631234567"]
  }'
```

**Відповідь `202 Accepted`** — запис створюється асинхронно через чергу.

**Валідація:**
- `firstName`, `lastName` — обов'язкові, до 255 символів
- `phoneNumbers` — масив від 1 до 10 унікальних номерів у форматі E.164 (`+380971234567`)

**Коди відповідей:**
- `202` — прийнято в обробку
- `422` — помилка валідації
- `503` — черга недоступна

---

### GET /user — список користувачів

```bash
curl 'http://localhost/user?sortBy=lastName&direction=asc&page=1&limit=20'
```

**Query параметри:**

| Параметр | Тип | За замовчуванням | Допустимі значення |
|---|---|---|---|
| `sortBy` | string | `id` | `id`, `firstName`, `lastName`, `country`, `createdAt` |
| `direction` | string | `asc` | `asc`, `desc` |
| `page` | integer | `1` | ≥ 1 |
| `limit` | integer | `20` | 1–100 |

**Відповідь `200 OK`:**
```json
{
  "data": [
    {
      "id": 1,
      "firstName": "Іван",
      "lastName": "Франко",
      "ipAddress": "93.184.216.34",
      "country": "Ukraine",
      "phoneNumbers": ["+380971234567"],
      "createdAt": "2026-05-08T12:00:00+00:00"
    }
  ],
  "meta": {
    "total": 42,
    "page": 1,
    "limit": 20,
    "pages": 3
  }
}
```

**Коди відповідей:**
- `200` — успішно
- `422` — невалідні query параметри

## Архітектура

```
POST /user
    │
    ▼
Controller ──dispatch──► CreateUserMessage (async)
                                │
                    ┌───────────▼───────────┐
                    │  CreateUserHandler     │
                    │  • persist User to DB  │
                    │  • invalidate cache    │
                    │  • dispatch GeolocateMsg│
                    └───────────────────────┘
                                │
                    ┌───────────▼───────────┐
                    │  GeolocateUserHandler  │
                    │  • call iplocate.io    │
                    │  • save country to DB  │
                    └───────────────────────┘

GET /user
    │
    ▼
Controller ──► UserQueryService ──► Cache (60s TTL, tag: users_list)
                                        │ MISS
                                        ▼
                                   UserRepository
```

**Ключові рішення:**
- Запис до БД через Symfony Messenger — не блокує HTTP-відповідь при високому навантаженні
- Геолокація через [iplocate.io](https://www.iplocate.io) виконується окремим async message
- GET кешується з тегами — миттєво інвалідується після кожного нового запису

## Команди

```bash
make docker-up          # запустити контейнери
make docker-down        # зупинити контейнери
make db-migrate         # виконати міграції
make db-diff            # згенерувати міграцію з entity змін
make test               # запустити всі тести (з підготовкою test DB)
make test-unit          # тільки unit тести
make test-functional    # тільки функціональні тести
make cs-fix             # виправити стиль коду
make openapi-export     # регенерувати openapi.yaml
make worker-logs        # логи Messenger worker-а
make console c="..."    # виконати Symfony console команду
```

## Тести

```bash
make test
# OK (44 tests, 81 assertions)
```

Покриття:
- **Unit:** MessageHandlers, Services, EventSubscriber, Enum
- **Functional:** всі HTTP endpoints з валідацією параметрів

## OpenAPI

Документація доступна за адресою `http://localhost/api/doc` (Swagger UI).

Або у файлі [`openapi.yaml`](openapi.yaml).

Регенерація після змін анотацій:
```bash
make openapi-export
```