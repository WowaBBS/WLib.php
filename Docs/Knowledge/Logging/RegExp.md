# `RegExp` и `Assert::LogRegExp`

## Что вы получите

- Регулярные выражения прямо в ожиданиях — без ручной сборки строк.
- Можно проверять часть сообщения или всю строку.
- В обычном логе объект остаётся читаемым: `RegExp(/.../)`.

```php
Use \WLib\UnitTest\Assert;
Use \WLib\Log\Logger;

$Log=Assert::ExpectLog('Warning', [
  ['Warning', 'Загружено ', Assert::LogRegExp('/\d+/'), ' файлов'],
]);
Logger::Warning('Загружено ', 12, ' файлов');
$Log->Done(); // False — совпало
```

**Коротко для ИИ.** `Assert::LogRegExp($Pattern)` возвращает
`WLib\UnitTest\Log\T_RegExp`, реализующий `WLib\Debug\I_Custom`. В ожидаемом
логе объект пишет уникальный placeholder, который при компиляции превращается
в regex; в обычном логе выводится читаемо: `RegExp(/.../)`. Глобальной
функции `RegExp()` и модуля `RegExpFunction.phpm` нет.

Исходник: `Src/WLib/UnitTest/Log/RegExp.phpt`.
Основная карта: [README.md](../../../README.md).

---

## 1. Использование

### 1.1. Внутри частей сообщения

```php
['Warning', 'Duration ', Assert::LogRegExp('/\d+\.\d+/'), ' seconds']
```

Строка ожидания компилируется в regex, который проверяет её целиком
(`^...$`): литеральные части экранируются, тела regex вставляются в
незахватывающих группах.

### 1.2. Regex всей строки

```php
['RegExp', '/^\[Warning\] Duration \d+\.\d+ seconds$/']
```

или объектом:

```php
Assert::ExpectLog('Warning', [
  Assert::LogRegExp('/^\[Warning\] line \d+$/'),
]);
```

Здесь pattern передаётся в `preg_match()` как есть: якоря `^`/`$`, если они
нужны, ставьте сами. Уровень для такой записи не задаётся.

---

## 2. Как работает placeholder

### 2.1. В ожидаемом логе

1. `T_Expect::_RenderExpected()` создаёт `C_Format` с `EnableRegExp=True`.
2. При встрече `T_RegExp` вызывается `Debug_Write($To)` →
   `C_Format::WriteRegExp()`.
3. `WriteRegExp()` пишет в поток токен
   `\x1FLogRegExp_<id_форматтера>_<номер>\x1E` и сохраняет
   `$RegExps[token] = T_RegExp`.
4. `T_Expect` разбивает строку по placeholder'ам, экранирует литеральные куски
   через `preg_quote()`, вставляет regex'ы в `(?:...)`, выбирает разделитель
   из набора `~ # % ! @ ; : | ^ & * + , . ? / ' " =`, которого нет в телах,
   валидирует результат.
5. Для сообщения об ошибке placeholder'ы заменяются обратно на
   `RegExp(/.../)`.

### 2.2. В обычном и фактическом логе

`T_RegExp::Debug_Write()` проверяет, является ли форматтер ожидающим
`C_Format` с включённым `EnableRegExp`:

- для ожидаемого форматтера — placeholder;
- для обычного форматтера и для `C_Recorder` при рендере фактического лога
  (`EnableRegExp=False`) — читаемый текст `RegExp(<pattern>)`.

Поэтому `T_RegExp` можно передавать и в реальный лог: он не ломает вывод.

---

## 3. Разбор pattern

`T_RegExp::__Construct()`:

- требует корректный разделитель: первый символ не буква/цифра, не `\` и не
  пробел;
- ищет последний незаэкранированный разделитель;
- разделяет pattern на `Source` и `Modifiers`;
- бросает `InvalidArgumentException` при ошибке.

`GetInlinePattern()` встраивает поддерживаемые модификаторы `imsxUJ` как
inline-группу `(?модификаторы:...)` (например, `(?i:...)`). При других
модификаторах возвращает `(?:...)` без них — проверяйте экзотические
модификаторы отдельно.

---

## 4. Ограничения

- В `['RegExp', pattern]` нет автоматических якорей.
- Regex внутри `[Level, ...parts]` якорится на всю строку автоматически.
- Неподдерживаемые модификаторы при вставке в часть могут быть потеряны
  (`GetInlinePattern()`).
- Некорректный pattern в `['RegExp', ...]` даёт провал
  `Invalid regexp: ...`; при создании `T_RegExp` ошибка бросается сразу.
- Regex проверяется по строке, отрендеренной из `Message`-частей; `Dump`/
  `Stack`/`Exception` в неё не входят (см. [Recorder.md](Recorder.md)).

---

## 5. Где проверено

- `UnitTest/Log.Test.php::TestRegExp` — `T_RegExp` в части и `['RegExp', ...]`.
- `UnitTest/Log.Test.php::TestRegExpInNormalLog` — читаемый вид
  `RegExp(/.../)` в фактическом логе.
- Отдельные CLI-прогоны без тесткейса — см. [Standalone.md](Standalone.md).

---

## 6. Связанные страницы

- [ExpectLog.md](ExpectLog.md) — API и все форматы ожиданий.
- [Recorder.md](Recorder.md) — рендер фактических логов и сопоставление.
- [Lifecycle.md](Lifecycle.md) — установка и завершение проверки.
- [Standalone.md](Standalone.md) — проверка без тесткейса.
