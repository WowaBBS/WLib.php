# WLib.php

**WLib — библиотека на чистом PHP без внешних зависимостей.** Внутри: свой
загрузчик классов, протокол объектов, слой БД, файловая система, потоки,
HTTP/WebDAV, шаблонизатор, XML, кодировки, регэкспы, логи, отладка и
мини-фреймворк тестов.

## Три козыря

### 1. Проверка логов как часть теста

Ожидаемый лог собирается тем же форматтером, что и реальный. В него можно
встраивать регулярные выражения; проверка ловит и лишний, и пропущенный лог.

```php
Use \WLib\UnitTest\Assert;
Use \WLib\Log\Logger;

$Log=Assert::ExpectLog('Warning', [
  ['Warning', 'Загружено ', Assert::LogRegExp('/\d+/'), ' файлов'],
]);
Logger::Warning('Загружено ', 12, ' файлов');
$Failed=$Log->Done(); // False — ожидания совпали
```

[Подробнее о `ExpectLog` →](Docs/Knowledge/Logging/ExpectLog.md)

### 2. Контексты без глобальных синглтонов

Логгер, загрузчик и утверждения живут в текущем `ThreadVars`. Временная
область создаётся одной строкой и не оставляет изменений после себя.

```php
Use \WLib\System\T_ThreadVars As ThreadVars;

$Scope=ThreadVars::Push('import');
ThreadVars::Set('mode', 'dry-run');
echo ThreadVars::Get('mode'); // dry-run
ThreadVars::Pop($Scope);
// здесь снова действует внешний контекст
```

[Подробнее о `ThreadVars` →](Docs/Knowledge/ThreadVars/Model.md)

### 3. Утверждения без состояния в тесте

Статический фасад `Assert::*` не требует `$this` и одинаково работает в
тест-кейсах и обычных скриптах. Результат привычный: `True` — провал.

```php
Use \WLib\UnitTest\Assert;

Assert::Same($Expected, $Actual, 'декодированный payload');
Assert::True($Ready, 'декодер готов');
```

[Подробнее о фасаде `Assert` →](Docs/Knowledge/Assertions/Facade.md)

---

## Требования и запуск

PHP 8.4+ с `short_open_tag=On`. Все тесты:

```bash
cd Src/WLib
php TestAll.php8
```

---

## Карта возможностей

Этот файл — **главная карта**. Не читайте всю базу подряд: выберите нужную
возможность и откройте только её страницу.

### Контексты и `ThreadVars`

- [Понять модель контекстов: дерево, lookup, кеш, override, `Init`](Docs/Knowledge/ThreadVars/Model.md)
- [Временно подменить значение и восстановить состояние](Docs/Knowledge/ThreadVars/Temporary_State.md)
- [Создать временную область: `Push/Pop`, `DeInit`, аномалии](Docs/Knowledge/ThreadVars/Scopes.md)
- [Изолировать состояние фибера](Docs/Knowledge/ThreadVars/Fibers.md)

### Логи

- [Понять, какой логгер используется: контекстный и базовый `_GetLogger()`](Docs/Knowledge/Logging/Logger.md)
- [Проверить список логов в тесте: `Assert::ExpectLog`](Docs/Knowledge/Logging/ExpectLog.md)
- [Понять жизненный цикл, вложенность, деструктор и отчёт о провале](Docs/Knowledge/Logging/Lifecycle.md)
- [Проверить логи без тесткейса, в CLI-скрипте](Docs/Knowledge/Logging/Standalone.md)
- [Использовать `RegExp` и `Assert::LogRegExp` в ожиданиях](Docs/Knowledge/Logging/RegExp.md)
- [Разобраться в `C_Recorder`, рендере и сопоставлении](Docs/Knowledge/Logging/Recorder.md)

### Утверждения и тесты

- [Писать проверки через `Assert::*`; контекст `C_Assert` и отчёт](Docs/Knowledge/Assertions/Facade.md)
- [Перевести старый тест с `$this->Assert*`; совместимость и выравнивание](Docs/Knowledge/Assertions/Migration.md)

### Архитектура и история

- [Зачем так спроектировано: архитектурные преимущества](Docs/Knowledge/Architecture_Advantages.md)
- [Правила и инварианты для ИИ](Docs/Knowledge/AI_Rules.md)
- [Что сделано, как проверено и какие есть ограничения](Docs/Knowledge/Work_Log.md)

---

## Как пользоваться базой

### Человеку

1. Найдите задачу в списке выше.
2. Откройте страницу по ссылке; на ней сначала — результат и пример.
3. История решения и результаты проверок — в
   [журнале работ](Docs/Knowledge/Work_Log.md); для обычной работы он не нужен.

### ИИ-агенту

- Начни с этой карты; не загружай все страницы базы знаний.
- Открывай только страницу, соответствующую задаче, и при необходимости —
  связанные страницы по ссылкам в конце.
- Обязательные для изменений правила и инварианты — в
  [AI_Rules.md](Docs/Knowledge/AI_Rules.md).
- История и обоснования — в [Architecture_Advantages.md](Docs/Knowledge/Architecture_Advantages.md)
  и [Work_Log.md](Docs/Knowledge/Work_Log.md); читай их только при
  необходимости.
- Страницы используют относительные ссылки, работающие на GitHub.

---

## Другие документы

- [Docs/Architecture.md](Docs/Architecture.md) — устройство подсистем.
- [Docs/Coding_Rules.md](Docs/Coding_Rules.md) — правила кода и стиля.
- [Docs/Table_Alignment.md](Docs/Table_Alignment.md) — табличное выравнивание.
- [Docs/Legacy_Lineage.md](Docs/Legacy_Lineage.md) — происхождение подсистем.
- [Docs/EventLoop.md](Docs/EventLoop.md) — цикл событий.
- [AGENTS.md](AGENTS.md) — краткая инструкция для ИИ-агентов по работе с WLib.
