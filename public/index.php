<?php
declare(strict_types=1);
session_name(getenv('SESSION_NAME') ?: 'BOXPERKSSESSID');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'),'path'=>'/']);
session_start();
require dirname(__DIR__).'/app/Database.php';
require dirname(__DIR__).'/app/Helpers.php';
require dirname(__DIR__).'/app/Auth.php';
require dirname(__DIR__).'/app/LoyaltyService.php';
require dirname(__DIR__).'/app/Views.php';
$db=Database::connection();
Auth::refresh($db);
$page=$_GET['page'] ?? (Auth::user()?'dashboard':'home');
$action=$_GET['action'] ?? '';

if($action==='register' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf(); $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $pass=$_POST['password']??'';
    if($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pass)<8) { flash('Enter a name, valid email, and password of at least 8 characters.','error'); redirect('./?page=register'); }
    try { $s=$db->prepare("INSERT INTO users(name,email,password_hash) VALUES(?,?,?)"); $s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]); Auth::login($db,$email,$pass); redirect('./?page=dashboard'); }
    catch(PDOException $e) { flash('That email address is already registered.','error'); redirect('./?page=register'); }
}
if($action==='login' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if(Auth::login($db,$_POST['email']??'',$_POST['password']??'')) redirect('./?page=dashboard');
    flash('Email or password was not recognized.','error'); redirect('./?page=login');
}
if($action==='logout' && $_SERVER['REQUEST_METHOD']==='POST') { verify_csrf(); Auth::logout(); redirect('./'); }
if($action==='redeem' && $_SERVER['REQUEST_METHOD']==='POST') {
    $u=Auth::requireLogin(); verify_csrf();
    try { $earned=LoyaltyService::redeem($db,(int)$u['id'],$_POST['code']??''); flash("Success! {$earned} points added to your account."); }
    catch(Throwable $e) { flash($e->getMessage(),'error'); }
    redirect('./?page=redeem');
}
if($action==='claim' && $_SERVER['REQUEST_METHOD']==='POST') {
    $u=Auth::requireLogin(); verify_csrf();
    try { LoyaltyService::claim($db,(int)$u['id'],(int)($_POST['reward_id']??0)); flash('Reward claimed. The factory team will arrange fulfilment.'); }
    catch(Throwable $e) { flash($e->getMessage(),'error'); }
    redirect('./?page=dashboard');
}
if($action==='create-box' && $_SERVER['REQUEST_METHOD']==='POST') {
    $admin=Auth::requireAdmin(); verify_csrf();
    try {
        $box=LoyaltyService::createProductBox($db,$_POST['box_label']??'',(int)$admin['id'],(int)($_POST['points']??10));
        $_SESSION['new_box']=$box;
        flash('Product box created and its unique code generated automatically.');
    } catch(Throwable $e) { flash($e->getMessage(),'error'); }
    redirect('./?page=admin&box_created=1');
}
if($action==='issue' && $_SERVER['REQUEST_METHOD']==='POST') {
    Auth::requireAdmin(); verify_csrf();
    try { $codes=LoyaltyService::issueBatch($db,(int)($_POST['quantity']??0),(int)($_POST['points']??10)); $_SESSION['new_codes']=$codes; flash(count($codes).' new codes created. Copy or print them now; they are shown only once.'); }
    catch(Throwable $e) { flash($e->getMessage(),'error'); }
    redirect('./?page=admin&issued=1');
}
if($action==='reward' && $_SERVER['REQUEST_METHOD']==='POST') {
    Auth::requireAdmin(); verify_csrf();
    $name=trim($_POST['name']??''); $desc=trim($_POST['description']??''); $cost=(int)($_POST['point_cost']??0);
    if($name!=='' && $cost>0) { $s=$db->prepare('INSERT INTO rewards(name,description,point_cost) VALUES(?,?,?)'); $s->execute([$name,$desc,$cost]); flash('Reward added.'); }
    else flash('Enter a reward name and positive point cost.','error');
    redirect('./?page=admin');
}
if($action==='toggle-reward' && $_SERVER['REQUEST_METHOD']==='POST') {
    Auth::requireAdmin(); verify_csrf(); $db->prepare('UPDATE rewards SET active=CASE active WHEN 1 THEN 0 ELSE 1 END WHERE id=?')->execute([(int)($_POST['reward_id']??0)]); flash('Reward availability updated.'); redirect('./?page=admin');
}

if($page==='home') {
    page_header('Welcome');
    echo '<section class="hero"><div><p class="eyebrow">GOOD THINGS COME IN BOXES</p><h1>Every box brings you <em>closer to a reward.</em></h1><p class="lead">Unlock points with the unique code inside your product box. Save points and claim rewards from the factory.</p><a class="button" href="./?page=register">Create your free account</a> <a class="textlink" href="./?page=login">I already have an account</a></div><div class="hero-art"><div class="box-illustration"><span>BP</span><b>UNBOX<br>GOODNESS</b></div><div class="floating">+10 pts</div></div></section><section class="steps"><div><small>01</small><h3>Find your code</h3><p>Look inside your product box for the unique BoxPerks code.</p></div><div><small>02</small><h3>Enter your code</h3><p>Sign in and submit the code to add points to your account.</p></div><div><small>03</small><h3>Choose a reward</h3><p>Collect points and exchange them for factory rewards.</p></div></section>';
    page_footer(); exit;
}
if($page==='login') {
    page_header('Sign in'); echo '<div class="auth-card"><p class="eyebrow">WELCOME BACK</p><h1>Sign in</h1><form method="post" action="./?action=login">'; csrf_field(); field('Email address','email','email'); field('Password','password','password'); echo '<button class="button full">Sign in</button></form><p class="muted">New to BoxPerks? <a href="./?page=register">Create an account</a></p><p class="demo">Demo: customer@example.com / Customer123!</p></div>'; page_footer(); exit;
}
if($page==='register') {
    page_header('Create account'); echo '<div class="auth-card"><p class="eyebrow">JOIN THE CLUB</p><h1>Create account</h1><form method="post" action="./?action=register">'; csrf_field(); field('Your name','name'); field('Email address','email','email'); field('Password (8+ characters)','password','password'); echo '<button class="button full">Create account</button></form><p class="muted">Already registered? <a href="./?page=login">Sign in</a></p></div>'; page_footer(); exit;
}
if($page==='dashboard') {
    $u=Auth::requireLogin(); $s=$db->prepare('SELECT points FROM users WHERE id=?'); $s->execute([$u['id']]); $points=(int)$s->fetchColumn();
    page_header('Your rewards'); echo '<div class="page-heading"><div><p class="eyebrow">YOUR BOXPERKS ACCOUNT</p><h1>Hello, '.e($u['name']).' 👋</h1><p class="muted">Every code you redeem brings you closer to something good.</p></div><div class="points-card"><span>YOUR BALANCE</span><strong>'.number_format($points).'</strong><small>POINTS</small></div></div>';
    echo '<div class="section-head"><h2>Rewards to explore</h2><a href="./?page=redeem">Have a box code? Redeem it →</a></div><div class="reward-grid">';
    foreach($db->query('SELECT * FROM rewards WHERE active=1 ORDER BY point_cost') as $r) {
        echo '<article class="reward-card"><div class="reward-icon">✦</div><h3>'.e($r['name']).'</h3><p>'.e($r['description']).'</p><div class="reward-bottom"><b>'.number_format((int)$r['point_cost']).' pts</b><form method="post" action="./?action=claim">'; csrf_field(); echo '<input type="hidden" name="reward_id" value="'.(int)$r['id'].'"><button class="button small" '.($points<(int)$r['point_cost']?'disabled':'').'>Claim</button></form></div></article>';
    }
    echo '</div><div class="section-head"><h2>Your activity</h2></div><div class="table-wrap"><table><thead><tr><th>Activity</th><th>Date</th><th>Points</th></tr></thead><tbody>';
    $s=$db->prepare("SELECT 'Box code redeemed' activity,created_at,points_earned amount FROM redemptions WHERE user_id=? UNION ALL SELECT 'Reward claimed',created_at,-points_spent FROM reward_claims WHERE user_id=? ORDER BY created_at DESC LIMIT 8"); $s->execute([$u['id'],$u['id']]); $rows=$s->fetchAll();
    if(!$rows) echo '<tr><td colspan="3" class="empty">No activity yet. Redeem your first box code to get started.</td></tr>';
    foreach($rows as $r) echo '<tr><td>'.e($r['activity']).'</td><td>'.e($r['created_at']).'</td><td class="'.((int)$r['amount']>=0?'positive':'negative').'">'.((int)$r['amount']>0?'+':'').(int)$r['amount'].' pts</td></tr>';
    echo '</tbody></table></div>'; page_footer(); exit;
}
if($page==='redeem') {
    Auth::requireLogin(); page_header('Redeem a box code'); echo '<div class="auth-card redeem-card"><p class="eyebrow">A LITTLE REWARD INSIDE</p><h1>Redeem your code</h1><p class="muted">Enter the unique code printed inside your product box. Each code can be used once.</p><form method="post" action="./?action=redeem">'; csrf_field(); echo '<label>Your box code<input type="text" name="code" placeholder="BOX-XXXX-XXXX" maxlength="13" autocomplete="off" autocapitalize="characters" required></label><button class="button full">Add points to my account</button></form><p class="muted">Don’t have a code? Check inside your product box. Each code is unique and can only be redeemed once.</p><a href="./?page=dashboard" class="textlink">← Back to dashboard</a></div>'; page_footer(); exit;
}
if($page==='admin') {
    Auth::requireAdmin();
    $stats=[
        'Customers'=>(int)$db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
        'Codes issued'=>(int)$db->query("SELECT COUNT(*) FROM box_codes")->fetchColumn(),
        'Codes redeemed'=>(int)$db->query("SELECT COUNT(*) FROM redemptions")->fetchColumn(),
        'Points awarded'=>(int)$db->query("SELECT COALESCE(SUM(points_earned),0) FROM redemptions")->fetchColumn(),
    ];
    page_header('Factory dashboard'); echo '<p class="eyebrow">FACTORY CONTROL CENTRE</p><h1>Rewards overview</h1><p class="muted">Monitor customer engagement, issue box codes, and manage rewards.</p><div class="stats">';
    foreach($stats as $label=>$value) echo '<div class="stat"><span>'.e($label).'</span><strong>'.number_format($value).'</strong></div>';
    echo '</div><div class="admin-grid"><section class="panel"><h2>Create a product box</h2><p class="muted">Each time a box is issued here, the system automatically creates and permanently links one unique redeem code.</p><form method="post" action="./?action=create-box">'; csrf_field(); echo '<label>Box / product label<input type="text" name="box_label" maxlength="120" placeholder="Example: Shampoo 250ml - Batch A" required></label><label>Points per box<input type="number" name="points" min="1" max="1000" value="10" required></label><button class="button">Create box &amp; generate code</button></form>';
    if(!empty($_SESSION['new_box']) && isset($_GET['box_created'])) { $box=$_SESSION['new_box']; unset($_SESSION['new_box']); echo '<div class="code-result"><b>Box #'.(int)$box['box_id'].' — '.e($box['label']).'</b><p>Print this unique code inside the box. It is shown only once.</p><textarea readonly rows="2">'.e($box['code']).'</textarea><button class="button small" type="button" onclick="navigator.clipboard.writeText(document.querySelector(\'.code-result textarea\').value)">Copy code</button></div>'; }
    echo '</section><section class="panel"><h2>Bulk production batch</h2><p class="muted">For a production run, create a set of codes for multiple boxes at once.</p><form method="post" action="./?action=issue">'; csrf_field(); echo '<label>Number of boxes<input type="number" name="quantity" min="1" max="500" value="10" required></label><label>Points per box<input type="number" name="points" min="1" max="1000" value="10" required></label><button class="button">Generate batch codes</button></form>';
    if(!empty($_SESSION['new_codes']) && isset($_GET['issued'])) { $codes=$_SESSION['new_codes']; unset($_SESSION['new_codes']); echo '<div class="code-result"><b>Copy these codes now — they will not be shown again.</b><textarea readonly rows="8">'.e(implode("\n",$codes)).'</textarea><button class="button small" type="button" onclick="navigator.clipboard.writeText(document.querySelector(\'.code-result textarea\').value)">Copy codes</button></div>'; }
    echo '</section><section class="panel"><h2>Add a reward</h2><form method="post" action="./?action=reward">'; csrf_field(); field('Reward name','name'); echo '<label>Description<textarea name="description" rows="2"></textarea></label>'; echo '<label>Point cost<input type="number" name="point_cost" min="1" required></label><button class="button">Add reward</button></form></section></div>';
    echo '<section class="panel"><h2>Recently created product boxes</h2><div class="table-wrap"><table><thead><tr><th>Box ID</th><th>Box label</th><th>Created</th><th>Code status</th></tr></thead><tbody>';
    $boxes=$db->query('SELECT pb.id,pb.box_label,pb.created_at,bc.redeemed_by FROM product_boxes pb JOIN box_codes bc ON bc.id=pb.code_id ORDER BY pb.id DESC LIMIT 20');
    foreach($boxes as $b) echo '<tr><td>#'.(int)$b['id'].'</td><td>'.e($b['box_label']).'</td><td>'.e($b['created_at']).'</td><td>'.($b['redeemed_by']===null?'Not redeemed':'Redeemed').'</td></tr>';
    echo '</tbody></table></div></section>';
    echo '<section class="panel"><h2>Manage rewards</h2><div class="table-wrap"><table><thead><tr><th>Reward</th><th>Cost</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach($db->query('SELECT * FROM rewards ORDER BY id DESC') as $r) { echo '<tr><td>'.e($r['name']).'</td><td>'.(int)$r['point_cost'].' pts</td><td>'.($r['active']?'Active':'Paused').'</td><td><form method="post" action="./?action=toggle-reward">'; csrf_field(); echo '<input type="hidden" name="reward_id" value="'.(int)$r['id'].'"><button class="button tiny secondary">'.($r['active']?'Pause':'Activate').'</button></form></td></tr>'; }
    echo '</tbody></table></div></section><section class="panel"><h2>Recent redemptions</h2><div class="table-wrap"><table><thead><tr><th>Customer</th><th>Email</th><th>Points</th><th>Date</th></tr></thead><tbody>';
    $q=$db->query('SELECT u.name,u.email,r.points_earned,r.created_at FROM redemptions r JOIN users u ON u.id=r.user_id ORDER BY r.id DESC LIMIT 15');
    foreach($q as $r) echo '<tr><td>'.e($r['name']).'</td><td>'.e($r['email']).'</td><td class="positive">+'.(int)$r['points_earned'].'</td><td>'.e($r['created_at']).'</td></tr>';
    echo '</tbody></table></div></section>';
    page_footer(); exit;
}
http_response_code(404); page_header('Not found'); echo '<h1>Page not found</h1><a href="./">Return home</a>'; page_footer();
