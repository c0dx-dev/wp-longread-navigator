# c0dx: WP Longread Navigator

**c0dx: WP Longread Navigator** — плагин WordPress для управляемой навигации по длинным статьям, лонгридам, инструкциям, кейсам и другим объёмным материалам.

Текущая версия плагина: **1.0.1**.

Плагин **не собирает автоматически все заголовки `h2/h3/h4`**. Панель строится только по элементам, которые автор явно отметил через HTML, Gutenberg, TinyMCE или шорткод. Это сохраняет структуру навигации под контролем редактора.

## Возможности

- Ручные точки навигации через `class="c0dx-wln-point"`.
- Короткие подписи через `data-nav-title`.
- Стабильные якорные ID с латинизацией и суффиксами для дублей.
- Интеграция со стандартным блоком Heading в Gutenberg.
- Кнопка TinyMCE для Classic Editor.
- Шорткоды для навигационных точек и ручного вывода панели.
- Режимы источника PHP, JS и Auto.
- Desktop- и mobile-режимы отображения.
- Подсветка активного раздела и плавная прокрутка.
- Отступ для фиксированной шапки.
- Настройки и диагностика для отдельных записей.
- Без jQuery, Composer, npm-пакетов и внешних сервисов.
- Без собственных таблиц базы данных.

## Совместимость

- WordPress 6.0+
- PHP 7.4+
- MySQL по требованиям установленного WordPress
- Vanilla JavaScript

## Установка

1. Скопируйте папку `c0dx-wp-longread-navigator` в `/wp-content/plugins/` или установите подготовленный релизный ZIP.
2. Активируйте **c0dx: WP Longread Navigator**.
3. Откройте **Настройки → c0dx Longread Nav**.
4. Настройте типы записей, источник, режим вывода и внешний вид.
5. Включите навигацию в метабоксе нужной записи или страницы.
6. Отметьте необходимые точки навигации.

## Базовая разметка

```html
<h2 id="geo-aeo-basics" class="c0dx-wln-point" data-nav-title="Что такое GEO/AEO">
  Что такое GEO/AEO и чем оно отличается от обычного SEO
</h2>
```

Если `id` не указан, плагин создаёт его автоматически:

```html
<h2 class="c0dx-wln-point">Что такое GEO/AEO</h2>
```

```html
<h2 class="c0dx-wln-point" id="c0dx-wln-chto-takoe-geo-aeo">Что такое GEO/AEO</h2>
```

При повторении одинакового базового slug добавляются суффиксы `-2`, `-3` и далее, чтобы ссылки панели совпадали с фактически выведенными якорями.

## Шорткоды

Навигационная точка:

```text
[c0dx_wln_point id="geo-aeo-basics" title="Что такое GEO/AEO" level="1" tag="h2"]Что такое GEO/AEO и чем оно отличается от SEO[/c0dx_wln_point]
```

Ручной вывод панели:

```text
[c0dx_wln_nav]
```

```text
[c0dx_wln_nav post_id="123" title="Навигация" mode="manual" context="desktop"]
```

## Режимы источника

- **PHP** анализирует сохранённый контент до вывода страницы.
- **JS** собирает `.c0dx-wln-point` из готового DOM и полезен для визуальных конструкторов.
- **Auto** сначала использует PHP и при необходимости разрешает JavaScript-fallback.

## Документация

Полная документация находится в:

- [Русская документация](c0dx-wp-longread-navigator/docs/README-RU.md)
- [English documentation](c0dx-wp-longread-navigator/docs/README-EN.md)

## Структура репозитория

```text
README.md
README.ru.md
LICENSE
CHANGELOG.md
.gitignore
c0dx-wp-longread-navigator/
  c0dx-wp-longread-navigator.php
  readme.txt
  assets/
  docs/
```

Установочные ZIP-архивы должны публиковаться как файлы GitHub Releases и не хранятся в дереве исходного кода.

## Лицензия

MIT. См. [LICENSE](LICENSE).
