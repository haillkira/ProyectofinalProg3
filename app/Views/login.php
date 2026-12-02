<section class="auth-box"><p class="eyebrow">TU ESPACIO DE TRABAJO</p><h1>Bienvenido de nuevo.</h1><p>Accede para administrar tus publicaciones.</p>
<?php if ($error): ?><p class="alert alert-danger" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="<?= e(url('login')) ?>" class="validated-form" novalidate><?= csrf() ?>
<div class="mb-3"><label for="email">Correo electrónico</label><input type="email" name="email" id="email" class="form-control" value="<?= e($email) ?>" autocomplete="username" required maxlength="190"><div class="invalid-feedback">Escribe un correo válido.</div></div>
<div class="mb-4"><label for="password">Contraseña</label><input type="password" name="password" id="password" class="form-control" autocomplete="current-password" required maxlength="72"><div class="invalid-feedback">Escribe tu contraseña.</div></div><button class="btn btn-primary w-100" type="submit">Entrar</button></form></section>
