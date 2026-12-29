# Журнал работ: контексты, логи, утверждения

**Коротко для ИИ.** Это хронология и результаты проверок по трём коммитам:
`2868c57` (ThreadVars), `22e1474` (лог-ассерты), `b6047b2` (перевод тестов
на `Assert::*`). Здесь же зафиксированы решения, ограничения и известные
старые проблемы выравнивания, чтобы не приписывать их новым правкам.

---

## 1. Коммиты

| Коммит | Сообщение | Объём | Суть |
|---|---|---|---|
| `2868c57` | `System: Add ThreadVars context structure` | 6 файлов, +635/−28 | `T_ThreadVars`; интеграция в загрузчик, логгер, `C_Assert`, `T_RunState`; тесты |
| `22e1474` | `UnitTest: Add log expectation assertions` | 14 файлов, +643/−5 | `Assert::ExpectLog`, `LogRegExp`, `T_Expect`, `C_Recorder`, `C_Format`, `T_RegExp`; `SaveValue/RestoreValue`; разделение контекстного/базового логгера; тесты |
| `b6047b2` | `UnitTest: Use static Assert facade in tests` | 18 файлов, +242/−210 | массовая замена `$this->Assert*` на `Assert::*`; импорты; восстановление выравнивания |

Ветка: `WLib.php`, запушена в `origin/WLib.php`.

---

## 2. Что сделано по слоям

### 2.1. ThreadVars

- Добавлен `Src/WLib/System/ThreadVars.phpt`:
  - дерево `Cache`/`Overrides`/`Children`;
  - `Root`, `Current`, `Fiber_Id`, `Fiber_Enter/_Leave`;
  - `Push/Pop/CreateChild`;
  - lookup с кешированием, `SetValue` с распространением, `Init` с
    сохранением default в корне;
  - `SaveValue/RestoreValue` для временных override'ов;
  - `DeInit`, слабые ссылки на детей, диагностика дерева.
- `C_Loader::Get()`, `Logger::Get()`, `C_Assert::Get()` переведены на
  разрешение через `ThreadVars`.
- `T_RunState` теперь создаёт `ThreadVars::Push('Test')`, а в деструкторе
  восстанавливает контекст/репортёр и делает `Pop()`.
- Добавлен `Src/WLib/System/ThreadVars.Test.php` с тестами lookup, кеша,
  propagation, override-барьеров, ленивых значений, фиберов, слабых детей,
  путей/дерева, `DeInit`, аномалий `Pop` и статических геттеров.

### 2.2. Логгер

- `Logger::Get()` — контекстный логгер через `ThreadVars`;
  `Logger::_Get()` — базовый логгер загрузчика.
- `C_Loader::GetLogger()` возвращает `Logger::Get()`.
- Введён `C_Loader::_GetLogger()` — базовый логгер без override'ов.
- Объектный `GetLogger()` (`C_Object_Base`) и `$Loader->Log()`,
  `$this->Log()` используют контекстный логгер.
- Отчёт UnitTest (`T_RunState`, `C_UnitTest_Context::AddReport()`) использует
  именно `_GetLogger()`, чтобы не перехватывать собственные строки отчёта.

### 2.3. Проверка логов

Добавлены:

- `WLib\UnitTest\Log\T_Expect` (`Expect.phpt`);
- `WLib\UnitTest\Log\C_Recorder` (`Recorder.phpc`);
- `WLib\UnitTest\Log\C_Format` (`Format.phpc`);
- `WLib\UnitTest\Log\T_RegExp` (`RegExp.phpt`).

Публичный API:

```php
Assert::ExpectLog($MinLevel='Warning', $Expected=[], $Message='')
Assert::LogRegExp($Pattern)
$Log->Add(...)
$Log->Done()
```

Реализовано:

- перехват через временный override логгера в текущей структуре `ThreadVars`
  (без `Push()`);
- `SaveValue/RestoreValue` для возврата прежнего логгера и состояния кеша;
- полный упорядоченный список ожиданий;
- строки, массивы `[Level, ...parts]`, `RegExp` в частях и всей строке;
- форматирование ожиданий тем же лог-форматтером, включая `I_Custom`;
- placeholder'ы `RegExp` и читаемый вывод `RegExp(/.../)` в обычном логе;
- вложенные проверки, завершение деструктором;
- отчёт о провале после восстановления логгера;
- проверка, что `ThreadVars::Current()` не подменилась;
- работа вне тесткейса: возврат `Done()` и запись провала в логгер.

`SaveValue()` упрощён до пары `[override, cache]`; модуль
`RegExpFunction.phpm` и глобальная функция `RegExp()` удалены — вместо них
статическая фабрика `Assert::LogRegExp()`.

### 2.4. Фасад `Assert` и миграция тестов

- В 18 тестовых файлах вызовы `$this->Assert*` заменены на `Assert::*`:
  - `AssertTrue → Assert::True`;
  - `AssertFalse → Assert::False`;
  - `AssertNull → Assert::Null`;
  - `AssertSame → Assert::Same`;
  - `AssertNotSame → Assert::NotSame`;
  - `AssertEquals → Assert::Equals`;
  - `AssertEqualsWithDelta → Assert::EqualsWithDelta`;
  - `Assert(...) → Assert::Ok(...)`.
- В файлы без импорта добавлен `Use \WLib\UnitTest\Assert;`.
- Трейт `Trait_UnitTest_Asserts` сохранён для старых тестов.
- Файлы, где `$this->Assert` — свойство объекта (`Log/Expect.phpt`,
  `Plan/RunState.phpt`), не изменялись.

### 2.5. Выравнивание

После замены имён на более короткие фасадные столбцы `(` разъехались в двух
местах:

- `URI/UUID/Test/Oittaa.Test.php` — две строки `Assert::Same` в блоке с
  `TestUnique(`; счётчик `(` упал 121→118;
- `System/ThreadVars.Test.php` — два блока с соседними
  `$Child2->SetValue/GetValue(`; счётчики `(` 64→62, `,` 17→20.

Восстановлено пробелами перед `(` (как принято для выровненных статических
вызовов):

```php
Assert::Same     ('...', $value);
```

После правки:

- `Oittaa.Test.php` вернулся к счётчикам `HEAD`: `( 121`, `, 37`, `) 100`;
- `ThreadVars.Test.php`: `( 67`, `, 20` (увеличение, не уменьшение);
- у остальных 16 изменённых файлов счётчики совпадают с `HEAD`.

---

## 3. Проверки

### 3.1. Тесты

Полный прогон после всех правок:

```text
TestAll.php8                    exit 0
/System/ThreadVars              PASS
/URI/UUID/Test/Oittaa           PASS
/UnitTest/Log                   PASS
/UnitTest/Assert                PASS
/UnitTest/Attr                  PASS
/UnitTest/Compare               PASS
/UnitTest/Expect                PASS
/UnitTest/Modifier              PASS
/UnitTest/Report                PASS
/RegExp/Char/Build              PASS
Archive/Lz4/DeCoder/Smoke       PASS
Archive/Lz4/DeCoder/CopyFFI     PASS
```

### 3.2. Проверка без тесткейсов

Отдельными CLI-скриптами (без `C_UnitTest_Case`, без `T_RunState`,
`C_Assert::Get()->GetContext() === Null`) проверено:

| Сценарий | Результат |
|---|---|
| совпадающий лог | `Done() === False`, логгер восстановлен |
| несовпадающий лог | `Done() === True`, обычный логгер получает `[Error] [Equals] failed: Log expectation failed` с diff и backtrace |
| деструктор без `Done()` | ошибка уходит в обычный логгер, состояние восстановлено |
| вложенные `ExpectLog` | внутренний и внешний проходят, логгер возвращается по цепочке, состояние `ThreadVars` восстановлено |
| `RegExp` в части и `['RegExp', ...]` | проходят |
| пустой список и логи ниже порога | успех |

После каждого сценария:

```text
Logger::Get() === $Loader->GetLogger() === прежний логгер
SaveValue('WLib\Log\Logger') до и после совпадает
временный C_Recorder отсутствует
```

### 3.3. Выравнивание

```bash
python Tools/align_check.py Src/WLib --out=align_report.txt
python Tools/align_check.py Src/WLib --check
```

Результаты:

- в изменённых файлах новых сломанных таблиц нет;
- `Oittaa.Test.php` имеет два старых разрыва `)` на строке 43
  (`urn:uuid:...`); те же разрывы были в `HEAD` в строке 41 — это не
  следствие замены;
- `--check` остаётся красным из-за **устаревшей базовой линии** и старых
  проблем:
  - в базовой линии 352 файла, текущий скан видит 372;
  - в изменённых `UnitTest/Expect.Test.php` и `UnitTest/Report.Test.php`
    текущие счётчики совпадают с `HEAD`, но базовая линия ждёт старые
    значения;
  - есть падения и в других файлах (`Log/Handler/OutPut.phpc`,
    `UnitTest/Assert.phpc`, `UnitTest/Compare/Diff.phpt` и др.); часть записей
    базовой линии (`UnitTest/Old/*`, `UnitTest/Report/Assert.phpt`) относится
    к уже отсутствующим файлам;
- после текущего исправления: `FILES=372 SYMBOLS=20572`.

Не обновляли базовую линию: это отдельное осознанное действие после разбора
старых расхождений.

---

## 4. Ключевые решения и почему

- **Не делать `Push()` в `ExpectLog()`.** Иначе проверка логов создавала бы
  вложенную область и могла бы конфликтовать с `T_RunState`/`Pop`; текущий
  подход сохраняет структуру и позволяет вложенные проверки в одном
  контексте.
- **Восстанавливать логгер до отчёта об ошибке.** Иначе сообщение о
  несовпадении попадало бы в проверяемый лог.
- **Использовать для отчёта UnitTest `_GetLogger()`.** Отделяет служебные
  строки от прикладного перехвата.
- **Строить ожидания тем же `C_Log_Format`.** Исключает расхождение форматов
  между логом и его ожиданием.
- **`T_RegExp` как `I_Custom`.** Даёт regex естественное место в общем
  форматировании и читаемый fallback в реальном логе.
- **Статический `Assert` как фасад.** Убирает зависимость теста от методов
  трейта, сохраняя совместимость и инверсию результата.
- **Сохранять выравнивание.** Для WLib это часть синтаксиса; при укорочении
  имён столбцы нужно пересчитывать/сохранять.

---

## 5. Известные ограничения и дальнейшие шаги

- Нет API «ожидаемая запись встречается среди других» (`Contains`) —
  текущий контракт только полный список. Для нового режима нужен отдельный
  метод/класс, не ломающий `ExpectLog`.
- Вложенный `C_Recorder` форвардит записи внешнему, поэтому внешняя проверка
  видит внутренние логи; это следует учитывать в ожиданиях.
- Без тесткейса провал не ставит флаг `IsFailed`; ориентир — `Done() === True`
  и запись в логгер. Исключений нет.
- Захват логов WLib не перехватывает PHP warnings/notices.
- `SaveValue()`/`RestoreValue()` не различают `Null` и отсутствие ключа.
- `ThreadVars::Init()`/`InitValue()` сохраняют default в корне; фабрика,
  зависящая от override текущего контекста, может «протечь» (см.
  комментарий в коде).
- Фиберы не входят в контекст автоматически: нужны явные
  `Fiber_Enter()/Fiber_Leave()` (или `Push()/Pop()`).
- Базовая линия выравнивания устарела; обновлять её нужно после разбора
  старых падений, а не вместе с этой правкой.

---

## 6. Документация

- Главная карта возможностей — [README.md](../../README.md) в корне
  репозитория.
- Подробные страницы разбиты по возможностям в `Docs/Knowledge/`:
  `ThreadVars/`, `Logging/`, `Assertions/`, `AI_Rules.md`,
  `Architecture_Advantages.md`, `Work_Log.md`.
- Страницы возможностей начинаются с блока «Что вы получите» и короткого
  примера; корневая карта — с трёх козырей.
- `AGENTS.md` получил ссылки на базу знаний и правило писать тесты через
  `Assert::*`.
- `Docs/Architecture.md` актуализирован в разделах о логировании, тестах,
  `UnitTest`, `System` и `Log`.
- `Src/WLib/UnitTest/TODO.md` отмечает реализованный перехват логов WLib;
  перехват PHP-ошибок остаётся отдельной задачей.
- Проверены относительные ссылки и кодировка (UTF-8, LF), примеры быстрого
  старта из `Logging/ExpectLog.md` и `Logging/Standalone.md` выполнены
  отдельными CLI-запусками (exit 0). Исходный код библиотеки при
  документировании не менялся.

---

## 7. Связанные документы

- [README.md](../../README.md) — карта возможностей и точка входа.
- [ThreadVars/Model.md](ThreadVars/Model.md), [ThreadVars/Scopes.md](ThreadVars/Scopes.md),
  [ThreadVars/Fibers.md](ThreadVars/Fibers.md),
  [ThreadVars/Temporary_State.md](ThreadVars/Temporary_State.md).
- [Logging/Logger.md](Logging/Logger.md), [Logging/ExpectLog.md](Logging/ExpectLog.md),
  [Logging/Lifecycle.md](Logging/Lifecycle.md), [Logging/Standalone.md](Logging/Standalone.md),
  [Logging/RegExp.md](Logging/RegExp.md), [Logging/Recorder.md](Logging/Recorder.md).
- [Assertions/Facade.md](Assertions/Facade.md), [Assertions/Migration.md](Assertions/Migration.md).
- [AI_Rules.md](AI_Rules.md), [Architecture_Advantages.md](Architecture_Advantages.md).
