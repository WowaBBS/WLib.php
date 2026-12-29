# `Assert::ExpectLog`: проверка логов

## Что вы получите

- Проверку логов одной конструкцией: полный список, порядок и порог.
- Ожидания собираются реальным форматтером WLib, включая числа, объекты и
  `RegExp`.
- Проверка работает в тесте и в CLI, поддерживает вложенность и деструктор.

## 1. Быстрый старт в тесте

```php
Use \WLib\UnitTest\Assert;
Use \WLib\Log\Logger;

$Log=Assert::ExpectLog('Warning', [
  '[Error] The error',
  ['Warning', 'The warning #', 5],
  ['Warning', 'Duration ', Assert::LogRegExp('/\d+\.\d+/'), ' seconds'],
  ['RegExp', '/^\[Warning\] line \d+$/'],
]);

Logger::Error('The error');
Logger::Warning('The warning #', 5);
Logger::Warning('Duration ', 1.25, ' seconds');
Logger::Warning('line 7');

$Failed=$Log->Done(); // True = проверка провалилась
```

`Assert::False($Failed, 'логи совпали')` — обычный способ выразить успех.
Можно не вызывать `Done()` и дать сработать деструктору, но явный `Done()`
предпочтительнее.

Для CLI без тесткейса — [Standalone.md](Standalone.md).

**Коротко для ИИ.** `Assert::ExpectLog($MinLevel, $Expected, $Message)` создаёт
перехватчик логов в текущем `ThreadVars`. Ожидается **полный упорядоченный
список** записей не ниже порога. Форматы: точная строка, массив
`[Level, ...parts]`, regex всей строки `['RegExp', $pattern]`. `Done()`
возвращает `True` при провале. Ожидаемые строки строит тот же лог-форматтер,
что и реальные. Внутренности — в [Recorder.md](Recorder.md).

Исходники: `Src/WLib/UnitTest/Assert.php`,
`Src/WLib/UnitTest/Assert.phpc`, `Src/WLib/UnitTest/Log/Expect.phpt`.
Основная карта: [README.md](../../../README.md).

---

## 2. API

```php
Assert::ExpectLog(
  String $MinLevel='Warning',
  Array  $Expected=[],
  String $Message=''
): T_Expect

Assert::LogRegExp(String $Pattern): T_RegExp

$Log->Add(...$Args): T_Expect
$Log->Done(): Bool
```

- `Assert::ExpectLog()` доступен также как `C_Assert::Get()->ExpectLog(...)`.
- `$MinLevel` — имя уровня (`Debug`, `Progress`, `Log`, `Note`, `Warning`,
  `Error`, `Fatal`). Неизвестное имя даёт `InvalidArgumentException` в
  конструкторе, до установки перехвата.
- Порог по умолчанию — **Warning и выше**: Warning(4), Error(5), Fatal(6).
  Записи ниже порога в список не попадают, но всё равно передаются старому
  логгеру.
- `$Message` — текст ошибки при несовпадении.
- `Done()` возвращает `True` при провале и `False` при успехе (инверсия
  `C_Assert`/старого трейта).
- Повторный `Done()` возвращает сохранённый результат.
- `__Destruct()` вызывает `Done()`, если явного вызова не было.

---

## 3. `Add()`

```php
$Log=Assert::ExpectLog('Warning', []);
$Log->Add('Warning', 'Second ', 7);      // [уровень, ...части]
$Log->Add('[Error] Last');                // точная строка целиком
$Log->Add(['Warning', 'Third']);          // одна запись-массив
$Log->Add(Assert::LogRegExp('/^\d+$/')); // regex всей строки
```

Правила разбора аргументов:

- **один аргумент** становится одной записью как есть: строка — точное
  совпадение, массив — структурированная запись, `T_RegExp` — regex строки;
- **два и более аргументов** упаковываются в массив `[Level, ...parts]`;
- `Add('Warning')` — это ожидание **точного текста** `Warning`, а не пустого
  сообщения уровня Warning. Для пустого сообщения используй `Add(['Warning'])`;
- возвращает `$this`;
- после `Done()`/деструктора `Add()` бросает `LogicException`.

Конструктор с непустым `$Expected` вызывает `Add()` для каждого элемента.

---

## 4. Форматы ожидаемых записей

### 4.1. Точная строка

```php
'[Error] The error'
```

Сравнивается с итоговой отрендеренной строкой целиком. Префикс уровня
обязателен, если уровень его показывает; например, Warning — это
`[Warning] <message>`. У `Log` `Show=false`, поэтому его строка идёт без
префикса. Пробелы значимы: в таблице уровней `Show` уже содержит завершающий
пробел (`'[Warning] '`).

### 4.2. Структурная запись `[Level, ...parts]`

```php
['Warning', 'The warning #', 5]
['Warning', 'Duration ', Assert::LogRegExp('/\d+\.\d+/'), ' seconds']
['Warning', 'value=', \WLib\Debug\Format::Log_Item('ABC', 'Text')]
```

- первый элемент — имя уровня, он проверяется и у фактической записи;
- остальные элементы — те же части, что получает `Logger::Warning(...)`;
- строка собирается штатным `C_Log_Format`, поэтому работают числа, строки,
  массивы, объекты и любые `WLib\Debug\I_Custom`;
- без `T_RegExp` в частях сравнение точное (уровень + строка);
- с `T_RegExp` строка становится regex'ом — см. [RegExp.md](RegExp.md).

### 4.3. Regex всей строки

```php
['RegExp', '/^\[Warning\] line \d+$/']
```

- уровень не задаётся; pattern передаётся в `preg_match()` как есть;
- якоря `^`/`$` ставь сам, если нужна проверка всей строки, а не подстроки;
  автоматических якорей здесь нет (в отличие от regex внутри частей);
- можно передать `T_RegExp` отдельной записью списка.

---

## 5. Ошибки и их вид

| Ситуация | `Done()` | Что происходит |
|---|---|---|
| Всё совпало | `False` | `Assert::Ok(True, ...)`; в тесте — успешный отчёт, без лога |
| Список/строки/уровни не совпали | `True` | `Assert::Same(Display, Actual, Message)`; отчёт в контекст или логгер |
| Неизвестный уровень в ожидании | `True` | `Assert::Ok(False, 'Unknown log level: ...')` |
| Неподдерживаемая запись | `True` | `Assert::Ok(False, 'Unsupported log expectation')` |
| Некорректный regex в `['RegExp', ...]` | `True` | `Assert::Ok(False, 'Invalid regexp: ...')` |
| `ThreadVars` подменилась | `True` | `Assert::Ok(False, 'ThreadVars changed during log expectation'...)` |
| Некорректный `$MinLevel` | — | `InvalidArgumentException` в конструкторе |
| `Add()` после `Done()` | — | `LogicException` |

Отчёт о провале в тесте выставляет `C_UnitTest_Context::IsFailed` (обычный
путь `C_Assert` через `I_Report`). Вне теста отчёт идёт в логгер и не меняет
глобальный флаг; см. [Standalone.md](Standalone.md).

---

## 6. Ограничения контракта

- **Полный список.** Сравниваются количество, порядок и содержимое всех
  записей выше порога. API «есть среди других»/`Contains` в основном
  контракте нет.
- **Только текущий контекст.** Override логгера живёт в
  `ThreadVars::Current()`. Другая уже существующая ветка/фибер, не
  унаследовавшая override, записи не перехватит.
- **Порог влияет на захват, а не на пересылку.** Старый логгер получает все
  записи, включая нижние уровни.
- **Вложенность прозрачна наружу.** Внешний перехватчик видит записи
  внутреннего; учитывай это в ожиданиях ([Lifecycle.md](Lifecycle.md)).
- **Сопоставляются только `Message`-части.** `Dump`, `Stack`, `Exception`,
  `Flag` не входят в строку проверки ([Recorder.md](Recorder.md)).
- **Regex в частях якорится**, `['RegExp', ...]` — нет; подробнее в
  [RegExp.md](RegExp.md).
- **Логи PHP не перехватываются** — только сообщения WLib.

---

## 7. Тесты

`Src/WLib/UnitTest/Log.Test.php`:

| Метод | Что проверяет |
|---|---|
| `TestExpectLog` | полный список, числа, строки, `RegExp` в части, порядок |
| `TestAdd` | `Add('Level', ...)` и строка |
| `TestNoLogs` | пустой список, порог, игнорирование нижних уровней |
| `TestRegExp` | `T_RegExp` в части и `['RegExp', ...]` |
| `TestRegExpInNormalLog` | читаемый вид `RegExp(/.../)` в реальном/фактическом логе |
| `TestICustom` | `I_Custom` в ожидаемой записи |
| `TestObjectLogger` | `$Loader->Log()` и `$this->Log()` идут через контекстный логгер |
| `TestLoggerRestore` | отсутствие `Push`, вложенность, восстановление логгера |
| `TestDestructor` | завершение деструктором |
| `TestFailure` | провал через `Done()` и через деструктор |

```bash
php Tools/run_wlib_test.php8 /UnitTest/Log
cd Src/WLib && php TestAll.php8
```

---

## 8. Связанные страницы

- [Logger.md](Logger.md) — какой логгер выбирается и зачем `_GetLogger()`.
- [Lifecycle.md](Lifecycle.md) — установка, `Done()`, вложенность, деструктор.
- [Standalone.md](Standalone.md) — работа без тесткейса.
- [RegExp.md](RegExp.md) — `LogRegExp`, placeholder'ы, ограничения.
- [Recorder.md](Recorder.md) — `C_Recorder`, рендер и сопоставление.
- [ThreadVars/Temporary_State.md](../ThreadVars/Temporary_State.md) — механика
  override'а логгера.
