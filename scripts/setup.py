#!/usr/bin/env python3
"""Prepare local secrets without overwriting an existing environment."""
from pathlib import Path
import secrets
root = Path(__file__).resolve().parent.parent
env = root / '.env'
if not env.exists():
    contents = (root / '.env.example').read_text()
    contents = contents.replace('replace-with-random-value', secrets.token_hex(24))
    contents = contents.replace('replace-with-another-random-value', secrets.token_hex(24))
    env.write_text(contents)
    env.chmod(0o600)
    print('Created local .env (database passwords are not printed).')
else:
    print('Keeping existing .env.')
operator_env = root / 'config' / 'mock-sms.local.env'
try:
    # Exclusive creation keeps an existing operator password and avoids races.
    with operator_env.open('x', encoding='utf-8') as file:
        file.write('MOCK_SMS_OPERATOR_PASSWORD=' + secrets.token_urlsafe(24) + '\n')
    operator_env.chmod(0o600)
    print('Created local virtual inbox password in config/mock-sms.local.env.')
except FileExistsError:
    print('Keeping existing virtual inbox password.')
for directory in ['logs', 'documents', 'public-content', 'public-post-files', 'sessions', 'mock-sms']:
    (root / 'storage' / directory).mkdir(parents=True, exist_ok=True)
