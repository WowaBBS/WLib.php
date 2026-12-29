# Логгер: контекстный и базовый

## Что вы получите

- Приложение, загрузчик и объекты пишут в один контекстный логгер; подмена в
  тесте действует для всех них.
- Служебный отчёт UnitTest идёт в базовый логгер и не ломает перехват логов.

```php
Use \WLib\UnitTest\Assert;
Use \WLib\Log\Logger;

$Log=Assert::ExpectLog('Warning', [
  '[Warning] from loader',
  '[Warning] from static',
]);
$Loader->Log('Warning', 'from loader');
Logger::Warning('from static');
$Log->Done(); // False — обе записи перехвачены
```

**Коротко для ИИ.** В прикладном коде используй `Logger::Get()`,
`C_Loader::Get()->GetLogger()` или `$this->GetLogger()`. Это контекстный
логгер через `ThreadVars`. `C_Loader::_GetLogger()` возвращает базовый
логгер в обход override'ов и нужен только инфраструктуре: именно им
пользуется отчёт UnitTest.

Исходники: `Src/WLib/Log/Logger.php`, `Src/WLib/Object/Loader.phpc`,
`Src/WLib/Object/Base.phpc`.
Основная карта: [README.md](../../../README.md).

---

## 1. Точки входа

| Вызов | Что возвращает | Учитывает override `ThreadVars`? |
|---|---|---|
| `WLib\Log\Logger::Get()` | контекстный логгер | да |
| `C_Loader::Get()->GetLogger()` | контекстный логгер | да |
| `C_Loader::Get()->_GetLogger()` | базовый логгер загрузчика | **нет** |
| `$Object->GetLogger()` | логгер через загрузчик объекта (`GetLogger()`) | да |
| `Logger::Warning(...)` и другие уровни | запись через `Logger::Get()` | да |
| `$Loader->Log('Warning', ...)` | запись через `GetLogger()` | да |
| `$Object->Log('Warning', ...)` | запись через `GetLogger()` | да |

`C_Loader::Get()` сам разрешается через `ThreadVars`, то есть контекст может
переопределить и загрузчик; в обычных тестах это не используется.

---

## 2. Как выбирается контекстный логгер

```text
Logger::Get()
  → ThreadVars::Get(Logger::class)
      → если override нет: ThreadVars::Init(Logger::class, Static::_Get())
          → C_Loader::Get()->_GetLogger()
              → C_Log_Manager (по умолчанию)
```

- `ThreadVars::Init()` сохраняет значение по умолчанию в корне, поэтому
  базовый логгер один на дерево.
- `C_Loader::GetLogger()` возвращает `\WLib\Log\Logger::Get()`, а не поле
  `$this->Logger` напрямую.
- `C_Loader::_GetLogger()` возвращает
  `$this->Logger ?? $this->_CreateLogger()` — базовый логгер
  (`C_Log_Manager` по умолчанию), игнорируя override'ы.
- `C_Object_Base::GetLogger()` делегирует загрузчику объекта, поэтому объектные
  `$this->Log()` тоже идут в контекстный логгер.
- `C_Object_Base::Log()` создаёт запись с логгером, полученным из
  `GetLogger()`.

---

## 3. Зачем отдельный базовый логгер

Отчёт UnitTest (`C_UnitTest_Context::AddReport()`, `T_RunState::Begin()`)
создаёт `C_Log` через `C_Loader::_GetLogger()`.

Если бы отчёт шёл через `GetLogger()`, строки `Assert ... Ok` попадали бы в
активный `C_Recorder` во время `Assert::ExpectLog()` и ломали ожидаемый список
логов. Разделение:

- **контекстный логгер** — прикладные и тестовые сообщения, может быть
  временно подменён;
- **базовый логгер** (`_GetLogger()`) — служебный вывод, не участвует в
  перехвате.

См. также [ExpectLog.md](ExpectLog.md) и
[Assertions/Facade.md](../Assertions/Facade.md).

---

## 4. Как это проверяется

- `UnitTest/Log.Test.php::TestObjectLogger` — `$Loader->Log()` и `$this->Log()`
  используют контекстный логгер.
- `UnitTest/Log.Test.php::TestLoggerRestore` — логгер и `_GetLogger()`
  восстанавливаются после `ExpectLog`; `Logger::Get()` и
  `$Loader->GetLogger()` совпадают.
- `System/ThreadVars.Test.php::TestStaticGetters` — `Logger::Get()` и
  `C_Assert::Get()` разрешаются через `ThreadVars` и изолируются в фибере.

---

## 5. Инварианты

- В одном контексте `Logger::Get()` и `C_Loader::Get()->GetLogger()` должны
  возвращать один и тот же объект.
- `C_Loader::_GetLogger()` не зависит от временных override'ов.
- Не используй `_GetLogger()` для прикладных сообщений и логов, которые
  должны перехватываться проверкой.
- Не используй `GetLogger()` для служебного отчёта UnitTest.
- Временную подмену логгера делай через override в текущем `ThreadVars`
  (`SaveValue()/SetValue()/RestoreValue()`), а не через глобальную замену.

---

## 6. Связанные страницы

- [ExpectLog.md](ExpectLog.md) — публичный API проверки логов.
- [Lifecycle.md](Lifecycle.md) — установка, вложенность и восстановление
  перехватчика.
- [Standalone.md](Standalone.md) — проверка логов без тесткейса.
- [ThreadVars/Model.md](../ThreadVars/Model.md) — дерево контекстов.
- [ThreadVars/Temporary_State.md](../ThreadVars/Temporary_State.md) —
  `SaveValue/RestoreValue`.
