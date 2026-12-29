# Правила и инварианты для ИИ

Эта страница нужна, когда ИИ-агент меняет код, тесты или документацию WLib.
Не читай остальные страницы базы знаний целиком: открой нужную возможность в
[корневой карте](../../README.md) или перейди по ссылке из правила ниже.

---

## 1. Контексты и `ThreadVars`

1. **Не создавай новый `ThreadVars` для временного override логгера.**
   `ExpectLog()` работает в `ThreadVars::Current()`; для временной подмены
   значения используй `SaveValue()`/`RestoreValue()`. Подробнее —
   [ThreadVars/Temporary_State.md](ThreadVars/Temporary_State.md).
2. **`Push()` — только с парным `Pop()`.** `T_RunState` делает это в
   деструкторе; в ручном коде используй `try/finally`. См.
   [ThreadVars/Scopes.md](ThreadVars/Scopes.md).
3. **Фиберы входят в отдельный контекст явно** через
   `Fiber_Enter()`/`Fiber_Leave()`; автоматической привязки при старте
   `Fiber` нет. См. [ThreadVars/Fibers.md](ThreadVars/Fibers.md).
4. **Помни про `Init()`.** Значение по умолчанию сохраняется в корне; фабрика,
   зависящая от override'а текущего фибера/теста, может «протечь» в другие
   контексты. См. [ThreadVars/Model.md](ThreadVars/Model.md).
5. **`SaveValue()`/`RestoreValue()` не различают отсутствие ключа и `Null`.**
   Для объектов-логгеров это безопасно, для nullable-значений — нет. См.
   [ThreadVars/Temporary_State.md](ThreadVars/Temporary_State.md).

---

## 2. Логи

6. **Различай логгеры.** В прикладном коде используй `Logger::Get()`,
   `C_Loader::GetLogger()` или `$this->GetLogger()`. `C_Loader::_GetLogger()`
   — базовый логгер в обход override'ов; он нужен только служебному выводу
   (отчёт UnitTest, инфраструктура). См. [Logging/Logger.md](Logging/Logger.md).
7. **Не собирай ожидаемую строку вручную.** Используй
   `[Level, ...parts]`: форматирование, `I_Custom` и `RegExp` должны идти
   через тот же форматтер, что и реальный лог. См.
   [Logging/ExpectLog.md](Logging/ExpectLog.md).
8. **`Done()` возвращает `True` при провале и `False` при успехе.** Это та же
   инверсия, что у `C_Assert`. Повторный вызов возвращает сохранённый
   результат.
9. **Проверка логов — полный упорядоченный список.** Количество, порядок и
   содержимое должны совпасть. API «есть среди других»/`Contains` в основном
   контракте нет.
10. **Порог влияет на захват, а не на пересылку.** Записи ниже `MinLevel` не
    попадают в ожидания, но старый логгер их получает.
11. **Вложенность видна наружу.** Внутренний `C_Recorder` форвардит записи
    внешнему, поэтому внешняя проверка видит и внутренние логи. См.
    [Logging/Lifecycle.md](Logging/Lifecycle.md).
12. **`Assert::LogRegExp()` — не глобальная функция.** Возвращай объект
    `T_RegExp`; regex внутри частей якорится автоматически, а
    `['RegExp', pattern]` — нет. См. [Logging/RegExp.md](Logging/RegExp.md).
13. **Логи PHP не перехватываются.** Проверяются сообщения WLib; PHP
    warnings/notices — отдельная задача.
14. **Без тесткейса нет `IsFailed`.** Ориентир — `Done() === True` и запись
    провала в обычный логгер; исключения нет. См.
    [Logging/Standalone.md](Logging/Standalone.md).

---

## 3. Утверждения и тесты

15. **В тестах пиши `Assert::*`, а не `$this->Assert*`.** Трейт оставлен для
    совместимости. Не путай трейтовый вызов со свойством `$this->Assert` в
    `Log/Expect.phpt` и `Plan/RunState.phpt`. См.
    [Assertions/Migration.md](Assertions/Migration.md).
16. **Не проверяй результат `Assert::*` как «истина = успех».** `True` —
    провал. Для исключений есть `Assert::Throws()`.
17. **Не используй `GetLogger()` для логгера-отчёта UnitTest** — только
    `_GetLogger()`, иначе перехват начнёт писать сам в себя.
18. **После замены длинных имён вызовов проверь выравнивание.**
    `$this->AssertSame(` длиннее `Assert::Same(` на 5 символов, а
    `$this->Assert(` длиннее `Assert::Ok(` на 3. Если вызовы входили в общий
    столбец `(`, верни колонку пробелами перед `(` и прогони
    `python Tools/align_check.py Src/WLib --out=...`.

---

## 4. Минимальные проверки перед коммитом

```bash
php -l <изменённые файлы>
cd Src/WLib && php TestAll.php8
# если менялись таблицы:
python Tools/align_check.py Src/WLib --out=align_report.txt
python Tools/align_check.py Src/WLib --check
```

- Не обновляй `Tools/alignment_baseline.json` вслепую: часть падений
  `--check` может быть старой. См. [Work_Log.md](Work_Log.md).
- Не удаляй и не переписывай чужие незавершённые файлы. Черновики, логи,
  `Tools/`, `Docs/`, `AGENTS.md` могли не попасть в индекс; проверяй
  `git status` перед коммитом.
- Подробности об архитектуре и ограничениях — [Architecture_Advantages.md](Architecture_Advantages.md)
  и [Work_Log.md](Work_Log.md).

---

## 5. Маршруты по задачам

| Задача | Страница |
|---|---|
| Понять дерево контекстов и `Init` | [ThreadVars/Model.md](ThreadVars/Model.md) |
| Создать/восстановить временную область | [ThreadVars/Scopes.md](ThreadVars/Scopes.md) |
| Изолировать состояние фибера | [ThreadVars/Fibers.md](ThreadVars/Fibers.md) |
| Временный override значения/логгера | [ThreadVars/Temporary_State.md](ThreadVars/Temporary_State.md) |
| Выбрать логгер | [Logging/Logger.md](Logging/Logger.md) |
| Написать проверку логов | [Logging/ExpectLog.md](Logging/ExpectLog.md) |
| Вложенные проверки и `Done()` | [Logging/Lifecycle.md](Logging/Lifecycle.md) |
| Проверка без тесткейса | [Logging/Standalone.md](Logging/Standalone.md) |
| `RegExp` в ожиданиях | [Logging/RegExp.md](Logging/RegExp.md) |
| Внутренности перехвата | [Logging/Recorder.md](Logging/Recorder.md) |
| Писать тесты через `Assert::*` | [Assertions/Facade.md](Assertions/Facade.md) |
| Мигрировать старый тест | [Assertions/Migration.md](Assertions/Migration.md) |
