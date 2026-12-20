"""Builds Czech .mo files for the restaurant plugins and theme from cs.json.

Usage: python3 tools/make_mo.py   (run from the repository root)
"""
import json, re, struct, pathlib

ROOT = pathlib.Path(__file__).resolve().parent.parent
CS = json.loads((ROOT / 'tools' / 'cs.json').read_text('utf-8'))
DOMAINS = ['rest-venues', 'rest-menus', 'rest-vouchers', 'rest-spaces', 'rest-apartments', 'rest-reservations', 'rest-base']
OUT = ROOT / 'wp-content' / 'themes' / 'rest-base' / 'languages'
HEADER = ('Content-Type: text/plain; charset=UTF-8\nLanguage: cs_CZ\n'
          'Plural-Forms: nplurals=3; plural=(n==1) ? 0 : (n>=2 && n<=4) ? 1 : 2;\n')
SINGLE = re.compile(r"(?:__|esc_html__|esc_attr__|esc_html_e|esc_attr_e|_e)\(\s*'((?:[^'\\]|\\.)*)',\s*'([\w-]+)'")
PLURAL = re.compile(r"_n\(\s*'((?:[^'\\]|\\.)*)',\s*'((?:[^'\\]|\\.)*)',\s*[^,]+,\s*'([\w-]+)'")


def unesc(s):
    return s.replace("\\'", "'").replace('\\\\', '\\')


def write_mo(path, entries):
    entries = sorted(entries.items())
    ids = b''.join(k + b'\0' for k, _ in entries)
    strs = b''.join(v + b'\0' for _, v in entries)
    n = len(entries)
    ko, vo = 7 * 4, 7 * 4 + n * 8
    ids_start = vo + n * 8
    strs_start = ids_start + len(ids)
    koffs, voffs, p, q = [], [], 0, 0
    for k, v in entries:
        koffs += [len(k), ids_start + p]; p += len(k) + 1
        voffs += [len(v), strs_start + q]; q += len(v) + 1
    data = struct.pack('<7I', 0x950412de, 0, n, ko, vo, 0, 0)
    data += struct.pack(f'<{2*n}I', *koffs) + struct.pack(f'<{2*n}I', *voffs) + ids + strs
    path.write_bytes(data)


missing = set()
for domain in DOMAINS:
    entries = {b'': HEADER.encode()}
    files = list((ROOT / 'wp-content').rglob('*.php'))
    for f in files:
        text = f.read_text('utf-8')
        for msg, dom in SINGLE.findall(text):
            if dom != domain:
                continue
            msg = unesc(msg)
            if msg in CS and isinstance(CS[msg], str):
                entries[msg.encode()] = CS[msg].encode()
            else:
                missing.add(msg)
        for one, many, dom in PLURAL.findall(text):
            if dom != domain:
                continue
            one, many = unesc(one), unesc(many)
            if isinstance(CS.get(one), list):
                entries[one.encode() + b'\0' + many.encode()] = '\0'.join(CS[one]).encode()
            else:
                missing.add(one)
    OUT.mkdir(parents=True, exist_ok=True)
    write_mo(OUT / f'{domain}-cs_CZ.mo', entries)
    print(f'{domain}: {len(entries) - 1} strings')
if missing:
    print('Untranslated:', len(missing))
