"""No system policy is loaded. Exercise installer against disposable files."""
import importlib.util
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

MODULE=Path(__file__).resolve().parents[1]/'installers/apparmor.py'
spec=importlib.util.spec_from_file_location('contracts_policy',str(MODULE))
aa=importlib.util.module_from_spec(spec)
spec.loader.exec_module(aa)


class Policy(unittest.TestCase):
    def setUp(self):
        tmp=tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        root=Path(tmp.name)
        self.etc=root/'apparmor.d'
        self.etc.mkdir(mode=0o755)
        self.file=self.etc/'provider.custom'
        self.rules=self.etc/'local/mkauth-addon-contratos'
        self.enabled=root/'enabled'
        self.enabled.write_text('Y')
        self.label='/opt/mk-auth/hhvm/9-1-99/bin/php-central'
        self.profiles=root/'profiles'
        self.profiles.write_text(self.label+' (enforce)\n')
        self.file.write_text(self.label+' {\n  /other-addon/log rw,\n}\n')
        self.file.chmod(0o644)
        self.backup=root/'backup'
        self.original=self.file.read_bytes()
        (self.etc/"provider.custom.backup-20251117_180424").write_bytes(self.original)
        self.calls=[]
        self.failure=None
        context=patch.multiple(aa,ETC=self.etc,ENABLED=self.enabled,PROFILES=self.profiles,
            MK=root/'mk',PARSER=str(MODULE),parser=self.parse)
        context.start()
        self.addCleanup(context.stop)

    def parse(self,p,*flags):
        self.assertEqual(p,self.file)
        self.calls.append(flags)
        if flags==self.failure:
            self.failure=None
            raise RuntimeError('simulated failure')
        if '-N' in flags:
            return self.label+'\n'
        if '-p' in flags:
            return p.read_text().replace(aa.INCLUDE,self.rules.read_text())
        return ''

    def install(self):
        return aa.maintain('install',self.backup)

    def test_disabled_absent_missing_and_ambiguous(self):
        self.enabled.write_text('N')
        self.install()
        self.enabled.unlink()
        self.profiles.unlink()
        self.install()
        self.enabled.write_text('Y')
        self.profiles.write_text('other (enforce)\n')
        self.install()
        self.profiles.write_text(self.label+' (enforce)\n')
        (self.etc/'another').write_bytes(self.original)
        self.install()
        self.assertEqual(self.file.read_bytes(),self.original)
        self.assertFalse(self.calls)
        self.assertFalse(self.backup.exists())

    def test_install_repeat_repair_and_diagnosis(self):
        self.install()
        self.install()
        self.assertEqual(self.calls.count(('-r',)),1)
        self.assertLess(self.calls.index(('-Q',)),self.calls.index(('-r',)))
        self.assertEqual(self.file.read_text().count(aa.INCLUDE),1)
        self.assertIn('/other-addon/log rw,',self.file.read_text())
        old=self.rules.read_bytes()
        self.file.write_bytes(self.original)
        self.backup=self.backup.parent/'update'
        self.install()
        self.assertEqual(self.rules.read_bytes(),old)
        self.assertEqual(self.calls.count(('-r',)),2)
        folder=aa.MK/'admin/arquivos/demo'
        folder.mkdir(parents=True)
        for name in ('.anexo.lock','.contrato-history-pending.php','.contrato-upload-a.tmp'):
            (folder/name).write_text('KEEP')
        with patch.object(aa,'recent'):
            self.assertEqual(aa.maintain('diagnose'),0)
        self.assertEqual([p.read_text() for p in folder.iterdir()],['KEEP']*3)
        self.assertEqual(self.calls.count(('-r',)),2)

    def test_duplicate_and_partial(self):
        self.rules.parent.mkdir(mode=0o755)
        self.rules.write_text('/custom/path r,\n'+(aa.RULES[0]+'\n')*2)
        self.rules.chmod(0o644)
        self.file.write_text(self.file.read_text().replace('}',(aa.INCLUDE+'\n')*2+'}'))
        self.install()
        self.assertIn('/custom/path r,',self.rules.read_text())
        for rule in aa.RULES:
            self.assertEqual(self.rules.read_text().count(rule),1)
        self.assertEqual(self.file.read_text().count(aa.INCLUDE),1)

    def test_syntax_rollback(self):
        self.failure=('-Q',)
        with self.assertRaises(RuntimeError):
            self.install()
        self.assertNotIn(('-r',),self.calls)
        self.assertEqual(self.file.read_bytes(),self.original)
        self.assertFalse(self.rules.exists())

    def test_reload_rollback(self):
        self.failure=('-r',)
        with self.assertRaises(RuntimeError):
            self.install()
        self.assertEqual(self.calls.count(('-r',)),2)
        self.assertEqual(self.file.read_bytes(),self.original)
        self.assertFalse(self.rules.exists())

    def test_later_installer_failure(self):
        self.install()
        aa.restore(self.backup)
        self.assertEqual(self.file.read_bytes(),self.original)
        self.assertFalse(self.rules.exists())

    def test_refuse_symlink(self):
        self.rules.parent.mkdir(mode=0o755)
        self.rules.symlink_to(self.file)
        with self.assertRaises(RuntimeError):
            self.install()
        self.assertEqual(self.file.read_bytes(),self.original)


if __name__=='__main__':
    unittest.main(verbosity=2)
