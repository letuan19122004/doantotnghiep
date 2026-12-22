"""Create an isolated local test application and database for the test scripts."""
from pathlib import Path
import json, os, shutil, socket, subprocess, tempfile, time

ROOT=Path(__file__).resolve().parents[2]
OUT=ROOT/'output'/'testing'
MYSQL=Path('C:/xampp/mysql/bin')
PHP=Path('C:/xampp/php/php.exe')
FLAGS=0x08000000
PORTS=(18765,18767)
for port in PORTS:
    with socket.socket() as s:
        try:s.bind(('127.0.0.1',port))
        except OSError:raise SystemExit(f'Port {port} is already in use. Stop the previous isolated test instance before rerunning.')
work=Path(tempfile.mkdtemp(prefix='lotus-report-run-'))
app=work/'app';app.mkdir()
for name in ['admin','api','assets','config','cron','database','includes','khachhang','thanhtoan','trang']:
    shutil.copytree(ROOT/name,app/name,ignore=shutil.ignore_patterns('secrets.php','*.log','*.bak'))
shutil.copy2(ROOT/'index.php',app/'index.php')
(app/'uploads').mkdir();(app/'storage').mkdir()
cfg=app/'config'/'config.php'
cfg.write_text(cfg.read_text(encoding='utf-8').replace('http://localhost/spa-booking','http://127.0.0.1:18765'),encoding='utf-8')
(app/'config'/'secrets.php').write_text("<?php\ndefine('MAIL_DRIVER','log');\ndefine('VNPAY_MODE','mock');\ndefine('VNPAY_HASH_SECRET','test-only-signing-secret');\ndefine('OLLAMA_URL','http://127.0.0.1:18766');\ndefine('GOOGLE_CLIENT_ID',''); define('GOOGLE_CLIENT_SECRET','');\n",encoding='utf-8')
(app/'config'/'database.php').write_text("<?php\n$pdo = new PDO('mysql:host=127.0.0.1;port=18767;dbname=spa_booking;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);\n",encoding='utf-8')
subprocess.run([str(MYSQL/'mysql_install_db.exe'),'--datadir='+str(work/'db'),'--port=18767'],check=True,creationflags=FLAGS)
with (work/'mysql.log').open('wb') as log:
    db=subprocess.Popen([str(MYSQL/'mysqld.exe'),'--no-defaults','--datadir='+str(work/'db'),'--port=18767','--bind-address=127.0.0.1','--console','--skip-log-bin'],stdout=log,stderr=log,creationflags=FLAGS)
cli=[str(MYSQL/'mysql.exe'),'--host=127.0.0.1','--port=18767','--user=root','--default-character-set=utf8mb4']
try:
    for _ in range(40):
        if subprocess.run(cli+['-e','SELECT 1'],capture_output=True,creationflags=FLAGS).returncode==0:break
        time.sleep(.5)
    else:raise RuntimeError('Isolated database could not start')
    subprocess.run(cli,input=(app/'database'/'schema.sql').read_bytes(),check=True,creationflags=FLAGS)
    hash_value=subprocess.check_output([str(PHP),'-n','-r',"echo password_hash('LotusTest2026!', PASSWORD_DEFAULT);"],creationflags=FLAGS).decode().strip()
    assert hash_value.startswith('$2y$') and len(hash_value)==60
    seed=f"USE spa_booking; UPDATE admins SET password='{hash_value}'; UPDATE staff SET phone=NULL,email=NULL; INSERT INTO customers(full_name,email,phone,password) VALUES('Test Customer','test@example.invalid','0990000001','{hash_value}'); INSERT INTO vouchers(code,name,discount_type,discount_value,usage_limit) VALUES('TEST10','Test voucher','percent',10,5); INSERT INTO service_packages(name,slug,service_id,total_sessions,price) VALUES('Test package','goi-kiem-thu',1,3,900000);"
    subprocess.run(cli,input=seed.encode('utf-8'),check=True,creationflags=FLAGS)
    with (work/'php.log').open('wb') as log:
        server=subprocess.Popen([str(PHP),'-S','127.0.0.1:18765','-t',str(app)],stdout=log,stderr=log,creationflags=FLAGS)
except BaseException:
    db.terminate();raise
OUT.mkdir(parents=True,exist_ok=True)
(OUT/'_run.json').write_text(json.dumps({'work':str(work),'db_pid':db.pid,'php_pid':server.pid,'schema_status':0}),encoding='utf-8')
print('Test server:',server.pid,'database:',db.pid,'in',work)
print('Run run_tests.py and extend_tests.py against this isolated instance; stop only the two processes when finished.')
