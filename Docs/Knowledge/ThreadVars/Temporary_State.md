# ThreadVars: временное состояние `SaveValue/RestoreValue`

## Что вы получите

- Временная подмена логгера или другого объекта в текущей области — без
  `Push()` и без глобальной замены.
- Прежнее значение и кеши потомков восстанавливаются одним вызовом.
- Вложенные подмены работают: каждый уровень сохраняет своё состояние.

```php
Use \WLib\System\T_ThreadVars As ThreadVars;
Use \WLib\Log\Logger;

$Vars=ThreadVars::Current();
$Old =Logger::Get();
$State=$Vars->SaveValue(Logger::class);

$Vars->SetValue(Logger::class, $MyLogger);
// ... работа под временным логгером ...
$Vars->RestoreValue(Logger::class, $State, $Old);
```

**Коротко для ИИ.** Для временной подмены значения в **текущей** структуре
используй `SaveValue($Key)`, затем `RestoreValue($Key, $State, $OldValue)`.
Это не создаёт новую область и не требует `Push()`. Пара рассчитана на
значения-объекты (например, логгер); она не различает отсутствие ключа и
явный `Null`.

Исходник: `Src/WLib/System/ThreadVars.phpt`.
Основная карта: [README.md](../../../README.md).

---

## 1. Контракт

```php
$State=$Vars->SaveValue($Key);
// ... временный override или изменение ...
$Vars->RestoreValue($Key, $State, $OldValue);
```

`SaveValue()` возвращает:

```php
[
  $this->Overrides[$Key] ?? Null,
  $this->Cache    [$Key] ?? Null,
]
```

`RestoreValue()`:

1. вызывает `SetValue($Key, $Value)` — это выставляет override и обновляет
   кеши потомков, пока ветка не встретит собственный override;
2. если `$State[0] !== Null`, возвращает прежний override, иначе удаляет
   override у текущей структуры;
3. если `$State[1] !== Null`, возвращает прежний кеш, иначе удаляет запись
   кеша.

---

## 2. Важно: это не универсальный снимок

- Отсутствие ключа и явный `Null` неотличимы (оба дают `Null` в `?? Null`).
- Если в override или cache явно хранится `Null`, восстановление удалит
  запись, а не вернёт `Null`.
- Для значений-объектов (логгер, ассерт) это безопасно: их override/cache
  никогда не равны `Null`.
- `RestoreValue()` не откатывает произвольные записи потомков и не вызывает
  `DeInit()`.
- Состояние нужно сохранять **до** подмены и восстанавливать сразу после неё,
  не мешая вложенным подменам.

---

## 3. Как это использует `ExpectLog`

- `ExpectLog()` сохраняет `Logger::class` в `ThreadVars::Current()`.
- Затем ставит `C_Recorder` в override текущей структуры.
- `Done()` восстанавливает прежний логгер и состояние кеша.
- Никакого `Push()`/`Pop()` при этом нет; текущая структура остаётся той же.

Именно этот приём применяет `T_Expect::__Construct()`/`Done()`; для обычного
кода достаточно `Assert::ExpectLog()`. Подробнее о жизненном цикле — в
[Logging/Lifecycle.md](../Logging/Lifecycle.md) и
[Logging/ExpectLog.md](../Logging/ExpectLog.md).

---

## 4. Где проверено

- `ThreadVars.Test.php` проверяет отсутствие ключа и сохранённый `Null`
  (`TestMissing`), но отдельного полного теста `SaveValue/RestoreValue` нет.
- `UnitTest/Log.Test.php::TestLoggerRestore` проверяет отсутствие `Push()`,
  вложенность и восстановление логгера.
- Отдельные CLI-прогоны подтвердили восстановление логгера и
  `SaveValue('WLib\Log\Logger')` до/после `ExpectLog`, в том числе без
  тесткейса.

---

## 5. Связанные страницы

- [Model.md](Model.md) — `Cache`/`Overrides`, lookup и `Init`.
- [Scopes.md](Scopes.md) — `Push/Pop` для новой области.
- [Logging/Lifecycle.md](../Logging/Lifecycle.md) — как `ExpectLog` использует
  этот контракт.
- [Logging/Logger.md](../Logging/Logger.md) — выбор логгера.
