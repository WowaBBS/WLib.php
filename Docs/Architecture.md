# WLib: устройство и разбор частей

WLib — библиотека на чистом PHP без composer, PSR-4 и внешних зависимостей.
Своя загрузка классов, свой протокол объектов, свой шаблонизатор, свой слой БД,
свои потоки, XML, кодировки, регэкспы и тесты. Исторически это второе поколение
библиотек `units`/`wlib` 2002 года (см. `Legacy_Lineage.md`), переписанное
на современный PHP с сохранением стиля.

Объём: 610 файлов, ~62 000 строк, 21 подсистема.

Специализированная база знаний по контекстам, логгеру, проверке логов и
утверждениям — [README.md](../README.md).

---

## 1. Как библиотека подключается

Точка входа — `Src/WLib/Using.php`:

```
<?
 if(!IsSet($Loader))
 {
   If(!Class_Exists('C_Object_Loader'))
     Include_Once 'Object/Loader.phpc';

   $Loader=C_Object_Loader::Get();
 }
?>
```

`C_Object_Loader::Get()` — синглтон загрузчика. Он создаёт `C_Loader` и вызывает
`Loader_Init(DirName(__DIR__))`, то есть регистрирует корень `Src/WLib` как
библиотеку `WLib` с префиксом пространства имён `WLib\`, после чего сразу
загружает два файла: `/Object/Base` (базовый объект) и `/Log/Item` (запись лога).

Приложение обычно не подключает файлы напрямую: `Using.php` ищется вверх по
дереву (так делает `TestAll.php8`), а дальше всё идёт через `$Loader`.

---

## 2. Загрузчик: главная механика

Файл `Object/Loader.phpc` — фундамент. Всё остальное существует потому, что
он умеет находить и подключать файлы.

### 2.1. Включение внутри метода

`C_Loader::_Include()` подключает файл библиотеки через `include` **внутри
метода**. Поэтому на верхнем уровне любого файла `Src/WLib`:

- `$this` — это загрузчик, а не объект и не «контекст»;
- `$Loader` — переменная, извлечённая из аргументов (`Extract($Include_Vars)`);
- `$this->Load_Class('/Object')`, `$this->Parent_Class('/Object')`,
  `$this->Log(...)`, `$this->Load_Type('/Debug/Table/List')` — вызовы загрузчика.

Это ключ к чтению всего кода библиотеки: строки вида
`$this->Parent_Class('/Object');` в начале файла — не наследование, а просьба
загрузить базовый класс до объявления текущего.

### 2.2. Имя → путь → класс

Любое имя библиотеки начинается с `/` и состоит из сегментов:
`/Inet/HTTP/Request`.

`_Load_Lib($Name, $Mode, $Type)` делает следующее:

1. Определяет вид библиотеки (`Class`, `Type`, `Module`, …) по таблице
   `T_LibType` — от вида зависят расширение файла и префикс класса.
2. Ищет файл в зарегистрированных путях: сначала `Имя.phpc`, потом
   `Имя.Class.php` (`$LibType->Ext`, затем `$LibType->Extension`).
3. Подключает найденный файл.
4. Проверяет, что объявлен класс, и возвращает его имя.

Класс может быть объявлен двумя способами, и загрузчик принимает оба:

| Способ | Имя класса | Пример |
|---|---|---|
| пространство имён | `WLib\Object\C_Loader` | `NameSpace WLib\Object; Class C_Loader` |
| легаси, плоское | `C_Object_Loader` | `C_` + путь + имя |

`_Check_Finish()` выбирает существующее имя, а проигравшее создаёт алиасом
(`Class_Alias`). Поэтому новый код пишется с `NameSpace`, а старые вызовы
`C_Inet_HTTP_Request` продолжают работать.

Фактическая картина: `NameSpace` объявлен только в 21 файле из 610 —
`Object/*`, `Debug/*`, `Log/Logger.php`, `Tmpl` — нет, `Tmpl` плоский.
Остальные файлы используют плоское имя `C_Путь_Имя`. Оба варианта загрузчик
принимает на равных, поэтому оба живут рядом: namespace — там, где файл
переписывался последним, плоские имена — во всём остальном дереве.

### 2.3. Автозагрузка

`T_AutoLoad` регистрирует `Spl_AutoLoad_Register`. При запросе неизвестного
класса он смотрит на префикс имени и восстанавливает путь:

```
C_      → Class      T_      → Type       I_   → Interface
E_      → Enum/Exception      Test_ → UnitTest   Trait_ → Trait
S_      → Struct     (без префикса) → Module/Lib
```

Дальше имя режется по `\` (для FQCN) или по `_` (для легаси) и грузится
в «безопасном» режиме: если файл не найден, исключения нет, только запись
в лог «Class … wan't preloaded».

Практическое следствие: **новый класс не нужно нигде регистрировать**. Достаточно
положить файл с правильным расширением и именем — автозагрузка его найдёт.
А вот модуль с функциями (`.phpm`) автозагрузкой не находится: его подключают
явно (`$this->Load_Module('/Array')` или `Require_Once`).

Дальше в разделе «Ядро: Object и загрузчик» эта механика разобрана по шагам,
с номерами строк.

### 2.4. Виды библиотек

Таблица из `Object/LibType.phpt` — это и есть соглашение об именах:

| Вид | Расширение | Префикс | Пример |
|---|---|---|---|
| Lib | `.Lib.php`, `.php` | — | `Using.php` |
| Module | `.Module.php`, `.phpm` | — | `Array.phpm` |
| Class | `.Class.php`, `.phpc` | `C_` | `Object/Loader.phpc` |
| Interface | `.Interface.php`, `.phpi` | `I_` | `Debug/Custom.phpi` |
| Enum / Exception | `.Enum.php`, `.Exception.php`, `.phpe` | `E_` | `Inet/HTTP/Status.phpe` |
| UnitTest | `.Test.php`, `.phput` | `Test_` | `UnitTest/Case.phpc` |
| Trait | `.Trait.php`, `.phpt` | `Trait_` | `UnitTest/Asserts.Trait.php` |
| Type | `.Type.php`, `.phpt` | `T_` | `Object/LibPath.phpt` |
| Struct | `.Struct.php`, `.phpt` | `S_` | — |

Поле `NS` в `T_LibType` — не пространство имён, а номер группы в реестре
загруженных имён (`$this->_Libs[NS][Name]`). Lib и Module делят группу 0,
Class — 1, Interface — 2 и так далее; в группе хранится либо имя загруженного
класса, либо `True` (загрузка идёт — защита от рекурсии), либо `False`
(негативный кэш).

---

## 3. Протокол объектов

Базовый класс — `C_Object_Base` (`Object/Base.phpc`), от него наследуется
`C_Object` (`Object.phpc`).

```
C_Object_Base
├── Object_Loader      — загрузчик, создавший объект
├── Object_Inited      — прошла ли инициализация
├── __Construct(Array $Args)
│     ├── $Loader->OnCreated($this, $Args)
│     ├── _Init($Args)          ← переопределяется
│     └── проверка Object_Inited
├── Dispose()
│     ├── _Done()               ← переопределяется
│     ├── _Dispose()            ← переопределяется
│     └── $Loader->OnDestroyed($this)
└── __Destruct() → Dispose()
```

Правила:

- конструктор финальный: наследник переопределяет `_Init`, а не `__Construct`;
- освобождение — только через `Dispose()`, а не через `__destruct`;
- `_Done()` — «завершить работу», `_Dispose()` — «отпустить ресурсы»;
- всё создаётся через загрузчик: `$this->Create_Object('/Path/Name', $Args)`
  (в аргументы автоматически подставляется `Object_Loader` и `Object_Outer`);
- синглтоны — `$this->Get_Singleton('/Path/Name', $Args)`, ключ включает
  сериализованные аргументы;
- загрузчик ведёт `WeakMap` живых объектов и при `Dispose` проверяет, что
  ничего не осталось (`CheckHasntDestroyed`);
- `T_ShutDown` гасит загрузчик на завершении запроса.

---

## 4. Логирование и отладка

Ошибки не разбрасываются `echo` и не превращаются в иерархию исключений.
Штатный способ — запись в лог:

```
      Return $this->Log('Error', 'Lib`s name "', $Name, '" should be started with /');
```

`Log()` возвращает объект-запись `T_Log_Item` с цепочкой:
`->Ret($value)` (вернуть значение из метода), `->Dump($var)` (приложить дамп),
`->BackTrace()` (приложить стек). Уровни: Debug, Progress, Log, Note, Warning,
Error, Fatal (`Log/Level.phpt`).

`$Loader->Dump($var)` идёт в `Debug\Manager` и пишет в `Debug.txt` рядом
с проектом. Дамп объектов — через `ToDebugInfo()`/`__debugInfo()`, где
`_Debug_Info()` вычищает служебные поля.

Логгер выбирается через `ThreadVars`: `Logger::Get()` и
`C_Loader::Get()->GetLogger()` возвращают логгер текущего контекста;
`C_Loader::_GetLogger()` — базовый логгер в обход override'ов (им пользуется
отчёт UnitTest). Перехват логов для проверок ставится как временный override
в текущей структуре; подробности — в
[Logging/ExpectLog.md](Knowledge/Logging/ExpectLog.md).

---

## 5. Тесты

`UnitTest` — свой мини-фреймворк: `Case` (база теста), `Suite` (обход каталога
и запуск), `Context` (аргументы и результаты), `C_Assert` (утверждения),
`Assert` (статический фасад). `Trait_UnitTest_Asserts` оставлен для
совместимости.

Тест — это класс `Test_<Path>_<Name>` в файле `.phput` или `.Test.php`,
с методом `Test_Run()`. Запуск: `Src/WLib/TestAll.php8` находит `Using.php`
вверх по дереву, создаёт `/UnitTest/Suite` и обходит каталог.

Особенность: утверждения возвращают `True`, если проверка **провалилась**
(инверсия сохранена от цепочки `->Ret()`); новый код использует
`Assert::True()`, `Assert::Same()` и т. п. `C_Assert::Get()` разрешается через
`ThreadVars`; `T_RunState` на время теста создаёт `ThreadVars::Push('Test')` и
ставит контекст. Проверка логов — `Assert::ExpectLog()`. Подробности и рецепты —
в [Assertions/Facade.md](Knowledge/Assertions/Facade.md) и
[Logging/ExpectLog.md](Knowledge/Logging/ExpectLog.md).

---

## 6. Карта подсистем

| Слой | Подсистема | Файлов | Назначение |
|---|---|---|---|
| Ядро | `Object` | 14 | загрузчик, базовый объект, виды библиотек, автозагрузка |
| Ядро | `UnitTest` | 4 | тесты и утверждения |
| Ядро | `EventLoop` | 10 | цикл событий: таймеры, I/O, фиберы, остановка |
| Ядро | корень | 5 | `Array.phpm`, `Strings.phpm`, `Using.php`, `TestAll.php8` |
| Данные | `BD` | 68 | БД: соединения, таблицы, дескрипторы, запросы, SQL |
| Данные | `Cache` | 18 | файловый кэш значений |
| Данные | `Serialize` | 15 | JSON, CSV, PHP-код, сериализация объектов |
| Данные | `Storage` | 6 | слой хранения (сериализация + поток) |
| Данные | `Type` | 3 | мультиотображения |
| Ввод-вывод | `FS` | 69 | пути, драйверы ФС, атрибуты, поиск |
| Ввод-вывод | `Stream` | 21 | байтовые потоки и прокси |
| Сеть | `Inet` | 67 | HTTP, URL, MIME, сокеты, WebDAV |
| Представление | `Tmpl` | 73 | шаблонизатор (два поколения) |
| Представление | `XML` | 28 | разбор и сборка XML/HTML, CSS-правила |
| Платформа | `System` | 38 | окружение, процессы, реестр, потоки |
| Платформа | `Log` | 42 | уровни, форматы, обработчики, логгеры |
| Платформа | `Debug` | 31 | дамп, таймеры, измерения, таблицы |
| Платформа | `CharSet` | 19 | кодировки UTF-8/16/32, детекторы, перекодировка |
| Платформа | `RegExp` | 31 | построение и разбор регулярных выражений |
| Платформа | `Parser` | 15 | бинарный и текстовый разбор, токенайзер |
| Платформа | `URI` | 29 | UUID (RFC 4122) и пути |
| Платформа | `Archive` | 14 | 7-Zip, ZIP, LZ4 |

Порядок разделов ниже — от ядра к прикладным слоям. Каждый раздел описывает:
что делает часть, из каких файлов состоит, как устроена, какие контракты
нельзя нарушать, в каком она состоянии и как в ней применяется стиль.

---

## 7. Сквозные инварианты

Их проверяет любой, кто меняет код, независимо от подсистемы:

1. **Один загрузчик.** Объекты создаются только через `$Loader`; `new` вне
   `_Create_Object` — исключение.
2. **Один протокол объекта.** `_Init`/`_Done`/`_Dispose`, финальный
   `__Construct`, освобождение через `Dispose`.
3. **Один способ сообщать об ошибке.** `$this->Log(...)` с цепочкой `Ret/Dump`;
   исключения — для исключительного.
4. **Одно соглашение об именах.** Расширение ↔ вид ↔ префикс ↔ пространство
   имён (таблица в разделе 2.4).
5. **Один стиль.** 2 пробела, `<?`, заглавные ключевые слова, операторы без
   пробелов, табличное выравнивание (`Coding_Rules.md`, `Table_Alignment.md`).
6. **cp1251 в коде, UTF-8 в документации.** LF, без BOM.

---

## 8. Состояние: что работает, что сломано

Разбор статический: PHP в среде анализа не было, тесты не запускались, поэтому
«сломано» ниже — это либо синтаксическая ошибка, либо вызов несуществующего
метода/файла, либо заведомо недостижимая ветка.

Новое поколение — `ThreadVars`, проверка логов (`Assert::ExpectLog`) и фасад
`Assert` — проверено тестами; см. [README.md](../README.md). Таблица ниже —
исторический статический срез остальных подсистем.

### 8.1. По подсистемам

| Подсистема | Состояние |
|---|---|
| Object | ядро работает; `Object()` и `Using_*`/`Begin_*` — заглушки, `Release.phpc` пуст |
| UnitTest | работает; приватные методы не фильтруются, опечатка `$Dir` в `Suite` |
| Array, Strings | работают; в `Strings` copy-paste `End_Module('/Array')`, рекурсия в `AddFStr` |
| BD | работает связка `Base`+`MySql`; `Descr`/`Expr\Op`/`Query`/`Old` — заброшены |
| Cache | работает; `Sub` пуст, кэш атрибутов FS не реализован |
| Serialize | JSON/PHP/AsIs работают; CSV — заготовки, `Json\Custom` неработоспособен |
| Storage | `Stream` работает; `Remove`/`Backup` закомментированы |
| FS | ядро (`Path`, `System`, `Node`, `Attr`) работает; `Router`/`Mixed`/`Config`/`Param` недоделаны |
| Stream | работает; `Sub::Write`, `Ranges`, `Mode` (NotExist/NotExists) — дефекты |
| Inet | WebDAV и Web работают; HTTP-клиент нерабочий (URL переписан, методов нет) |
| Tmpl | роутинг, скины, `Vars` работают; `Base/Manager` пуст, `Navigator` не сохраняет историю |
| Tmpl W2 | компилятор и теги работают; теги `Tags/Paths/*` неверно объявляют `SetAttr` |
| XML | разбор/сборка работают (`test3`, `test4`); CSS-правила нерабочие, `Convert`/`Builder` не вызываются |
| System | `Exec`, `Env`, `Prop`, `StdRegProv` работают; WshShell/потоки — заглушки |
| Log | логгеры и хендлеры работают; `Format\Html` пуст, `Logger\Output` наследует не то |
| Debug | дамп/таймеры/измерения работают; `Context` помечен на удаление, `Table\Make::ToMap` узок |
| CharSet | UTF-8/16/32 и детекторы работают; `Utf16` с опечаткой в `Parent_Class` |
| RegExp | построение работает частично; `Node/Optimizer` отсутствует, `Code` теряет результат |
| Parser | bin/text читаются; heredoc/атрибуты (`Type/TODO`) не разобраны |
| URI | UUID RFC 4122 работает; `HashSpace` сломан (дубль имени класса) |
| Archive | 7-Zip `App`/`Exec`, ZIP-билдер работают; `7Zip\File` рекурсивен, LZ4 без дефолта |

### 8.2. Первое, что стоит починить

Общая дыра, которая бьёт по всем подсистемам: `Str_Starts_With` и
`Str_Ends_With` используются в 12 местах (`Object/AutoLoad.phpt:33`,
`UnitTest/Suite.phpc:16,64,68`, `CharSet/Detect/Base.phpc:41`,
`CharSet/Detect/Manual.phpc:38`, `RegExp/Node/Validator.phpc:55`,
`URI/UUID/Factory.phpc:102,111,112`), но **не объявлены ни в одном файле
дерева**. Автозагрузка вызывает `Str_Starts_With` на каждом неизвестном классе,
то есть без этой функции библиотека падает на первом же autoload. Либо она
приходит из приложения (как в старых `units`), либо её надо добавить
в `Strings.phpm`.

Ошибки, из-за которых код не работает вообще:

1. `XML/CSS/Rule.phpc:50` — `ForEach($Res[0]As $k->$tmp)` — синтаксис; файл
   не подключается, а `Rules.phpc` его требует.
2. `System/Registry/Driver/WshShell.phpc:11` — `Super::_Init($Vars)` при
   неопределённом `$Vars`; это не PHP.
3. `CharSet/Utf16.phpc:2` — `$this->PArent_Class(...)`: регистр метода не совпадает.
4. `Archive/7Zip/File.phpc:41,46` — `Pack`/`UnPack` вызывают сами себя.
5. `URI/UUID/HashSpace.phpc:8` — объявляет имя, занятое в `NameSpace.phpc`.
6. `RegExp/Char/Builder.phpc:17,101` — вызов несуществующего
   `CharCodesToRegexp` и загрузка отсутствующего `/RegExp/Node/Optimizer`.
7. `Tmpl/Skin/Node.phpc:2` — `Define_Class`, которой нет в загрузчике.
8. `Object/Indexed.phpc:11-14` — конструктор не зовёт родителя.
9. `Object/Loader.phpc:262` — `$TypeName[0]` вместо `$TypeNames[0]`.
10. `Stream/Proxy/Sub.phpc:18` — `Write` использует неопределённую `$Res`.
11. `Stream/Mode.phpt:119-121` против `:149-153` — `NotExists`/`Exists` пишутся,
    а читаются `NotExist`/`Exist`.
12. `Inet/HTTP/Request.phpc:132,207` — вызовы `Url->Domain()`/`HttpGet()`,
    которых у `T_Inet_Url` уже нет.

### 8.3. Что недоделано как замысел

- `Tmpl/Tags/Paths/*` — теги путей: неверный `SetAttr` вместо `MakeAttr`.
- `XML/CSS` — движок правил (селекторы, каскад) заявлен, но не работает.
- `Inet/HTTP/Coding` — `Chunked` и `Raw` не разбирают поток.
- `BD/Descr` + `Type` + `Expr` — метамодель схемы без моста к SQL и к `Base`.
- `Cache/Sub`, `Storage/Backup`, `Log/Format/Html`, `Debug/Context` — пустые
  или помеченные на удаление.
- `Archive/Lz4/Factory` — дефолтный декодер не подключён.

---

## Ядро: Object и загрузчик

**Назначение.** `Object` — фундамент WLib: загрузчик (`C_Loader`), таблица видов библиотек (`T_LibType`), поиск по путям (`T_LibPath`), автозагрузка по префиксу (`T_AutoLoad`), shutdown-очередь (`T_ShutDown`), иерархия `C_Object_Base` → `C_Object` с надстройками.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `Object/Loader.phpc` | пути, кэш загрузки, `Create_Object`/`Get_Singleton`, автозагрузка, лог, `Dispose` |
| `Object/Base.phpc` | жизненный цикл: `_Init`/`_Done`/`_Dispose`, `Dispose`, клон |
| `Object/LibType.phpt` | вид → расширение, префикс, NS, Check, Aliace |
| `Object/LibPath.phpt` | элемент путей: Name, Path, Prefix, Found |
| `Object/AutoLoad.phpt` | `Spl_AutoLoad_Register`, `Detect`, `Handler` |
| `Object/Shutdown.phpt` | очередь callable, `Finish` |
| `Object.phpc` | `C_Object extends C_Object_Base {}` |
| `Object/Lockable.phpc` | счётчик блокировок, проверка в `_Dispose` |
| `Object/Owned.phpc` | `Object_Outer` из `Args['Object_Outer']` |
| `Object/Named.phpc`, `Object/Owner.phpc` | имя и реестр имён на `WeakReference` |
| `Object/Indexed.phpc`, `Object/Release.phpc`, `Object/WeakProxy.phpt` | нумерация Id; заготовка; прокси на `WeakReference` |

**Устройство.**

1. `Using.php` подключает `Object/Loader.phpc` и берёт `$Loader=C_Object_Loader::Get()` (легаси-имя `C_Loader`).
2. `Get()` = `Static::$Loader??=Static::_Get()`; `_Get()` зовёт `Loader_Init(DirName(__DIR__))` — корень `WLib`, не `Object`.
3. `__Construct`: `WeakMap` реестра, `CreateDefaultTypes()`, `Paths=T_LibPath::GetDefaultList()` (`Default` → `./Lib/`, дальше почти не используется), `T_AutoLoad`, `T_ShutDown`.
4. `Loader_Init` чистит `_Paths`, добавляет `AddLib('WLib',$APath_Libs)` (префикс `WLib\`) и грузит `/Object/Base`, `/Log/Item`.
5. `_Find_Lib`: имя обязано начинаться с `/`; `T_LibPath::Check` клеит `Path.$Name`, проверяет `Is_File`, пишет `Found` и отдаёт `RealPath`; расхождение — `Error`.
6. `_Load_Lib`: `$LibState=&$this->_Libs[$LibType->NS][$Name]`; `True` — «уже подключается» (рекурсия), строка — имя типа, `False` — «не найдено» (негативный кэш).
7. Поиск: `$Name.$LibType->Ext` (`.phpc`, `.phpt`, `.phput`), затем `$Name.$LibType->Extension` (`.Class.php`, `.Test.php`).
8. `_Include`: `Extract($Include_Vars)` + `Match` по `Require/Include/…`; в файле доступны `$this` (загрузчик) и `$Loader` (копия).
9. Раскладка имени: `Explode('/')`, `Array_Shift`, `$PathNick=Array_Pop`; остаток дополняется `''` для хвостового разделителя. Кандидаты: `Prefix.Implode('\\',$PathName).$LibType->Prefix.$PathNick` (`WLib\Object\C_Loader`) и `Prefix.Implode('_',$PathName).$PathNick` (`C_Object_Loader`).
10. `_Check_Finish` проверяет кандидатов через `Class_Exists`/`Interface_Exists`/`Trait_Exists`/`Enum_Exists` (`autoload=false`); при `Check===Null` (Lib, Module) берётся первый кандидат без проверки. Проигравшие становятся алиасами: `Class_Alias($TypeName,$Aliace,False)`.
11. `NS` — не namespace, а номер группы кэша: Lib/Module = 0, Class = 1, Interface = 2, Enum = 3, Exception = 4, UnitTest = 5, Trait = 6, Type = 7, Struct = 8. `_Libs[NS][Name]` = «группа вида → имя»; Lib и Module делят группу.
12. `Create_Object`: `Load_Class` → `_Create_Object` дописывает `Args['Object_Loader']` и делает `New $Class($Args)`. `Object_Outer` ставит только `C_Object_Base::Create_Object`.
13. `Get_Singleton`: ключ `$Name` либо `$Name.Serialize($Args)`, дальше `??=` — синглтоны живут до конца процесса.
14. `WeakMap $Map`: `OnCreated` → `True` (наследует метку владельца), `UnMark` → `False` (логгер, формат, отладка), `OnDestroyed` → `Null`; `CheckHasntDestroyed` дампит оставшиеся.
15. `$HasDispose` трёхзначен: `True` — штатный `Dispose`, `Null` — авто из деструктора, `False` — не вызван. Деструктор и `T_ShutDown::Finish` зовут `OnShutDown`.
16. `T_AutoLoad` держит загрузчик через `WeakReference`. `Handler` режет FQCN по `\`, отбрасывает корневой сегмент, по префиксу из `Detect` (`C_`→Class, `T_`→Type, `I_`→Interface, `Test_`→UnitTest, `Trait_`→Trait, `S_`→Struct, `E_`→Enum+Exception, `''`→Lib) зовёт `_Load_Lib` в режиме `Safe`; глобальное имя режется по `_` (`C_Object_Loader` → `/Object/Loader`). `T_ShutDown` выполняет одну функцию за проход (обход таймаута).

**Контракты и инварианты.**

1. Имя библиотеки — с ведущим `/`; путь = `LibPath.Path.$Name.$Ext`.
2. Расширение выбирает `Load_*`; имя класса обязано совпасть с кандидатом, иначе `name error`.
3. `_Libs[NS][Name]` — кэш и защита от рекурсии одновременно.
4. Алиасы создаются только для типов с `Aliace=1`; Lib/Module их не получают.
5. Конструктор `C_Object_Base` получает массив и обязан вызвать `Parent::__Construct($Args)`.
6. `_Init` ставит `Object_Inited=true`, `_Dispose` снимает; иначе исключение.
7. `Dispose()` — `Final`, переопределяются только `_Dispose`/`_Done`; повторный вызов — `Fatal` в лог.
8. Синглтоны и подключённые файлы не выгружаются; `Dispose` лишь проверяет объекты.
9. `UnMark` исключает объект из `CheckHasntDestroyed`.

**Состояние.** Ядро рабочее, но с пробелами: `Object()` бросает `Not implemented` (Loader.phpc:203-208), `Using_Class`/`Class_Implements`/`Begin_*`/`End_*` — заглушки (Loader.phpc:221-240), `_Verify*` мёртв, `Release.phpc` пуст. `WeakProxy::__CallStatic` использует `$this` (WeakProxy.phpt:11). `Indexed::__Construct` не зовёт родителя (Indexed.phpc:11-14) — объект неинициализирован. В `T_ShutDown::Remove` параметр `$KeyOrFunc`, а используется `$Key` (Shutdown.phpt:31-36). `AddLib` пишет в `_Paths`, `Paths` остаётся дефолтным; ключ `Included_Files` строится по `Extension` при реальном `.phpc` (Loader.phpc:160). Присваивание `$this->AutoLoad` при `Get`-хуке (Loader.phpc:36, 406) для PHP 8.4 рискованно — проверено ли, неясно.

**Стилевые наблюдения.**

1. Табличное выравнивание деклараций — `Object/LibType.phpt:22-33`: колонки `Type / Extension / Ext / Prefix / NS / Chk / Lst / CA`.
2. Выравнивание по `=` — `Object/LibPath.phpt:29-31`:
```
    $this->Name   =$Name   ;
    $this->Path   =$Path   ;
    $this->Prefix =$Prefix ??$Name.'\\';
```
3. Однострочные `If(...) Return ...;` лесенкой — `Strings.phpm:27-30`; `//****`-разделители — `Object/Loader.phpc:242-243`.

## UnitTest

**Назначение.** Мини-фреймворк: `Suite` обходит каталог, `Case` — база теста, `Context` — рефлексивный раннер, `C_Assert` — утверждения, `Assert` — статический фасад.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `UnitTest/Case.phpc` | `C_UnitTest_Case extends C_Object`, свой `Test_Context` |
| `UnitTest/Suite.phpc` | `StartDir()` — обход, отбор `.phput`/`.Test.php` |
| `UnitTest/Context.phpc` | `RunTest($Object)` — рефлексия, аргументы |
| `UnitTest/Assert.php`, `Assert.phpc` | статический фасад `Assert` и `C_Assert` |
| `UnitTest/Log/*` | `T_Expect`, `C_Recorder`, `C_Format`, `T_RegExp` — проверка логов |
| `UnitTest/Plan/RunState.phpt` | `ThreadVars::Push/Pop` и контекст на время теста |
| `UnitTest/Asserts.Trait.php` | совместимый трейт: старые имена `Assert*` делегируют в `C_Assert` |
| `TestAll.php8`, `*/Test.php8` | `Using.php` → `Suite` → `StartDir(__Dir__)` |

**Устройство.** Тест — метод собственного класса с именем на `Test` (`Context.phpc:53`); унаследованные отбрасываются (`:43`). Аргументы берутся по имени из `Argumets_ValueByName` (там `Loader`), затем по строковому типу параметра (`:59-73`). Итог — `IsFailed`, сбрасываемый перед вызовом; `ExpectException` сверяет через `InstanceOf`. `Suite::StartDir` выводит префикс библиотеки из `_Paths`, собирает пути без расширений и грузит `Create_UnitTest(...,['Safe'=>True])`.

**Современный слой.** `T_RunState::Begin()` делает `ThreadVars::Push('Test')`, ставит `C_Assert` контекст текущего теста и при необходимости создаёт `Report\C_Log` через `C_Loader::_GetLogger()`. Деструктор возвращает контекст/репортёр и делает `Pop()`. `Assert::ExpectLog()` временно подменяет логгер в текущей структуре `ThreadVars` на `C_Recorder`, не создавая новый контекст. Подробности — [ThreadVars/Model.md](Knowledge/ThreadVars/Model.md), [Assertions/Facade.md](Knowledge/Assertions/Facade.md), [Logging/ExpectLog.md](Knowledge/Logging/ExpectLog.md).

**Контракты и инварианты.** Утверждения возвращают `True` при провале и `False` при успехе — это сохраняется и в `C_Assert`, и в фасаде `Assert`. Новый код пишет `Assert::*`; трейт делегирует старые имена. `C_Assert::Get()` разрешается через `ThreadVars`; `T_RunState` ставит контекст и восстанавливает его. Отчёт UnitTest использует базовый логгер `C_Loader::_GetLogger()`, чтобы не попадать в `C_Recorder`. Подробнее — [Assertions/Facade.md](Knowledge/Assertions/Facade.md) и [Logging/ExpectLog.md](Knowledge/Logging/ExpectLog.md).

**Состояние.** Работает; в `Case` продублированы обёртки. Приватные методы не фильтруются (`Context.phpc:44-50`), в `Suite.phpc:10` опечатка `$Dir`.

**Стилевые наблюдения.** Совместимый трейт сохраняет табличное выравнивание
сигнатур и делегирующих вызовов (`Asserts.Trait.php:16-28`).

## Корневые модули (Array, Strings, Using, TestAll)

**Назначение.** `Array.phpm`/`Strings.phpm` — глобальные функции, `Using.php` — бутстрап, `TestAll.php8` — прогон всех тестов, `Object.phpc` — пустой `C_Object`.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `Array.phpm` | `ArrayCount`, `ACount`, `ExtractRecord`, `TreeAsArray`, `ArrayAsTree`, `ArrAdd`, `Array_GroupBy`, `SortOf` |
| `Strings.phpm` | `SizeToStr`, `TextSplit`, `Chars_AddSlashes`, `Preg/SQL/JS/Like_AddSlashes`, `MTrim`, `AddFStr` |
| `Using.php` | подключает `Object/Loader.phpc`, выставляет `$Loader` |
| `TestAll.php8` | `StartDir(__Dir__)` по корню |

**Устройство.** Модули оформлены «begin/end»: `Begin_Module('/Array')` … `End_Module`; шапка — баннер `Unit/Date/Creator/(c) Active solutions` и русские комментарии. `ArrayCount` ищет длину двоичным поиском с удвоением индекса (`Array.phpm:43-67`), годится лишь для плотных массивов. `ArrayAsTree` перестраивает плоский список по `id/parent`. Строковые функции — таблица замен в `CharsSlashes` + рекурсия по массивам. `TestAll.php8` поднимается до первого `Using.php` и запускает `Suite`.

**Контракты и инварианты.** `ArrayCount` может вернуть меньше `Count`. `ExtractRecord` отделяет строковые ключи, `PackArray` = `Array_Values`. Функции с `&$Arr` меняют аргумент. `Using.php` идемпотентен по `IsSet($Loader)`.

**Состояние.** `Strings.phpm` закрывается `End_Module('/Array')` (`:212`) — copy-paste. `AddFStr` рекурсивно зовёт себя без второго аргумента (`:171`), `DelFStr` зовёт `AddFStr` (`:186`). `SizeToStr` даёт `Null` для ≥1T.

**Стилевые наблюдения.** «Лесенка» однострочных `If` с выравниванием по колонкам — `Strings.phpm:27-30`; баннер `//****...\\\\` — `Array.phpm:2-7`.

## URI

**Назначение.** `URI/UUID` — реализация UUID (RFC 4122 и семейства), `URI/Path/Dir` — обёртка над `T_FS_Path`.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `URI/UUID/Factory.phpc` | `Parse/SafeParse/Verify`, `V1..V8`, `Create`, `_Time/_Seq/Random/_Mac` |
| `URI/UUID/UUID.phpt` | абстрактный `T_URI_UUID_UUID implements Stringable`, `Validate` |
| `URI/UUID/Binary.phpt` | 16 байт + валидация в конструкторе |
| `URI/UUID/Family.phpe` | enum семейств, `Get/GetVersion/GetClass` |
| `URI/UUID/Family/Rfc4122.phpt` + `Family/*` | `_Make/_Fix/_UnFix`, Nil/Max/NCS/Microsoft/Reserved |
| `URI/UUID/Rfc4122/V1..V8`, `Oittaa` | версии |
| `URI/UUID/NameSpace.phpc`, `HashSpace.phpc` | именованные и хеш-пространства |
| `URI/Path/Dir/{Abstr,File}.phpt` | поиск файла по путям, `CreatePath` |

**Устройство.** `Factory` держит `PreLoad` (версия/семейство → путь типа) и кэш `Structs`; `Create($Class,...)` зовёт статический `_Create($this,...)` — данные (время, последовательность, MAC, random) даёт фабрика, байты собирает версия. `_Time`/`_RestoreTime` вдвигают младшие биты времени в 48-битное поле; `_Seq` знает `Inc/Zero/Random` и откат `MicroTime`. `Validate()` сверяет желаемые версию/семейство с фактическими битами. V3/V5 — хеш от `_NS(...).$Name`, V4 — `Random_Bytes(16)`, V6/V7 — сдвиги времени. `Family::Get` смотрит байт 8, `GetVersion` — старший ниббл байта 6.

**Контракты и инварианты.** Ровно 16 байт, иначе `TypeError`; объект неизменяем (`Private __Clone`); сравнение побайтовое; `ToBinary` валидирует; `GetClass` даёт int-версию либо имя case-а.

**Состояние.** `HashSpace.phpc` сломан: объявляет `C_URI_UUID_NameSpace` — имя, занятое в `NameSpace.phpc` (`:8`), `_Get` индексирует числовой `_List` строкой (`:40`), `GetHasher` пуст (`:47-49`), метод вызван как свойство (`:44`). `Rfc4122/Reserved.phpt:9` — `Return ;`.

**Стилевые наблюдения.** Плотные таблицы `=>` (`Factory.phpc:17-42`); параметры, выровненные по колонкам с пропусками (`Factory.phpc:146-155`):
```
    Function V1(               $Hns=Null, $Seq=Null, $Mac=Null) { Return $this->Create(1,           $Hns, $Seq, $Mac  ); }
    Function V3($NameSpace,    $Name                          ) { Return $this->Create(3, $NameSpace,  $Name          ); }
```

## RegExp

**Назначение.** `RegExp/Char` — одно выражение из списка слов через байтовый trie; `RegExp/Node` — объектная модель узлов PCRE (фабрика, сборщик, валидатор).

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `RegExp/Char/Builder.phpc` | `FromListWords`, `FromListWordsStr`, кэш `CharMap` |
| `RegExp/Char/Code.phpc` | таблица байтов 0..255, диапазоны |
| `RegExp/Char/Map.phpt` | узел trie: `Map`, `End`, `GetRegExpArr` |
| `RegExp/Node/Base/Base.phpt` | `ArgsToArgs`, `Init`, `Make`, `Validate`, `ToString` |
| `RegExp/Node/Base/{List,Or,Repeat,Str}.phpt` | композиция и повторы |
| `RegExp/Node/Char/*.phpt`, `Group/*.phpt` | символы; группы и обратные ссылки |
| `RegExp/Node/Factory.phpc`, `Maker.phpc`, `Validator.phpc` | DSL, сборка строки, проверка |

**Устройство.** `FromListWords` сортирует список и для соседних слов берёт общий префикс через `StrSpn($Prev^$s,"\0")` (XOR даёт нули на совпавших байтах), достраивая trie; терминал — ключ `256`. `_Analyze` превращает поддерево в `T_RegExp_Char_Map`, `ToStatic` интернирует по `GetKey()` (`[abc]…`) и хранит `WeakReference`. `FromListWordsStr` конвертирует trie в DSL и прогоняет через `Factory->Node()` + `Optimize()`. Узлы задаются массивами `['Sequence','1','2']`: `Factory::Node` снимает тип, `ArgsToArgs` нормализует аргументы, `Init` строит вложенные узлы, `Validator` держит стек. `Maker` собирает строку, реализует `ArrayAccess` (запись без ключа = `Add`) и `Stringable`; `Begin/Next/End` двигают `$Level`.

**Контракты и инварианты.** Узел обязан реализовать `Make()` и `Validate()` (по умолчанию `False`). Флаг `End` = «слово может кончиться здесь» → `|$`/`?`. `GetKey()` обязан быть детерминированным, иначе кэш течёт.

**Состояние.** `Builder::FromListWordsStr` создаёт `/RegExp/Node/Optimizer` (`:101`), которого нет в дереве — ветка `If(True)` нерабочая (мёртвый `Else` — старый строковый путь). `Code::CharCodesToRegExpArr/Str` теряют результат (`Code.phpc:127-131`, `:156-160`), `Builder` зовёт несуществующий `CharCodesToRegexp` (`:17`). `Error::Make` использует `$Error` вместо `$this->Error` (`Error.phpt:20`). `Validator::Char` содержит `If(True) Return True` (`:56`).

**Стилевые наблюдения.** Колонки до `::class` (`Factory.phpc:29-49`); выровненные однострочные конструкторы (`Char/Map.phpt:6-10`); «лесенка» `Else If` (`Node/Base/Repeat.phpt:33-35`).

## Parser

**Назначение.** Потоковый разбор: читатель → перекодировщик → одно большое регулярное выражение → токенизатор с состояниями.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `Parser/Bin/Reader.phpc` | `Read_Chunks()` — генератор кусков, `Chunk_Size`, `Offset` |
| `Parser/Text/Reader.phpc` | `Read_Tokens` через `CharSet/ReCoder` |
| `Parser/Text/RegExp.phpc` | склейка `Text()`/`RegExp()` с именованными группами |
| `Parser/Text/Tokenizer.phpc` | дерево правил, состояния, `Read_Tokens` |
| `Parser/Text/Type/Base.phpc` | `FullName/Id`, `GetRule/GetById`, `Parse` |
| `Parser/Text/Type/{Rules,First,Str,RegExp,Union,TODO}.phpc` | виды правил, примеры и тесты |

**Устройство.** `Bin\Reader` выбирает поток по `Content`, `FilePath` (`/Stream/File`) или `/Stream/Null`; `Read_Chunks` берёт `LockRead`, делает `Seek(0)`, выдаёт `Recv(Chunk_Size)` до `Eof`, в `Finally` снимает блокировку. `Text\Reader` прогоняет куски через `ReCoder->Write` и добирает `Read()` пока `NeedRead()`. `Text\RegExp` собирает `RegExp_Main`/`RegExp_More`: литералы экранируются и получают lookahead `(?=End)`, попадая в группу `Text`; `MakeRegExp` даёт два варианта с `(?<First>.*?)` и флагами `/JSDsi`. `Parse` делает `Preg_Match` с `Offset`, разбирает именованные группы, двигает `Offset`; ошибки — `Error/NoMatch`, `Error/EmptyMatch`, `Error/Mixed`. `Tokenizer` строит дерево правил: ключи с `/` — подправила, `>` — параметры (`>To`, `>End`, `>More`, `>Condition`, `>Vars`), числа — аргументы; `FullName` — путь от корня, `Id` — он же без `/`. `SetState` — переход по `>To` (допустим `/..`). Остаток куска приклеивается к следующему, `More` — «нужен ещё кусок».

**Контракты и инварианты.** Правило отдаёт имя токена через `OnToken`. Все правила обязаны быть достижимы из `Start`, иначе `InitRules` пишет «Not all rules have been processed». `RegExp` кэшируется в `RegExp_Cached`.

**Состояние.** `Text\Reader` не использует `File_CharSet`/`NewLine` (`:12-14`). `Type\RegExp::_GetVar` ждёт `$Name[1]` от `Preg_Replace_CallBack` (`:25-30`) — подстановка `{LNum}` неотлажена. `Type/TODO.phpc` пуст, но используется для heredoc и атрибутов — разбор не реализован.

**Стилевые наблюдения.** Табличные объявления с колонками-комментариями (`Parser/Text/RegExp.phpc:6-10`):
```
    Var $Texts    =[]; // Str    =>[Str    ,State, More, End  ],
    Var $RegExps  =[]; // RegExp =>[RegExp ,State, More ],
```
и выровненные `>To` в дереве правил (`Parser/Text/Tokenizer.Test.php8:20-34`).

---

## BD (базы данных)

**Назначение.** Подсистема содержит три слабо связанных способа работы с БД. «Живая» модель `Base` + `MySql`: соединение, таблица, выборка, строка, SQL собирается из команд-массивов. «Дескрипторная» модель `Descr` + `Type` + `Expr`: объявление схемы (поля, типы, индексы, seed-строки) без соединения с БД. Третья, объектная сборка SELECT — `Query` (`Request`/`Where`/`Fields`/`Sorts`): генерирует текст запроса, но ни один класс WLib её не вызывает. Вход — `C_BD_Manager::Create($Link)` (`BD\Manager.phpc:27`): URL вида `MySql://root@localhost/ssu_umk` → менеджер драйвера → `BaseData`.

**Ключевые файлы.**

| файл | роль |
|---|---|
| `BD\Manager.phpc` | вход: URL → менеджер драйвера → `BaseData`; кэш в `$Managers` |
| `BD\Base\Manager.phpc` | фабрики `Create_Connect`/`Create_Table`/`Create_BaseData` по `Static::$DriverName` |
| `BD\Base\BaseData.phpc` | «база»: `Connect` + ленивый реестр `$Tables`, `CodePage='utf8mb4'` |
| `BD\Base\Connection.phpc` | абстрактное соединение: `Close()`, `SqlQuery()` → `Log('Fatal','Abstract')` |
| `BD\Base\Table.phpc` | таблица: `Fields`, `Links`/`DLinks`, `AddField`, `Add_Link`, `GAddLink`, `Delete`, `View` |
| `BD\Base\View.phpc` | выборка: `GetList`, `GetItem`, `GetDef`, `Save`, `Del`, `KeyName` |
| `BD\Base\Row.phpc` | строка-навигатор: `Rec`+`View`+`ZLink`, обход связей в `GetVar` |
| `BD\Base\RawRequest.php` | fluent-построитель тех же команд (`Table/Where/Sort/Limit`) |
| `BD\Base\FTypes.phpc`, `Base\Field\*` | справочник `Int8..SInt64`/`Char`/`Text`; конвертеры значений |
| `BD\MySql\Manager.phpc` | выбор соединения: `Old`, `Improved`, `PDO`, `Emulate` |
| `BD\MySql\Table.phpc` | генерация SQL: `Insert`, `Replace`, `Update`, `SelectAll`, `ReqFields` |
| `BD\MySql\Improved\*` | mysqli: `MySqlI_Connect`, `Set_CharSet`, ответ — объект `Response` |
| `BD\MySql\Old\*` | mysql_*: `MySql_Connect`, `MySql_Select_Db` (расширения нет с PHP 7) |
| `BD\MySql\Utils.phpm`, `BD\Utils.phpm` | `sqlTraceSelect`, `sqlNormNameFields`; `bdTable`, `bdWhere`, `bdSort`, `bdLimit` |
| `BD\Sql\Utils.phpm`, `Sql\Parser.phpm` | `sqlStr`, `sqlWhere`, `sqlSet`, `sqlFields`; `SplitSQL`, `RegTokenize` |
| `BD\Query\*.phpc` | `Request` (композиция), `Where` (предикаты), `Fields`, `Sorts`, `UFields` |
| `BD\Descr\*`, `Descr\Type\*` | дескриптор схемы: `BaseData`→`Table`→`Field`/`Index`→`Type` |
| `BD\Expr\Factory.phpc` + `T_BD_Expr_*` | дерево выражений: `Value`, `Rec`, `Arg`, `Array`, `Func`, `Op` |
| `BD\Cache\Table.phpc`, `Index.phpc` | in-memory таблица с первичным/вторичными индексами |

**Устройство.**

1. Живая цепочка: `Manager → BaseData → Connection` (создаётся в `_Init`, `BaseData.phpc:16`) `→ Table` (лениво, `GetTable`, `:24`) `→ View` (`Table.phpc:224`) `→ Row`. Жизненный цикл задаёт `C_Object_Base`: `__Construct`→`_Init`, `Dispose()`→`_Done`+`_Dispose`, `__Destruct` вызывает `Dispose()`.
2. Драйвер выбирается по наличию расширения: `mysql_connect`→`Old`, `mysqli`→`Improved`, `pdo_mysql`→`PDO`, иначе `Emulate` (`MySql\Manager.phpc:31-35`). Каталогов `PDO`/`Emulate` нет — ветки дают несуществующий класс.
3. `MySql\Table` — единственное место, где пишется реальный SQL. `SqlQuery` пишет `$this->LastQuery` и возвращает `$this->Connect->SqlQuery($Data)` (объект `Response`): `IsError()`, `AsArray`/`AsRow`, `Free()`. Пачечная вставка — цикл по `sqlInsReplData` с порогом 512 КБ.
4. Команды-массивы — главный протокол живой модели: `bdTable('a','0',$Table,['*'],$Where)`→`['Table',...]`, `bdSort`→`['Sort',...]`, `bdLimit`→`['Limit',Beg,Count]`. `sqlTraceSelect` сворачивает список в `T/W/F/H/G/S/L`, `SelectQuery` разворачивает в строку (`MySql\Table.phpc:99-113`).
5. `sqlTraceSelect` существует трижды: функция (`MySql\Utils.phpm:27`), метод (`MySql\RawRequest.phpc:6`) и объект `Base\RawRequest`. Вызывается только функция.
6. Связи объявляются вручную: `GAddLink($T1,$T2)` заполняет `$this->Links` обеих таблиц, `AddLink($Name,$Tables)` — `$this->DLinks` для каскадного `Delete`. `Row::GetVar(&$Path)` по имени связи отдаёт `View`, первую строку или `GetDef`; `View::GetVar` трактует число как `GetItem`, строку `List` — как `GetList`.
7. `View::GetList` собирает команды (главная таблица `'a'.Count($Links)`, затем join'ы из `Links`), зовёт `SelectAll`, переиндексирует (`ReIndexs($Res,$Pos+1)`) и оборачивает записи в `Row`.
8. Дескриптор: `BaseData::_Init` разбирает массив по первому элементу (`Table`, `Update/Table`, `Enum`, `Update/Enum`, `Type`), `Descr\Table::Update_Descr` — по тегам `Field`, `Eval`, `Fields`, `Primary`, `Unique`, `Index`, `Row`, `Rows`, `TableClass`, `RowClass`. Схема описывается декларативно и «мигрируется» повторным `Update_*`.
9. Тип поля — объект: `T_BD_Descr_Trait_Types::Get_Type` (`Trait\Types.phpt:34`) ищет имя в `$this->Types` таблицы, затем в глобальном синглтоне `/BD/Descr/Type/<Name>` (режим `Safe`), затем у родителя (`Table→BaseData`), иначе `Log('Error',...)`. `Create($Descr)` уточняет параметры (`VarChar::MaxLen`, `Map:KeyType/ValueType`).
10. `Expr` — дерево значений: `Factory::Create(['Lower',['Arg',0]])` даёт `T_BD_Expr_Func`, `Calc($Rec,$Args)` вызывает PHP-callable; `Rec`/`Arg`/`Value` — листья, `Array` — список, `Op` — операции. Служит не для SQL, а для вычислений: ключи индексов кэш-таблиц (`['Lower',['Rec',2]]`), `Eval`-поля.
11. `Cache\Table`/`Index` — снимок таблицы в памяти: `Data` + `Free` + индексы. `AddRec` ищет запись по первичному индексу, при совпадении заменяет, иначе берёт слот из `Free`; каждый индекс получает `AddRec($Idx,$Rec)`. Запрос — только равенство по полному набору полей индекса; `_GetIndex` требует имя `Implode(',',$Fields)`, иначе пишет ошибку и делает полный перебор (`Table.phpc:196-235`). `Create_Primary(...)->SetAutoIncrement()` даёт счётчик в последнем поле ключа (`Index.phpc:195-203`).
12. Персистентность кэш-таблицы — хуки `Serialize_Object_Vars`/`Serialize_Object`/`Deserialize_Object` (`Table.phpc:257`, `Index.phpc:268`): `ExprFactory` не сериализуется, недостающие индексы строятся заново по `Data`.

**Контракты и инварианты.**

- `_Init` обязан вызвать `parent::_Init`, иначе `__Construct` бросит «Initializing is not fully» (`Object\Base.phpc:80`); порядок вызова по классам разный.
- Аргументы — только массив; читаются позиционно (`$Args[0]`) или по ключу, часто с fallback `$Args[0] ?? $Args['Name']`.
- `Table::_Init` не сохраняет `BaseData`, хотя `Create_Table` его передаёт (`Base\Manager.phpc:19`) — обратной ссылки «таблица → база/дескриптор» нет.
- `Delete` каскадит только по `DLinks`; `$z` жёстко выставлен в `False` (`Table.phpc:65`), поэтому быстрая ветка недостижима и `_Select` по полям связей выполняется всегда.
- `Where::GetSQL` для пустого условия даёт `1` (And) или `0` (Or) — `Request::GetSql` обязан их отфильтровать (`$W&&$W!=1`), иначе в SQL попадёт `Where 1`.
- `Response::InsertId()`/`AffectedRows()` зовут `$this->Connect->InsertId()`, а у соединения методы `_InsertId`/`_AffectedRows` (`Improved\Response.phpc:22`); магического `__call` в `C_Object_Base` нет.
- Весь SQL строится конкатенацией: `sqlStr` экранирует только строки (`SQL_AddSlashes`), числа, `NULL` и `AsIs` подставляются как есть; подготовленных выражений нет.

**Состояние.** Самый старый слой: шапки «Date: 01.08.2002», ни в одном файле `BD` нет `<? NameSpace` (пространства имён есть только в `Object`, `Log`, `Debug`). Работают: `Manager`, `Base\{Manager,BaseData,Connection,Table,View,Row}`, `MySql\{Manager,Table,Improved\*,Old\*,Utils}`, `Sql\Utils`, `BD\Utils`, `Cache\{Table,Index}`, `Expr\*`. Заброшено/недоделано: `Old` (mysql_* удалён), ветки `PDO`/`Emulate` без каталогов, `Base\RawRequest` и `MySql\RawRequest` (дубли; в `Sort` вычисляется `$Res`, а уходит `$Sort`), `Sql\Parser.phpm` (вызовов нет; в `OddCountSlashs` сравнение `=` вместо `==`), `Query\*` (`Sorts::AddField` вставляет только при `IsSet`, `Fields::AddField` инвертирует `$Alias!==False`, `Where` молча теряет `RegExp`/`FullText`), `Field\*` (`TransGet`/`TransPut` не вызываются; `MySql\Field\Int.phpc` и `Char.phpc` объявляют классы `C_BD_Base_Field_*` — конфликт с `BD\Base\Field\*`), `Descr` целиком (не связан ни с `Base`, ни с SQL; типов `PK`/`EnumInt`/`SetInt` из `.Descr.CrashFix.1.php` и типа `String` нет, поэтому `Map`/`Set` падают на дефолтном `KeyType='String'`, `VarChar::Create` теряет `MaxLen`), `Expr\Op` (объявлены только `Eq`, `NEq`, `Now`, а `Factory` регистрирует `And`, `Or`, `In`, `Like`, `Between`, `Less`…; в `T_BD_Expr_Func::Create` `$this` используется в статическом контексте, `Func.phpt:17`). Примеры: `Examle.php8` (опечатка в имени; нужна внешняя БД `ssu_umk` и отсутствующий `T_Uni_Base`), `Example2/3.php8`, `Query\*.Test.php8`, `Cache\Test.php8`, `BugTest.php8` (тривиальный `Var_Dump`).

**Стилевые наблюдения.**

1. Табличное выравнивание внутри массивов: `$Field['Name' ]=$Name;`, `$Field['type' ]=$type;` (`BD\Base\Table.phpc:123-124`); `'View'  =>$this  ,` / `'Rec'   =>$Rec   ,` / `'ZLink' =>$ZLink ,` (`BD\Base\View.phpc:65-67`).
2. «Лестницы» if/else с выравниванием по колонке и пробелом перед `;`:

```
      If(Function_Exists('mysql_connect' )) $Type='Old'      ; else
      If(Static  ::TryDl('mysqli'        )) $Type='Improved' ; else
      If(Static  ::TryDl('pdo_mysql'     )) $Type='PDO'      ; else
                                            $Type='Emulate'  ;
      $this->Connect_Class='/BD/MySql/'.$Type.'/Connection'  ;
```
(`BD\MySql\Manager.phpc:31-35`)

3. Команды-массивы «столбиком», рядом закомментированные альтернативы (`BD\Base\View.phpc:99-110`):

```
      $Q[]=bdTable(
        'a'.Count($Links),
        '0',
        $Table,
        ['*'],
        $this->Where
      );
```

## Cache

**Назначение.** Файловый кэш значений с инвалидацией по хешу: менеджер выдаёт «каталог» (нумерованные имена, карта ключей), тот — хранилище (PHP-файл, serialize, null, debug), которое отдаёт `Get($Key,$Hash,$Getter)`: хеш совпал — значение из файла, иначе вызывается `$Getter` и результат пишется на диск.

**Ключевые файлы.**

| файл | роль |
|---|---|
| `Cache\Base.phpc` | абстрактный узел: `Manager`, `RelPath`, `FullPath`; фабрики `GetEnumDir`, `GetMapFile`, `GetMapDir`, `GetSub`, `GetMD5*`, `GetStorage` |
| `Cache\Manager.phpc` | корень: `FullPath='./.cache/'`, реестр `Cache[Type][Path]`, `StorageType='/Cache/Storage/PHP'` (`:47`) |
| `Cache\Storage\Base.phpc` | `Vars`, `IsChanged`, `MarkChanged`, `Final Load()/Save()`, `Sub()`→`Storage\Field` |
| `Cache\Storage\Field.phpc` | поддерево чужого хранилища: `$this->Vars=&$I` — ссылка внутрь `Storage->Vars` (`:34`) |
| `Cache\Storage\PHP.phpc` / `Vars.phpc` | значение = `var_export` в `.php` + `Include` / `Serialize` в `.vars` |
| `Cache\Storage\Null.phpc`, `Debug.phpc` | заглушка; вывод в `Debug/Manager` |
| `Cache\Storage\Func.phpc` | генерирует функции с md5-именами и исполняет их (`ExecProc`) |
| `Cache\EnumDir.phpc` | уникальные имена по ключу: `Pad`, `NoZero`, `Split`, `Postfix`, `Zero` (`AllocNum`, `:64`) |
| `Cache\MapFile.phpc` | много ключей в одном файле: `Vars[$Key]=['Hash','Data']`, `Dirty`, `SortByKey` |
| `Cache\MapDir.phpc` | по файлу на ключ + обход каталога и удаление неотмеченных (`RemoveDirty`) |
| `Cache\Sub.phpc` | пустой наследник без полей — заготовка «подкаталог» |
| `Cache\MD5\Storage.phpc`, `MD5\EnumDir.phpc` | `CalcMD5`=`md5_file`, ключ кэша `FileSize,FileMTime` (`:20`); по хранилищу на `$BaseDir` |

**Устройство.**

1. Три уровня: `Manager` → каталог (`EnumDir`/`MapFile`/`MapDir`) → `Storage` (`PHP`/`Vars`/`Null`/`Debug`) → `Storage\Field` (поддерево). `Base::GetStorage` подставляет тип из `Manager->StorageType`.
2. Адрес кэш-объекта — пара «тип + путь»: `Manager::_Get` держит `Cache[$Type][$Path]`, повторный запрос отдаёт тот же объект; `_Remove` вызывается из `Base::_Dispose`.
3. Значение всегда лежит в `Vars` (массив). `_Load` заполняет `Vars`, `_Save` пишет файл; `MarkChanged` сохраняет сразу при `SaveOnChange`, иначе в `_Dispose`.
4. `Field` не копирует данные, а связывает `$this->Vars` ссылкой с веткой родителя, поэтому запись в поддерево меняет родителя; `_Save` поддерева зовёт `$this->Storage->_Save()` напрямую, минуя `Save()`/`IsChanged`.
5. `EnumDir::_AllocNum` нумерует как `Count($Vars)`, при `Pad>1` — `Str_Pad($c,$Cfg['Pad'],'0',STR_PAD_LEFT)` с `Split`/`Postfix`; `NoZero` подставляет `Zero` первому; `Alloc*` добавляют `RelPath`/`FullPath` и создают дочерний кэш.
6. `MapFile::Get` хранит на ключ пару `Hash`+`Data` и перезаписывает при несовпадении; `MapDir` — по файлу на ключ, `Cache_FileLoad/Save` пишут `<? Return ['Hash'=>...,'Data'=>...];`, `RemoveDirty` обходит дерево, удаляя неотмеченные файлы и пустые каталоги.
7. `MD5\EnumDir::Get($BaseDir)` кэширует хранилища в `$Storages`, `CalcMD5` пересчитывает хеш только при смене размера/времени файла — это кэш метаданных файлов, а не таблиц БД.

## Type

1. `T_Type_Map_Multi` (`Type\Map\Multi.phpt:8`) — «мульти-хэш»: ключу соответствует упорядоченный список значений. Хранение двухуровневое: `Pairs` — плоский массив пар `[Key,Value]`, `Map` — `ключ → индексы в Pairs`, `Free` — освобождённые индексы (`_GetNextIdx`, `:61`).
2. API: `Add`, `Put`/`PutList`, `PutIdx`, `GetLast`/`GetIdx`/`GetList`, `CountBy`, `Has`, `Del`/`DelIdx`/`DelIdxs` (отрицательный индекс — от конца, `:129-131`), `AsArray`, `Get_Values`.
3. Реализует `ArrayAccess`, `Countable`, `IteratorAggregate`; `GetIterator()` возвращает генератор `Iterate()` с `Yield $k=>$v`; `OffsetSet`=`Put`, `OffsetGet`=`Get` (последнее значение).
4. `T_Type_Map_MultiCi` (`MultiCi.phpt:6`) — вариант без учёта регистра: переопределён только `_GetMapKey`→`StrToLower`.
5. Комментарии фиксируют прежние имена (`T_Array_Hash_MKey`, `T_Array_MHash`); класс не наследует `C_Object`, поэтому без загрузчика, `Dispose` и `Log`.
6. Недоделано: `_PutIdx` проверяет `$this->Map[$Key]` вместо `$MapKey` (`:109-111`) — при реальном ключе карты всегда `False`; `Count()` закомментирован в пользу интерфейса.

---

## FS (файловая система)

**Назначение.** Слой абстракции над файлами: логический путь-объект (`T_FS_Path`), драйверы-источники (`Driver\*`), узел `Node` с ленивыми атрибутами (`Attr\*`), поиск (`Search\*`) и сопоставление пути с шаблоном (`CSS\*`). Отдельно — `Paths` (поиск файла по списку корней с URL-подстановкой) и легаси-модуль `IOFS`.

**Ключевые файлы.**

| файл | роль |
|---|---|
| Path.phpt | путь как массив сегментов |
| Paths.phpc | корни поиска + URL |
| Folders.phpc | параллельный обход N папок |
| Config.php, Param.php | настройки по пути (не закончены) |
| Utils.php | `Path_*`, `FileMask2RegExp`, `CreatePath` |
| IOFS.phpm | легаси-API и модуль функций |
| Driver/Base.phpc | контракт драйвера, атрибуты |
| Driver/Factory.phpc | `Create($Type)` |
| Driver/System.phpc | реальная ФС |
| Driver/Node.phpt | драйвер + путь |
| Driver/Router.phpc | маршрутизация, `location.php` |
| Driver/Map, Mixed, Null | виртуальное дерево, объединение, заглушка |
| Driver/Attr.phpt, Attr/* | каталог и движок атрибутов |
| Attr/Mode, Hash, IntId, Date | типы значений |
| Search/Folder, Filter/* | обход дерева с фильтром |
| CSS/Checker, Map, Rule | селекторы путей (не стили) |

**Устройство.**
1. Путь — массив сегментов, не строка (Path.phpt:26–111). `PathAsArray` (:14–22) принимает массив/объект/строку/число, меняет `\` на `/`, режет по `/`. Пустой первый сегмент — абсолютный путь (`IsRoot`, :54), пустой последний — каталог (`IsDir`, :39), `C:` — диск (:55).
2. `Add`/`AddLeft` (:59–90) — `Array_Splice` с особыми случаями (корень, каталог, пустой аргумент); `Norm` (:92–104) сворачивает `.`/`..`; `Compare`/`PathFrom` (:154–189) дают общий префикс и относительный путь. `ToString` — `Implode('/')`, `ToUrl` — `UrlEncode` по сегментам.
3. `C_FS_Paths` (Paths.phpc:10–85) держит параллельные `Paths`/`URLs`; `AddPath` кладёт корень в начало и делает `ksort` (:21–27); `GetFile` (:29–40) ищет через `T_URI_Path_Dir_File::SearchFile` и возвращает `[шаблон, путь с URL]`. Используется в `Tmpl\Router`.
4. Драйвер: `C_FS_Driver_Base` (Driver/Base.phpc:13) реализует `ArrayAccess` (`$driver[$path]` → `Node`) и в `_Init` (:18–23) создаёт `Attr\Manager`, который наполняет `Attr_Init` (:173–187). Операции: `Is_File/Is_Dir/Exists/Stream/Files/Nodes/Include/URL/Vars`, `Node`, `Load/Save`. `Factory::Create` (Factory.phpc:9–12) = `Create_Object('/FS/Driver/'.$Type)`.
5. `Driver\System` — реальная ФС: `BasePath`/`BaseUrl` из аргументов (:19–24), `_SysPath` (:47–50) = BasePath + путь, `_Stream` (:52–61) создаёт `/Stream/File`. Работа идёт через атрибуты: `Content` (`_Load`/`_Save`), `Stream`, `Stat` (свой `LStat`, :147–176), `Md5/Sha1`, `MkDir/UnLink/RmDir`, `List` — генератор `Name=>Node` (:93–123), `SymLink/HardLink`, `Disk_*`, `User_Name`.
6. `T_FS_Driver_Node` (Node.phpt): `ArrayAccess`, `IteratorAggregate` (итератор = атрибут `List`, :71), `Sub/Node` с `Norm`, `Get/Set/Call` через `GetSet` (:83–101), `CopyTo/MoveTo/Remove`, `MkDir`.
7. `Driver\Map` — виртуальное дерево: `RealVar` (:19–44) идёт по сегментам `$this->Map`; лист-строка = файл, лист-массив = каталог, лист-объект — вложенный драйвер. `Is_File` = «лист-строка» (:46–56), `Files` — ключи массива (:91–101).
8. `Driver\Mixed` объединяет `$ListNodes` (:14–76), `Driver\Null` — заглушка. Ни `$ListNodes`, ни `Router::$Base` нигде не заполняются: композиция не подключена.
9. `Driver\Router` — правила `location.php` в каждом каталоге. `_GetLocationRules` (:25–52) собирает `$Location`, `_SelectRules` (:54–92) выбирает по `Folder`: `0` — безусловно, `' '` — только конечный каталог, `1` — параметр, `-1` — любая подпапка, имя — конкретная. `_GetLoc` (:94–131) пишет `Vars` и выполняет `Exec`, `_GetRoute` (:133–153) кэширует и переписывает путь, `BaseNode` (:155–163) при провале отдаёт `Null`.
10. Атрибуты: `Manager` — реестр `Name => Item` (Manager.phpc:36–63); `Item` хранит `Getter`/`Setter` типа `T_FS_Attr_Func` и флаги `Private`/`Cache`; `Func` через `ReflectionFunction` выводит имена аргументов-зависимостей (:31–56), рекурсивно считает их в общий `$Vars` (:63–75). Зависимость = имя параметра замыкания (`fn($Modified,$Created,...)`). `AddSetter` (:65–94) раздаёт один сеттер всем атрибутам-параметрам — так работает `Touch` (System.phpc:224). Значения: `Mode` (тип из `$value>>12`, `ToChar` для `-rwx`), `Hash` (Md5/Sha1), `IntId` (hex с `_`), `Date`/`UnixTime`/`Null`.
11. Поиск: `Search\Folder::GetListArray` (:37–78) обходит дерево на `OpenDir/ReadDir`, создавая `T_FS_Search_Item`; фильтр мутирует элемент протоколом `SetPublic/SetSubDir/SetAddRes/Abort` (Item.phpt:19–27). `Filter\Base` пуст, `Filter\Map` — карта «путь → bool» + маски, `Filter\Old` — `Mask/ExclMask/Exclude/Hidden`.
12. CSS — матчер путей, не стили: `Rule::CheckPath` (CSS/Rule.phpt:17–35) строит `Map_Dir` из цепочки чекеров и прогоняет `Node::IteratePath`. `Factory::Create_Checkers` (:47–68) режет шаблон: абсолютный начинается с `/`, иначе спереди `**`; пустой последний сегмент → `Dir`, иначе последний чекер оборачивается в `File`. Типы `Name/Ext/Mask/Any/Rec/Unknown` (:70–78), `Map_Base` индексирует по имени, расширению, умолчанию и manual.

**Контракты и инварианты.**
- Путь мутабелен; нормировка — только явным `Norm()`, `Add` её не вызывает.
- `Node` — единственная точка доступа; драйвер обязан зарегистрировать атрибуты в `Attr_Init`, иначе `Manager` пишет `Error`, а `Get` вернёт `Null`.
- В `GetSet` строки списка — геттеры, `['Name'=>$v]` — сеттеры; значения мемоизируются в `$Vars`.
- `Search`-фильтр должен быть `__invoke`-совместимым и явно ставить `AddRes`, иначе `IsAddRes()` = `Public` (Item.phpt:27).
- `Router` требует заполненного `$Base` и `location.php` с массивом `['Folder','Mode','Vars','Exec']`; `Mode` затем `Norm`-ится относительно текущего пути.
- `Driver\Map` считает файлом только строковый лист, каталогом — только массив.

**Состояние.** Ядро (`Path`, `Driver\System`, `Node`, `Attr`) выглядит рабочим и покрыто примерами (`Driver/Example/*.php8`). Периферия недоделана: `Config`/`Param` — копипаста (`$Required` в Config.php:20, кэш пишется в локальную `$List`), `Router`/`Mixed` без инициализации полей, `Rule::$Vars` не используется, `Item::$Cache` принимается, но не читается. `Driver\Base::Load/Save/Include` (:25–67) вызывают `$this->Stream(...)`/`$this->Call($Path,...)`, которых нет у `System`/`Mixed` (есть только у `Map`/`Router`/`Null`): публичный `Load` фактически нерабочий, живёт путь через атрибут `Content`. `Folders` помечен `TODO: Use FS/Search`; имён пространств (`NameSpace`) в FS нет вообще — только `C_`/`T_`-имена.

**Стилевые наблюдения.**
- Табличное выравнивание параметров и `Return` по колонкам — Router.phpc:165–167:
```php
    Function Is_File ($Path                       ) { $Base=$this->BaseNode($Path); Return $Base->Is_File (              ); }
    Function Is_Dir  ($Path                       ) { $Base=$this->BaseNode($Path); Return $Base->Is_Dir  (              ); }
```
- Выравнивание `=>` и хвостовых веток — Driver/Base.phpc:32–35:
```php
      $Flags=['ReadOnly',
        ($Lock ?'Shareable' :'None'   ),
        ($Text ?'Text'      :'Binary' ),
      ];
```
- `//****`-разделители секций и пустые ветки как заготовки — System.phpc:138–139, Manager.phpc:163–170.

## Stream (потоки)

**Назначение.** Байтовый ввод-вывод с единым интерфейсом: чтение/запись/позиция/размер/EOF, бинарные и битовые читатели, прокси-обёртки (диапазоны, буфер, throttling, отладка). Поток — низкий уровень; FS строится над ним через `/Stream/File`.

**Ключевые файлы.**

| файл | роль |
|---|---|
| Base.phpc | абстракция Recv/Write/Seek/Pos/Length, Read/Get_Content |
| Utils.php | константы `om*`, `OpW2C`/`OpC2W` |
| Mode.phpt | режимы: int/строка/массив → флаги → команды |
| Handle.phpc | обёртка над `FHandle` |
| File.phpc | файл: Open по командам, блокировки |
| Buffer.phpc | буфер строк, запись в конец |
| Fifo.phpc | очередь строк или потоков |
| String.phpc | строка в памяти |
| Null.phpc, Random.phpc | заглушка, генератор байт |
| Output.phpc, StdOut, StdErr | `php://output|stdout|stderr` |
| Output.php | глобальная блокировка вывода |
| Proxy/Base.phpc | делегирование вложенному потоку |
| Proxy/Ranges, Sub | диапазоны, окно |
| Proxy/Buffered, Shaper, Reader, Debug | буфер, лимит скорости, отложенное чтение, лог |

**Устройство.**
1. База (Base.phpc:10) задаёт примитивы наследника: `Recv($Size)`, `Write($Data)`, `Eof()`, `Seek()`, `Pos()`, `Length()`, `Flush()`, `Close()`. `Truncate()` не объявлен, но вызывается (:104, :266) — неявный контракт.
2. Композиция: `Read` крутит `Recv` до размера (:44–62), `Read_Max` — до минимума, `Get_Content` — `Seek(0)` и цикл до EOF блоком `_BS=65536` (:82–97), `Put_Content` — запись + `Truncate` + `Flush`, `Get_Line` — побайтово с обрезкой `\r` (:109–131), `PassThru` — копия в `php://output` (:138–171).
3. `Go_Back_Str` (:173–195) возвращает прочитанное в поток; `_Go_Back_Str` переопределяют File (`Seek(-$Size,1)`), Buffer/Fifo/Reader (возврат в буфер).
4. Бинарные читатели: `Read0` дополняет нулями, `Read_UInt8/16/24/32/48/64` через `UnPack('n|v|N|V')`, 48/64 — вручную через `x2x16..x2x48` (:311–352), float — `Pack/StrRev` (:383–404); флаг `BE` переключает порядок. Запись симметрична.
5. Биты: состояние `$rm` (маска) и `$rb` (байт), `BitR_*` читает с старшего бита, `BitL_*` — с младшего, есть `Read_Start/Stop/Rest_Len/Rest_Mask` (:429–665). Свойства не объявлены — динамические.
6. `Handle` (:4–104) — тонкая обёртка: `Recv`=`FRead`, `Write`=`FWrite` (с проверкой типа), `Eof`=`FEof`, `Stat`=`FStat`, `Close`=`FClose`; `CheckHandle` один раз логирует «No handle».
7. `File` (:5–218): `Assign` меняет `\`→`/`, `Open` получает от `Mode` список команд и исполняет (`Exists`, `CreatePath`, `Open`, `TestOpen`, `Lock`, `Clear`, `AppEnd`, :38–95); `Create` — комбинация флагов; `Seek/Pos/Length` — `FSeek/FTell`; `Truncate(-1)` усекает до текущей позиции; блокировки — стек `$Locked=[LOCK_UN]` с парными `Lock/UnLock` и логом при разбалансе.
8. `Buffer` — массив «строк» с `Line/Pos/Remove`; `Recv_Count` считает только остаток текущей строки, хотя `$Length` — общий счётчик (:22). `Fifo` — очередь: строка или объект-поток, `Stream_Add` блокирует поток через `_Lock`, `Recv` читает из головы и снимает блокировку при исчерпании (:67–105, :117–122).
9. `String` — один буфер + `Pos`, `Seek` зажимает в `[0,Length]`, `PreView` восстанавливает позицию. `Null` объявляет `Size()` вместо `Length()` и `Lock($Pos,$Len)` вместо `Lock($Typ)` — старое API. `Random`: `Recv` генерирует байты, `Eof()` всегда False, `Write` не пишет, а «соли́т» RNG.
10. `Output` открывает `php://<Name>` (`StdOut`/`StdErr` подставляют имя); в `_Init` передаётся необъявленная `$ATextMode` (:11–12) вместо `$TextMode`. `Stream/Output.php` — глобальный механизм: `Ob_Start` с обработчиком, превращающим посторонний вывод в `Trigger_Error`, и `Stream_Output_Write` в обход буфера; используется в `Tmpl/Utils.phpm:19` и `Inet/HTTP/Upload.phpc:256`.
11. `Mode` — тройное представление: `SetInt` разбирает `om*`-биты, `SetStr` — символы `r/w/a/x/+/b/t` (:83–97), `SetArr` — имена флагов; `ToOpenMode` даёт `r`, `r+` или `w` (+`t/b`), `ToCommands` — команды для `File::Open` (:145–159). Строка режима переводится в биты, биты — в последовательность действий.
12. Прокси (Proxy/Base.phpc:4–40) наследуют `C_Stream_Base` и держат `$FStream`, полученный `Open(C_Stream_Base)` через `_Lock()` (в `C_Object` это no-op, возвращающий `$this`); делегируются `Read/Write/Seek/Length/Pos/Eof/Flush/Recv_Count` и блокировки. `Ranges` — массив `[start,end,len,logicalStart,logicalEnd,base]` (:12–33), `Seek` переводит логическую позицию в физическую, `Recv/Write` не выходят за диапазон; `Sub` — окно `Offset/Length`; `Buffered` копит запись до 8 КБ; `Shaper` спит `Size/Limit` секунд (16384 Б/с по умолчанию); `Reader` держит буфер чтения и `Write_Back`; `Debug` пишет трассировку в `Debug_Proxy.log`, меняя режим (`Read/Write/Open/Close`).

**Контракты и инварианты.**
- `Recv` возвращает не более `$Size` байт; пустая строка на EOF — именно по ней останавливаются `Read`/`Get_Content`, а не по `Eof()`.
- `Write` возвращает число записанных байт (0/False при ошибке); `Copy_To_Stream` умеет дописывать остаток.
- Позиция и размер — в байтах; у `Buffer`/`Ranges`/`Sub` `Length` — логическая длина окна, у `File` — размер файла.
- `_Lock/_UnLock` — соглашение о владении, не ссылочный счётчик.
- `Mode` — единственный источник команд открытия; неизвестные ключи логируются, но разбор не прерывают.
- `PassThru`/`Get_Content` требуют осмысленного `Seek(0)`, чего нет у `Fifo` и `Random`.

**Состояние.** Ядро (`Base`, `Handle`, `File`, `Buffer`, `Fifo`, `String`) используется в `Archive/Zip`, `Log/Logger/Stream`, `Inet/HTTP`, `XML/Builder`, `System/Exec`. Прокси — точечно: `Ranges`+`Shaper` в отдаче файлов (`Upload::Send_Content`), `Sub`/`Reader`/`Buffered`/`Debug` вхождений не имеют. Дефекты: `Output::_Init` с необъявленной переменной; `Proxy\Sub::Write` использует неопределённую `$Res` (:18); `Ranges::_Next_Range` делает `Seek($Range[3])`, т.е. на логическое смещение вместо физического (:129); `Proxy\Base` не имеет `Assign`, хотя `Upload.phpc:243,251` его вызывает; `Buffer::Recv_Count` и `Length` расходятся; `Mode::SetArr` пишет `NotExists`/`Exists` (:119–121), а `ToCommands` проверяет `NotExist`/`Exist` (:149–153). `Stream/Output.php` — функциональный файл среди объектных; рядом лежит объектная обёртка `Output.phpc`.

**Стилевые наблюдения.**
- Колонки `Var` с `;` через пробел — Base.phpc:12–14:
```php
    Var $_BS=65536 ;//1024*64;
    Var $_BT=-1    ;//TODO: Restore: Check request
```
- Однострочные `If` с `Else` на новой строке без отступа — File.phpc:40–42:
```php
      If(Is_Null($AMode)) $AMode=omReadWrite|omMakePath|omBinary; else
      If($AMode===True  ) $AMode=omWrite|omMakePath|omCreate|omBinary|omClear; else
      If($AMode===False ) $AMode=omRead|omExist|omBinary;
```
- Выравнивание битовых флагов — Mode.phpt:64–78; нарушение отступа в 1 пробел — Proxy/Buffered.phpc:2.

---

## Inet

**Назначение.** Inet — сетевой слой WLib: разбор и сборка URL, таблица протоколов и портов, сокеты (два взаимозаменяемых транспорта), HTTP-клиент с построителями тела запроса (Poster) и чтением ответа через декодеры тела (Coding), серверная отдача файлов с ETag/Range, MIME-типы и MIME-заголовки, WebDAV-сервер (диспетчер методов + обработчики + файловое хранилище), обвязка веб-запроса (Web\Request, Web\File/Files, Web\Debug) и MAC-адреса.

Подсистема распадается на две неравноценные половины. Серверная часть (WebDav/*, Web/*, Mime/*) живая: в ней видны следы реальной эксплуатации — обходы багов ownCloud/OS X Finder, ветки под Litmus-тесты, выбор между raw-сокетами и fsockopen. Клиентская HTTP-часть (HTTP/Request, RequestC, Coding, Upload, Cookie) — легаси: она не вызывается ни из одного места дерева и местами уже несовместима с текущим T_Inet_Url.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| Inet/Url.phpt | T_Inet_Url: разбор/сборка URL, PathFrom, хеш-формы |
| Inet/Protocols.phpt | T_Inet_Protocols: протокол ↔ порт ↔ алиас |
| Inet/Socket.phpc | фабрика: C_Inet_Sock = raw sockets или fsockopen |
| Inet/Socket/Handle.phpc | транспорт на fsockopen + stream_socket_shutdown |
| Inet/Socket/Socket.phpc | транспорт на ext/sockets (сломан, см. «Состояние») |
| Inet/HTTP/Request.phpc | HTTP-клиент: модель запроса, отправка, приём |
| Inet/HTTP/RequestC.phpc | клиент с кешем ответов в /Web/Search/BD/Cache (не используется) |
| Inet/HTTP/Response.phpc | разбор статусной строки и заголовков, выбор декодера |
| Inet/HTTP/Poster/*.phpc | тела запроса: Base/Stream/Input/XForm/MultiPart/Proxy |
| Inet/HTTP/Coding/*.phpc | декодеры тела: Chunked/Size/Close/Raw |
| Inet/HTTP/Upload.phpc | серверная отдача файла: ETag, 304, Range, 206/416 |
| Inet/HTTP/Ranges.phpc | разбор `Range: bytes=...`, склейка диапазонов |
| Inet/Mime/Header.phpt | T_Inet_Mime_Header — MIME-заголовки поверх T_Type_Map_Multi |
| Inet/WebDav/Server/Base.phpc | диспетчер: Route, CreateMethod, CreateHandler, Error |
| Inet/WebDav/Server/Method/*.phpc | обработчики 12 WebDAV-методов |
| Inet/WebDav/Storage/Main.phpc | файловое хранилище: List/Properties/Put/Delete/CopyMove |

**Устройство.**

1. Адресация. T_Inet_Url (Inet/Url.phpt:6) — плоская структура: URL, Protocol, User, Password, Domain, Port, Path (T_FS_Path), Param (T_Inet_HTTP_GetRequest), ID, ProtIP, DefPort. Assign() диспетчеризует по типу (object/string/array); Assign_String режет строку последовательно по `#`, `?`, схеме, `/`, `@`, `:` (Url.phpt:87-173). ToString() собирает обратно и опускает порт, равный DefPort (Url.phpt:286).
2. Протоколы. T_Inet_Protocols (Protocols.phpt:11) — singleton `Get()`, четыре словаря (Prot2Port/Port2Prot/Prot2Add/Add2Prot), при промахе — getservbyname/getservbyport. Здесь же косвенная связь адресации с портом по умолчанию.
3. Транспорт. Inet/Socket.phpc:4-13 выбирает реализацию по `function_exists('socket_connect')`. Общий интерфейс потока: Open($Link), Read/Write, Get_Line, EOF, ShutDown('r'|'w'|'a'), Recv_Count. Handle.phpc:11-17 открывает `ProtIP://Domain:Port` через fsockopen; Socket.phpc — socket_create/Socket_Connect.
4. HTTP-клиент как модель. C_Inet_HTTP_Request (Request.phpc:19-33) держит Method, Version, URL (TUrl), Get (ссылка на URL->Param), Post, Header, Cookies, Files, Referer, Proxy, ReqHash и текущий Poster. _Init создаёт подобъекты, включая Cookies и Files (Request.phpc:35-45).
5. Разбор входящего запроса на той же модели: Load_Current копирует $_GET/$_POST/$_FILES и по CONTENT_TYPE выбирает Poster (MultiPart / XForm / Input / Stream / Base), затем Method_Set (Request.phpc:68-109). Это единственная точка, где CGI-запрос превращается в объект.
6. Тело запроса (Poster). Base — GET и пустые хуки Header_Make/Save_To_Stream; Stream — POST из потока или из Data, с Content-Length; Input — php://input или $HTTP_RAW_POST_DATA; XForm — urlencoded из GetRequest; MultiPart — MIME-дерево (посты + Files); Proxy — делегат.
7. Отправка. _Send_Request (Request.phpc:199-221) пишет стартовую строку, собирает заголовки из _Header_Make, Poster->Header_Make и $this->Header, затем пустую строку и тело, Flush. Заголовки по умолчанию: Host, Connection: close, Accept, Accept-Language/Charset.
8. Чтение ответа. Response::Open (Response.phpc:36-53) берёт первую строку через Get_Line, Explode(' '), код = $Line[1], версия = $Line[0], остальное — T_Inet_MIME_Header::Load_From_Stream до пустой строки.
9. Выбор декодера. Get_Stream (Response.phpc:55-64): `transfer-encoding: chunked` → Chunked; Content-Length → Size; псевдозаголовок ` Raw` → Raw; иначе Close (читать до EOF). Get_Content = декодер->Get_Content().
10. WebDAV-диспетчеризация. Route (Base.phpc:114-175): Auth->CheckRoute (сам печатает 401 и возвращает True, чтобы запрос был «съеден»), заголовки из LoadCurrentRequest, Header_Remove кеша, `X-Server: WLib`; CreateMethod по таблице $Methods (Base.phpc:58-71), обёртки Debug и Pack, Process. Исключение E_Inet_WebDav_Server_Exception → Error() с XML-телом.
11. Хранилище. Storage/Base — контракт «отказ через Exception(403)», блокировки по умолчанию no-op. Storage/Main — ФС: Path + Auth, права CanRead/CanWrite/CanOnlyCreate, List (каталоги, затем файлы, NatCaseSort), Properties по таблице Get_File_Property, Put через `.tmp.sha1` + ReName, Delete рекурсивно, CopyMove.
12. Web-обвязка. Web/Request (Web/Request.phpc:22-180) вычисляет CurURL/BaseURL/CurPath/BasePath/ReqFile/Referer/RelPath/RelURL из $_SERVER и T_FS_Path; Web/File и Web/Files — объектная обёртка $_FILES; Web/Debug/* — распечатка окружения по таблице описаний.

**Контракты и инварианты.**

1. Один объект — один запрос/ответ: Request/Response не переиспользуются, состояние сбрасывается Clear() (Url) и Header->Clear() при Load_Current.
2. Владение потоками — через _Lock/_UnLock; _Dispose обязан вернуть блокировки (Request.phpc:47-54, Response.phpc:28-34).
3. Имена заголовков канонизируются: NormKey приводит `content_md5` → `Content-MD5` по таблице $Fix (Mime/Header.phpt:142); сравнение идёт по канонической форме, поэтому регистр входящего заголовка не важен.
4. Multi-value заголовки: Get() склеивает значения через `\n`, Put/Add разбивают по `\n` (Header.phpt:147-149) — это позволяет хранить несколько Set-Cookie.
5. WebDAV: любой отказ — исключение с HTTP-кодом, а не возврат false; тело ошибки всегда XML (Base.phpc:203-217). 423 выставляется вручную, т.к. http_response_code его не знает.
6. URI-скоуп: GetUri гарантирует, что путь лежит внутри Base_Uri, схлопывает `//` и запрещает `..` (Base.phpc:182-201); повторная проверка `..` есть в Route (Base.phpc:142).
7. Storage::Put возвращает «создан ли файл» — от этого зависит 201 против 204 (Put.phpc:82-95).
8. Range-инвариант: `Content-Length` должен равняться сумме длин диапазонов (`Ranges->Length()`), но Normalize() не записывает результат обратно в $this->Ranges (Ranges.phpc:54-74), поэтому перекрывающиеся диапазоны дадут расхождение заголовка и тела.

**Состояние.**

Готово и используется: WebDav/Server/*, WebDav/Storage/Main, Mime/Header, Web/Request, Protocols, Addr/Mac, Debug/*.

В работе (есть рабочая логика, но с дефектами):

- HTTP-клиент в целом: Request::_Header_Make и _Send_Request вызывают `$this->URL->Domain()` (Request.phpc:132) и `$this->URL->HttpGet()` (Request.phpc:207), а у T_Inet_Url таких методов нет вовсе — клиент неработоспособен; кроме того `$Proxy['Local']` проверяется через IsSet, но `$Proxy` местами не определён (Request.phpc:204), а заголовок называется `Progma` (Request.phpc:135).
- Poster/XForm: создаёт `New T_Inet_HTTP_GetReqquest()` — опечатка в имени класса (XForm.phpc:14); Post не передаётся из Request (Request.phpc:259-262), поэтому тело POST всегда пустое.
- Poster/MultiPart и Files::Save_To_Mime требуют класс `/Inet/Mime/Part`, которого в дереве нет (Request.phpc:6, MultiPart.phpc:12) — multipart-отправка отсутствует.
- Coding/Chunked и Coding/Raw содержат `Function Read($Size) TODO: Recv` (Chunked.phpc:27, Raw.phpc:19) — это синтаксическая ошибка, файлы не загружаются; в Chunked ещё и `$this->FStream->EOF` вместо EOF() (Chunked.phpc:63).
- Socket/Socket.phpc: на верхнем уровне строка `TODO: Refactoring` (Socket.phpc:4) — при загрузке это Error; фактически работает только fsockopen-ветка.
- Ranges: Normalize() строит $N, но не присваивает его $this->Ranges (Ranges.phpc:61-73); Length()/ToString() работают по неотсортированному списку.
- Cookie/List: Count($Key) обращается к несуществующей $AKey (List.phpc:23), ToString() возвращает '' (List.phpc:48-51); T_HTTP_Cookie_Item::Parse заполняет локальный $r и не переносит его в поля (Item.phpt:16-29) — мёртвый код.
- Web/File: `AssignUrl(...)` вызван без $this (File.phpc:64), AssignData зовёт несуществующий `_AssignData` (File.phpc:107), TODO_MoveTo недописан (File.phpc:150-157).
- WebDav/Handler/Buffered/File: наследует `/Inet/WebDav/Server/Method/Base`, файла с таким классом нет (Buffered/File.phpc:2); внутри неинициализированные $GZip и $this->File (строки 25, 73, 117) — заготовка gzip-буферизации.
- WebDav/Method/Lock: `$uuid` вместо `$UuId` (Lock.phpc:59-60), `$ns` вместо `$Ns` (Lock.phpc:96); CopyMove: `$This` вместо `$this` (CopyMove.phpc:64).
- Upload: остались Dump($QH) в рабочем коде (Upload.phpc:143-144), TODO на Set_Stream_Handle (FAbstract, строка 71) и на QHeaders (строка 99).

Заглушки: Upload::Set_Stream_Binary (return False, Upload.phpc:90-93); Storage/Base::Lock/UnLock — пустые, GetLock всегда Null (Storage/Base.phpc:22-24), т.е. WebDAV-блокировки не сохраняются (клиент получает токен, сервер его забывает); WebDav/Server/Request.phpc и Server/Main.phpc — пустые наследники; WebDav/Server/Header/Base.phpt — держатель двух полей.

TODO-маркеры: Mime/Types.phpc:6 (загружать mime.types из Apache), Server/Base.phpc:18 («Extended_Properties: Don't used»), Base.phpc:219 (HMac unused), Storage/Main.phpc:11 («TODO: Use FS/Driver»), Url.phpt:61-62, Request.phpc:44 (Method_Set закомментирован), Web/Request.phpc:20 (PathMode), Directory.phpc:27 (шаблон листинга).

Дубли и легаси: TUrl как алиас T_Inet_Url с пометкой «Doesn't work in PHP8.4» (Url.phpt:320-321); два независимых HTTP-клиента (Request и кеширующий RequestC, второй не используется); два MIME-слоя (Mime/Header для разбора и старый HTTP/Headers.phpm с функцией Http_Headers()); T_HTTP_Cookie_Item без префикса Inet — наследие до namespace-схемы; классы C_Inet_HTTP_* и C_INet_HTTP_Ranges соседствуют; в Web/File — Deprecated_Pack/Deprecated_UnPacks/Deprecated_Remove и методы TODO_*.

**Стилевые наблюдения.**

1. Табличное выравнивание словарей по колонкам `,` и `)` — Protocols.phpt:28-30:

```
      $this->AddProt('pop3'  ,  110);
      $this->AddProt('smtp'  ,   25);
      $this->AddProt('http'  ,   80);
```

2. Выравнивание Var-блока по `=` с комментариями типа — Request.phpc:21-24:

```
    Var $Method  = False;
    Var $Version = 'HTTP/1.1';
    Var $URL     = NULL; // T_Inet_Url
    Var $Get     = NULL; // T_Inet_HTTP_GetRequest
```

3. Выравнивание таблицы кодов ответа по `=>` и второй колонке — Answers.phpm:8-10:

```
    200 => ['OK'                              ,0 ],
    201 => ['Created'                         ,0 ],
    202 => ['Accepted'                        ,0 ],
```

Нейминг: префикс `C_`/`T_`/`E_` выдержан, но регистр «Inet» плавает — `C_INet_HTTP_Ranges` (Ranges.phpc:4) рядом с `C_Inet_HTTP_Upload`, а загрузка идёт по пути `/INet/HTTP/Ranges` (Upload.phpc:155). Имя класса расходится с путём: файл Socket/Handle.phpc объявляет `C_Inet_Socket_Handle` (строка 4), а Socket.phpc:12 ссылается на `C_Inet_Sock_Handle`. Опечатки в идентификаторах: `T_Inet_HTTP_GetReqquest` (XForm.phpc:14), `Progma` (Request.phpc:135), `C_Url`/`TUrl` как короткие алиасы. Комментарии-разделители `//****` сохранились только в старых файлах (Upload.phpc:2-9, Web/File.phpc:2-9), в новых (WebDav) их нет.

---

## Tmpl (шаблонизатор)

**Назначение.** Исполнительная среда шаблонов: реестр «типов», загрузка и кэш по имени файла, режимы и маршрутизация «URL → каталог шаблонов», скины с наследованием, области видимости переменных, функции `Parse`/`ParseStr`. Своего разбора здесь нет: `C_Tmpl_Loader` держит `Types['W2']` и делегирует разбор ему (`Tmpl/Loader.phpc:26-27,90,101`). От прежнего интерпретатора остался фасад (`Tmpl/Parser.phpm:2-7`).

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `Loader.phpc` | Реестр типов (`DefType='W2'`), кэш шаблонов, нормализация путей, `Load_Template/String_Template` |
| `Base/Template.phpc` | `Init_Vars` и `Exec_To_Str`-заглушка, возвращающая `''` |
| `Router.phpc` | `templates/`, разбор `.route.php`, `CalcMode`, `File/GetFiles/FileURL` |
| `Mode.phpc` | Текущий режим, `Hash` предков, `URL()` в четырёх вариантах |
| `Parser.phpm` | `Parse`, `ParseStr`, `TmplFile`, `Tmpl_Request`, `Tmpl_RequestUp` |
| `Utils.phpm` | `BeginAutomat`/`EndAutomat`/`RunModeScript`/`Location` |
| `Vars.phpm` | `Vars_With`, `_vars_getf`, `_Vars_GetR_`, `_put_var_` |
| `Skins.phpm` | `Tmpl_Skin_Begin/End`, подмена `Router->Paths` путями скина |
| `Skin/Node.phpc` | Дерево скинов, `info.php`, `Extends`, `Get_Paths`, `GetVar` |
| `Skin/Frame.phpc`, `Frames.phpc` | Фреймы: `AddLeft/AddRight/Override`, `ToString` → `ParseStr` |
| `Skin/Menu.phpc`, `MenuMan.phpc` | Реестр меню по имени, навигация через `GetVar` |
| `Def/List.phpc` | Постраничный вывод и поиск как объект-переменная |
| `Navigator.phpm` | Thread_Session-навигация по URL |

**Устройство.**
1. `Load_Template` нормализует имя (`StrToLower`, `\`→`/`, относительное — от ` CurPath`), кэширует по реальному файлу и пишет в шаблон `Vars[' CurPath']=dirname(...).'/'`; `String_Template` кэширует по `md5` (`Loader.phpc:74-104`).
2. `Router` ищет в `templates/`; `_GetLoc` подключает `.route.php` каталога режима, `_GetLoc2` применяет правила `Folder`: `0` — текущий, `' '` — конечный, `1` — следующий сегмент-параметр, `-1` — папка, иначе литерал; есть `Access`, `Vars`, `Exec` (`Router.phpc:91-189`).
3. `Mode::Assign` считает режим от текущего и строит `Hash` из префиксов; `URL` генерирует адрес по `$TypeModeURL`.
4. Переменные — массив с ключом `''` на внешнюю область (`Vars_With`), поэтому `_vars_getf` идёт по цепочке `''`, а `_Vars_GetR_` добавляет глобальный `$ParseVars` (`Vars.phpm:95-108,199-226`).
5. `Parse` берёт загрузчик из `$Vars['TmplLoader']`, грузит шаблон и вызывает `Exec_To_Str`; `ParseStr` делает то же для строки (`Parser.phpm:61-88`).
6. `BeginAutomat` заводит `Data/ns/ID/cb/Skin/JSID/Access`, создаёт `Loader`, `SelfMode`, `CurPath`; `EndAutomat` отдаёт `Location` (header или JS) либо парсит `index.html` (`Utils.phpm:69-137,185-257`).
7. Скин: `Tmpl_Skin_Begin` строит узел `SkinsPath/SkinsURL`, берёт `Get_Skin(SkinName)`, подменяет `Router->Paths` (сохраняя `OldPaths`), кладёт в `$Vars` `Skin/Skins/SkinName`; `Tmpl_Skin_End` парсит `full.html` (`Skins.phpm:16-68`).
8. `Node` читает `info.php` (`Extends` по умолчанию `['/_']`), `Get_Paths` обходом в ширину собирает пути предков, `GetVar` лениво создаёт `Frames` и `MenuMan`; `Frame` хранит `Content` либо строку `Def`, которую парсит `ParseStr`.
9. `Def\List` — объект-переменная: `GetVar` отдаёт `List/Pages/Count/Summary/Caption`; состояние читается из `$_GET` по карте `s/o/p/c`, `GetLink` собирает URL, `GetPages` считает страницы (`Def/List.phpc:64-183`).

**Контракты и инварианты.**
- Тип из `Types` обязан иметь `Get_File($file)` и `Get_String($str)`, возвращая объект с `Exec_To_Str(Array &$Vars)` (`Loader.phpc:90,101`).
- `Exec_To_Str` получает `$Vars` по ссылке, но не меняет внешние данные: W2 делает копию через `Init_Vars`.
- Ключи ` CurPath` (с пробелом), `SelfMode`, `TmplLoader`, `TmplRouter`, `Skin`, `SkinName`, `SkinFName`, `Frame`, `MenuMan` — контрактные.
- `.route.php` наполняет локальный `$Location` (include внутри метода).
- Скин обязан иметь `full.html` (или `SkinFName`) и `info.php`, `Info['Type']=='skin'`, `Extends` — имя или массив имён.
- `GetVar($Path,…)`: пустой `Path` отдаёт сам объект, иначе снимается первый элемент.

**Состояние.** Роутинг, режимы, скины, `Vars` и `Def\List` выглядят рабочими. Заготовки: `Base/Manager` пуст, `Base/Template::Exec_To_Str` возвращает `''`; в `Tmpl_RequestUp` не определены `$Tmpl` и `$Res` (`Parser.phpm:127,129`); в `Tmpl_Skin_End` не определён `$Router` (`Skins.phpm:65`); `Navigator` не сохраняет историю (`Navigator.phpm:72-82`).

**Стилевые наблюдения.**
- Табличные объявления с выравниванием `=`: `Tmpl/Loader.phpc:9-12`.
```php
    Var $Router    =False;
    Var $Types     =[];
    Var $DefType   ='W2';
    Var $Templates =[];
```
- Значения по колонкам и выровненные однострочные методы: `Tmpl/Utils.phpm:93-99`, `Tmpl/Router.phpc:235-238`.
```php
    $Tmp['Data'    ] = ''       ;
    $Tmp['ns'      ] = 0        ;
    $Tmp['ID'      ] = $DefID   ;
```

## Tmpl W2 (второе поколение)

**Назначение.** Компилятор шаблонов в PHP: текст разбирается в связный список тегов, из него генерируется PHP-функция, которая кэшируется на диск (или `Eval`) и вызывается через объект-шаблон.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `W2/Parser.phpc` | Регексп-разбор, стек `LastTags`, связывание `EndTag`, режим CData |
| `W2/Document.phpc` | Владелец списка: `Parse/Build/BuildHash/SaveToFile` |
| `W2/Tag/Item.phpc`, `Base.phpc` | Двусвязный список; тег с `Attributes/Params/EndTag/Chields/MakePHP` |
| `W2/Tag/Attributes.phpc` | Разбор и печать атрибутов, `ArrayAccess` |
| `W2/Tag/Text.phpc` | `#text`, `Pack_Def`, экранирование текста |
| `W2/Tag/Factory.phpc` | Реестр `T_W2_Tag_<Name>`, ленивая загрузка `Tags/` |
| `W2/Tags/_Def.php`, `_Func.php`, `_Filter.php` | Fallback-тег, теги-функции, теги-фильтры |
| `W2/Make/Php.phpc` | Генератор: `Head/Body/Foot`, `Var_Add`, `Vars_*`, `ParsePath` |
| `W2/Out/Arr.phpc`, `Str.phpc`, `ObH.phpc` | Драйверы вывода (`$Res[]`, конкатенация, `ob_start`) |
| `W2/Manager.phpc`, `Template.phpc` | Компиляция и кэш; `Exec_To_Str` = `Init_Vars` + вызов |

**Устройство.**
1. Синтаксис по умолчанию `{Tag:Param;Param}`, границы настраиваются `Tag_First/Tag_Last` (`Parser.phpc:41-42`; `Tmpl/Test.php8:6-11`).
2. `Match_Init` собирает регексп: границы + `(\/|end)?` + `([\w]+)` + `(:params|пространство с кавычками)`, `/isS`; текст до тега — первая группа. `Parse` идёт по `Preg_Match_All`, открывающие теги кладёт в `LastTags`, закрывающий ищет по имени (`Parser.phpc:39-73,120-224`).
3. `Document` держит два `#document` по краям; `Parse` = `Clear` → разбор → `EndParse`; `Build` склеивает `TagBuild`, `BuildHash` отдаёт дерево `t/v/b/d` (унаследовано от `XML/Document`, не используется).
4. Модель тега: `Item` (список) → `Base` (атрибуты, `EndTag`, `Chields/Delete/innerText/PutCData`) → `Text`/`Document`.
5. Реестр: `Factory::Get('var')` ищет `T_W2_Tag_var`; если нет — рекурсивно подключает все файлы `Tags/` и пробует снова, затем отдаёт `_def`; `Create` кэширует экземпляры (`Factory.phpc:22-61`).
6. Тег: `Static $InnerTags`, `MakeAttr($Tag)`, `MakePHP($Builder,$Tag,$Tags)`. `Base::MakePHP` сканирует детей, находит первый тег из `$InnerTags`, строит карту пар (`then/else`, `item`, `#data`) и вызывает `$ti->MakePHP` (`Tag/Base.phpc:215-264`).
7. `_Func` — тег-функция: `FuncInfo['Name']`, `FArgs` (имя, тип `Vars/Var/Val/Str/Int/Float/Path`, значение по умолчанию), `minArgs`; на нём `String/*`, `DateTime/*`, `Macros/*`, `Paths/Url`. `_Filter` оборачивает детей в `Capture`/`End` либо печатает `func(var)` (`_Func.php:57-92`, `_Filter.php:18-29`).
8. `_Def` — мост к legacy: при наличии `_cmd_<tag>_` генерируется `_cmd_name_('params', $vN, $Vars)`, иначе выводится `AsText` (`_Def.php:31-40`).
9. Генератор: `Add_Line` с `Tab`, нумерация `$vN`, `Vars_With/EndWith`, `Vars_Get` → `Vars_GetVarFST/ST`, `ParsePath` (`Make/Php.phpc:38-152`).
10. `Manager`: id = `md5(ino-size-mtime-имя-Version)`, функция `_Tmpl_w2_<id>_`, кэш `./Cache/Tmpl/W2/<id>.php`, при пустом `Cache` — `Eval` (`Manager.phpc:49-117`).

**Контракты и инварианты.**
- Имя тега приводится к нижнему регистру; класс — `T_W2_Tag_<name>`.
- Тег не пишет в вывод напрямую: только `Add_Line` и `Out->Evaluate/Text/Capture`.
- `Attributes::Get` возвращает `False` при отсутствии ключа и `''` для флага без значения.
- Первый ребёнок из `$InnerTags` делит содержимое; отсутствие блока тег обрабатывает сам (иногда с ошибкой).

**Состояние.** Ядро (Parser/Tag/Manager/Make/Out/Template) рабочее, есть `Tmpl/Test.php8`. Периферия недоделана: `Tags/Paths/{FileUrl,LinkUrl,Mode,ModeUrl,PathStr}.php` объявляют `SetAttr($Tag)` вместо `MakeAttr` и обращаются к `$Tag->Attributes->Attr`, которых у `Attributes` нет; `Tag/Base::TagBuild` не проверяет `Attributes` на `null`, поэтому `Build()/SaveToFile()` на документе с закрывающими тегами упадёт (`Tag/Base.phpc:52-59`).

**Стилевые наблюдения.**
- Выравнивание присваиваний: `W2/Tags/Controls/ForEach.php:21-24`.
```php
      $Item=$Tag->GetAttr('Item');
      $Var =$Tag->GetAttr('Var' );
      $Key =$Tag->GetAttr('Key' );
      $Type=$Tag->GetAttr('Type');
```
- Литерал массива с запятыми в конце строк и комментарием-напоминанием: `W2/Tag/Base.phpc:52-58`.

## Serialize

**Назначение.** Взаимозаменяемые форматы сериализации с единым интерфейсом `Serialize/Deserialize` и «расширением» (`Ext`); используются хранилищами и кэшами.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `Base.phpc` | Fatal-заглушки `Serialize/Deserialize`, `Ext`, `GetExt` |
| `AsIs.phpc` | Тождественное преобразование |
| `Json.phpc`, `Json/Core.phpc` | `json_encode`/`json_decode(…,true)`; файлы идентичны |
| `Json/Custom.phpc` | Неудавшийся потоковый JSON-сборщик по типам |
| `Php.phpc` | Нативный `serialize`/`unserialize`, Ext `vars` |
| `PhpCode.phpc` | `var_export` / `eval('return …;')`, Ext `php` |
| `Csv.phpc`, `CsvLine.phpc` | Заглушки с ярлыком `TODO:` |
| `Object/Factory.phpc` | Рефлексия: карты классов, `ToVars`, `CreateVars(CI)` |
| `Object/Map.phpt` | Карта свойств, `CopyToObj`, хуки, `UpdateClass` |
| `Object/Vars.phpt`, `VarsCI.phpt` | Обёртка массива с «потреблением» и регистронезависимый вариант |

**Устройство.**
1. `Base` задаёт `$DefaultExt`, ленивый `GetExt()` и fatal-заглушки (`Base.phpc:32-42`); `AsIs` — identity, `Php` — нативный формат, `PhpCode` — `var_export`/`eval` (`PhpCode.phpc:15-16`).
2. `Json`/`Json/Core` идентичны, `Deserialize` всегда даёт массивы — объекты не восстанавливаются.
3. `Csv`/`CsvLine` содержат `TODO:`-ярлык и `fputcsv`, но ничего не возвращают.
4. `Json/Custom` диспетчеризует по `Get_Type`, но вызывает `$this->Boolean($Value)`, где `Boolean` — свойство-массив; `$Vars` не определён, `Object`/`Array` пусты (`Custom.phpc:23,35,40`).
5. `Object/Factory::ToVars` рекурсивно превращает объект в массив свойств; `ObjectToVars` идёт по `Map`, применяет `Serialize_Object` и хук `Serialize_Object_Vars($Map)` (`Factory.phpc:31-54`).
6. `Map::UpdateClass` идёт по родителям (кроме `C_Object_Base`), берёт public/protected/private `ReflectionProperty`, исключая static/readonly; `CopyToObj` для объектов делает `PopVars`, для скаляров `SetValue`, затем `CheckUnused` (`Map.phpt:14-83`).
7. `Vars` — массив с `Pop`-семантикой; `VarsCI` переопределяет `_GetName/_SetName` через карту `lower → original`.

**Контракты и инварианты.**
- `Serialize` → строка, `Deserialize` → значение; пара обратима (`Test.php8:27-29`).
- Объект пишется в массив свойств, восстанавливается **в существующий** объект, а не создаётся заново.
- Хуки: `Serialize_Object($Obj,$Res)` возвращает `$Res`; `Deserialize_Object(...)===False` отменяет восстановление; `Serialize_Object_Vars($Map)` правит карту.
- `Map` не включает static/readonly и не заходит в `C_Object_Base`; `Vars::Pop` одноразовый.

**Состояние.** `Json`, `Php`, `PhpCode`, `AsIs`, `Factory/Map/Vars/VarsCI` рабочие, покрыты тестами. `Csv`/`CsvLine` — заготовки, `Json/Custom` неработоспособен, `Json` и `Json/Core` — дубликаты.

**Стилевые наблюдения.**
- Фильтр свойств, выровненный по `|`: `Serialize/Object/Map.phpt:59-63`.
```php
      $Properties =$Class->getProperties(
        ReflectionProperty::IS_PUBLIC    |
        ReflectionProperty::IS_PROTECTED |
        ReflectionProperty::IS_PRIVATE
      );
```

## Storage

**Назначение.** Слой «хранилище значения»: ленивое чтение, блокировка, изменение и запись набора переменных или объекта поверх потока; связывает формат (`Serialize`) с носителем (`Stream`).

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `Base.phpc` | Контракт `IsChanged/Get/BeginUpdate/EndUpdate/CancelUpdate/Remove` |
| `Serialize.phpc` | Композиция «сериализатор + `Vars` + режим объекта» |
| `Stream.phpc` | Файловый поток, состояния, блокировки, штамп `mtime_size` |
| `Stream.Test*.php8` | Тесты: инкремент, объектный режим, интерактивный |

**Устройство.**
1. `Base` объявляет CRUD и закрывает все методы `Log('Fatal','Usupported')` (`Base.phpc:9-14`).
2. `Serialize::_Init` принимает `'Php'` или `['Json',[…]]` и через `Get_Singleton('/Serialize/…')` получает объект; `SetObject` включает объектный режим. `_Serialize` конвертирует объект через `ToVars`, `_Deserialize` — через `CreateVars` → `Map::CopyToObj` (`Storage/Serialize.phpc:34-57`).
3. `Stream`: строка превращается в `/Stream/File` с `omRead|omWrite|omMakePath|omCreate|omBinary`; состояния `Closed/Opened/Read/Write` проверяются таблицей переходов; `LastModInfo = mtime_size` (`Stream.phpc:34-104`).
4. `Get` при `Write` отдаёт кэш, иначе `LockRead`, читает весь файл, при пустом — `Default`, `UnLock`; неизменённый файл не перечитывается (`Stream.phpc:66-91`).
5. `BeginUpdate/EndUpdate` берут `LockWrite`, перечитывают при необходимости, сериализуют, пишут `Put_Content` → `Flush` → `UnLock`; `CancelUpdate` снимает лок. `Storage` знает лишь `Get_Content/Put_Content/Stat/Flush/Lock*` — методы `Stream/Base` (`Stream/Base.phpc:69-108,773-779`), реализация в `Stream/File`.

**Контракты и инварианты.**
- После `BeginUpdate` обязателен `EndUpdate` или `CancelUpdate`, иначе файл остаётся под блокировкой.
- `IsChanged` — грубая проверка `mtime+size`: правка того же размера в ту же секунду не заметна.
- `Get` может вернуть кэш `Vars` без обращения к файлу; в объектном режиме данные пишутся в переданный объект и он же возвращается.

**Состояние.** `Stream` рабочий, три теста. Недоделки: `Remove` и `Backup` закомментированы (`Stream.phpc:8,24-27,122,140-142`), в `EndUpdate` опечатка `$Vas` (`126`).

**Стилевые наблюдения.**
- Таблица переходов с выравниванием: `Storage/Stream.phpc:42-47`.
```php
      static $States=[
         'Closed' =>'Opened',
         'Read'   =>'Opened',
         'Write'  =>'Opened',
         'Opened' =>'',
      ];
```
- Аргументы `Create_Object` по колонкам: `Storage/Stream.phpc:20-23`.
```php
        $Stream=$this->Create_Object('/Stream/File', [
          'FileName'=>$Stream   ,
          'OpenMode'=>$OpenMode ,
        ]);
```

---

## XML

**Назначение.** Подсистема `XML` — разборщик HTML/XML без LibXML/DOM: плоский список тегов в `C_XML_Document`, регэкспный парсер, типы узлов, потоковый сборщик (`Builder`), компилятор HTML в PHP-шаблон (`Convert`) и упрощённый CSS-парсер. Второй слой — CSS-правила `tag/id/class` с цепочками подтегов, куда должны были отдавать события совпавшие теги. Конвейер: «HTML → список тегов → правка → сборка обратно»; CSS-правила и часть конвертера недоведены.

**Ключевые файлы.**

| файл | роль |
|---|---|
| `XML\Document.phpc` | `C_XML_Document`: владелец списка тегов и парсера, `Parse`/`Build`/`BuildHash`/`LoadFromFile`/`SaveToFile`, каскад CSS-правил и `parentNode` |
| `XML\Parser.phpc` | `C_XML_Parser`: регэкспная токенизация, режимы «текст/внутри CData», склейка парных тегов, доформирование `Rest` |
| `XML\Tag.phpc` | `C_XML_Tag`: связный список (`ListPrev/ListNext`), `EndTag`, навигация `_parent/_child/_top/_bottom/Go`, удаление |
| `XML\Tag\Base.phpc` | обычный тег: `Attributes`, `_f`/`_e`, `TagBuild`, `innerText/innerHTML`, `GetCData/PutCData`, `Delete` |
| `XML\Tag\{Document,Comment,Script,Text}.phpc` | псевдоузлы `#document` (пустая сборка), `#comment`, `#script`, `#text` |
| `XML\Attributes.phpc` | разбор строки атрибутов, `GetAttr` (снятие кавычек, декодирование), `SetAttr`, `Make` |
| `XML\Builder.phpc` | потоковый писатель XML/HTML в `/Stream/*`: `XML`, `Tag`, `Attr`, `Text`, `Raw`, `TagTree` |
| `XML\Convert.phpc` | компиляция HTML-файла в PHP-функцию с подстановкой ссылок, сбор `meta`/`base`, конвертация `style` |
| `XML\CSS\Parser.php` | функция `ParseStyle` — один регэксп, возвращает две строки токенов: значения и оригиналы |
| `XML\CSS\Style.phpc`, `CSS\File.phpc` | разбор `k:v;` и блоков `sel{…}` / `@media{…}`, `AddKeyLeft`, `Make` |
| `XML\CSS\Rule.phpc`, `CSS\Rules.phpc` | селекторы как правила (`Count`, `Rule[]`, `NextSub`), индексы по тегу/id/классу, события |

**Устройство.**
1. Модель — не дерево, а двусвязный список узлов в порядке текста. Вложенность задана `EndTag` (взаимный у пары) и `_f` (`''` — открывающий, `'/'` — закрывающий); дети и родитель вычисляются обходом: `Chields` идёт от `ListNext` до `EndTag`, перепрыгивая вложенные пары (`XML\Tag\Base.phpc:55`), `_parent` шагает назад (`XML\Tag.phpc:85`).
2. `Document::Clear` создаёт пару служебных `#document` с взаимными `EndTag` и ставит `Parser->LastTag` на первый (`XML\Document.phpc:40-58`); `Parser::AddTag` делает `LastTag->ListAdd($Tag)` — вставка в хвост, парсер должен знать точку вставки.
3. `Parser::Parse` сначала заменяет блоки `<script|style|title>…</title>` маркерами с `Unique_ID` (содержимое — в `CData_List`), затем одним `Preg_Match_All` находит комментарии, `<?…?>` и теги и идёт по совпадениям. `Mode=1` — «внутри CData-тега»: текст копится в `CDataText` до закрывающего тега. Хвост уходит в `Rest`, `EndParse` досылает его текстом — документ можно кормить кусками.
4. Имена тегов проходят `TagConv` (`StrToLower`), поэтому и `TagsCData`/`TagsEmpty` нормализуются; пары склеивает `_VeryEndTag` поиском по стеку `LastTags` (`XML\Parser.phpc:102`).
5. Узлы создаются только загрузчиком: `/XML/Tag/Base`, `/XML/Tag/Comment`, `/XML/Tag/Script`, `/XML/Tag/Text` (`XML\Parser.phpc:200-212`). `C_XML_Tag_Document` — наследник `Base` с `tagName='#document'`.
6. Сборка: `Document::Build` идёт по `ListNext` от `FirstTag` и конкатенирует `TagBuild()` (`XML\Document.phpc:73`); `BuildHash` даёт вложенный хеш `['t'=>'d'|'b'|'t'|'c'|'s', …]` (`XML\Tag\Base.phpc:74`).
7. CSS-слой: `C_XML_CSS_Style::AddArr` собирает `Styles[key]=[…]` с учётом скобок, `C_XML_CSS_File::AddArr` делит поток на блоки по `{`/`}`, `@media` даёт вложенный `File`, остальное — `Style`; `Convert_CSS` обходит `Styles` рекурсивно, `Convert_Style` заменяет `url(...)` через `On_Covert_Link`.
8. `Document::Process_Parent`/`Rules_Process` — единственное место применения правил: на открывающем теге берут `Rules_For_Tag`, на закрывающем возвращают прежний набор (`XML\Document.phpc:172`); вызовов в дереве нет.

**Контракты и инварианты.**
- Узел живёт только в списке: `ListFirst/ListAdd/ListAddL` проставляют `Document` и правят `FirstTag`/`LastTag`; удалять только `ListDelete/ListDeleteTo/Delete` — `Document::_Dispose` рассчитывает, что `ListDelete` сдвинет `FirstTag` (`XML\Document.phpc:31`).
- `_f` и `EndTag` должны быть согласованы: `Is_Begin_Tag/Is_End_Tag/Typ_Tag`, `Delete`, `Chields`, `innerText` опираются на взаимность; перестановка узлов без правки `EndTag` ломает всё.
- `Attributes` есть только у открывающих тегов: при `_f==='/'` они не создаются (`XML\Tag\Base.phpc:20`), поэтому код проверяет `IsSet($Tag->Attributes)`.
- `Parser->LastTag` — точка вставки (обнуляется только с новым документом в `Document::Clear`); `TagsCData`/`TagsEmpty` задаются до `Parse`.
- `GetAttr` возвращает раскодированное значение, `SetAttr` — нет: `Make()` пишет хранимое, с кавычками. Схема «прочитал → `SetAttr`» работает только потому, что `SetAttr` квотирует заново.

**Состояние.** Рабочее ядро (`Document`, `Parser`, `Tag`, `Tag\Base`, узлы, `Attributes`, `CSS\Parser/Base/Style/File`) задействовано в `Test\test3.php8` и `test4.php8`: чистка Word-HTML, `PutCData`, `innerText`, `Delete`. `Convert` собран, но внутри `WLib` не вызывается, а `Info['Title']/['CharSet']` остаются `False` (`XML\Convert.phpc:64-73`) — заготовка. `Builder` не вызывается нигде — утилита с `// TODO Encoding` (`XML\Builder.phpc:40`). CSS-правила не работают: `C_XML_CSS_Rule::_Set_Key_Str` содержит `ForEach($Res[0]As $k->$tmp)` (`XML\CSS\Rule.phpc:50`) — синтаксическая ошибка, файл не подключится, а `Rules.phpc` его требует; `Check_Proc` всегда `True` (`XML\CSS\Rule.phpc:79`), `Delete_By_Key` индексирует числовой `Styles` строковым ключом (`XML\CSS\File.phpc:121`). `C_XML_CSS_Keys` не используется, `Rule\{Class,Event,TagId,TagName}` пусты, `Event_Add` пишет в локальную копию `$e` (`XML\Tag.phpc:308`), `Delete_Left/Delete_Right` ссылаются на необъявленный `$Tag` (`XML\Tag.phpc:209`).

**Стилевые наблюдения.**
- Выравнивание `=` и `;` по колонкам: `Var $FirstTag = False ;` / `Var $LastTag  = False ;` / `Var $Parser   = False ;` (`XML\Document.phpc:16-18`); так же `$this->tagName = $Args['tagName'   ];` (`XML\Tag\Base.phpc:19`).
- Двойной стиль: старые файлы — Pascal-ключевые слова, `Var`, 2 пробела (`XML\Parser.phpc:27`), новые — `if`, типы, `??` (`XML\Builder.phpc:18`). Имена классов при этом старые: `C_XML_Tag_Base` в файле `Tag/Base.phpc`.
- Псевдоимена узлов начинаются с `#` и сравниваются как обычные теги: `$LTag->tagName=='#text'` в `innerText` (`XML\Tag\Base.phpc:148`).

## Archive

**Назначение.** Каталог `Archive` — три независимых инструмента: обёртка над внешним `7z.exe` (упаковка, распаковка, разбор `7z l`), потоковая сборка ZIP на чистом PHP и декодеры сырого блока LZ4 (PHP, PHP+JIT, FFI) для замера производительности. Общего интерфейса нет: каждый инструмент вызывается через загрузчик.

**Ключевые файлы.**

| файл | роль |
|---|---|
| `Archive\7Zip\App.phpc` | `C_Archive_7Zip_App`: поиск `7z`, `Pack`/`UnPack`, `Exec`, `GetInfo`, `ParseInfo` |
| `Archive\7Zip\Exec.phpc` | наследник `/System/Exec`: прогресс `-bspN` и чтение его из файла вывода |
| `Archive\7Zip\File.phpc` | фасад над синглтоном `App`: путь, пароль, кеш `Info` |
| `Archive\Zip\Builder.phpc` | потоковый ZIP-writer: LFH + deflate + data descriptor + central directory + EOCD |
| `Archive\Lz4\DeCoder\Base.phpc` | база декодеров, `Debug`, пустой `DeCode` |
| `Archive\Lz4\DeCoder\Factory.phpc` | реестр имён (`FromHeap`, `Concate`, `CopyJit`, `CopyFFI`) и `Create` |
| `Archive\Lz4\DeCoder\Concate.phpc` | эталонный PHP-декодер LZ4-блока |
| `Archive\Lz4\DeCoder\CopyJit.phpc`, `CopyFFI.phpc` | тот же алгоритм: посимвольный `StrCpy` и `FFI::MemCpy` в `char[N]` |
| `Archive\Lz4\DeCoder\FromHeap.phpc` | копия `lz4decode` из heap.ch (2019) |
| `Archive\Lz4\DeCoder\Test.php8` | бенчмарк на `*.mozlz4`, сверка выходов всех декодеров |
| `Archive\Zip\Builder.Test.php8`, `7Zip\App*.Test.php8` | примеры-тесты (php8, запускаемые) |

**Устройство.**
1. `7Zip\App::_Init` ищет бинарь: кеш `./.Cache/7zip.path` (`CacheFile`) → реестр `HKLM/HKCU\…\Uninstall` через `/System/Reg` (`InstallLocation`, `DisplayName`) → `%PROGRAMFILES%\{,x86}\7-Zip\7z.exe` → `PATH`; кандидат проверяется запуском `"path" -h` и кодом 0 (`Archive\7Zip\App.phpc:256`). Не найдено — `Path='7z'` и запись в лог.
2. Команды собираются массивом с кавычками вокруг путей: `['a', '"out.7z"', '"file"', '-w"dir"']` и `['x', '"a.7z"', '-o"dir"']`; `CreateExec` добавляет `-p…` и `-bsp…`, склеивает в `Command` через пробел и создаёт `/Archive/7Zip/Exec`.
3. `Exec` наследует `C_System_Exec` (`proc_open`, `Proc_Get_Status`, шаг `Wait` 0.1 с), добавляет `ShowProgress` и `/Stream/File` на файл вывода, откуда в `WaitIdle` вычитывает строки с `%` (`Archive\7Zip\Exec.phpc:33`).
4. `GetInfo` запускает `7z l` асинхронно, вычитывает stdout колбэком в `Wait`, затем `ParseInfo`: строки из дефисов делят вывод на секции, по их линейке считаются смещения и ширины колонок (имена — из заголовка); `Attr`→`AttrStr`, `Name`→`FilePath` с заменой `\` на `/`; итоги читают `N files, M folders` в `Total`. Возврат — `['Info','Files','Total']`.
5. `UnPack` по умолчанию (`RemoveOutput ?? true`) удаляет каталог назначения и создаёт заново, затем `RealPath` и `x`; `Pack` — `a` плюс `-w"WorkDir"`; возврат — `Exec` или код, в зависимости от `Async`.
6. `Zip\Builder` пишет ZIP потоком: локальный заголовок с нулевыми CRC/размерами и флагом `0x0018`, сырой deflate кусками по 64 КБ (`ZLIB_SYNC_FLUSH`, финал `ZLIB_FINISH`), CRC32b через `hash_init`, data descriptor `0x08074b50`; имена — только `BaseName`. Затем central directory `0x02014b50` с реальными размерами, CRC и `LocalFileHeaderOffset` и EOCD `0x06054b50`. `Written` растёт на возврат `Stream::Write` (`fwrite`).
7. LZ4 — только сырой блок: `Concate` читает токен, литералы, 2-байтовое смещение, расширение длины байтами `0xFF` и копирует перекрывающиеся фрагменты `SubStr` по растущему `Output`. `CopyJit` делает то же посимвольно, `CopyFFI` — в `char[InputLen]`/`char[ResSize]` через `FFI::MemCpy`, `FromHeap` — сторонняя функция, игнорирующая `ResSize`.
8. `Factory` только поставляет имена; `ResSize` вызывающий знает заранее — в тесте из заголовка `mozLz4` (`Test.php8:27`).

**Контракты и инварианты.**
- `7Zip\App` требует найденный `7z.exe`; при неудаче операции уходят в лог и возвращают `null`/`[]`, без исключений.
- `UnPack` удаляет `$OutputDir` без подтверждения — каталог обязан быть одноразовым.
- Пароль 7z — аргумент командной строки, виден в списке процессов.
- `Zip\Builder` требует, чтобы `Write` возвращал число байт, иначе `Written` и смещения в directory нулевые.
- ZIP-имена уникальны лишь по `BaseName`: дубли схлопнутся в `$Dictionary`, и число записей EOCD разойдётся с числом файлов.
- LZ4-декодеры принимают блок без рамочного заголовка; `ResSize` для FFI/JIT должен быть точным, иначе `MemCpy` выйдет за границу.

**Состояние.** 7Zip/App, Exec и `ParseInfo` рабочие (два теста, включая разбор `7z l`). `7Zip\File::Pack`/`UnPack` вызывают сами себя вместо `App` (`Archive\7Zip\File.phpc:41`, `:46`) — рекурсия; фасад пригоден для `GetInfo`/`GetUnpackedSize`. `Zip\Builder` закончен (тест пишет `test.zip`), но `ModificationTime=28021`/`ModificationDate=20072` зашиты (`Archive\Zip\Builder.phpc:78`), нет ZIP64, каталогов, UTF-8-флага и шифрования. LZ4: `Factory::GetClass` при неизвестном/пустом имени зовёт несуществующий `GetDefault` (`Archive\Lz4\DeCoder\Factory.phpc:36`), `GetDefaultName` читает необъявленную `$Defaults[0]` (`:24`) — работает только явное имя. `CopyFFI::CopyBad` зовёт `Static::StrCpy` из `CopyJit` (`CopyFFI.phpc:71`) — мёртвый код; `Base::DeCode` — заглушка.

**Стилевые наблюдения.**
- Выравнивание `=>` и `,`: `'FromHeap' =>'/Archive/Lz4/DeCoder/FromHeap' ,` (`Archive\Lz4\DeCoder\Factory.phpc:7-10`) — стрелки и запятые в колонку при разной длине имён.
- Выравнивание по `:` в `Switch`: `Case 'files'   :`, `Case 'folders' :` (`Archive\7Zip\App.phpc:136-137`); в `Zip\Builder` — `=>` в `$FileInfo` (`Archive\Zip\Builder.phpc:74-85`). Рядом два стиля: `App.phpc` — `ForEach`, `If`, `Var`, `$this->Parent_Class`; `Zip\Builder.phpc` — `<?php`, `String $FilePath`, `if`, деструктуризация (`Archive\Zip\Builder.phpc:12`, `:94`).

---

## System

**Назначение.** Слой над ОС: процессы, окружение, реестр Windows, потоки, консоль, делегаты, контекстные области.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| System\Exec.phpc | proc_open, пайпы, статус |
| System\Env.phpc | окружение, ToCmd/Minus |
| System\Reg.phpc | поиск через `reg query` |
| System\Registry\Connection.phpc | выбор драйвера, GetKey |
| System\Registry\Driver\Base.phpc | контракт драйвера, NormPath |
| System\Registry\Driver\StdRegProv.phpc | драйвер WMI/COM |
| System\Registry\Key.phpt | фасад Key + Keys/Values |
| System\Thread\Windows\Factory.phpc | FFI CreateThread |
| System\ThreadVars.phpt | контекстные области: Root/Current, Push/Pop, фиберы, override/кеш |

**Устройство.**

1. `Exec` держит Command/Env/WorkDirectory/InPipes/OutPipes; `SetStream(0|1|2,$v)` даёт `['pipe','r'|'w']` для `true`, `['file',FS_Dev_Null]` для `null`, файл для строки, готовый поток для `C_Stream_Handle`.
2. `Open()` зовёт `Proc_Open` и оборачивает пайпы в `/Stream/Handle`; `Wait()` — цикл с `USleep`; `Execute($Sync)` переоткрывает процесс; `Close()` логирует остаток статуса.
3. `Env` — ArrayAccess/магия, ключ в нижнем регистре, значение в `T_System_Env_Item` с типом `Set|Remove|Merge`; `Minus()` вырезает общий кусок `;`-списка; `ToCmd()` печатает `set NAME=...`; `LoadCurrent()` разбирает `exec('set')`.
4. `Connection` создаёт драйвер по `Type` (по умолчанию StdRegProv), `GetKey('HKLM\...')` отдаёт `T_..._Key`; `Keys`/`Values` — итераторы, поэтому работает `ForEach($Key->GetSubKeys() As $K)`.
5. `Driver\Base` держит таблицы корней и типов; `NormPath` режет путь по первому `\`, корень превращает в `Variant($int,VT_R8)`; `NormGetValue/NormSetValue` конвертируют BINARY и MULTI_SZ.
6. Потоки: `Factory::Run(Callable,Int)` → Thread, `Join($Thread)`; база вызывает callback синхронно, Fiber — `New Fiber`, Windows — `FFI::CDef(Header.h,'kernel32.dll')`, Linux — `libpthread.so.0`, PThreads — `dl('pthreads')`.
7. `Mutex` — наследник `C_Stream_File` с файлом `./data/system/<Name>`; `ShMem` пуст, `ShVars` — `Serialize/UnSerialize`.
8. `Delegate` — массив callable: `offsetSet(null,$proc)` добавляет, `_Call` собирает непустые результаты по ключам.
9. `ThreadVars` — дерево контекстных словарей: `Cache`/`Overrides`, родитель и слабые ссылки на детей; `Root/Current`, `Push/Pop`, `Fiber_Enter/Leave`, `SaveValue/RestoreValue`; через него разрешаются загрузчик, логгер и `C_Assert`. Подробности — [ThreadVars/Model.md](Knowledge/ThreadVars/Model.md).

**Контракты и инварианты.**

* Драйвер реестра обязан реализовать 10 абстрактных методов и `IsValid():bool`.
* `NormPath` вызывается до COM-вызова, иначе `$HKey` останется строкой.
* Путь — `HKEY\Sub\Key` или массив; корни сокращаются (`LM`, `LOCAL_MACHINE`).
* `Env::Set($n,false)` удаляет, `Set($n,null)` создаёт `Remove`-элемент.

**Состояние.** Работает только StdRegProv; WshShell/Proxy/Error/Null — заглушки. В `SetValue/DeleteValue` используются несуществующие `$this->HKey/$this->Path` (System\Registry\Driver\StdRegProv.phpc:132,139). `WshShell::_Init` и `Proxy::_Init` зовут `Super::_Init($Vars)` при неопределённом `$Vars` (System\Registry\Driver\WshShell.phpc:11), это не PHP. Windows-фабрика помечена «Doesn't work properly», `Header.h` в дереве нет; в Linux — `$this->ffi` в нижнем регистре. `PThreads\Worker` объявляет `__Contruct` (System\Thread\PThreads\Worker.phpt:7). `Exec` содержит опечатку `Enveroments_Default_Get`.

**Стилевые наблюдения.** Выровненная карта — System\Registry\Driver\Base.phpc:19-21:

```
    Static $HKeyToInt=[
      0x80000000 =>0x80000000,
      'HKCR' =>0x80000000,
```

`Mutex` начинается с одного пробела (System\Thread\Mutex.phpc:1), ломая отступ в 2.

## Log

**Назначение.** Своё логирование: уровни, элемент лога-накопитель, форматтеры-потоки, логгеры-приёмники, корневой менеджер, перехват ошибок PHP.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| Log\Level.phpt | 7 уровней Debug…Fatal |
| Log\Item.phpt | данные записи, Finish, ToFormat |
| Log\Logger.php | статический фасад `Logger::Get()`/`Logger::LogItem()` |
| Log\Logger.phpc | фильтры: уровень, теги, exclude |
| Log\Logger\List.phpc | накопитель логгеров |
| Log\Manager.phpc | singleton: List + Console + Handler |
| Log\Format.phpc | форматтер/поток, лексер строк |
| Log\Format\v100.phpc | ANSI-цвета, прогресс |
| Log\Logger\Base.phpc | связка логгера с форматтером |
| Log\Handler\Error.phpc | set_error_handler, коды |
| Log\Handler\OutPut.phpc | ob_start, режимы перехвата |

**Устройство.**

1. Уровни — таблица `[Idx,Name,Show,Fatal,Php,Stack,Progress]`: Debug(0), Progress(1), Log(2), Note(3), Warning(4), Error(5), Fatal(6); у Log `Show=false`, Fatal бросает исключение.
2. `SetLogLevel('Log')` включает уровни с `Index>=2`, массив — точечно; результат — карта `ShowLogLevel[Name]=bool`.
3. `T_Log_Item` фиксирует Outer/Logger/Level/Time, аргументы кладёт через `AddArr`; цепочка `->File()->Dump()->BackTrace()->Ret()`; `Ret($v)` возвращает значение.
4. `Finish()` идемпотентен: подставляет стек, отдаёт себя `Logger->LogItem()`, для Fatal бросает `TLoggerUnsupportedException` — хендлер считает его «своим». `ToFormat($Res)` проигрывает данные по типам `Message/Dump/Stack/Exception/Flag`, попутно пишет timestamp, файл:строку, метку уровня.
5. `C_Log_Logger` фильтрует: `Disabled`, `ShowLogLevel`, `Exclude[Object_GetId()]`, `CheckTags`; `_LogItem` делает `Write($Item->ToString())` и `Flush()`.
6. `Logger\List` — композит: `Add` создаёт файловый логгер из строки, хранит по имени и Id, размножает запись по всем `IsValid()`; `ScriptLog()` угадывает `<script>.log`. `C_Log_Manager` (singleton) — List: снимает себя с учёта загрузчика (`UnMark`), добавляет `Echo` как `Console`, держит `Handler`, ставит его и снимает в `_Dispose`.
7. Хендлеры: `Base` (идемпотентные Install/UnInstall через `Setted`), `Error` (таблица `Error_Type`), `Exception` (сохраняет прежний обработчик), `ShutDown` (только E_ERROR), `OutPut` (режимы `Debug|Log|Error|Pass|Ignore`), `List` — композит.
8. `C_Log_Format` — поток с состоянием: `Tab_Push/Pop`, `Inline_Begin/End`, `Level_Inc/Dec`, `Path/Recursive`, `GetState/SetState` вокруг `Dump`; токены типов наследуются через `_GetTokens()`; `WriteDetect` — мини-лексер (не-UTF8 через `IConv`, затем `Detect_Pattern` режет на числа, метки, текст). Приёмники: `Stream`, `File`, `NewFile` (`Ymd_His_микросекунды`), `Buffer` (до `64*1024`), `Echo` (STDOUT, авто-выбор v100), `Mem`, `Output` (`php://stdout|stderr`).

**Manager против Logger.** `C_Log_Logger` — «приёмник + фильтр»; `C_Log_Manager` — корневой singleton, сам является накопителем (`Logger\List`), добавляет консольный логгер и монтирует обработчики PHP. Цепочка: `Logger::Get()`/`C_Loader::GetLogger()` → `ThreadVars` (override или значение по умолчанию) → Manager → [Console, файлы] → `C_Log_Format` → Stream. `C_Loader::_GetLogger()` возвращает базовый логгер в обход `ThreadVars`; им пользуется отчёт UnitTest, чтобы не перехватывать собственные строки. Временный перехват для `Assert::ExpectLog` ставится как override в текущей структуре `ThreadVars` (`C_Recorder`), без `Push()`. См. [Logging/Logger.md](Knowledge/Logging/Logger.md) и [Logging/ExpectLog.md](Knowledge/Logging/ExpectLog.md).

**Контракты и инварианты.**

* `LogItem` вызывается ровно один раз (`Finished`, в том числе из `__Destruct`).
* Неизвестный уровень не теряется: пишется ошибка и берётся `Fatal`.
* `Format->SetStream($this)` обязан вернуть прежний поток, иначе логгер пишет `Error` (Log\Logger\Base.phpc:43-45).
* `Handler\OutPut` требует `Ob_Level===0` на старте и тот же уровень на снятии.

**Состояние.** `Format\Html` — пустая заготовка `// TODO:`. `Logger\Output` объявляет `Parent_Class('/Log/Logger/Stream')`, но наследует Echo, а `Write` использует `$this->current` при объявленном `$Current`. `Handler\OutPut` по умолчанию `Mode='Debug'`: весь вывод буферизуется и пишется как `Error`.

**Стилевые наблюдения.** Таблица уровней — Log\Level.phpt:28-30:

```
        #Idx ,Name       ,Show          ,Fatal ,Php            ,Stack ,Progress
        [ 0  ,'Debug'    ,'[Debug] '    ,false ,E_USER_NOTICE  ,False ,False   ],
        [ 1  ,'Progress' ,'[Progress] ' ,false ,E_USER_NOTICE  ,False ,True    ],
```

`Log\Manager.phpc:11` — `$Args['Tags']??=['Default'=>Null];` без пробелов; Log\Format.phpc:466-470 — выравнивание аргументов по скобкам.

## Debug

**Назначение.** Дамп в виде PHP-литерала, таймеры и измерения, hex-дамп, лимиты времени, таблицы, вставки в поток форматтера.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| Debug\Manager.phpc | реестр обработчиков классов |
| Debug\Template.phpc | обход значений, объекты, Closure |
| Debug\Format.php | фасад WLib\Debug\Format |
| Debug\Performance.phpc | агрегатор таймеров |
| Debug\Timer.phpt / TimerItem.phpt | hrtime-таймер, агрегат |
| Debug\HexDump.phpt | hex/ANSI-дамп |
| Debug\Measure\Rules.phpt | правила масштабов |
| Debug\Table\Column.phpt | колонка: Idx-пара, размер, align |
| Debug\Table\List.phpt | построение и вывод таблицы |

**Устройство.**

1. `C_Debug_Manager` — singleton: карта `Classes[Class]=Closure($Ctx,$Class,$Value)`, `GetClass` поднимается по родителям, потоки берёт у `Log\Manager`, `Create()` возвращает `/Log/Format`.
2. `C_Debug_Template` разводит значения по типам; массивы — `[...]` с запятыми и табами, объекты — `new Class(...)`; рекурсия отслеживается `Recursive[Spl_Object_Id]` и печатается как `Recursive a.b.c`.
3. Строки: `Str2Str` выбирает кавычки по `\0\t\r\n`; длинные и бинарные рубятся на чанки `ChunkLen=64`, многострочные — по `\n`; `StrMaxLen=256`.
4. Объекты: `(Array)$obj` с отрезанием `"\0"`-префиксов, хук `_Debug_Serialize`, ветка `Closure` через `ReflectionFunction` (use/static/this/params).
5. `Format.php` — статические конструкторы `Measure/Numeric/Size/Speed/Time`, `Log_Depth/Log_Item/Log_List`, `HexDump`, `Table`, `ToMap` (всё возвращает `I_Custom`).
6. `Measure\T_Rules` — интерпретатор шагов (`Postfix<`, `+Exp`, `+Scale`, `Scale*=`, `+Time`, `>Run`, `Case`), собирает правила «порог → постфикс», `Find` — бинарный поиск.
7. `Timer` — `HrTime(true)`, `Start/Finish`, `TimeToStr`, `__Destruct` завершает незакрытый; `Performance` — фактический менеджер: `Total`, `Start()`, `Update()`, в `_Dispose` печатает список ручным `Str_Pad`. `LimitTime` — вложенные области со статической `$Current` (WeakReference), `Push/Pop/Next`.
8. `HexDump` — адрес, hex по 16 байт, ` | `, ANSI; кодировка cp1251. `Custom`: `T_Item(Value,Type)`, `T_List` с кэшем `MakeList()`, `T_Depth` меняет `Log_Depth`.

**Debug\Table.** `T_List::Cr($List,$Args)` строит колонки из объединения ключей в порядке первого появления плюс служебную `#` с ключом строки (Debug\Table\List.phpt:19-20). Каждая `T_Column` получает `Idx=Prev->Idx+2`, потому что строка записи — плоский массив пар: `Rec_Pack` пишет `$Rec[Idx]=Value`, `$Rec[Idx+1]=Type` (Debug\Table\Column.phpt:33-48). `CheckEnd` в обратном порядке колонок ставит `'End'` в слот типа первой непустой с конца: хвостовые пустые ячейки обрезаются, а `Debug_Write_Rec` смотрит `$Rec[Idx+3]` (тип следующей) и останавливает строку (Column.phpt:107-115). Выравнивание дробное: `LAdd=Round(Add*Align)`, `RAdd=Add-LAdd`, пробелы из кэша `Static::$Tabs[Len]`; тип задаёт и класс токена (`Num/Resvd/Str`), и align по умолчанию (числа вправо, строки влево), а объект уточняет через `I_Cell::Debug_Table_Align` (так `Measure\T_Value` просит правый край, Debug\Measure\Value.phpt:43). Связь с табличным выравниванием в коде прямая: тот же приём (фиксированные колонки, padding, правая ориентация чисел), и автор вручную выравнивает код так же (ср. Debug\Table\Column.phpt:6-13).

**Контракты и инварианты.**

* `I_Custom::Debug_Write(\WLib\Log\C_Format $To)` — единственный контракт вставки; таблица и hexdump обязаны его реализовать.
* `Tab_Push` возвращает `false` внутри inline-режима.
* `Align=null` означает «по типу»; `I_Cell` только уточняет.
* `T_Column::Idx` всегда с шагом 2 — иначе рвётся разметка пар.

**Состояние.** `Debug\Context.phpc` помечен `// TODO: Remove` и дублирует Format. `C_Debug_Manager` не имеет `Update()` для таймеров, хотя `Timer` зовёт `Manager->Update`; реальный менеджер — `Performance`. `Format::Numeric` игнорирует `$Add`. `Table\Make::ToMap` — только «список списков → список карт».

**Стилевые наблюдения.** Каскад с выровненными скобками — Debug\Measure\Base.phpt:22-24:

```
      $f=FMod($v, 1);
      If($v<1   ) $Precision=Null; Else
      If($f<0.01) $Precision=0; Else
```

Выравнивание продолжений вызова — Debug\Performance.phpc:41-45; заглушки в одну строку — Debug\Table\List.phpt:64-68.

## CharSet

**Назначение.** Модель Unicode-кодировок, проверка корректности, детектирование, потоковая перекодировка в UTF-8.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| CharSet\Factory.phpc | карта кодировок, GetCoder, GetDetector |
| CharSet\UtfBase.phpc | контракт кодера/чекера |
| CharSet\Utf8.phpc | типы байт, чекеры, коды ошибок |
| CharSet\Utf16.phpc / Utf32.phpc | BE/LE, суррогаты |
| CharSet\ReCoder.phpc | автомат Detect→ReCode/AsIs |
| CharSet\Detect\Base.phpc | Detect → [BomLen, CharSet, NeedMore] |
| CharSet\Detect\Bom.phpc | таблица BOM и префиксов |
| CharSet\Detect\Manual.phpc | перебор кодеров + эвристика |

**Устройство.**

1. `Factory` — карта `'' → UtfBase`, `UTF-8 → Utf8`, `UTF-16LE/BE → Utf16+BigEndian`, `UTF-32LE/BE → Utf32`; `GetCoder` добавляет `Checker=Strict, Coder=Fast`.
2. `UtfBase` задаёт `GetMin/MaxCharLen`, `IsBigEndian`, BOM, `Check($s,$Offset)`, `GetCharErrorCode` и кодер (`IConv|Arr|CB`).
3. Соглашение: `Check` возвращает длину корректного префикса, ошибка кодируется **битовым отрицанием** `~$Offset`, поэтому в ReCoder/Manual стоит `$L=~$L` (CharSet\ReCoder.phpc:109).
4. `Utf8` — таблица `CharType` на 32 значения (индекс `Ord($c)>>3`), `Fast_Check` с конца, `Chars_Full/Types_Full`, шаблоны `RegExp_Full/Strict`; коды ошибок 0..12. `Utf16` — суррогаты по `Ord>>2 == 54/55`; `Utf32` — нулевой старший байт.
5. `Detect\Base::Detect` обрезает вход до `MaxLen=256`, зовёт `_Detect`, считает длину BOM и флаг `NeedMore` (`Len<MaxLen`, если кодировка не определена) — протокол для потока.
6. `Detect\Bom` строит таблицу «префикс → [длина, кодировка, неполный]» из BOM кодеров и один регэксп через `/RegExp/Char/Builder`.
7. `Detect\Manual` отбрасывает ошибочные кодеры, конвертирует в UTF-8, отсекает `\0` и BOM, при нескольких кандидатах считает `CalcDiff`; `Detect\MbString` — обёртка `Mb_Detect_EnCoding`.
8. `ReCoder` — состояние `From/To/Rest/NeedMore/IsEnd`: `Write()` дописывает остаток, `Read()` в `Detect` зовёт фабрику, при `HasMore && !IsEnd` сохраняет данные, иначе отрезает BOM, выбирает кодировку (`Utf8AsBytes` не перекодирует UTF-8→UTF-8), режет по `Check`, хвост откладывает; `Write('')` завершает поток.

**Контракты и инварианты.**

* `Check` возвращает `>=0` — длина валидного префикса, `<0` — `~offset` ошибки.
* `GetCharErrorCode` возвращает номер из `UtfBase::$Errors` (0..14), иначе не отличить «мало данных» от порчи.
* `Detect` возвращает ровно `[BomLen, CharSet, NeedMore]`; пустая кодировка = бинарные данные.
* Кодеры создаёт только фабрика; детекторы берут её через `Get_Singleton`.

**Состояние.** `Utf16` начинается с `$this->PArent_Class(...)` (CharSet\Utf16.phpc:2) — регистр метода не совпадает. `Utf8::Chars_CheckChar` возвращает `-1..-8`, а `GetCharErrorCode` делает `-$Res` — соответствие держится на договорённости. `Utf32::Full_Check` содержит `$l=(StrLen($s)-$i)&-4+$i` без скобок — приоритет `+` выше `&`. В `Factory` опечатка `'Defaut'`. `MakeRegExp.php8` — генератор шаблонов, не рантайм.

**Стилевые наблюдения.** Парные таблицы типов — CharSet\Utf8.phpc:31-32:

```
    Const CharTypeChr ="\1\1\1\1\1\1\1\1\1\1\1\1\1\1\1\1\0\0\0\0\0\0\0\0\2\2\2\2\3\3\4\5";
    Const CharType    =[1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,0,0,0,0,0,0,0,2,2,2,2,3,3,4,5];
```

Шаблоны собраны конкатенацией выровненных кусков (CharSet\Utf8.phpc:151-157), конструктор выровнен по колонкам (CharSet\Detect\Base.phpc:12-14).

---

## EventLoop (цикл событий)

**Назначение.** Однопоточный цикл событий: таймеры с отменой, очередь
микрозадач, ожидание готовности потоков (`stream_select`), задачи в фиберах,
корректная остановка и перезапуск. Сделан по мотивам
`D:\MyProj\SimpleEventLoopHistory\Current`; разбор, API и контракты —
в `Docs/EventLoop.md`.

**Ключевые файлы.**

| Файл | Роль |
|---|---|
| `EventLoop/Loop.phpt` | `T_Loop`: тик, `Run/Stop`, время, учёт работы, дедлоки |
| `EventLoop/Scheduler.phpt` | `T_Scheduler`: очередь микрозадач |
| `EventLoop/Timers.phpt` | `T_Timers`: куча таймеров, ленивая отмена |
| `EventLoop/Timer.phpt` | `T_Timer`: дескриптор таймера (`Start/Stop/StartNext`) |
| `EventLoop/Event.phpt` | `T_Event`: состояние и колбэки дескриптора |
| `EventLoop/Io.phpt` | `T_Io`: watcher'ы потоков, один `select` на тик |
| `EventLoop/Fibers.phpt` | `T_Fibers`: пул фиберов, ошибки, «зависшие» |
| `EventLoop/State.phpe` | `E_State`: Pending/Fulfilled/Rejected/Stopped |
| `EventLoop/Manager.phpc` | `C_Manager`: фасад WLib и старый API |
| `EventLoop/Tests/` | 12 автономных кейсов-контрактов |

**Устройство.**

1. `T_Loop` владеет четырьмя подсистемами: `T_Scheduler`, `T_Timers`,
   `T_Io`, `T_Fibers`; время — `hrtime` от момента создания.
2. Тик: due-таймеры → очередь микрозадач → расчёт ожидания → один
   `stream_select` → готовые колбэки. Каждая задача запускается в фибере.
3. `Stop($Timeout)` задаёт окно: работа со сроком внутри окна доходит,
   остальная отбрасывается и остаётся в куче до следующего `Run`.
4. После `Run` флаги остановки сбрасываются; фиберы, оставшиеся suspend,
   попадают в `GetDeadlocked()`.
5. Ядро не зависит от WLib (ни загрузчика, ни логов) — тесты гоняются
   отдельным процессом на PHP 8.1+; `C_Manager` — тонкая обёртка.
6. Колбэк, вернувший `False`, снимает наблюдение за потоком; ошибки задач
   собираются, а не выходят из цикла.

**Контракты и инварианты.**

1. `Run()` не вкладывается: внутри задачи — `LogicException`.
2. `Tick()` внутри тика не рекурсирует, а возвращает `HasWork()`.
3. Нет работы — нет ожидания: `Run()` выходит сразу.
4. Отменённый таймер не считается работой и не держит цикл.
5. `select` блокируется на время до ближайшего таймера/окна остановки.
6. Ошибка задачи не роняет цикл; дедлоки только репортятся.

**Состояние.** Ядро готово, 12/12 кейсов зелёные (PHP 8.1). Не перенесены:
Promise/`await`, Pipeline, Stream/Socket-слой, HTTP-сервер, сигналы, лимит
времени, трекер утечек — это следующий этап, точки подключения уже есть
(подробно в `Docs/EventLoop.md`, раздел 8).

**Стилевые наблюдения.** Таблица свойств-подсистем в конструкторе
(`EventLoop/Loop.phpt:41-50`), таблица публичного API с однострочными
методами (`EventLoop/Loop.phpt:180-200`), выровненные `Fn`-замыкания
в `Timers.phpt`.
