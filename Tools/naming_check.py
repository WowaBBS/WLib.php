import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1] / 'Src' / 'WLib'


def check_interface(path):
    text = path.read_text(encoding='utf-8', errors='replace')
    match = re.search(r'\bInterface\s+([A-Za-z_][A-Za-z0-9_]*)', text)
    if not match:
        return []
    name = match.group(1)
    errors = []
    if not re.fullmatch(r'I_[A-Z][A-Za-z0-9]*', name):
        errors.append(f'{path.relative_to(ROOT)}: interface name {name!r} must be I_ + PascalCase without extra underscores')
    elif path.stem != name[2:]:
        errors.append(f'{path.relative_to(ROOT)}: file name {path.stem!r} must match interface suffix {name[2:]!r}')
    methods = re.findall(r'^\s*Function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(', text, re.M | re.I)
    prefixes = set()
    for method in methods:
        if '_' not in method:
            errors.append(f'{path.relative_to(ROOT)}: method {method!r} has no common prefix')
            continue
        prefixes.add(method.split('_', 1)[0])
    if len(prefixes) > 1:
        errors.append(f'{path.relative_to(ROOT)}: methods use different prefixes: {sorted(prefixes)}')
    return errors


def main():
    files = sorted(ROOT.rglob('*.phpi'))
    errors = []
    interface_count = 0
    for path in files:
        if path.stem == 'Using':
            continue
        found = check_interface(path)
        interface_count += 1
        errors.extend(found)
    for error in errors:
        print(error)
    if errors:
        return 1
    print(f'OK: interfaces={interface_count}')
    return 0


if __name__ == '__main__':
    sys.exit(main())
