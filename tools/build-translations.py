#!/usr/bin/env python3
"""Build/check the standard WordPress gettext and script catalogs from ru_RU.po."""
import argparse
import ast
import json
from pathlib import Path
import re
import struct

ROOT = Path(__file__).resolve().parents[1]
DOMAIN = 'c0dx-wp-longread-navigator'
PLUGIN = ROOT / DOMAIN
LANG = PLUGIN / 'languages'
HEADER = (
    'Project-Id-Version: WP Longread Navigator\n'
    'Language: ru_RU\n'
    'Content-Type: text/plain; charset=UTF-8\n'
    'Content-Transfer-Encoding: 8bit\n'
    'Plural-Forms: nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);\n'
)
CALL = re.compile(r"\b(?:__|esc_html__|esc_html_e|esc_attr__|esc_attr_e|_e)\(\s*'([^'\\]*(?:\\.[^'\\]*)*)'\s*,\s*'" + DOMAIN + r"'\s*\)")

def messages():
    refs, js = {}, set()
    for path in sorted(PLUGIN.rglob('*')):
        if path.suffix not in ('.php', '.js') or LANG in path.parents:
            continue
        data = path.read_text(encoding='utf-8')
        for match in CALL.finditer(data):
            message = match.group(1).replace("\\'", "'").replace('\\\\', '\\')
            refs.setdefault(message, set()).add(str(path.relative_to(PLUGIN)).replace('\\', '/'))
            if path.name == 'editor-gutenberg.js':
                js.add(message)
    main = PLUGIN / (DOMAIN + '.php')
    for match in re.finditer(r'^ \* (?:Plugin Name|Description): (.+)$', main.read_text(encoding='utf-8'), re.M):
        refs.setdefault(match.group(1), set()).add(main.name)
    return refs, js

def read_po(path):
    # All current messages are singular. Support the standard quoted continuation lines.
    result, entry, field = {}, {}, None
    def flush():
        if entry:
            if set(entry) != {'msgid', 'msgstr'} or entry['msgid'] in result:
                raise ValueError('Invalid or duplicate PO entry: ' + str(entry))
            result[entry['msgid']] = entry['msgstr']
            entry.clear()
    for line in path.read_text(encoding='utf-8').splitlines():
        line = line.strip()
        if not line:
            flush()
            field = None
        elif line.startswith('#,') and 'fuzzy' in line:
            raise ValueError('Unreviewed fuzzy entry')
        elif line.startswith('#'):
            continue
        elif line.startswith('msgid ') or line.startswith('msgstr '):
            field, value = line.split(' ', 1)
            if field == 'msgid' and entry:
                flush()
            entry[field] = ast.literal_eval(value)
        elif line.startswith('"') and field:
            entry[field] += ast.literal_eval(line)
        else:
            raise ValueError('Unsupported PO line: ' + line)
    flush()
    return result

def mo_bytes(catalog):
    keys = sorted(catalog)
    originals = [key.encode('utf-8') for key in keys]
    translations = [catalog[key].encode('utf-8') for key in keys]
    n = len(keys)
    start = 28 + n * 16
    orig_data = b''.join(value + b'\0' for value in originals)
    trans_data = b''.join(value + b'\0' for value in translations)
    def table(values, offset):
        data = b''
        for value in values:
            data += struct.pack('<2I', len(value), offset)
            offset += len(value) + 1
        return data
    # WP 6.0 POMO needs the hash table offset even when its length is zero.
    return (struct.pack('<7I', 0x950412de, 0, n, 28, 28 + n * 8, 0, start)
            + table(originals, start) + table(translations, start + len(orig_data))
            + orig_data + trans_data)

def quote(value):
    return json.dumps(value, ensure_ascii=False)

def generate():
    refs, js = messages()
    catalog = read_po(LANG / (DOMAIN + '-ru_RU.po'))
    if set(catalog) != set(refs) | {''}:
        raise ValueError('Missing: ' + repr(sorted(set(refs) - set(catalog))) +
                         '; obsolete: ' + repr(sorted(set(catalog) - set(refs) - {''})))
    for key in refs:
        if not catalog[key] or sorted(re.findall(r'%[sd]', key)) != sorted(re.findall(r'%[sd]', catalog[key])):
            raise ValueError('Empty translation or invalid placeholder: ' + key)
    # Keep the header of the source catalog authoritative.
    pot = ['msgid ""', 'msgstr ' + quote(HEADER.replace('Language: ru_RU\n', 'Language: \n')), '']
    for key in sorted(refs):
        pot += ['#: ' + ' '.join(sorted(refs[key])), 'msgid ' + quote(key), 'msgstr ""', '']
    script = {'domain': 'messages', 'locale_data': {'messages': {
        '': {'domain': 'messages', 'lang': 'ru_RU', 'plural-forms': HEADER.split('Plural-Forms: ')[1].strip()},
        **{key: [catalog[key]] for key in sorted(js)}
    }}}
    return {
        LANG / (DOMAIN + '.pot'): ('\n'.join(pot)).encode('utf-8'),
        LANG / (DOMAIN + '-ru_RU.mo'): mo_bytes(catalog),
        LANG / (DOMAIN + '-ru_RU-c0dx-wln-editor.json'): (json.dumps(script, ensure_ascii=False, indent=2) + '\n').encode('utf-8'),
    }

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--check', action='store_true')
    args = parser.parse_args()
    outputs = generate()
    for path, data in outputs.items():
        if args.check:
            if not path.is_file() or path.read_bytes() != data:
                raise SystemExit('Stale catalog: ' + str(path.relative_to(ROOT)))
        else:
            path.write_bytes(data)
    print('OK localization: complete Russian catalog, MO and Gutenberg JSON')

if __name__ == '__main__':
    main()
