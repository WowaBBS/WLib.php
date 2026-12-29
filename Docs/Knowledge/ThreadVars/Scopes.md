# ThreadVars: области, очистка и диагностика

## Что вы получите

- Временная область создаётся одной строкой; о передаче контекста вглубь
  думать не нужно.
- Забытые вложенные контексты не остаются висеть: `Pop()` предупредит и
  очистит лишних детей.
- Понятная диагностика дерева: подписи, путь и отступы потомков.

```php
Use \WLib\System\T_ThreadVars As ThreadVars;

$Vars=ThreadVars::Push('import');
ThreadVars::Set('mode', 'dry-run');
// ... работа сценария ...
ThreadVars::Pop($Vars);
```

**Коротко для ИИ.** Новую временную область создаёт `Push()`, выходит из неё
`Pop($Vars)`. `CreateChild()` создаёт ребёнка, не делая его текущим. `Pop()`
при чужих или оставшихся дочерних структурах пишет warning и деинициализирует
детей. `DeInit()` — аварийная рекурсивная очистка, а не обычный выход из
области.

Исходник: `Src/WLib/System/ThreadVars.phpt`.
Основная карта: [README.md](../../../README.md).

---

## 1. Корень и текущая область

`Root()` — статический корень; `Current()` — структура текущего фибера или
корень. Модель дерева, lookup и кеш описаны в [Model.md](Model.md).
Работа с фиберами — в [Fibers.md](Fibers.md).

Для временной области используются `Push()/Pop()`. `T_RunState` делает именно
это на время запуска тест-кейса.

---

## 2. Push/Pop/CreateChild

```php
ThreadVars::Push(String $Name='Scope'): Self
ThreadVars::Pop(Self $Vars): Void
$Vars->CreateChild(String $Name='Child'): Self
```

- `Push()` создаёт ребёнка от `Current()` **и** делает его текущим для этого
  фибера.
- `Pop($Vars)` восстанавливает родителя `$Vars`. В нормальном случае текущая
  структура должна совпадать с `$Vars`, а детей у неё быть не должно.
- `CreateChild()` создаёт ребёнка **не делая** его текущим. Удобно для
  локальных проверок и изолированных lookup'ов.

### Аномалии Pop

Если `ThreadVars::Current() !== $Vars` или у `$Vars` остались дочерние
структуры:

1. пишется warning через логгер загрузчика:
   `ThreadVars: Pop <path> but current is <path>, children: N`;
2. все прямые дети `$Vars` рекурсивно деинициализируются (`DeInit()`);
3. `$Vars->Children` очищается;
4. затем восстанавливается родитель `$Vars`.

Это защита от забытых вложенных контекстов. `Pop()` **не** очищает собственные
`Cache`/`Overrides` `$Vars` ни в нормальном, ни в аномальном случае: при
аномалии он деинициализирует только детей.

---

## 3. `DeInit()`

```php
DeInit(): Void
```

Рекурсивно:

- деинициализирует всех детей;
- удаляет себя из `Children` родителя;
- убирает все записи `Static::$Fibers`, указывающие на эту структуру;
- очищает `Cache`, `Overrides`, `Children`, `Parent`.

`DeInit()` — аварийная/завершающая очистка. Для нормального выхода из
временной области используй `Pop()`.

---

## 4. Дети, слабые ссылки и диагностика

- `Children` — массив `Spl_Object_Id => WeakReference`; родитель не держит
  ребёнка сильной ссылкой.
- `__Destruct()` ребёнка удаляет его из `Children` родителя.
- `Static::$MaxChildren` хранит максимум одновременно существующих детей
  (диагностика, не лимит).
- При создании второго и последующих детей пишется warning через логгер
  загрузчика. Это может зашумить лог, если детей много.

### Пути и дерево

```php
$Vars->GetLabel();                      // Name#ObjectId
$Vars->GetPath();                       // путь от корня через родителей
$Vars->GetTree();                       // поддерево с отступом 2 пробела
ThreadVars::Path($OtherVars);            // путь к указанной структуре
ThreadVars::Tree($OtherVars);            // дерево от указанной структуры
```

`ThreadVars::Path()` без аргумента берёт `Current()`, `ThreadVars::Tree()` —
корень. `GetLabel()` помогает различить структуры с одинаковыми именами.

---

## 5. Рецепты

### 5.1. Изолированная временная область

```php
$Vars=ThreadVars::Push('Import');
Try
{
  ThreadVars::Set('tmp', 'value');
  // ...
}
Finally
{
  ThreadVars::Pop($Vars);
}
```

### 5.2. Отладка дерева

```php
echo ThreadVars::Path(); // путь от корня к текущей структуре
echo ThreadVars::Tree(); // всё дерево от корня
```

### 5.3. Временный override логгера

Для подмены **значения** внутри уже существующей области используется не
`Push()`, а `SaveValue()`/`RestoreValue()` — см.
[Temporary_State.md](Temporary_State.md).

---

## 6. Инварианты и подводные камни

1. `Push()` всегда должен иметь парный `Pop()`. `T_RunState` делает это в
   деструкторе; в ручном коде используй `try/finally` или объект-хранитель.
2. `ExpectLog()` не делает `Push()`; его состояние восстанавливается через
   `SaveValue()/RestoreValue()` в текущей структуре.
3. `CreateChild()` не меняет `Current()`; не ожидай, что значения ребёнка
   станут видны как текущие.
4. Очистка `DeInit()` не возвращает родителя в `Current()` автоматически —
   она удаляет структуру из всех записей `Fibers`. Для нормального выхода
   используй `Pop()`.
5. `Fiber_Leave()` не очищает структуру, если на неё остались ссылки; очистка
   `DeInit()` — отдельное действие.
6. Приватные/рабочие мутации `Cache`/`Overrides` напрямую обходят
   распространение; для изменений используй методы.

---

## 7. Тесты

`Src/WLib/System/ThreadVars.Test.php`:

- `TestWeakChildren`, `TestChildrenStats` — слабые дети и статистика;
- `TestNamesPathTree` — подписи, пути, дерево;
- `TestDeInit` — рекурсивная очистка;
- `TestPopAnomaly` — аномальный `Pop`;
- `TestRunContext`, `Test_Inner` — `Push/Pop` через `T_RunState`.

```bash
php Tools/run_wlib_test.php8 /System/ThreadVars
cd Src/WLib && php TestAll.php8
```

---

## 8. Связанные страницы

- [Model.md](Model.md) — дерево, lookup, кеш, `Init`.
- [Fibers.md](Fibers.md) — фиберы.
- [Temporary_State.md](Temporary_State.md) — сохранение и восстановление
  значения.
- [Assertions/Facade.md](../Assertions/Facade.md) — `ThreadVars::Push('Test')`
  в `T_RunState`.
- [Logging/Lifecycle.md](../Logging/Lifecycle.md) — override логгера в текущей
  структуре.
