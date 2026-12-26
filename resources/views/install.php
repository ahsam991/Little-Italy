<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install · Staff &amp; Workforce</title><link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>"></head>
<body><main class="auth-wrap"><div class="card auth-card wide"><h1>Install Staff &amp; Workforce Management</h1>
<p class="muted">Before installing: create a MySQL database in Hostinger hPanel and put its details in <code>.env</code> (DB_HOST, DB_NAME, DB_USER, DB_PASS). This installer creates all tables, subscription plans, roles, permissions and your <strong>platform super admin</strong> (you, the operator), then locks itself. Clients then join themselves via <code>/signup</code> as separate tenants. Production installs should start clean — demo data is optional and creates a separate demo tenant.</p>
<?php if(!empty($error)):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<form method="post" action="<?=e(app_url("install"))?>"><?=csrf_field()?>
<div class="grid2"><label>App / product name<input name="app_name" value="<?=e(envv("APP_NAME","Staff & Workforce Management"))?>" required></label>
<label>Brand colour<input type="color" name="primary_color" value="#146c52"></label>
<label>Platform / business name<input name="organisation_name" required placeholder="Your operating business name"></label>
<label>Demo company name (demo only)<input name="company_name" placeholder="Only used if demo data is ticked"></label>
<label>Admin full name<input name="admin_name" required></label>
<label>Admin email<input type="email" name="admin_email" required></label>
<label>Admin password (min 10)<input type="password" name="admin_password" required minlength="10"></label>
<label class="check"><input type="checkbox" name="demo" value="1"> Include demo data (2 demo companies, demo manager/employee logins — removable in Settings)</label></div>
<button class="btn btn-primary btn-block" type="submit">Install now</button></form>
<p class="muted">Demo tenant logins (if selected): owner@demo.example / manager@demo.example / employee@demo.example · password <code>DemoPass123!</code> (forced change on first login).</p>
</div></main></body></html>
