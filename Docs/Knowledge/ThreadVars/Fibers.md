# ThreadVars: фиберы и изоляция контекста

## Что вы получите

- У каждого фибера свои логгер, `C_Assert` и значения — без смешивания с
  основным потоком.
- Изменения в фибере не протекают наружу; родительские изменения доходят до
  фибера, если у него нет собственного override.

```php
Use \WLib\System\T_ThreadVars As ThreadVars;

$Fiber=New \Fiber(Static Function()
{
  ThreadVars::Fiber_Enter();
  ThreadVars::Set('mode', 'fiber');
  // ...
  ThreadVars::Fiber_Leave();
});
```

**Коротко для ИИ.** Внутри фибера `Current()` ищет структуру в
`Static::$Fibers[Spl_Object_Id(Fiber)]`. Долгоживущую структуру создаёт
`Fiber_Enter(?Self $Parent=Null)`, убирает `Fiber_Leave()`. Автоматической
привязки при старте `Fiber` нет; для временной вложенной области можно
использовать `Push()/Pop()`.

Исходник: `Src/WLib/System/ThreadVars.phpt`.
Основная карта: [README.md](../../../README.md).

---

## 1. API

```php
ThreadVars::Fiber_Id(): Int
ThreadVars::Fiber_Enter(?Self $Parent=Null, String $Name='Fiber'): Self
ThreadVars::Fiber_Leave(): Void
```

- `Fiber_Id()` — `Spl_Object_Id(Fiber::GetCurrent())` или `0` вне фибера.
- `Fiber_Enter($Parent)` — если у текущего фибера нет структуры, создаёт
  ребёнка `$Parent` (по умолчанию от корня) и запоминает его в
  `Static::$Fibers`. Повторный вызов возвращает уже созданную структуру.
- `Fiber_Leave()` — убирает структуру фибера из карты. Сама структура не
  очищается и не деинициализируется; если на неё есть ссылки, она остаётся
  доступной через них.

---

## 2. Пример

```php
$Parent=ThreadVars::Current();
$Key   ='key';

$Fiber=New \Fiber(Static Function() Use ($Parent, $Key)
{
  $Vars=ThreadVars::Fiber_Enter($Parent);
  $First=ThreadVars::Get($Key);
  $Vars->SetValue($Key, 'fiber');
  \Fiber::Suspend();
  $After=ThreadVars::Get($Key);
  ThreadVars::Fiber_Leave();
  Return [$First, $After];
});
```

- `First` берётся из родительской области (или её override'а).
- `SetValue()` внутри фибера меняет только структуру фибера.
- После `Fiber::Suspend()` код в основном потоке продолжает видеть прежнее
  значение.
- `Fiber_Leave()` выполняется явно; после него фибер снова видит корень, если
  не вошёл заново.

---

## 3. Наследование и изменения родителя

- Структура фибера — обычный ребёнок `$Parent`: работает lookup, кеш и
  override-барьер.
- Если родитель изменит значение во время `Fiber::Suspend()`, и у фибера нет
  собственного override, изменение дойдёт до кеша фибера через
  `_Propagate()`.
- Если у фибера есть собственный override, изменения родителя его не трогают.

---

## 4. Вложенные области в фибере

`ThreadVars::Push()`/`Pop()` внутри фибера работают как обычно: создаётся
ребёнок от текущей структуры фибера и записывается в `Static::$Fibers[id]`.
После нормального `Pop()` в `Fibers` восстанавливается родитель или запись
убирается, если родителем был корень.

У `Push()` внутри фибера без предварительного `Fiber_Enter()` родителем будет
корень (то есть отдельной долгоживущей структуры у фибера не будет).

---

## 5. Где это проверено

`Src/WLib/System/ThreadVars.Test.php`:

- `TestFiber` — изоляция override'ов, `Suspend/Resume`, изменение родителя,
  ленивое значение из фибера;
- `TestStaticGetters` — `Logger::Get()` и `C_Assert::Get()` подменяются в
  фибере и не протекают наружу.

```bash
php Tools/run_wlib_test.php8 /System/ThreadVars
cd Src/WLib && php TestAll.php8
```

---

## 6. Ограничения и подводные камни

- Нет автоматического входа/выхода контекста при старте/завершении `Fiber`:
  вызывай `Fiber_Enter()`/`Fiber_Leave()` явно.
- `Fiber_Leave()` не очищает `Cache`/`Overrides` и не деинициализирует детей;
  для этого нужен `DeInit()` (аварийно).
- `Init()`/`InitValue()` из фибера сохраняют default в корне. Фабрика,
  зависящая от override'а фибера, может «протечь» в другие контексты — см.
  [Model.md](Model.md).
- Другая уже существующая структура не увидит override, поставленный в фибере;
  это ожидаемая изоляция, а не «общий логгер на процесс».

---

## 7. Связанные страницы

- [Model.md](Model.md) — дерево, lookup, кеш, `Init`.
- [Scopes.md](Scopes.md) — `Push/Pop`, `DeInit`, диагностика.
- [Temporary_State.md](Temporary_State.md) — `SaveValue/RestoreValue` внутри
  фибера.
- [Logging/Lifecycle.md](../Logging/Lifecycle.md) — перехват логов в текущей
  структуре (в том числе в фибере).
