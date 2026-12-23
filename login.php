<?php
require 'config.php';
$mode = ($_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$next = (string)($_POST['next'] ?? $_GET['next'] ?? 'list.php');
if (!preg_match('~^(?:[a-z]+\.php)(?:\?id=\d+)?$~', $next)) $next = 'list.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_token()) { http_response_code(400); exit('Форма устарела. Обнови страницу.'); }
    if (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        message('Ты вышел из аккаунта.');
        go('index.php');
    }
    $email = lower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Укажи правильный email.';
    } elseif ($mode === 'register') {
        $name = trim((string)($_POST['name'] ?? ''));
        if (length($name) < 2 || length($name) > 70) $error = 'Имя должно содержать от 2 до 70 символов.';
        elseif (strlen($password) < 8) $error = 'Пароль должен содержать минимум 8 символов.';
        else {
            try {
                $stmt = db()->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['user'] = ['id'=>(int)db()->lastInsertId(), 'name'=>$name, 'email'=>$email, 'role'=>'user'];
                go($next);
            } catch (PDOException $e) { $error = 'Этот email уже зарегистрирован.'; }
        }
    } else {
        $stmt = db()->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $found = $stmt->fetch();
        if (!$found || !password_verify($password, $found['password_hash'])) {
            $error = 'Неверный email или пароль.';
        } else {
            session_regenerate_id(true);
            unset($found['password_hash']);
            $_SESSION['user'] = $found;
            go($next);
        }
    }
}
page_header($mode === 'register' ? 'Регистрация' : 'Вход');
?>
<main class="page-main auth-page"><div class="auth-shell"><span class="eyebrow">ACCOUNT / WISP RELICS</span><h1><?=$mode==='register'?'НОВЫЙ <em>АККАУНТ</em>':'ВХОД В <em>АККАУНТ</em>'?></h1><p>Добавляй предметы в корзину и возвращайся к своей коллекции.</p><?php if($error):?><div class="error"><?=h($error)?></div><?php endif;?><form class="auth-form" method="post"><input type="hidden" name="token" value="<?=h(token())?>"><input type="hidden" name="next" value="<?=h($next)?>"><?php if($mode==='register'):?><label>ИМЯ<input name="name" required maxlength="70" autocomplete="name"></label><?php endif;?><label>EMAIL<input name="email" type="email" required maxlength="190" autocomplete="email"></label><label>ПАРОЛЬ<input name="password" type="password" required minlength="<?= $mode==='register'?8:1 ?>" autocomplete="<?=$mode==='register'?'new-password':'current-password'?>"></label><button class="button button-primary button-wide" type="submit"><?=$mode==='register'?'ЗАРЕГИСТРИРОВАТЬСЯ':'ВОЙТИ'?></button></form><div class="auth-switch"><?php if($mode==='login'):?>Нет аккаунта? <a href="login.php?mode=register">Зарегистрироваться</a><?php else:?>Уже есть аккаунт? <a href="login.php">Войти</a><?php endif;?></div></div></main>
<?php page_footer(); ?>
