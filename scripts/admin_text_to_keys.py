#!/usr/bin/env python3
"""
Admin text -> translation keys.

Finds fixed English text in the admin code (Filament PHP classes and admin Blade views),
replaces it with __('file.screen.key') and adds the key to resources/lang/en/{file}.php.
The Arabic side gets the same key with the English text for now, and the list of texts to
translate is written to storage/app/lang-todo.json. Translate that file (fill "ar"), then run
--apply-todo to put the Arabic texts in resources/lang/ar.

Usage (from the project root):
  python3 scripts/admin_text_to_keys.py                 # dry run: lists what it would change
  python3 scripts/admin_text_to_keys.py --write         # changes code and lang files
  python3 scripts/admin_text_to_keys.py --write Modules/Seo   # only some paths
  python3 scripts/admin_text_to_keys.py --apply-todo    # Arabic texts from lang-todo.json
Then run: php artisan lang:check

Rules it follows (AGENTS.md section 5):
- keys are {file}.{screen}.{text}: file = the module's lang file (Modules/Seo -> seo.php,
  app/ -> common.php), screen = the class or view name in snake_case;
- a text that already has a key in that lang file (same English text) reuses the key;
- only plain texts are changed. Texts glued with variables ("Hello ".$name, "{{ $x }} items")
  are listed as "manual" because they need a :placeholder.
"""
from __future__ import annotations

import argparse
import json
import re
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
LOCALES = ['en', 'ar']
TODO = ROOT / 'storage/app/lang-todo.json'
# Texts that must stay English everywhere (licence credits, brand names).
KEEP_ENGLISH = {'IP Geolocation by DB-IP'}

# Filament methods whose first argument is text shown to the admin.
TEXT_METHODS = (
    'label|pluralLabel|modelLabel|pluralModelLabel|heading|subheading|description|placeholder|'
    'helperText|hint|title|body|tooltip|modalHeading|modalDescription|modalSubmitActionLabel|'
    'modalCancelActionLabel|emptyStateHeading|emptyStateDescription|successNotificationTitle|'
    'failureNotificationTitle|badgeTooltip|loadingIndicator|trueLabel|falseLabel|placeholderText|'
    'emptyLabel|addActionLabel|reorderAction|confirmationText|prefix|suffix'
)
PHP_TEXT = re.compile(r"->(" + TEXT_METHODS + r")\(\s*'((?:[^'\\]|\\.)*)'\s*([,)])")
PHP_STATIC = re.compile(
    r"(protected|public) static \??string \$(navigationLabel|title|modelLabel|pluralModelLabel|navigationGroup|breadcrumb)"
    r"\s*=\s*'((?:[^'\\]|\\.)*)'\s*;"
)
BLADE_TEXT = re.compile(r">([^<>]*?)<")
BLADE_ATTR = re.compile(r"\b(placeholder|title|aria-label|alt)=\"([^\"{}]*)\"")


def looks_like_text(text: str) -> bool:
    """Words a person reads, not an identifier, a class list, a URL or a value."""
    t = text.strip()
    if t in KEEP_ENGLISH:
        return False
    if len(t) < 2 or not re.search(r'[A-Za-z]{2}', t):
        return False
    if re.match(r'^(https?://|/|#|\.|heroicon|fi-|[a-z0-9_.-]+$)', t):
        return False
    if re.match(r'^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$', t):  # already a key
        return False
    if re.search(r"===|=>|\$|@js|\?\s*@|::|->", t) or t.startswith('php artisan'):  # code or a command
        return False
    if not re.search(r'\b[A-Za-z][a-z]{2,}\b', t):  # only abbreviations (LCP, BTC/USD, GB, CA)
        return False
    return t[0].isupper() or ' ' in t


def is_plain(text: str) -> bool:
    return not re.search(r"\{\{|\{!!|@\w|\$\w|\{\$", text)


def snake(name: str) -> str:
    name = re.sub(r'\.blade$', '', name)
    name = re.sub(r'(?<!^)(?=[A-Z])', '_', name).replace('-', '_')
    return re.sub(r'_+', '_', name).lower().strip('_')


def text_key(text: str) -> str:
    words = re.findall(r'[a-z0-9]+', text.lower())
    return '_'.join(words[:5]) or 'text'


def lang_file_for(path: Path) -> str:
    rel = path.relative_to(ROOT).parts
    if rel[0] == 'Modules':
        return snake(rel[1])
    return 'common'


def load_lang(locale: str, file: str) -> dict:
    path = ROOT / 'resources/lang' / locale / f'{file}.php'
    if not path.exists():
        return {}
    out = subprocess.run(
        ['php', '-r', 'echo json_encode(require $argv[1]);', str(path)],
        capture_output=True, text=True, check=True,
    )
    return json.loads(out.stdout or '{}') or {}


def flatten(data: dict, prefix: str = '') -> dict[str, str]:
    flat = {}
    for k, v in data.items():
        key = f'{prefix}.{k}' if prefix else str(k)
        if isinstance(v, dict):
            flat.update(flatten(v, key))
        else:
            flat[key] = str(v)
    return flat


def php_str(text: str) -> str:
    return "'" + text.replace('\\', '\\\\').replace("'", "\\'") + "'"


class Lang:
    """Keys of one lang file: what exists and what this run adds."""

    def __init__(self, file: str):
        self.file = file
        self.en = flatten(load_lang('en', file))
        self.by_text = {v: k for k, v in self.en.items()}
        self.added: dict[str, dict[str, str]] = {}  # screen -> {key: text}

    def key_for(self, screen: str, text: str) -> str:
        if text in self.by_text:
            return f'{self.file}.{self.by_text[text]}'
        base = text_key(text)
        key, n = base, 2
        while f'{screen}.{key}' in self.en:
            key, n = f'{base}_{n}', n + 1
        self.en[f'{screen}.{key}'] = text
        self.by_text[text] = f'{screen}.{key}'
        self.added.setdefault(screen, {})[key] = text
        return f'{self.file}.{screen}.{key}'

    def write(self) -> None:
        for locale in LOCALES:
            path = ROOT / 'resources/lang' / locale / f'{self.file}.php'
            src = path.read_text() if path.exists() else "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n];\n"
            for screen, keys in self.added.items():
                lines = ''.join(f"        '{k}' => {php_str(v)},\n" for k, v in keys.items())
                opening = re.search(r"\n    '" + re.escape(screen) + r"' => \[\n", src)
                if opening:
                    src = src[:opening.end()] + lines + src[opening.end():]
                else:
                    end = src.rstrip().rfind('];')
                    src = src[:end] + f"    '{screen}' => [\n{lines}    ],\n" + src[end:]
            path.write_text(src)


def scan_php(path: Path, src: str, lang: Lang, manual: list) -> str:
    screen = snake(path.stem)

    def method(m: re.Match) -> str:
        text = m.group(2).replace("\\'", "'")
        if not looks_like_text(text):
            return m.group(0)
        if not is_plain(text):
            manual.append(f'{path.relative_to(ROOT)}: {text}')
            return m.group(0)
        return f"->{m.group(1)}(__('{lang.key_for(screen, text)}'){m.group(3)}"

    src = PHP_TEXT.sub(method, src)

    # Static properties cannot call __(): report them; TranslatedPage/TranslatedResource with $lang is the fix.
    for m in PHP_STATIC.finditer(src):
        if looks_like_text(m.group(3)):
            manual.append(f'{path.relative_to(ROOT)}: static ${m.group(2)} = {m.group(3)} (use the Translated* trait and $lang)')
    return src


def scan_blade(path: Path, src: str, lang: Lang, manual: list) -> str:
    screen = snake(path.name.removesuffix('.php'))
    # Leave code blocks alone.
    parts = re.split(r'(<script\b.*?</script>|<style\b.*?</style>|@php.*?@endphp|\{\{.*?\}\}|\{!!.*?!!\}|<\?php.*?\?>)', src, flags=re.S)
    for i in range(0, len(parts), 2):
        def text_node(m: re.Match) -> str:
            raw = m.group(1)
            text = ' '.join(raw.split())
            if not looks_like_text(text) or not is_plain(text) or text.startswith('@'):
                return m.group(0)
            lead = raw[: len(raw) - len(raw.lstrip())]
            trail = raw[len(raw.rstrip()):]
            return ">" + lead + "{{ __('" + lang.key_for(screen, text) + "') }}" + trail + "<"

        def attr(m: re.Match) -> str:
            if not looks_like_text(m.group(2)):
                return m.group(0)
            return f'{m.group(1)}="{{{{ __(\'{lang.key_for(screen, m.group(2))}\') }}}}"'

        parts[i] = BLADE_ATTR.sub(attr, BLADE_TEXT.sub(text_node, parts[i]))

    # Text next to {{ }} output in the same tag needs a :placeholder: list it.
    for m in re.finditer(r'>([^<>]*\{\{[^<>]*\}\}[^<>]*)<', re.sub(r'\{\{--.*?--\}\}', '', src, flags=re.S)):
        rest = re.sub(r'\{\{.*?\}\}|\{!!.*?!!\}|@\w+(\s*\((?:[^()]|\([^()]*\))*\))?', ' ', m.group(1))
        if re.search(r'\b[A-Za-z][a-z]{2,}\b', rest) and '__(' not in m.group(1):
            manual.append(f'{path.relative_to(ROOT)}: {" ".join(m.group(1).split())[:90]}')
    return ''.join(parts)


def admin_files(paths: list[str]) -> list[Path]:
    roots = [ROOT / p for p in paths] if paths else [ROOT / 'app', ROOT / 'Modules', ROOT / 'resources/views']
    files = []
    for root in roots:
        candidates = [root] if root.is_file() else root.rglob('*.php')
        for f in candidates:
            s = str(f)
            if '/tests/' in s or '/vendor/' in s or '/database/' in s:
                continue
            if '/Filament/' in s or '/resources/views/filament/' in s:
                files.append(f)
    return sorted(files)


def apply_todo() -> None:
    if not TODO.exists():
        sys.exit(f'{TODO} not found')
    todo = json.loads(TODO.read_text())
    done = 0
    for item in todo:
        ar = (item.get('ar') or '').strip()
        if not ar:
            continue
        file, rest = item['key'].split('.', 1)
        path = ROOT / 'resources/lang/ar' / f'{file}.php'
        src = path.read_text()
        last = rest.split('.')[-1]
        # The key line written by --write still holds the English text.
        pattern = re.compile(r"('" + re.escape(last) + r"' => )" + re.escape(php_str(item['en'])) + ",")
        new, n = pattern.subn(lambda m: m.group(1) + php_str(ar) + ',', src, count=1)
        if n:
            path.write_text(new)
            done += 1
        else:
            print(f'not found in ar/{file}.php: {item["key"]}')
    print(f'{done} Arabic texts applied. Run: php artisan lang:check')


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('paths', nargs='*', help='files or folders (default: the whole admin)')
    parser.add_argument('--write', action='store_true', help='change the files (default: dry run)')
    parser.add_argument('--apply-todo', action='store_true', help='put the Arabic texts of lang-todo.json in resources/lang/ar')
    args = parser.parse_args()

    if args.apply_todo:
        apply_todo()
        return

    langs: dict[str, Lang] = {}
    manual: list[str] = []
    changed = 0

    for path in admin_files(args.paths):
        lang = langs.setdefault(lang_file_for(path), Lang(lang_file_for(path)))
        src = path.read_text()
        new = scan_blade(path, src, lang, manual) if path.name.endswith('.blade.php') else scan_php(path, src, lang, manual)
        if new != src:
            changed += 1
            print(f'~ {path.relative_to(ROOT)}')
            if args.write:
                path.write_text(new)

    todo = []
    for lang in langs.values():
        for screen, keys in lang.added.items():
            for key, text in keys.items():
                print(f'  + {lang.file}.{screen}.{key} = {text}')
                todo.append({'key': f'{lang.file}.{screen}.{key}', 'en': text, 'ar': ''})
        if args.write and lang.added:
            lang.write()

    if manual:
        print('\nNeeds a hand (text with values -> use :placeholders):')
        for line in manual:
            print('  ! ' + line)

    print(f'\n{changed} files, {len(todo)} new keys' + ('' if args.write else ' (dry run: add --write)'))
    if args.write and todo:
        TODO.write_text(json.dumps(todo, ensure_ascii=False, indent=2))
        print(f'Arabic to translate: {TODO.relative_to(ROOT)} (fill "ar", then --apply-todo)')


if __name__ == '__main__':
    main()
