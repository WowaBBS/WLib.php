# ThreadVars: модель контекстов, lookup и кеш

## Что вы получите

- Один логгер, загрузчик и `C_Assert` на всё дерево контекстов — с локальными
  override'ами без глобальных правок.
- Наследование и кеширование: дочерняя область видит значение родителя, пока
  сама его не переопределила.
- Ленивое значение по умолчанию создаётся один раз в корне.

```php
Use \WLib\System\T_ThreadVars As ThreadVars;

$Top  =ThreadVars::Current()->CreateChild('Top');
$Child=$Top->CreateChild('Child');

$Top->SetValue('theme', 'dark');
echo $Child->GetValue('theme'); // dark — унаследовано
$Child->SetValue('theme', 'light');
echo $Top->GetValue('theme');   // dark — соседняя ветка не изменилась
```

**Коротко для ИИ.** `T_ThreadVars` — дерево контекстных словарей.
Значения по умолчанию живут в корне, дочерние области содержат override'ы и
кеши. `Get()` идёт по цепочке «кеш → свой override → родитель»; `Set()`
распространяет значение вниз до барьера override'а. Через `ThreadVars`
разрешаются `C_Loader::Get()`, `Logger::Get()` и `C_Assert::Get()`.

Исходник: `Src/WLib/System/ThreadVars.phpt`.
Основная карта: [README.md](../../../README.md).

---

## 1. Назначение

`ThreadVars` заменяет часть глобальных синглтонов деревом областей видимости:

- значения по умолчанию (загрузчик, логгер, `C_Assert`) лежат в корне;
- дочерняя область может переопределить ключ, не меняя соседей;
- наследование идёт вверх по `Parent`, найденные значения кешируются;
- фиберы получают отдельные структуры, не смешиваясь с основным потоком;
- временный override (например, перехват логов) ставится в текущую область,
  а не заменяет глобальный объект.

Это даёт единый механизм для изоляции тестов, фиберов и служебных подмен.

---

## 2. Модель данных

```text
Root (статический корень)
  ├── Cache:      [Key => value]
  ├── Overrides:  [Key => value]
  └── Children:   [Spl_Object_Id => WeakReference]
        │
        └── область теста / фибера / Push
              ├── Cache
              ├── Overrides
              ├── Parent
              └── Children (WeakReference)
```

- **Root** создаётся лениво, имя `Root`.
- **Current** — структура текущего фибера; вне фиберов или при отсутствии
  входа — корень. Подробнее о текущей области — в [Scopes.md](Scopes.md) и
  [Fibers.md](Fibers.md).
- **Parent** — сильная ссылка вверх, **Children** — слабые ссылки вниз.
  Ребёнок удаляет себя из `Children` родителя в `__Destruct()`.
- `Static::$Fibers` — карта `Spl_Object_Id(Fiber) => T_ThreadVars`; вне фибера
  используется id `0`.
- `Static::$MaxChildren` — максимальное наблюдавшееся число детей у одного
  родителя (диагностика, не ограничение).

---

## 3. Значения: Get/Init/Set

```php
ThreadVars::Get(String $Key): Mixed
ThreadVars::Init(String $Key, Mixed $Value): Mixed
ThreadVars::Set(String $Key, Mixed $Value): Mixed

GetValue(String $Key): Mixed
InitValue(String $Key, Mixed $Value): Mixed
SetValue(String $Key, Mixed $Value): Mixed
```

Статические методы работают с `Current()`, методы экземпляра — с конкретной
структурой.

- `GetValue($Key)` — ищет ключ в кеше/override/предках; при отсутствии
  возвращает `Null`.
- `SetValue($Key, $Value)` — устанавливает собственный override, обновляет
  свой кеш, если ключ там уже был, и распространяет значение вниз.
- `Init($Key, $Value)` / `InitValue($Key, $Value)` — **сохраняют значение по
  умолчанию в корне** (`Root()->SetValue()`) и возвращают значение, видимое
  в текущей/данной структуре. Если в текущей структуре уже есть override, он
  выигрывает, но значение по умолчанию всё равно перезаписывается в корне.
- `Set($Key, $Value)` — синоним `Current()->SetValue()`.

---

## 4. Lookup, кеш и распространение

### 4.1. Чтение

1. Если ключ есть в собственном `Cache`, вернуть его (включая `Null`).
2. Иначе, если ключ есть в собственном `Overrides`, использовать его.
3. Иначе рекурсивно спросить `Parent`.
4. Найденное значение записать в собственный `Cache`.
5. Отсутствующий ключ **не кешируется**.

```php
$Top  =ThreadVars::Current()->CreateChild('Top');
$Child=$Top->CreateChild('Child');

$Top->SetValue('key', 'root');
$Child->GetValue('key'); // 'root', значение закешировано в Child
```

### 4.2. Распространение и барьер override

Ключевое правило: **собственный override узла — барьер для изменений сверху**.
Если у ребёнка есть свой override, изменения родителя эту ветку не трогают.

`SetValue()` идёт вниз так:

- если у ребёнка есть собственный `Overrides[Key]` — ветка пропускается
  целиком вместе с потомками;
- если у ребёнка есть `Cache[Key]` — значение в кеше обновляется;
- обход продолжается к его детям, даже если сам ребёнок ничего не кешировал.

Именно это позволяет временно переопределить логгер в тесте или фибере и не
задеть соседние ветки.

### 4.3. `Init` и ленивые значения

Типичный паттерн ленивого синглтона:

```php
return ThreadVars::Get(Key::class)
  ?? ThreadVars::Init(Key::class, Factory());
```

`Init()` сохраняет результат `Factory()` в корне. Это значит:

- значение по умолчанию одно на всё дерево;
- фабрика должна зависеть только от глобальных/корневых данных, а не от
  override'ов конкретного фибера или теста;
- если фабрика в фибере создаст объект по override'у фибера, этот объект
  может «протечь» в корень и стать общим для других контекстов.

Проблема явно отмечена комментарием в `Init()`/`InitValue()`. До
проектирования полноценной интеграции фиберов с загрузчиком это известное
ограничение.

---

## 5. `Null`, отсутствие ключа и границы модели

- Отсутствующий ключ при чтении даёт `Null` и не кешируется.
- Явно сохранённый `Null` — действительное значение: он хранится в
  override/cache и отличим от отсутствия через `Array_Key_Exists()`.
- `SaveValue()`/`RestoreValue()` не различают отсутствие ключа и явный `Null`.
  Это допустимо для логгера, но не является универсальным снимком состояния;
  подробности и рецепт — в [Temporary_State.md](Temporary_State.md).
- Не мутируй `Cache`/`Overrides` напрямую в рабочем коде: это обходит
  распространение в потомков. Прямое чтение для отладки и тестов допустимо.
- Фабрика для `Init()` не должна зависеть от контекста (см. §4.3).

---

## 6. Где используется

| Потребитель | Что хранит/берёт | Механизм |
|---|---|---|
| `C_Loader::Get()` | загрузчик | `ThreadVars::Get(Static::class) ?? Init(..., _Get())` |
| `Logger::Get()` | логгер | то же, ключ `Logger::class` |
| `C_Assert::Get()` | текущий ассерт | то же, ключ `C_Assert::class` |
| `T_RunState::Begin()` | область теста | `Push('Test')`/`Pop()`; см. [Assertions/Facade.md](../Assertions/Facade.md) |
| `T_Expect` | override логгера | `SaveValue()`/`RestoreValue()`; см. [Logging/Lifecycle.md](../Logging/Lifecycle.md) |
| Отчёт UnitTest | базовый логгер | `C_Loader::_GetLogger()` в обход `ThreadVars`; см. [Logging/Logger.md](../Logging/Logger.md) |
| `C_Object_Base::GetLogger()` | логгер объекта | `$this->Object_GetLoader()->GetLogger()` |

Ключом служит полное имя класса (`Logger::class`, `C_Assert::class`,
`C_Loader::class`); строки должны совпадать.

---

## 7. Ловушки

1. `Init()`/`InitValue()` сохраняют default в корне; не передавай туда
   фабрику, зависящую от контекста.
2. `SaveValue()`/`RestoreValue()` — не универсальный снимок; см. §5.
3. При создании второго и последующих детей пишется warning через логгер
   загрузчика; это может зашумить лог.
4. `Current()` вне фибера возвращает корень; не сохраняй его как «всегда
   тестовую область».
5. Прямая запись в `Cache`/`Overrides` обходит распространение.
6. Для временной области используй `Push()/Pop()` с парным `Pop()`; для
   временной подмены значения — `SaveValue()/RestoreValue()`. Подробнее в
   [Scopes.md](Scopes.md) и [Temporary_State.md](Temporary_State.md).

---

## 8. Тесты

`Src/WLib/System/ThreadVars.Test.php`:

- `TestLookupCache` — кеш и наследование;
- `TestInit`, `TestLazyGetter` — значения по умолчанию и ленивое создание;
- `TestSetPropagation`, `TestSetOverrideBarrier` — распространение и барьер;
- `TestMissing` — отсутствующий ключ и сохранённый `Null`;
- `TestStaticGetters` — `C_Loader`, `Logger`, `C_Assert` и фиберные override'ы.

Запуск:

```bash
php Tools/run_wlib_test.php8 /System/ThreadVars
cd Src/WLib && php TestAll.php8
```

---

## 9. Связанные страницы

- [Scopes.md](Scopes.md) — `Push/Pop`, `CreateChild`, `DeInit`, диагностика.
- [Fibers.md](Fibers.md) — `Fiber_Enter/Leave` и изоляция фиберов.
- [Temporary_State.md](Temporary_State.md) — `SaveValue/RestoreValue`.
- [Logging/Logger.md](../Logging/Logger.md) — контекстный и базовый логгер.
- [Assertions/Facade.md](../Assertions/Facade.md) — контекст `C_Assert`.
