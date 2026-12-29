# `C_Recorder` и `C_Format`: устройство перехвата

## Что вы получите

- Видно, что именно проверка считает фактической строкой лога.
- Понятно, почему `Dump`/`Stack` не влияют на совпадение: в строку идёт только
  текст сообщения.
- Можно отлаживать несовпадения по тем же `Level`/`Line`, что видит проверка.

```php
Logger::Warning('Загружено ', 12, ' файлов');
// C_Recorder сохранит:
// [
//   'Level'=>'Warning',
//   'Line' =>'[Warning] Загружено 12 файлов',
// ]
```

**Коротко для ИИ.** `C_Recorder` — наследник `C_Log_Logger`: он сохраняет
записи не ниже `MinLevel`, всегда пересылает их старому логгеру и рендерит
строку через `C_Format` с `EnableRegExp=False`. В строку попадают только
`Message`-части (без `Dump`/`Stack`/`Exception`). `C_Format` — форматтер
ожиданий; он умеет заменять `T_RegExp` на placeholder.

Исходники: `Src/WLib/UnitTest/Log/Recorder.phpc`,
`Src/WLib/UnitTest/Log/Format.phpc`.
Основная карта: [README.md](../../../README.md).

---

## 1. `C_Recorder`

Наследует `C_Log_Logger`; в `_Init()` получает:

- `Old` — прежний логгер;
- `MinLevel` — порог проверки;
- `LogLevel='Debug'` — внутренняя фильтрация наследника.

В `_LogItem($LogItem)`:

- если `Level->Index >= MinLevel`, сохраняет:

```php
[
  'Level'=>$LogItem->Level->Name,
  'Line' =>$this->_Render($LogItem),
]
```

- **всегда** передаёт запись дальше в `Old` (если он есть), независимо от
  того, попала ли она в ожидаемый список.

Последствия:

- записи ниже порога не попадают в `Items`, но старый логгер их получает;
- вложенный `C_Recorder` пересылает записи внешнему, поэтому внешняя
  проверка видит и логи внутренней;
- отчёт о провале, отправленный после восстановления логгера, в `Items` уже
  не попадает.

### 1.1. Рендер фактической строки

`_Render($LogItem)` создаёт `C_Format` с `EnableRegExp=False`:

1. если `ShowLevel !== False`, пишет `WriteLogLevel(ShowLevel, Level)`;
2. перебирает `Data` записи;
3. для каждой `Message`-части вызывает `Format->Write(...$Data[1])`;
4. несколько `Message`-частей разделяет переводом строки;
5. `Dump`, `Stack`, `Exception`, `Flag` пропускает.

Аргументы одного `Logger::Warning(...)` формируют одну `Message`-часть и одну
строку без разделителей. Цепочка `->Add(...)` добавляет отдельные
`Message`-части и даёт многострочный `Line`.

---

## 2. `C_Format`

`C_Format` наследует `C_Log_Format` и добавляет:

```php
Var $RegExps      =[];
Var $RegExpSeq    =0;
Var $EnableRegExp =True;

Function WriteRegExp(T_RegExp $RegExp):Void
```

- в ожидаемом режиме (`EnableRegExp=True`) `WriteRegExp()` записывает в поток
  уникальный placeholder и кладёт `T_RegExp` в `$RegExps`;
- в режиме рендера фактического лога (`EnableRegExp=False`) `T_RegExp` пишет
  читаемый `RegExp(/.../)`.

Подробнее о placeholder'ах и компиляции — в [RegExp.md](RegExp.md).

---

## 3. Сопоставление в `T_Expect::Done()`

После восстановления логгера и получения `Items`:

1. компилирует каждую ожидаемую запись (`_Compile()`);
2. ошибка формата (неизвестный уровень, неподдерживаемая запись, некорректный
   regex) даёт провал с текстом ошибки;
3. если ошибок нет:
   - сравнивает количество ожиданий и фактических записей;
   - последовательно сравнивает каждую пару.

Виды matcher'ов:

- `Exact` — точная строка `Line`;
- `RegExp` — `preg_match($Pattern, $Line)`;
- `Item` — сначала проверяется имя уровня, затем:
  - если есть `Pattern` — regex;
  - иначе точная строка `Line`.

Компиляция ожидания:

- строка → `Exact`;
- `[Level, ...parts]` без `T_RegExp` → `Item` с точной строкой;
- `[Level, ...parts]` с `T_RegExp` → `Item` с regex, собранным из
  placeholder'ов;
- `['RegExp', $pattern]` или `T_RegExp` → `RegExp`.

Порядок сравнения и отчёт о провале описаны в [Lifecycle.md](Lifecycle.md).

---

## 4. Ограничения и подводные камни

- `Dump`/`Stack`/`Exception`/`Flag` не входят в `Line` и не проверяются.
- Многострочные сообщения (`->Add(...)`) дают многострочный `Line`; форматы
  ожиданий рассчитаны на одну строку. Проверяйте такие записи осознанно.
- `C_Recorder` форвардит записи старому логгеру; если старый логгер тоже
  пишет в файл/консоль, это нормально.
- Порог не подавляет пересылку — старый логгер получает и нижние уровни.
- Вложенность видна наружу (см. [Lifecycle.md](Lifecycle.md)).

---

## 5. Тесты

- `UnitTest/Log.Test.php::TestExpectLog` — основной сценарий;
- `TestRegExp`, `TestRegExpInNormalLog` — regex и рендер;
- `TestICustom` — `I_Custom` в ожидании;
- `TestLoggerRestore`, `TestFailure` — жизненный цикл;
- `TestObjectLogger` — путь контекстного логгера.

---

## 6. Связанные страницы

- [ExpectLog.md](ExpectLog.md) — публичный API и форматы.
- [RegExp.md](RegExp.md) — regex и placeholder'ы.
- [Lifecycle.md](Lifecycle.md) — установка, `Done()`, вложенность.
- [Logger.md](Logger.md) — выбор логгера и `_GetLogger()`.
- [ThreadVars/Model.md](../ThreadVars/Model.md) — lookup и кеш.
