# Миграция тестов на `Assert::*`

## Что вы получите

- Можно переводить тесты построчно, не меняя смысла проверок.
- Старый трейт остаётся: миграция может быть постепенной.
- Табличное выравнивание сохранено — таблицы не разъезжаются.

```php
// было
$this->AssertSame($Expected, $Actual, 'payload');

// стало
Assert::Same($Expected, $Actual, 'payload');
```

**Коротко для ИИ.** В новых тестах используй статический фасад. При массовой
замене `$this->Assert*` → `Assert::*` проверь, что не заменяешь свойство
`$this->Assert` в `Log/Expect.phpt` и `Plan/RunState.phpt`, и восстанови
табличное выравнивание в затронутых блоках вызовов.

Основная карта: [README.md](../../../README.md).

---

## 1. Таблица замен

| Было | Стало |
|---|---|
| `$this->Assert($Cond, $Message)` | `Assert::Ok($Cond, $Message)` |
| `$this->AssertTrue(...)` | `Assert::True(...)` |
| `$this->AssertFalse(...)` | `Assert::False(...)` |
| `$this->AssertNull(...)` | `Assert::Null(...)` |
| `$this->AssertEquals(...)` | `Assert::Equals(...)` |
| `$this->AssertEqualsWithDelta(...)` | `Assert::EqualsWithDelta(...)` |
| `$this->AssertSame(...)` | `Assert::Same(...)` |
| `$this->AssertNotSame(...)` | `Assert::NotSame(...)` |
| `$this->AssertThrows(...)` | `Assert::Throws(...)` |

`$this->AssertThrows` в существующих тестах не встречался;
`Assert::Throws()` доступен для новых проверок.

Файлы без импорта получили:

```php
Use \WLib\UnitTest\Assert;
```

---

## 2. Что нельзя менять слепо

В двух библиотечных файлах `$this->Assert` — **свойство объекта**:

- `Src/WLib/UnitTest/Log/Expect.phpt` — `$this->Assert =$Assert;` и
  `$this->Assert->Ok(...)`;
- `Src/WLib/UnitTest/Plan/RunState.phpt` — `$this->Assert =$Assert;` и
  `$this->Assert->SetContext(...)`.

Их не заменяли. При массовой замене проверяй контекст: `$this->Assert` без
последующей `(` может быть свойством.

---

## 3. Совместимость

`Trait_UnitTest_Asserts` оставлен. Он делегирует старые имена в `C_Assert`:

- `Assert()`, `AssertTrue()`, `AssertFalse()`, `AssertNull()`;
- `AssertEquals()`, `AssertEqualsWithDelta()`, `AssertSame()`,
  `AssertNotSame()`, `AssertThrows()`.

`C_UnitTest_Case` по-прежнему подключает трейт (`Use Trait_UnitTest_Asserts`),
поэтому старые тесты могут работать без изменений. Новый код должен
использовать `Assert::*`: это единообразнее и не зависит от тестового класса.

---

## 4. Выравнивание при замене

Имена фасада короче трейтовых: `$this->AssertSame(` → `Assert::Same(` — на
5 символов, `$this->Assert(` → `Assert::Ok(` — на 3. Если строка входила в
общий столбец `(` с соседними вызовами другого вида, столбец ломается.

В таком блоке добавляй пробелы **перед** `(`, как принято для статических
вызовов WLib:

```php
Assert::Same     ('...', $value);
```

Примеры из работ:

- `URI/UUID/Test/Oittaa.Test.php` — две строки `Assert::Same` в блоке с
  `TestUnique(`; счётчик `(` 121→118, после правки снова 121;
- `System/ThreadVars.Test.php` — два блока с соседними
  `$Child2->SetValue/GetValue(`; счётчики `(` 64→67, `,` 17→20 (увеличение).

После массовой замены проверяй:

```bash
python Tools/align_check.py Src/WLib --out=align_report.txt
python Tools/align_check.py Src/WLib --check
```

`--out` показывает строки/колонки; `--check` сравнивает счётчики с
`Tools/alignment_baseline.json`. Базовая линия может отставать от `HEAD` —
разбирайся, какие падения относятся к твоей правке, а какие были до неё.

---

## 5. Связанные страницы

- [Facade.md](Facade.md) — API фасада и контекст `C_Assert`.
- [ThreadVars/Model.md](../ThreadVars/Model.md) — разрешение `C_Assert`.
- [Work_Log.md](../Work_Log.md) — список мигрированных файлов и проверки.
- [AI_Rules.md](../AI_Rules.md) — общие правила для ИИ.
