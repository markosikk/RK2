<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!me()) go('login.php');
    if (!valid_token()) { http_response_code(400); exit('Форма устарела. Обнови страницу.'); }
    $subject = trim((string)($_POST['subject'] ?? ''));
    $body = trim((string)($_POST['message'] ?? ''));
    if (length($subject) < 1 || length($subject) > 120 || length($body) < 5 || length($body) > 3000) {
        $error = 'Проверь тему и текст сообщения.';
    } else {
        $stmt = db()->prepare('INSERT INTO messages(user_id, subject, message) VALUES(?, ?, ?)');
        $stmt->execute([(int)me()['id'], $subject, $body]);
        message('Сообщение сохранено в базе данных.');
        go('about.php#contacts');
    }
}
page_header('О магазине', 'about');
?>
<main class="page-main"><section class="about-hero"><div class="container"><span class="eyebrow">A PLACE FOR COLLECTORS</span><h1>О <em>МАГАЗИНЕ</em></h1><p>Wisp Relics — магазин коллекционных Aegis разных лет. Здесь можно посмотреть товары, добавить их в корзину и оформить заказ.</p></div></section>
<section class="container about-panels"><div><span class="eyebrow">01 / НАША ИДЕЯ</span><h2>У КАЖДОГО AEGIS<br>СВОЙ ГОД.</h2><p>От первых коллекционных копий трофея до современных выпусков — каждая вещь напоминает о конкретном The International.</p></div><div class="about-art"><img src="aegis_2026.png" alt="Коллекционный Aegis 2026"></div></section>
<section id="contacts" class="container about-contact"><div><span class="eyebrow">02 / СВЯЗАТЬСЯ</span><h2>ЕСТЬ ВОПРОС?</h2><p>Оставить сообщение можно после входа в аккаунт.</p><p class="contact-email">Wisp Relics / The International</p></div><div><?php if(me()):?><?php if ($error): ?><div class="error"><?=h($error)?></div><?php endif; ?><form class="contact-form" method="post" action="about.php#contacts"><input type="hidden" name="token" value="<?=h(token())?>"><label>ТЕМА<input type="text" name="subject" required maxlength="120" placeholder="Вопрос о коллекции"></label><label>СООБЩЕНИЕ<textarea name="message" required minlength="5" maxlength="3000" rows="5" placeholder="Напиши сообщение..."></textarea></label><button class="button button-primary" type="submit">ОТПРАВИТЬ</button></form><?php else:?><p class="small-muted">Форма обратной связи доступна авторизованным пользователям.</p><a class="button button-primary" href="login.php">ВОЙТИ</a><?php endif;?></div></section></main>
<?php page_footer(); ?>
