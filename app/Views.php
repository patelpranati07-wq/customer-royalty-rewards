<?php
declare(strict_types=1);
function page_header(string $title): void {
    $u=Auth::user(); $f=take_flash();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' · BoxPerks</title><link rel="stylesheet" href="./assets/style.css"></head><body><header class="top"><a class="brand" href="./">Box<span>Perks</span></a><nav>';
    if($u){ echo '<a href="./?page=dashboard">Dashboard</a>'; if($u['role']==='admin') echo '<a href="./?page=admin">Factory admin</a>'; else echo '<a href="./?page=redeem">Redeem code</a>'; echo '<form method="post" action="./?action=logout" class="inline"><input type="hidden" name="_csrf" value="'.e(csrf_token()).'"><button class="navbutton">Sign out</button></form>'; }
    else echo '<a href="./?page=login">Sign in</a><a class="nav-cta" href="./?page=register">Join now</a>';
    echo '</nav></header><main class="wrap">';
    if($f) echo '<div class="notice '.e($f[1]).'">'.e($f[0]).'</div>';
}
function page_footer(): void { echo '</main><footer>BoxPerks · A simple way to reward every box</footer></body></html>'; }
function field(string $label,string $name,string $type='text',string $value=''): void {
    echo '<label>'.e($label).'<input type="'.e($type).'" name="'.e($name).'" value="'.e($value).'" required></label>';
}
function csrf_field(): void { echo '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">'; }
