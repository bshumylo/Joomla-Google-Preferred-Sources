# Google Preferred Sources (плагін контенту Joomla!)

[English](README.md)

[![Release](https://img.shields.io/github/v/release/bshumylo/Joomla-Google-Preferred-Sources)](https://github.com/bshumylo/Joomla-Google-Preferred-Sources/releases/latest)
![Joomla](https://img.shields.io/badge/Joomla-5.x%20|%206.x-blue)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green)](LICENSE)

Нативний контент-плагін Joomla! 5 / 6, який додає до матеріалів офіційну кнопку **Google «Preferred sources»** («Обрані джерела»). Кнопка веде читачів до [інструменту налаштування джерел Google](https://www.google.com/preferences/source) з уже підставленим доменом вашого сайту, щоб вони могли позначити його як обране джерело в Пошуку Google (Top Stories, AI Mode, AI Overviews).

Документація Google: [Preferred sources — Google Search Central](https://developers.google.com/search/docs/appearance/preferred-sources)

## Можливості

- Вбудовані офіційні зображення кнопки для 17 мов (світлий і темний стилі, retina-варіанти `@2x`); мова обирається автоматично за мовою сторінки з запасним варіантом англійською.
- Автоматичний світлий/темний бейдж за темою відвідувача (`prefers-color-scheme`) або примусовий світлий/темний стиль.
- Автоматичне розміщення: після заголовка, перед текстом або після тексту матеріалу — плюс ручне розміщення шорткодом `{preferredsource}` у будь-якому місці тексту.
- Налаштування ширини (80–676 px), вирівнювання (ліворуч / по центру / праворуч), зовнішнього відступу, додаткового CSS-класу та домену.
- Опційний показ у блозі категорії, вибраних матеріалах та архіві.
- Без зовнішніх залежностей і запитів під час роботи — суто нативний плагін Joomla (DI service provider, події `SubscriberInterface`, шаблон з можливістю override).
- Переклади `en-GB` та `uk-UA` в комплекті.

## Вимоги

- Joomla! 5.x або 6.x
- PHP 8.1 або новіша версія

## Встановлення

1. Завантажте останній `plg_content_preferredsources-x.y.z.zip` зі сторінки [Releases](../../releases).
2. В адмінці Joomla: **System → Install → Extensions**, завантажте zip.
3. **System → Manage → Plugins**, знайдіть **Контент - Google Preferred Sources**, увімкніть і налаштуйте.

## Оновлення

Joomla пропонує нові версії в **System → Update → Extensions** через сервер оновлень ([`update.xml`](https://github.com/bshumylo/Joomla-Google-Preferred-Sources/blob/main/update.xml)). Примітки до випуску доступні за кнопкою журналу змін біля номера версії в **System → Manage → Extensions** ([`changelog.xml`](https://github.com/bshumylo/Joomla-Google-Preferred-Sources/blob/main/changelog.xml)).

## Налаштування

Усі параметри — у налаштуваннях плагіна (**System → Manage → Plugins → Контент - Google Preferred Sources**):

| Параметр | Типово | Опис |
| --- | --- | --- |
| Домен сайту | *(порожньо)* | Домен для інструменту Google. Порожньо = поточний домен сайту. |
| Автоматична позиція | Після тексту | Після заголовка / перед текстом / після тексту / лише шорткод. |
| Показувати в блозі та вибраному | Ні | Також показувати кнопку в списках (блог категорії, вибране, архів). |
| Мова кнопки | Автоматично | За мовою сторінки або фіксована (17 мов). |
| Стиль кнопки | Автоматично | За темною/світлою темою відвідувача, або примусово світла / темна. |
| Ширина кнопки (px) | 240 | 80–676 px (рідний розмір — 338 px). |
| Зовнішній відступ | *(порожньо)* | CSS margin навколо кнопки, напр. `24px 0`. |
| Вирівнювання | Ліворуч | Ліворуч / по центру / праворуч. |
| Відкривати в новій вкладці | Так | Додає `target="_blank" rel="noopener noreferrer"`. |
| Додатковий CSS-клас | *(порожньо)* | Додаткові класи для обгортки кнопки. |

### Шорткод

Редактор блогу може вставити кнопку в будь-яке місце тексту матеріалу:

```
{preferredsource}
{preferredsource width=200 align=center style=dark lang=uk margin="24px 0"}
```

Атрибути: `width` (або `size`), `align` (`left|center|right`), `style` (`auto|light|dark`), `lang` (код мови кнопки), `margin` (CSS margin; значення з пробілами беріть у лапки). Якщо в матеріалі є шорткод, автоматична вставка для цього матеріалу вимикається (щоб не було дублю).

### Override шаблону

Розмітку кнопки можна змінити на рівні шаблону сайту, скопіювавши `tmpl/default.php` у:

```
templates/<ваш-шаблон>/html/plg_content_preferredsources/default.php
```

## Про доступність функції

В інструменті налаштування джерел Google з'являються лише сайти рівня домену або субдомену. Перевірте наявність свого сайту, ввівши його в [пошук інструмента](https://www.google.com/preferences/source). Сама по собі кнопка не гарантує появи сайту в інструменті — див. документацію Google.

## Примітка щодо торгових марок і зображень

Зображення в `media/badges/` надані Google для промотування функції «Preferred sources» і є власністю Google LLC. Вони **не** підпадають під GPL-ліцензію цього проєкту. «Google» і логотип Google — торгові марки Google LLC. Проєкт не афілійований з Google і не схвалений нею.

## Розробка

- `tests/standalone_logic_test.php` — автономні тести логіки без Joomla: `php tests/standalone_logic_test.php`
- `tests/docker/` — Docker Compose-стенд (Joomla + MariaDB) для наскрізної перевірки; див. `tests/docker/README.md`.
- `bash build/build.sh` (або `build/build.ps1` у Windows) збирає інсталяційний zip у `dist/`.

Випуски автоматизовано: коли нова `<version>` потрапляє в `main` (разом з оновленими `update.xml` і `changelog.xml`), CI сам створює тег `vX.Y.Z` і GitHub-реліз із zip. Можна також надіслати відповідний тег `vX.Y.Z`.

## Історія змін

Див. [CHANGELOG.md](CHANGELOG.md).

## Автор

**Bohdan Shumylo** — [github.com/bshumylo](https://github.com/bshumylo)

## Ліцензія

GNU General Public License v2.0 або новіша — див. [LICENSE](LICENSE).

© 2026 Bohdan Shumylo
