<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$p = $id > 0 ? find_product($id) : null;
if (!$p) {
    http_response_code(404);
    page_header('Предмет не найден', 'shop');
    echo '<main class="container simple-page"><h1>ПРЕДМЕТ НЕ НАЙДЕН</h1><a href="shop.php">В каталог</a></main>';
    page_footer();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!me()) { message('Сначала войди в аккаунт.'); go('login.php?next='.urlencode('product.php?id='.$id)); }
    if (!valid_token()) { http_response_code(400); exit('Форма устарела. Обнови страницу.'); }
    if ((int)$p['stock'] < 1) { message('Этого товара сейчас нет в наличии.'); go('product.php?id='.$id); }
    $stmt = db()->prepare('INSERT IGNORE INTO shopping_list(user_id, product_id) VALUES(?, ?)');
    $stmt->execute([(int)me()['id'], $id]);
    message('Предмет добавлен в корзину.');
    go('list.php');
}
page_header($p['name'], 'shop');
?>
<main class="page-main"><div class="container"><nav class="breadcrumbs"><a href="index.php">ГЛАВНАЯ</a><span>/</span><a href="shop.php">КАТАЛОГ</a><span>/</span><span><?=h($p['year'])?></span></nav>
<div class="product-layout"><div class="product-photo"><span class="product-corner">WISP / RELICS　—　<?=h($p['year'])?></span><?php if ($p['image']): ?><img src="<?=h($p['image'])?>" alt="<?=h($p['name'])?>"><?php else: ?><div class="photo-pending large">ФОТОГРАФИЯ ПРЕДМЕТА<br>ДОСТУПНА У ПРОДАВЦА</div><?php endif; ?><span class="product-photo-footer">ITEM / <?=str_pad((string)$p['id'],3,'0',STR_PAD_LEFT)?></span></div>
<div class="product-info"><span class="eyebrow"><?=h($p['category'])?> / <?=h($p['year'])?></span><h1><?=h($p['name'])?></h1><p class="product-subtitle"><?=h($p['subtitle'])?></p><p class="product-description"><?=h($p['description'])?></p><div class="product-specs"><span class="micro-label">ХАРАКТЕРИСТИКИ</span><?php foreach(explode('|',$p['specs']) as $spec):?><div><span>—</span><?=h($spec)?></div><?php endforeach;?></div><div class="product-buy"><div><span class="micro-label">ЦЕНА</span><strong><?=price($p['price'])?></strong><small>В наличии: <?=(int)$p['stock']?> шт.</small></div></div>
<?php if ((int)$p['stock'] < 1): ?><p class="error">Нет в наличии</p><?php elseif(me()):?><form method="post" action="product.php?id=<?=$id?>"><input type="hidden" name="token" value="<?=h(token())?>"><input type="hidden" name="product_id" value="<?=(int)$p['id']?>"><button class="button button-primary button-wide" type="submit">ДОБАВИТЬ В КОРЗИНУ</button></form><?php else:?><a class="button button-primary button-wide" href="login.php?next=<?=urlencode('product.php?id='.$id)?>">ВОЙТИ, ЧТОБЫ ДОБАВИТЬ В КОРЗИНУ</a><?php endif; ?>
</div></div>
<div class="product-back"><a href="shop.php">ВЕРНУТЬСЯ В КАТАЛОГ</a></div></div></main>
<?php page_footer(); ?>
