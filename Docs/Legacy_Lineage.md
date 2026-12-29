# Происхождение WLib: units, wlib, skins, modules

WLib не вырос на пустом месте. Это третье поколение одной библиотеки, и почти
каждый её приём — от имён функций до формы баннера — имеет адрес в старом коде.
Документ нужен для двух вещей: понять, почему стиль именно такой, и не
«изобретать» заново то, что уже было решено (или уже было сломано) в 2002 году.

Старые исходники: `D:\MyWeb\_files\{units, units.tst, wlib, skins, modules}`.

---

## 1. Пять каталогов

`units` (603 файла, 30 подкаталогов плюс корневые `marray.php`, `mstrings.php`,
`mtrchars.php`, `mupfile.php`, `mupload.php`, `system.php`, `tobject.php`) —
первое поколение 2002 года: 490 php-файлов дают 339 объявлений `Unit()`,
519 `Uses()`, 281 класс `T_*` и 2508 функций.

`wlib` (399 файлов, 206 из них `.phpc`) — второе поколение: те же подсистемы,
но классами `C_*` и своим загрузчиком `C_System_Loader`.

`units.tst` (264 файла) — песочница: `system2.php`/`system3.php` (ранние
варианты загрузчика), `stream\#`, `xml\Save`, `tick.php`, `unicode.php`.

`skins` (1717) и `modules` (729) — прикладной слой CMS: оформление сайтов
и модули, не библиотека.

---

## 2. Как было устроено

Файл = юнит. Баннер, `Unit('MArray')`, `Uses('MSystem')`, внизу `EndUnit()`.
Имя иерархическое и равно пути: `Unit('BD/Base/TTable')` лежит
в `units\bd\base\ttable.php`; `/` заменяется на `_` для `_Unit_*`
(инициализация) и `*_Done` (выход).

Загрузчик — `units\system.php`: `T_Unit` (строки 56–125), `T_Loader` (129–167),
состояния `Unit_Null…Unit_Init` (48–54), `Include_Once` внутри
`T_Unit::Load()` (116). `Uses_Unit()` разворачивает таблицу алиасов
(306–344, например `'mabsbd'=>'bd/mbase'`) и ищет файл в `./units/`,
`$PathUnits`, `$PathProg.'units/'` (145–147).

В `wlib` загрузчик — `C_System_Loader` (`wlib\system\loader.phpc:13`), вход
`wlib\loader.php:2–6`:

```
 $This_Path=Explode('/',Str_Replace('\\','/',__FILE__));
 $This_Path[Count($This_Path)-1]='';
 $This_Path=Implode('/',$This_Path);
 Include_Once($This_Path.'system/loader.phpc');
 $Loader=&New C_System_Loader();
 $Loader->Loader_Init($This_Path);
```

Каждый `.phpc` начинается с `$Loader->Load_Class('System/Object')`, а класс
кодирует путь в имени (`C_Inet_HTTP_Response`). Точки входа, подключающей
`units\system.php`, в этих пяти каталогах нет — не проверено.

Современный `Using.php` — это тот же `loader.php`, только без `&New`:
`C_Object_Loader::Get()`.

---

## 3. Стиль, который переехал

1. **Баннер.** `units\marray.php:2–7` и `Array.phpm:2–7` — один и тот же текст,
   отличается только отступ (1 → 2 пробела):

```
 //*************************************************************************\\
 // Unit    : MArray                                                        \\
 // Date    : 25.07.2002                                                    \\
 // Creator : Wowa Savin <wowa@activesolutions.info>                        \\
 // (c) Active solutions                                                    \\
```

Более ранний вариант — `units\mupfile.php:2–9`: «Модуль : MUpFile << MUpLoad /
Тип : Unit / Создан : 09.09.2002 / Автор / e-mail / fido».

2. **Объявление модуля.** `units\marray.php:13,16` → `Array.phpm:13,16`;
   `Begin_Module` в новом загрузчике — пустая заглушка
   (`Object/Loader.phpc:232`):

```
 Unit('MArray');            $Loader->Begin_Module('/Array');
 Uses('MSystem');        // $Loader->Load_Module('/System');
```

3. **Табличное выравнивание.** `units\bd\base\ttable.php:27–33` →
   `BD\Base\Table.phpc:38–43`, колонка `=` та же:

```
 $this->BD      = &$ABD    ;        $this->Connect = $Args['Connect'];
 $this->Name    =  $AName1 ;        $this->Name    = $Name ;
 $this->Links   = Array()  ;        $this->Links   = [];
```

4. **`Function &Name` и `Var`.** `units\bd\base\ttable.php:199`
   `Function &GetVar(&$Path,$Type=tv_Any,$Vars=Array())` →
   `BD\Base\Table.phpc:231` `Function &GetVar(&$Path, $Type=tv_Any, $Vars=[])` —
   разница только в пробелах и `Array()` → `[]`.

5. **Классы.** `units\bd\base\ttable.php:8` `Class T_BD_Base_Table` →
   `BD\Base\Table.phpc:9` `Class C_BD_Base_Table Extends C_Object`. Типы
   остались `T_`, а теги W2 сохранили старое имя: `units\tmpl\w2\tags\controls\if.php:2`
   и `Tmpl\W2\Tags\Controls\If.php:2` — оба `T_W2_Tag_If`.

6. **Префиксы функций.** `units\marray.php:20 ArrayCount`, `:47 ACount`,
   `:241 Array_GroupBy`; в новом — `Array.phpm:43 ArrayCount`,
   `:263 Array_GroupBy`, а к ним добавился `Array_Shift_Checked`. В 2002
   префикса ещё не было, к `wlib` появился `Array_*`, в новом коде закреплён.

---

## 4. Каталоги: что стало чем

| `units\` | `Src/WLib\` | Комментарий |
|---|---|---|
| `marray.php` | `Array.phpm` | 25/25 функций |
| `mstrings.php` | `Strings.phpm` | 17 → 15 функций |
| `system.php` | `Object/Loader.phpc`, `System/*` | `T_Unit`/`T_Loader` → `C_Loader` |
| `mtrchars.php` | `CharSet/*` | транслитерация/кодировки |
| `mupfile.php`, `mupload.php` | `Inet/Web/Files.phpc`, `Inet/HTTP/Upload.phpc` | |
| `object/` (`mbase`, `tloader`, `trelease`) | `Object/` | `teasy`/`treal` не перенесены |
| `bd/` (`base`, `mysql`, `query`, `sql`, `csv`) | `BD/` | `csv` → `Serialize/Csv` |
| `cache/` (`apc`, `eaccelerator`, `memcache`, `xcache`) | `Cache/` | драйверы заменены файловыми |
| `fs/` (`base`, `hash`, `mixed`, `null`, `real`, `router`) | `FS/Driver/*`, `FS/Attr/Hash.phpt` | `real` → `Driver/System` |
| `stream/` (`tbase`, `tfile`, `tfifo`, `thandle`, `tnull`, `toutput`, `proxy`) | `Stream/*`, `Stream/Proxy/*` | `tbitr` → `Parser/Bin/Reader` |
| `inet/` (`http`, `mime`, `socks`, `mail`) | `Inet/` | `mail` не перенесён |
| `xml/` (`parser`, `tag`, `css`, `tattributes`, `tdocument`) | `XML/*` | |
| `uri/` (`path`, `url`, `tpaths`) | `URI/Path/*`, `Inet/Url.phpt` | |
| `tmpl/*`, `tmpl/w2/**` | `Tmpl/*`, `Tmpl/W2/**` | 55 → 56 файлов |
| `parser/statemachine` | `Parser/Text/Tokenizer.phpc` | |
| `logs/*`, `system/log/*` | `Log/*` | переписано в иерархию |
| `system/mprop.php` | `System/Prop.phpm` | дословно |
| `system/miofs.php` | `FS/IOFS.phpm` | легаси-API внутри нового дерева |
| `array/hash/tmkey.php` | `Type/Map/Multi.phpt` | «Old name was T_Array_Hash_MKey» |
| `wlib/system/loader.phpc` | `Object/Loader.phpc` | `C_System_Loader` → `C_Loader` |
| `wlib/inet/http/cstatus.phpc` | `Inet/HTTP/Status.phpe` | `Define` → enum |

Осталось только в старых каталогах: `date` (даты и месяцы), `graph` (GD),
`crypt`/`security` (шифрование и права), `lang` (морфология), `prg` (Delphi,
Flash, COM/MS Office), `script` (упаковщики JS/PHP), `web` (поиск, проверка
ссылок), `collection`, `support` (php4/php5), `inet/mail`, все `modules`
и все `skins`.

---

## 5. Что унаследовано

**Переехало почти без изменений.** `units\marray.php` → `Array.phpm`: все
25 функций, тела `ArrayCount`/`ACount`/`TextSplit` совпадают построчно
(`marray.php:20–52` ↔ `Array.phpm:43–75`), добавлены `SetDefault` и
`Array_Shift_Checked`. `units\mstrings.php` → `Strings.phpm` (нет `HashStr`,
`DownString`, `DownStr`, добавлена `CacheString`). `units\system\mprop.php` →
`System\Prop.phpm` — дословно. `units\tmpl\*` → `Tmpl\*`: те же имена функций
(`Vars_GetVarST_String`, `Tmpl_Skin_Begin`), те же баннеры, изменены только
`Unit()`/`Uses()`. `units\tmpl\w2\**` → `Tmpl\W2\**`: `T_W2_Tag_If` отличается
лишь API (`InnerTags()` → `Static $InnerTags`, `SetAttr` → `MakeAttr`).
`wlib\inet\http\response.phpc` и `Inet\HTTP\Response.phpc` совпадают, кроме
базового класса; так же скопированы `Coding\{Chunked,Close,Size,Raw}`,
`Poster\*`, `Cookie\List`, `Mime\Header`. `wlib\system\{mutex,shmem,shvars}.phpc`
→ `System\Thread\{Mutex,ShMem,ShVars}.phpc` — тело то же, класс переименован.

**Переписано.** Загрузчик: `units\system.php` (`T_Unit`/`T_Loader`, `Unit()`/
`Uses()`, таблица алиасов) → `Object/Loader.phpc` + `LibType`/`LibPath`/
`AutoLoad`/`ShutDown`. Вместо статусов `Unit_*` — реестр `_Libs[тип][имя]`
(`Loader.phpc:112–119`), вместо switch по алиасам — `T_LibType`
(`Object/LibType.phpt:15–34`) и `Class_Alias` (`Loader.phpc:8`);
`Begin_Module`/`End_Module` оставлены заглушками ради старого синтаксиса
(`Loader.phpc:232–240`). БД: `units\bd\mbase.php` (MAbsBD, 02.11.2002) →
`BD\Manager.phpc` с сохранённым баннером; запросы разложены на
`BD\Query\{Where,Fields,Sorts,UFields}`. Константы: `wlib\inet\http\cstatus.phpc`
(`Define('C_Http_Status_*')`) → enum `E_Inet_HTTP_Status`. Хеши:
`T_Array_Hash_MKey` → `T_Type_Map_Multi` (авторская пометка в `Multi.phpt:6`).
Сериализация: `wlib\data\serializer.phpc` → `Serialize\{Base,Csv,Json,Php,…}`.
FS: `T_FS_Real_Provider` → `C_FS_Driver_System`. Объекты: `T_Object_Real` →
`C_Object_Base`, `T_Object_Release` → `C_Object_Release` (сведён к пустому
наследнику).

**Новое, без прообраза.** `T_LibType`, `T_LibPath`, `T_AutoLoad`, `T_ShutDown`;
расширения `.phpm`, `.phpe`, `.php8`, `.phpi` (`.phpc` и `.phpt` были уже
в `units`); хуки свойств (`Loader.phpc:406,411`), типы параметров и возвратов,
`#[Deprecated]`, `??=`, first-class callable, enum; UnitTest (Case/Suite/
Context/Asserts + 95 `.php8`); фабрики потоков (Base/Fiber/PThreads/Windows/
Linux); FFI (LZ4, StdRegProv, потоки); целиком новые подсистемы — Archive,
RegExp, URI\UUID, Serialize\Json, Type\Map.

---

## 6. Skins, modules и шаблонизатор

Скин — каталог оформления: `skins\<name>\info.php` (массив с `Name`,
`Type=>'skin'`, `Ver=>2`, `Frames`, `CharSet`), `templates\skin\full.html`,
css и картинки. В `info.php` перечислены кадры: Header, Footer, Navigation,
Content, Extra, Title, BodyFirst, BodyLast, Head, CharSet, HtmlLast
(`skins\ekvi\info.php:6–18`).

Шаблон — обычный HTML с тегами в круглых скобках: `(FileURL:css/main.css)`,
`(Var:Frame.Navigation)`, парные `(If:IsUseBase)…(EndIf:IsUseBase)`,
`(Rem)…(/Rem)`, `(Html:Frame.Title)`; в шаблонах модулей — `(If:…)…(Else)…(/If)`,
`(Arr:Path;Item)…(/Arr)`, `(StrDate:…)`, `(LinkURL:|Item.URL)`.

Движок: имя тега → класс `T_W2_Tag_<Name>`; старый `Use_W2_Tag()`
(`units\tmpl\w2\ttag.php:22–46`) и новый `C_Tmpl_W2_Tag_Factory::Get()`
(`Tmpl\W2\Tag\Factory.phpc:22–46`) — один и тот же код, в новом даже сохранены
комментарии `// Load_W2_Tags`, `// Use_W2_Tag`. Тег компилируется в PHP
(`MakePHP`), кэш — `./Cache/Tmpl/W2/`. Набор тегов тот же: Controls (Arr,
ForEach, If, With), Parser (Include, ParseFile, Request, Require), Paths
(FileURL, LinkURL, Mode, ModeUrl, PathStr, SkinUrl, Url), String (ACount,
Count, Decimal, Rnd, StrSize, Var), Filter (Html, JSS, Text, VarHtml), Macros
(CheckBox, Options), Other (Br, Frame, Let, SetMenu, Skin), DateTime (EditDate,
EditTime, StrDate, StrDateTime), Debug (Debug, Rem, TimeTest).

Модуль CMS = `units\module\<name>.php` (`Unit('Module/News'); Uses('Module/News/TBase');`)
плюс `units\module\<name>\tbase.php` (`T_Module_News_Base Extends T_Doc_Module`)
и `templates\doc\**`. Подключение шло через `$Paths`: `UseModule()` ищет
`/modules/<Name>/module.xml`, добавляет путь и вызывает `Uses('Module/'.$Name)`
(`units\uri\mpaths.php`).

---

## 7. Проверенные расхождения

Что при сверке оказалось не так, как ожидалось:

1. **Пространства имён — не «в трёх файлах».** `NameSpace` объявлен в 21 файле
   из 610: `Object/*` (Loader, LibType, LibPath, AutoLoad, Shutdown),
   `Debug/*` (Format, Custom/*, Measure/*, Table/*) и `Log/Logger.php`.
   Остальные 589 файлов — плоские `C_Путь_Имя`. Загрузчик поддерживает оба
   варианта и создаёт алиасы, поэтому оба живут одновременно.
2. **`Str_Starts_With` и `Str_Ends_With` не объявлены нигде.** 12 вызовов,
   включая `Object/AutoLoad.phpt:33` (автозагрузка) и `UnitTest/Suite.phpc`.
   В старых `units` их тоже нет — вероятно, они приходили из приложения.
3. **`Define_Class`/`Use_Class` отсутствуют в загрузчике**, а
   `Tmpl/Skin/Node.phpc:2,5,6` их вызывает: файл не загрузится.
4. **Тесты не сходятся с селектором.** `UnitTest/Suite.phpc:32` собирает
   `.phput` и `.Test.php`, а в дереве 0 `.phput`, 22 файла `*.Test.php8`
   и 53 `Test*.php8` — значит, `TestAll.php8` найдёт далеко не всё.
5. **`module.xml` в зеркале нет** ни одного: механизм `UseModule()` остаётся
   непроверенным.
6. **Кодировка зеркала проверена.** Все 76 файлов с кириллицей — cp1251,
   UTF-8-файлов нет; «двойная перекодировка» в отчётах была артефактом
   отображения консоли, а не исходников.
