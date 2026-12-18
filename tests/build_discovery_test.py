"""Smoke-test build discovery and wiring with fake MODX, not an integration test."""
import os, pathlib, shutil, subprocess, tempfile

root = pathlib.Path(__file__).resolve().parents[1]
php = os.environ.get('PHP', 'php')
with tempfile.TemporaryDirectory() as td:
    site = pathlib.Path(td) / 'site'
    core = site / 'core'
    (core / 'config').mkdir(parents=True)
    (core / 'model/modx').mkdir(parents=True)
    (core / 'config/config.inc.php').write_text('<?php\n')
    (core / 'model/modx/modx.class.php').write_text(r'''<?php
class xPDOTransport { const UNIQUE_KEY='unique', PRESERVE_KEYS='preserve', UPDATE_OBJECT='update', RELATED_OBJECTS='related'; }
class StubObject { function set($k,$v) {} function fromArray(...$a) {} }
class StubVehicle { function resolve(...$a) {} }
class modX { const LOG_LEVEL_INFO=1; function initialize($x) {} function setLogLevel($x) {} function setLogTarget($x) {} function loadClass(...$a) {} function newObject($x) { return new StubObject(); } }
class modPackageBuilder { public $directory='fake/packages/', $filename='staticfilesplus-1.0.1-pl.transport.zip';
function __construct($m) {} function createPackage(...$a) {} function registerNamespace(...$a) {} function createVehicle(...$a) { return new StubVehicle(); } function putVehicle($a) {} function setPackageAttributes($a) {} function pack() { return true; } }
''')
    extra = site / 'extras/staticfilesplus'
    shutil.copytree(root / '_build', extra / '_build', ignore=shutil.ignore_patterns('build.config.php'))
    shutil.copytree(root / 'core', extra / 'core')
    script = extra / '_build/build.transport.php'
    env = os.environ.copy(); env.pop('MODX_CORE_PATH', None)
    for label, env_path in [('ancestor', None), ('environment', str(core))]:
        e = env.copy()
        if env_path: e['MODX_CORE_PATH'] = env_path
        p = subprocess.run([php, str(script)], env=e, text=True, capture_output=True)
        if p.returncode or 'Package created: fake/packages/staticfilesplus-1.0.1-pl.transport.zip' not in p.stdout:
            raise RuntimeError(f'{label}: {p.returncode}\n{p.stdout}\n{p.stderr}')
    env['MODX_CORE_PATH'] = str(site / 'missing')
    p = subprocess.run([php, str(script)], env=env, text=True, capture_output=True)
    assert p.returncode == 1 and 'MODX_CORE_PATH does not contain' in p.stderr
print('OK: ancestor discovery, environment override and invalid environment path (mock MODX)')
