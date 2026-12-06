# Yandex Webmaster Queries

> Поисковые запросы из Яндекс.Вебмастера для SEO-анализа

Skill для получения популярных поисковых запросов с метриками:
- Показы, клики, CTR
- Средняя позиция показа
- Сортировка по любой метрике

## Окно данных

API Вебмастера («Мониторинг поисковых запросов») отдаёт **только последние две недели по дням**,
причём правый край отстаёт от сегодняшнего дня примерно на 4 дня. Если запросить месяц, в отчёте
будут данные за две недели — заголовок отчёта и строка «Период» показывают фактическое окно,
а в конце файла и в консоли — предупреждение, если оно уже запрошенного. Периоды старше двух недель
возвращают пустой отчёт с явным предупреждением, а не «запросов нет».

## Установка

### 1. Установите yandex-webmaster-core

```bash
cd /путь/к/проекту
mkdir -p .opencode/skills
cd .opencode/skills
git clone https://github.com/prikotov/yandex-webmaster-core.git
```

### 2. Установите yandex-webmaster-queries

```bash
cd .opencode/skills
git clone https://github.com/prikotov/yandex-webmaster-queries.git
```

### 3. Настройте конфигурацию

Создайте `yandex_webmaster_config.json` в корне проекта (см. [yandex-webmaster-core](https://github.com/prikotov/yandex-webmaster-core)).

## Использование

```bash
php .opencode/skills/yandex-webmaster-queries/queries.php [опции] [дата_от] [дата_до]
```

### Опции

| Опция | Сокращение | Описание | По умолчанию |
|-------|------------|----------|--------------|
| `--site` | | Имя сайта из конфига | default_host |
| `--sort` | `-s` | Поле сортировки: `impressions`, `clicks`, `ctr`, `position` | `impressions` |
| `--order` | `-o` | Направление: `asc`, `desc` | `desc` |
| `--limit` | `-l` | Лимит записей | все |

### Примеры

```bash
# Топ-10 запросов по показам
php .opencode/skills/yandex-webmaster-queries/queries.php -l 10

# Для конкретного сайта
php .opencode/skills/yandex-webmaster-queries/queries.php --site task.ai-aid.pro -l 20

# Запросы с лучшим CTR
php .opencode/skills/yandex-webmaster-queries/queries.php -s ctr -l 15

# Запросы с худшими позициями (для оптимизации)
php .opencode/skills/yandex-webmaster-queries/queries.php -s position -o asc -l 20

# За период (в пределах последних двух недель; фактическое окно — в отчёте)
php .opencode/skills/yandex-webmaster-queries/queries.php -l 10 2025-11-20 2025-12-05
```

## Результат

Отчёты сохраняются в `yandex_webmaster_reports/YYYY-MM-DD/`:
- `yandex_webmaster_queries_YYYY-MM-DD_HH-MM-SS.csv`
- `yandex_webmaster_queries_YYYY-MM-DD_HH-MM-SS.md`

### Поля в отчете

| Поле | Описание |
|------|----------|
| `query` | Поисковый запрос |
| `impressions` | Показы |
| `clicks` | Клики |
| `ctr` | CTR (%) |
| `position` | Средняя позиция показа |

## Как использовать данные

### Сортируйте по разным метрикам

```bash
# Найти запросы, которые часто ищут, но редко кликают
php queries.php -s impressions -o desc -l 20

# Найти запросы с низкими позициями (где можно вырасти)
php queries.php -s position -o asc -l 20

# Найти запросы с хорошим CTR (что работает)
php queries.php -s ctr -o desc -l 20
```

### Что делать с результатами

| Ситуация | Что делать |
|----------|------------|
| Много показов, мало кликов | Улучшите заголовок страницы и описание в поиске |
| Позиция 5-10 | Оптимизируйте страницу — близки к топу |
| Позиция 11-20 с кликами | Есть потенциал роста |
| Позиция 20+ с показами | Создайте новый контент под эти запросы |

## Требования

- PHP 7.4+
- [yandex-webmaster-core](https://github.com/prikotov/yandex-webmaster-core)
