#!/usr/bin/env python3
"""Run only offline, synthetic schools regressions; never bootstrap the app."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

here = Path(__file__).resolve().parent
php = os.environ.get('SCHOOLS_TEST_PHP') or shutil.which('php8.1') or shutil.which('php')
if not php:
    raise SystemExit('PHP 8.1+ with PDO SQLite is required.')
restricted = 'curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client'
with tempfile.TemporaryDirectory(prefix='schools-regressions-') as scratch:
    env = dict(os.environ, TMPDIR=scratch)
    for name in ('grade_presentation.php', 'dashboard_loader.php',
                 'cashfree_configuration_hold.php', 'wallet_activation.php'):
        print('\n=== '+name+' ===', flush=True)
        result = subprocess.run([php, '-d', 'disable_functions='+restricted,
                                 str(here / name)], env=env, check=False)
        if result.returncode:
            raise SystemExit(result.returncode)
print('\nPASS all four synthetic regression suites')
