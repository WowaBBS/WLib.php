# `ExpectLog`: жизненный цикл, вложенность и завершение

## Что вы получите

- Вложенные проверки работают: внутренний логгер возвращается автоматически.
- Провал не попадает в проверяемый лог, а уходит в отчёт или обычный логгер.
- Проверка завершается и по `Done()`, и по деструктору.

```php
Use \WLib\UnitTest\Assert;
Use \WLib\Log\Logger;

$Log=Assert::ExpectLog('Warning', ['[Warning] готово']);
Logger::Warning('готово');
$Failed=$Log->Done(); // False
// после Done новые логи уже не перехватываются
```

**Коротко для ИИ.** `ExpectLog()` не делает `ThreadVars::Push()`. Он сохраняет
текущую структуру, ставит в неё override логгера (`C_Recorder`) и при
`Done()`/деструкторе восстанавливает прежний логгер и кеши. Отчёт о провале
делается после восстановления логгера, поэтому не попадает в перехват.
Вложенная проверка пересылает записи внешнему перехватчику.

Исходник: `Src/WLib/UnitTest/Log/Expect.phpt`.
Основная карта: [README.md](../../../README.md).

---

## 1. Установка

`T_Expect::__Construct()`:

1. запоминает `$Assert`, `$Loader`, `$MinLevel`, `$Message`;
2. проверяет уровень до любых изменений;
3. `$this->Vars = ThreadVars::Current()`;
4. `$this->OldLogger = Logger::Get()` — это может быть логгер внешней
   проверки;
5. `$this->State = $this->Vars->SaveValue(Logger::class)`;
6. создаёт `C_Recorder` через загрузчик с `Old` и `MinLevel`;
7. `$this->Vars->SetValue(Logger::class, $Recorder)`.

`Push()` не вызывается: текущая структура остаётся прежней, меняется только
override логгера в ней. Механика `SaveValue/RestoreValue` — в
[ThreadVars/Temporary_State.md](../ThreadVars/Temporary_State.md).

---

## 2. `Done()`

1. `Finished=True`.
2. Проверяется `ThreadVars::Current() === $this->Vars`.
3. Логгер в исходной структуре восстанавливается:
   `RestoreValue(Logger::class, State, OldLogger)`.
4. Забираются `Recorder->Items`, перехватчик освобождается
   (`Dispose()`/`Recorder=Null`).
5. Если структура `ThreadVars` подменилась — проверка провалена; сообщение
   пишется через сохранённый `$this->Assert`, без попытки менять чужой
   логгер.
6. Компилируются ожидания (`_Compile()`); ошибка формата (неизвестный уровень,
   неподдерживаемая запись, некорректный regex) даёт провал с текстом ошибки.
7. Если ошибок нет:
   - сравнивается количество ожиданий и фактических записей;
   - записи сравниваются последовательно, в полном порядке;
   - строка соответствует `Exact`, `RegExp` или `Item`.
8. Успех: `$this->Assert->Ok(True, Message)`, возврат `False`.
9. Провал сопоставления: `$this->Assert->Same(Display, Actual, Message)`,
   возврат `True`.

**Порядок важен:** `Same()` и любой отчёт о провале вызываются **после**
восстановления логгера. Поэтому отчёт о несовпадении не попадает в
перехваченный список, а уходит в обычный логгер (или в контекст теста).

Детали сопоставления и рендера — в [Recorder.md](Recorder.md).

---

## 3. Вложенные проверки

```php
$Outer=Assert::ExpectLog('Warning', [
  '[Warning] outer1',
  '[Warning] inner',
  '[Warning] outer2',
]);

Logger::Warning('outer1');
$Inner=Assert::ExpectLog('Warning', ['[Warning] inner']);
Logger::Warning('inner');
$Inner->Done();
Logger::Warning('outer2');
$Outer->Done();
```

- внутренний `C_Recorder` получает в `Old` внешний `C_Recorder`;
- при записи внутренний перехватчик сохраняет запись себе и **форвардит её
  внешнему**, поэтому внешняя проверка видит в том числе логи, порождённые
  внутри вложенной проверки;
- после `$Inner->Done()` логгером снова становится внешний `C_Recorder`;
- `$Outer->Done()` возвращает исходный логгер.

Следствие: при вложенной проверке **учитывайте внутренние логи в ожиданиях
внешней**. Если это нежелательно, не вкладывайте проверки в один и тот же
интервал или фильтруйте по уровню/составу.

---

## 4. Завершение деструктором

Если `Done()` не вызван, деструктор вызовет его сам. Это удобно в тестах, но
для предсказуемости, особенно в CLI, лучше вызывать `Done()` явно:
деструктор при shutdown может выполниться позже, чем хотелось бы, и не
позволяет проверить возврат.

---

## 5. Ошибки, связанные с жизненным циклом

- Подмена `ThreadVars` во время проверки даёт провал
  `ThreadVars changed during log expectation` (или ваш `$Message`).
- Неизвестный `$MinLevel` бросает `InvalidArgumentException` в конструкторе,
  до установки перехвата.
- Повторный `Add()` после `Done()` бросает `LogicException`.
- Повторный `Done()` не пересчитывает результат.

---

## 6. Где проверено

- `UnitTest/Log.Test.php::TestLoggerRestore` — отсутствие `Push()`, вложенность,
  восстановление логгера.
- `UnitTest/Log.Test.php::TestDestructor` — завершение деструктором.
- `UnitTest/Log.Test.php::TestFailure` — провал через `Done()` и деструктор.
- Отдельные CLI-прогоны без тесткейса — см. [Standalone.md](Standalone.md).

---

## 7. Связанные страницы

- [ExpectLog.md](ExpectLog.md) — API, форматы ожиданий, ошибки.
- [Logger.md](Logger.md) — выбор логгера и `_GetLogger()`.
- [Standalone.md](Standalone.md) — работа без тесткейса.
- [Recorder.md](Recorder.md) — устройство перехвата и сопоставления.
- [ThreadVars/Temporary_State.md](../ThreadVars/Temporary_State.md) —
  `SaveValue/RestoreValue`.
