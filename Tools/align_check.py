#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""align_check.py — проверка табличного выравнивания в исходниках WLib.

Два режима, оба описаны в Docs/Table_Alignment.md.

1. Отчёт (по умолчанию) — «кто выпал из колонки».
   Таблица = блок подряд идущих строк одного отступа с одинаковым ведущим
   разделителем (первый `=`, `=>` или `,`). Ожидаемая позиция ведущего
   разделителя = max(длина ячейки без хвостовых пробелов) + 1. Сообщаются
   строки, у которых позиция другая, если не менее 60% строк блока сошлись
   в одну колонку. Инструмент советующий: часть попаданий — границы подтаблиц
   и «семейства», выровненные через пустые строки.

2. Счётчики и базовая линия (`--count`) — метод WinPhp (ADR-0022/0023).
   Считаются выровненные символы категорий `) } ] ( { [ , = =>`: для каждой
   категории берутся вхождения по порядку (первая запятая, вторая...), группа —
   это не менее трёх подряд идущих строк с одинаковой колонкой и отступом.
   Базовая линия (Tools/alignment_baseline.json) хранит счётчики по файлам
   и категориям; падение любого счётчика = регрессия.

Использование:
  python align_check.py Src/WLib                       # отчёт о поломках
  python align_check.py Src/WLib --out=align_report.txt
  python align_check.py Src/WLib --count               # счётчики по категориям
  python align_check.py Src/WLib --update              # записать базовую линию
  python align_check.py Src/WLib --check               # сравнить с базовой линией
  python align_check.py --self-test

Код возврата: 0 — чисто, 1 — отклонения/регрессия, 2 — ошибка вызова.
"""
import json
import os
import re
import sys

EXTS = ('.phpc', '.phpt', '.phpm', '.phpi', '.phpe', '.php8', '.php', '.phput')
SEP_PATTERNS = {
    '=>': r'=>',
    ',': r',',
    ';': r';',
    '=': r'(?<![=<>!+\-*/%&|^.])=(?![=>])',
}
# Категории счётчика (ADR-0023): скобки, запятые, присваивание, стрелка массива.
COUNT_SYMBOLS = (')', '}', ']', '(', '{', '[', ',')
COUNT_PAIRS = ('==', '!=', '<=', '>=', '+=', '-=', '*=', '/=', '%=', '&=', '|=',
               '^=', '??')
QUORUM = 3
# ???????? ?????, ?? ??????? ??????? ??????? ???????????? ???????.
DECL_LEADS = ('Function', 'Var', 'const', 'Public', 'Private', 'Protected',
              'Static', 'Final', 'Abstract', 'Case', 'Class')
BASELINE_NAME = 'alignment_baseline.json'


# ---------------------------------------------------------------- разбор

def decode(path):
    raw = open(path, 'rb').read()
    try:
        return raw.decode('utf-8')
    except UnicodeDecodeError:
        return raw.decode('cp1251')


def mask(code):
    """Заменить содержимое строк и комментариев пробелами, сохранив колонки."""
    out = list(code)
    i, n = 0, len(code)
    while i < n:
        c = code[i]
        if c in '\'"':
            q = c
            i += 1
            while i < n:
                if code[i] == '\\':
                    out[i] = ' '
                    i += 1
                    if i < n:
                        out[i] = ' '
                        i += 1
                    continue
                if code[i] == q:
                    i += 1
                    break
                if out[i] != '\n':
                    out[i] = ' '
                i += 1
            continue
        if code.startswith('//', i) or c == '#':
            while i < n and code[i] != '\n':
                out[i] = ' '
                i += 1
            continue
        if code.startswith('/*', i):
            j = code.find('*/', i)
            j = n if j < 0 else j + 2
            for k in range(i, min(j, n)):
                if out[k] != '\n':
                    out[k] = ' '
            i = j
            continue
        i += 1
    return ''.join(out)


def is_code_row(line):
    s = line.strip()
    return bool(s) and not s.startswith('//') and not s.startswith('*')


# ------------------------------------------------------- режим «отчёт»

def first_separator(masked_line):
    best = None
    for kind, pat in SEP_PATTERNS.items():
        m = re.search(pat, masked_line)
        if m and (best is None or m.start() < best[0]):
            best = (m.start(), kind)
    return best


def blocks_of(lines, masked):
    result, current, prev_indent, prev_kind = [], [], None, None
    for idx, line in enumerate(lines):
        sep = None if not is_code_row(line) or '\t' in line else first_separator(masked[idx])
        if sep is None:
            if current:
                result.append(current)
            current, prev_indent, prev_kind = [], None, None
            continue
        indent = len(line) - len(line.lstrip(' '))
        if prev_indent is not None and (indent != prev_indent or sep[1] != prev_kind):
            result.append(current)
            current = []
        current.append(idx)
        prev_indent, prev_kind = indent, sep[1]
    if current:
        result.append(current)
    return result


def column_breaks(lines, masked):
    """Строки, выбившиеся из колонки по любой категории якорей (ADR-0023).

    Для каждой пары (категория, порядковый номер) собираются подряд идущие
    строки с одинаковой колонкой. Если доминирующая колонка набрала >=3 строки,
    а какая-то одиночная строка стоит в другой колонке — это разрыв.
    """
    events = {}
    for idx, line in enumerate(lines):
        trim = line.strip()
        if not trim or trim.startswith(('//', '/*', '*', '#')):
            continue
        for category, positions in anchors(masked[idx]).items():
            for ordinal, column in enumerate(positions):
                events.setdefault((category, ordinal), []).append((idx, column))
    breaks = []
    for (category, ordinal), evs in events.items():
        runs = []
        for idx, column in evs:
            word = re.match(r'^[A-Za-z_\\$][\w\\]*', lines[idx].strip())
            lead = word.group(0) if word else ''
            indent = len(lines[idx]) - len(lines[idx].lstrip(' '))
            if runs and runs[-1]['column'] == column and runs[-1]['end'] == idx - 1:
                runs[-1]['end'] = idx
                runs[-1]['count'] += 1
            else:
                runs.append({'column': column, 'start': idx, 'end': idx, 'count': 1,
                             'indent': indent, 'lead': lead})
        for i, run in enumerate(runs):
            prev = runs[i - 1] if i > 0 else None
            nxt = runs[i + 1] if i + 1 < len(runs) else None
            if run['count'] == 1:
                # одиночная строка, разрывающая прогон одной и той же колонки
                if prev and nxt and run['column'] != prev['column'] \
                        and prev['column'] == nxt['column'] \
                        and prev['count'] >= 2 and nxt['count'] >= 2 \
                        and prev['end'] + 1 == run['start'] and run['end'] + 1 == nxt['start']:
                    breaks.append((run['start'], category, ordinal,
                                   prev['column'], run['column']))
                    continue
                # одиночная строка того же рода, что соседняя длинная таблица,
                # но в другой колонке — сдвинулась первая/последняя строка
                for neighbour in (prev, nxt):
                    if not neighbour or neighbour['count'] < 3:
                        continue
                    if run['lead'] not in DECL_LEADS or neighbour['lead'] != run['lead']:
                        continue
                    if neighbour['indent'] != run['indent'] or neighbour['lead'] != run['lead']:
                        continue
                    if abs(neighbour['end'] - run['start']) != 1 \
                            and abs(run['end'] - neighbour['start']) != 1:
                        continue
                    if neighbour['column'] != run['column']:
                        breaks.append((run['start'], category, ordinal,
                                       neighbour['column'], run['column']))
                        break
    return breaks
    return breaks


def report_scan(root):
    tables = rows_total = bad_tables = bad_rows = 0
    breaks_total = 0
    report, files_bad, breaks_files = [], set(), set()
    for dirpath, _, filenames in os.walk(root):
        for name in sorted(filenames):
            if not name.endswith(EXTS):
                continue
            path = os.path.join(dirpath, name)
            text = decode(path)
            lines = text.split('\n')
            masked = mask(text).split('\n')
            rel = os.path.relpath(path, root).replace('\\', '/')
            for rows in blocks_of(lines, masked):
                if len(rows) < 3:
                    continue
                width, pads, kind = [], [], None
                for idx in rows:
                    pos, kind = first_separator(masked[idx])
                    cell = lines[idx][:pos]
                    width.append(len(cell))
                    pads.append(len(cell) - len(cell.rstrip()))
                if sum(1 for p in pads if p >= 2) < 2:
                    continue
                tables += 1
                rows_total += len(rows)
                common, count = max(((w, width.count(w)) for w in set(width)),
                                    key=lambda t: t[1])
                if count < 3 or count < 0.6 * len(rows):
                    continue
                broken = [(r, w) for r, w in zip(rows, width) if w != common]
                if not broken:
                    continue
                bad_tables += 1
                bad_rows += len(broken)
                files_bad.add(rel)
                report.append('')
                report.append('%s:%d  блок: %d строк, ведущий столбец %s, ожидание %d'
                              % (rel, rows[0] + 1, len(rows), kind, common))
                broken_set = {r for r, _ in broken}
                for row in rows:
                    mark = '!' if row in broken_set else ' '
                    report.append('  %5d %s| %s' % (row + 1, mark, lines[row][:150]))

            file_breaks = column_breaks(lines, masked)
            if file_breaks:
                breaks_files.add(rel)
                for idx, category, ordinal, expected, actual in file_breaks:
                    breaks_total += 1
                    report.append('%s:%d  разрыв колонки %s №%d: ожидание %d, факт %d'
                                  % (rel, idx + 1, category, ordinal, expected, actual))
                    report.append('  %5d !| %s' % (idx + 1, lines[idx][:150]))

    header = ('таблиц: %d; строк: %d; сломанных таблиц: %d; строк вне колонки: %d; '
              'разрывов колонок: %d; файлов: %d\r\n'
              % (tables, rows_total, bad_tables, bad_rows, breaks_total,
                 len(files_bad | breaks_files)))
    return (header, '\r\n'.join(report),
            (tables, bad_tables, bad_rows, breaks_total, files_bad | breaks_files))


# --------------------------------------------- режим «счётчики» (WinPhp)

def anchors(masked_line):
    """Позиции якорей: {категория: [колонка, ...]} по порядку вхождения."""
    positions = {}
    i, n = 0, len(masked_line)
    while i < n:
        pair = masked_line[i:i + 2]
        if pair == '=>':
            positions.setdefault('=>', []).append(i)
            i += 2
            continue
        if pair in COUNT_PAIRS:
            i += 2
            continue
        ch = masked_line[i]
        if ch == '=':
            prev = masked_line[i - 1] if i else ''
            if prev not in '=!<>+-*/%&|^?':
                positions.setdefault('=', []).append(i)
            i += 1
            continue
        if ch in COUNT_SYMBOLS:
            positions.setdefault(ch, []).append(i)
        i += 1
    return positions


def close_run(runs, key, groups):
    if runs.get(key, {}).get('count', 0) >= QUORUM:
        groups.append(runs[key])
    runs.pop(key, None)


def close_all(runs, groups):
    for key in list(runs):
        close_run(runs, key, groups)


def count_text(text):
    lines = text.rstrip('\n').split('\n')
    masked = mask(text).rstrip('\n').split('\n')
    runs, groups = {}, []
    for index, line in enumerate(lines):
        trim = line.strip()
        if not trim or trim.startswith(('//', '/*', '*', '#')):
            close_all(runs, groups)
            continue
        indent = len(line) - len(line.lstrip(' '))
        keys = set()
        for category, positions in anchors(masked[index]).items():
            for ordinal, column in enumerate(positions):
                key = (category, ordinal, column, indent)
                keys.add(key)
                if key in runs and runs[key]['end'] == index:
                    runs[key]['end'] = index + 1
                    runs[key]['count'] += 1
                    continue
                if key in runs:
                    close_run(runs, key, groups)
                runs[key] = {'category': category, 'ordinal': ordinal, 'column': column,
                             'indent': indent, 'start': index + 1, 'end': index + 1, 'count': 1}
        for key in list(runs):
            if key not in keys:
                close_run(runs, key, groups)
    close_all(runs, groups)
    categories = {}
    for group in groups:
        categories[group['category']] = categories.get(group['category'], 0) + group['count']
    return categories, groups


def count_scan(root):
    scan = {}
    for dirpath, _, filenames in os.walk(root):
        for name in sorted(filenames):
            if not name.endswith(EXTS):
                continue
            path = os.path.join(dirpath, name)
            rel = os.path.relpath(path, root).replace('\\', '/')
            categories, _ = count_text(decode(path))
            if categories:
                scan[rel] = categories
    return scan


def baseline_path():
    return os.path.join(os.path.dirname(os.path.abspath(__file__)), BASELINE_NAME)


def load_baseline():
    path = baseline_path()
    if not os.path.isfile(path):
        return {}
    with open(path, encoding='utf-8') as f:
        return json.load(f)


def save_baseline(scan):
    data = {rel: {cat: scan[rel][cat] for cat in sorted(scan[rel])} for rel in sorted(scan)}
    with open(baseline_path(), 'w', encoding='utf-8', newline='\n') as f:
        json.dump(data, f, ensure_ascii=False, indent=1)
        f.write('\n')


def regressions(scan, baseline):
    errors = []
    for rel, expected in baseline.items():
        actual = scan.get(rel, {})
        for category, count in expected.items():
            now = actual.get(category, 0)
            if now < count:
                errors.append('%s: %s aligned %d, baseline %d'
                              % (rel, category, now, count))
    return errors


# ------------------------------------------------------------- self-test

def self_test():
    sample = (
        "<?\n"
        "  Var $A    = 1  ;\n"
        "  Var $Long = 22 ;\n"
        "  Var $C    = 3  ;\n"
        "  Var $B = 333;\n"
    )
    path = os.path.join(os.environ.get('TEMP', '/tmp'), 'align_selftest.phpc')
    with open(path, 'w', encoding='utf-8', newline='') as f:
        f.write(sample)
    ok = True
    try:
        lines = sample.split('\n')
        masked = mask(sample).split('\n')
        found = None
        for rows in blocks_of(lines, masked):
            if len(rows) < 3:
                continue
            width = []
            for idx in rows:
                pos, _ = first_separator(masked[idx])
                width.append(len(lines[idx][:pos]))
            found = width
        # отчёт: три строки в колонке 12, одна выпала (9)
        if not found or found.count(12) != 3 or 9 not in found:
            ok = False
            print('  report: FAILED', found)
        # счётчик: группа из трёх строк с '=' в одной колонке
        cats, groups = count_text(sample)
        if cats.get('=') != 3 or len(groups) != 1:
            ok = False
            print('  count: FAILED', cats, len(groups))
    finally:
        os.unlink(path)
    print('SELF-TEST', 'OK' if ok else 'FAILED')
    return 0 if ok else 1


# ------------------------------------------------------------------- main

def main():
    if '--self-test' in sys.argv[1:]:
        return self_test()
    out_path = None
    mode = 'report'
    update = check = False
    roots = []
    for a in sys.argv[1:]:
        if a.startswith('--out='):
            out_path = a.split('=', 1)[1]
        elif a == '--count':
            mode = 'count'
        elif a == '--update':
            mode, update = 'count', True
        elif a == '--check':
            mode, check = 'count', True
        elif a.startswith('--'):
            print('unknown flag: ' + a)
            return 2
        else:
            roots.append(a)
    if not roots:
        print(__doc__)
        return 2
    root = roots[0]
    if not os.path.isdir(root):
        print('no such directory: ' + root)
        return 2

    if mode == 'report':
        header, body, stats = report_scan(root)
        tables, bad_tables, bad_rows, breaks_total, files_bad = stats
        if out_path:
            with open(out_path, 'w', encoding='utf-8', newline='') as f:
                f.write(header + body)
            print('REPORT %s' % out_path)
        print('TABLES=%d BAD=%d BADROWS=%d BREAKS=%d FILES=%d'
              % (tables, bad_tables, bad_rows, breaks_total, len(files_bad)))
        return 1 if (bad_tables or breaks_total) else 0

    scan = count_scan(root)
    if update:
        save_baseline(scan)
        print('BASELINE %s (files: %d)' % (baseline_path(), len(scan)))
        return 0

    total = sum(sum(c.values()) for c in scan.values())
    print('FILES=%d SYMBOLS=%d' % (len(scan), total))
    if not check:
        for rel in sorted(scan, key=lambda r: -sum(scan[r].values()))[:10]:
            cats = ', '.join('%s x %d' % (k, v) for k, v in sorted(scan[rel].items()))
            print('%6d  %s  (%s)' % (sum(scan[rel].values()), rel, cats))
        return 0

    baseline = load_baseline()
    if not baseline:
        print('no baseline: %s - run --update' % baseline_path())
        return 2
    errors = regressions(scan, baseline)
    if errors:
        print('ALIGNMENT REGRESSION:')
        for e in errors:
            print('  - ' + e)
        return 1
    print('OK: alignment did not degrade')
    return 0


if __name__ == '__main__':
    sys.exit(main())
