<?php

namespace App\Controllers;

use PDO;

final class AuthController
{
    public function __construct(private PDO $db)
    {
    }
    /** Presenta login o verifica contraseña con límite persistente de intentos por correo y sesión regenerada. */
    public function login(): void
    {
        if (\user()) {
            \redirect('admin');
        }
        $error = '';
        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \verifyCsrf();
            $email = strtolower(\input('email'));
            $password = \input('password', '', false);
            $key = hash('sha256', $email);
            $q = $this->db->prepare('SELECT COUNT(*) FROM login_attempts WHERE identity_key=? AND attempted_at > ?');
            $q->execute([$key, gmdate('Y-m-d H:i:s', time() - 900)]);
            if ((int) $q->fetchColumn() >= 5) {
                http_response_code(429);
                $error = 'Demasiados intentos. Espera 15 minutos.';
            } else {
                $q = $this->db->prepare('SELECT * FROM users WHERE email=?');
                $q->execute([$email]);
                $account = $q->fetch();
                if ($account && password_verify($password, $account['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $account['id'];
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    $q = $this->db->prepare('DELETE FROM login_attempts WHERE identity_key=?');
                    $q->execute([$key]);
                    \redirect('admin');
                }
                $q = $this->db->prepare('INSERT INTO login_attempts (identity_key) VALUES (?)');
                $q->execute([$key]);
                $error = 'Correo o contraseña incorrectos.';
            }
        }
        \view('login', compact('error', 'email') + ['title' => 'Acceder']);
    }
    /** Cierra sesión mediante POST y elimina cookie y datos del servidor. */
    public function logout(): void
    {
        \verifyCsrf();
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $params['path'], 'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
        \redirect('home');
    }
    /** Cambia la contraseña del usuario autenticado verificando la contraseña anterior y CSRF. */
    public function password(): void
    {
        $user = \requireUser();
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \verifyCsrf();
            $q = $this->db->prepare('SELECT password_hash FROM users WHERE id=?');
            $q->execute([$user['id']]);
            $new = \input('new_password', '', false);
            if (!password_verify(\input('current_password', '', false), $q->fetchColumn())) {
                $error = 'La contraseña actual es incorrecta.';
            } elseif (strlen($new) < 12 || strlen($new) > 72) {
                $error = 'Utiliza entre 12 y 72 bytes para la nueva contraseña.';
            } elseif ($new !== \input('confirm_password', '', false)) {
                $error = 'Las contraseñas nuevas no coinciden.';
            } else {
                $q = $this->db->prepare('UPDATE users SET password_hash=? WHERE id=?');
                $q->execute([password_hash($new, PASSWORD_BCRYPT), $user['id']]);
                session_regenerate_id(true);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                \flash('Contraseña actualizada.');
                \redirect('admin');
            }
        }
        \view('password', compact('error') + ['title' => 'Cambiar contraseña']);
    }
}
