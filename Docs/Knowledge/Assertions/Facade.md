# Фасад `Assert` и контекст `C_Assert`

## Что вы получите

- Проверки без `$this` и без подключения трейта.
- Один и тот же синтаксис в тест-кейсах и обычных скриптах.
- Старые тесты продолжают работать через трейт.

```php
Use \WLib\UnitTest\Assert;

Assert::Same($Expected, $Actual, 'декодированный payload');
Assert::True($Ready, 'декодер готов');
```

**Коротко для ИИ.** В тестах используй статический фасад
`WLib\UnitTest\Assert` (`Assert::True`, `Assert::Same`, `Assert::ExpectLog`,
...). Он обращается к `C_Assert::Get()`, который разрешается через
`ThreadVars`. Активный тест ставит контекст через `T_RunState`. Возврат
инвертирован: `True` — провал, `False` — успех.

Исходники: `Src/WLib/UnitTest/Assert.php`, `Assert.phpc`,
`Plan/RunState.phpt`, `Context.phpc`.
Основная карта: [README.md](../../../README.md).

---

## 1. API фасада

| Метод | Назначение |
|---|---|
| `Assert::Get()` | текущий `C_Assert` |
| `Assert::SetContext(?I_Report)` | установить/сбросить контекст отчёта |
| `Assert::Reset()` | сбросить `IsFailed` у контекста, если поддерживается |
| `Assert::Comparer($Comparer=Null)` | задать/сменить компаратор (возвращает `C_Assert`) |
| `Assert::Ok($Condition, $Message='')` | условие истинно |
| `Assert::True($Value, $Message='')` | значение строго `True` |
| `Assert::False($Value, $Message='')` | значение строго `False` |
| `Assert::Null($Value, $Message='')` | значение `Null` |
| `Assert::Equals($Expected, $Actual, $Message='', $Comparer=Null)` | равенство через компаратор |
| `Assert::NotEquals(...)` | неравенство через компаратор |
| `Assert::Same($Expected, $Actual, $Message='')` | строгое равенство |
| `Assert::NotSame(...)` | строгое неравенство |
| `Assert::EqualsWithDelta($Expected, $Actual, $Delta, $Message='', $Comparer=Null)` | равенство с допуском |
| `Assert::Throws($CallBack, $Class=\Throwable::class, ?$ExceptionMessage=Null, ?$ExceptionCode=Null, $Message='')` | ожидание исключения |
| `Assert::LogRegExp($Pattern)` | создать `T_RegExp` |
| `Assert::ExpectLog($MinLevel='Warning', $Expected=[], $Message='')` | проверить список логов |

`C_Assert` называет методы без префикса `Assert`: `C_Assert::Same()`,
`C_Assert::Ok()` и т. п. Фасад — тонкая обёртка.

### 1.1. Инверсия результата

Все проверки возвращают:

- `True` — проверка **провалилась** (отчёт уже отправлен в контекст или
  логгер);
- `False` — проверка прошла.

Это сохранено от старого трейта и цепочки `->Ret()`. На этом построены
`TestUnique` в UUID-тестах и `T_Expect::Done()`.

---

## 2. `C_Assert`

`C_Assert` — синглтон в контексте `ThreadVars`:

```php
C_Assert::Get()
  → ThreadVars::Get(C_Assert::class)
      ?? ThreadVars::Init(C_Assert::class, Static::_Get())
```

- значение по умолчанию создаётся и сохраняется в корне;
- фибер/область может переопределить ключ `C_Assert::class`;
- `C_Assert` хранит `Context` (`I_Report` или `Null`) и `Comparer`;
- в `_Init()` снимается с учёта загрузчика (`UnMark`), чтобы не попадать в
  `HasntDestroyed` (он живёт до конца процесса).

### 2.1. Провал при наличии контекста

`_Fail()` создаёт `T_Report` и отправляет его в
`Report_Begin()`/`Report_End()`. Контекст (`C_UnitTest_Context`) выставляет
`IsFailed`.

### 2.2. Провал без контекста

Если `Context===Null`, `_Fail()` пишет ошибку в текущий логгер:

```text
[<Level>] [<Kind>] failed: <Message>
<diff, если есть>
<backtrace>
```

`_Passed()` создаёт `T_Report`, но при `Context===Null` ничего не пишет и не
логирует. Поэтому вне тесткейса провал — это возврат `True` плюс запись в
логгер; успех — просто `False`. Подробнее о `ExpectLog` без тесткейса — в
[Logging/Standalone.md](../Logging/Standalone.md).

---

## 3. Контекст и `T_RunState`

`T_RunState` (`UnitTest/Plan/RunState.phpt`) управляет контекстом на время
запуска тест-кейса:

```php
Static Function Begin($Context, String $Name='Test'): Self
{
  $Vars=ThreadVars::Push($Name);
  $Assert=C_Assert::Get();
  $OldContext=$Assert->GetContext();
  $OldReporter=$Context->Reporter;
  $Assert->SetContext($Context);
  If(!$Context->Reporter)
    $Context->Reporter=New Report\C_Log(
      $Context->Object_GetLoader()->_GetLogger()
    );
  Return New Self(...);
}
```

Деструктор:

1. возвращает прежний контекст в `C_Assert`;
2. возвращает прежний `Reporter`;
3. делает `ThreadVars::Pop($Vars)`.

Важные следствия:

- запуск тест-кейса (`Context::RunTest($Object)`) выполняется в собственной
  дочерней структуре `ThreadVars`;
- временные override'ы (в том числе логгер) не выходят за пределы запуска;
- при нормальном завершении вложенные структуры деинициализируются, а
  предыдущая становится текущей;
- `C_Assert::Get()` во время теста — тот же объект (по умолчанию из корня),
  но с установленным контекстом.

### 3.1. Логгер отчёта

`T_RunState` и `C_UnitTest_Context::AddReport()` создают `Report\C_Log`
через `C_Loader::_GetLogger()`, а не `GetLogger()`. Это обязательно:
активная проверка логов подменяет контекстный логгер на `C_Recorder`; если
бы строки отчёта `Assert ... Ok` шли через `GetLogger()`, они попадали бы в
перехват и ломали ожидания. Базовый логгер в обход `ThreadVars` оставляет
отчёт в отчёте.

Подробности о логгере — в [Logging/Logger.md](../Logging/Logger.md).

---

## 4. Тесты

`Src/WLib/UnitTest/Assert.Test.php`:

- `TestCore`, `TestContext`, `TestStrict`, `TestFacade`, `TestTrait`,
  `TestThrows`.

```bash
php Tools/run_wlib_test.php8 /UnitTest/Assert
cd Src/WLib && php TestAll.php8
```

---

## 5. Инварианты и антипаттерны

- не меняй контекст в обычном коде теста; жизненным циклом управляет
  `T_RunState`;
- не рассчитывай на исключения из ассертов; для исключений есть
  `Assert::Throws()`;
- не проверяй результат `Assert::*` как «истина = успех»;
- в новых тестах используй `Assert::*`, а не `$this->Assert*`;
- не заменяй свойство `$this->Assert` в `Log/Expect.phpt`/`Plan/RunState.phpt`;
- не используй `GetLogger()` для отчёта UnitTest.

---

## 6. Связанные страницы

- [Migration.md](Migration.md) — переход с `$this->Assert*`, совместимость,
  выравнивание.
- [Logging/ExpectLog.md](../Logging/ExpectLog.md) — проверка логов.
- [Logging/Logger.md](../Logging/Logger.md) — контекстный и базовый логгер.
- [ThreadVars/Model.md](../ThreadVars/Model.md) — дерево контекстов.
- [ThreadVars/Scopes.md](../ThreadVars/Scopes.md) — `Push/Pop` в `T_RunState`.
