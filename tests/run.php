<?php
declare(strict_types=1);
if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) { echo "SKIP: pdo_sqlite is not enabled; install/enable it to run the automated tests.\n"; exit(0); }
require dirname(__DIR__).'/app/LoyaltyService.php';
function ok(bool $condition,string $message): void { if(!$condition) { fwrite(STDERR,"FAIL: $message\n"); exit(1); } echo "PASS: $message\n"; }
$db=new PDO('sqlite::memory:'); $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION); $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC); $db->exec('PRAGMA foreign_keys=ON');
$db->exec("CREATE TABLE users(id INTEGER PRIMARY KEY,name TEXT,email TEXT,password_hash TEXT,role TEXT,points INTEGER NOT NULL DEFAULT 0)");
$db->exec("CREATE TABLE box_codes(id INTEGER PRIMARY KEY,code_hash TEXT UNIQUE,points_value INTEGER,batch_id TEXT,redeemed_by INTEGER,redeemed_at TEXT)");
$db->exec("CREATE TABLE redemptions(id INTEGER PRIMARY KEY,user_id INTEGER,code_id INTEGER UNIQUE,points_earned INTEGER)");
$db->exec("CREATE TABLE rewards(id INTEGER PRIMARY KEY,name TEXT,description TEXT,point_cost INTEGER,active INTEGER)");
$db->exec("CREATE TABLE reward_claims(id INTEGER PRIMARY KEY,user_id INTEGER,reward_id INTEGER,points_spent INTEGER,status TEXT)");
$db->exec("INSERT INTO users(id,name,email,password_hash,role,points) VALUES(1,'Tester','t@example.com','x','customer',0)");
$db->exec("INSERT INTO rewards(id,name,description,point_cost,active) VALUES(1,'Voucher','',10,1)");
$codes=LoyaltyService::issueBatch($db,1,10); ok(count($codes)===1,'one code is generated');
$hash=hash('sha256',$codes[0]); ok((bool)$db->query("SELECT 1 FROM box_codes WHERE code_hash=".$db->quote($hash))->fetchColumn(),'only hash is persisted');
$earned=LoyaltyService::redeem($db,1,$codes[0]); ok($earned===10,'valid code awards configured points');
ok((int)$db->query('SELECT points FROM users WHERE id=1')->fetchColumn()===10,'customer balance increases');
$rejected=false; try { LoyaltyService::redeem($db,1,$codes[0]); } catch(RuntimeException $e) { $rejected=true; }
ok($rejected,'same code cannot be redeemed twice');
LoyaltyService::claim($db,1,1); ok((int)$db->query('SELECT points FROM users WHERE id=1')->fetchColumn()===0,'claim deducts points atomically');
$rejected=false; try { LoyaltyService::claim($db,1,1); } catch(RuntimeException $e) { $rejected=true; }
ok($rejected,'insufficient balance prevents reward claim');
echo "All tests passed.\n";
