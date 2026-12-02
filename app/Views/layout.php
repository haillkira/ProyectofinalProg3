<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Inmobiliaria') ?> · Inmobiliaria</title>
<link rel="icon" href="assets/favicon.png" type="image/png">
<link rel="stylesheet" href="assets/bootstrap.min.css">
<link rel="stylesheet" href="assets/site.css">
<link rel="stylesheet" href="assets/property-theme.css">
<script src="assets/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>
<script src="assets/photos.js" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="site-header">
<nav class="navbar navbar-expand-lg container" aria-label="Navegación principal">
<a class="navbar-brand brand" href="<?= e(url()) ?>">Inmobiliaria<span>RD</span></a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Abrir menú"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="menu">
<ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
<li class="nav-item"><a class="nav-link" href="<?= e(url('catalog')) ?>">Explorar alquileres</a></li>
<?php if (user()): ?>
<li class="nav-item"><a class="nav-link" href="<?= e(url('admin')) ?>">Mi panel</a></li>
<li class="nav-item"><a class="nav-link" href="<?= e(url('password')) ?>">Contraseña</a></li>
<li class="nav-item"><form class="nav-logout" method="post" action="<?= e(url('logout')) ?>"><?= csrf() ?><button class="btn btn-outline-primary btn-sm" type="submit">Salir</button></form></li>
<?php else: ?>
<li class="nav-item"><a class="btn btn-primary" href="<?= e(url('login')) ?>">Acceder al panel</a></li>
<?php endif ?>
</ul></div></nav></header>
<main id="contenido" class="container content">
<?php if (isset($_SESSION['flash'])): ?><div class="alert alert-info" role="status"><?= e($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif ?>
<?= $content ?>
</main>
<footer class="site-footer container"><a class="brand" href="<?= e(url()) ?>">Inmobiliaria<span>RD</span></a><p>Casas y apartamentos para tu próximo comienzo.</p><small>Yerferson Rosario Peña · Matrícula 100444062<br>Proyecto final de Programación 3<br>Profesor Ariel Pereyra</small></footer>
<div class="modal fade" id="deleteModal" role="dialog" tabindex="-1" aria-labelledby="deleteTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="deleteTitle">¿Eliminar este contenido?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><p id="deleteDescription">Esta acción es permanente.</p></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-danger" id="confirmDelete" type="button">Eliminar</button></div></div></div></div>
</body></html>
