<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!me() || me()['role'] !== 'admin') { http_response_code(403); exit('Нет доступа'); }
    if (!valid_token()) { http_response_code(400); exit('Форма устарела. Обнови страницу.'); }
    $name = trim((string)($_POST['name'] ?? ''));
    $category = (string)($_POST['category'] ?? '');
    $year = filter_var($_POST['year'] ?? null, FILTER_VALIDATE_INT);
    $cost = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT);
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $image = trim((string)($_POST['image'] ?? ''));
    $source = '';
    $description = trim((string)($_POST['description'] ?? ''));
    if (length($name) < 2 || length($name) > 150
        || $category !== 'AEGIS'
        || $year === false || $year < 2011 || $year > 2100
        || $cost === false || $cost < 0 || $stock === false || $stock < 0
        || !preg_match('/^aegis_20(1[5-9]|2[0-6])\.png$/', $image)
        || length($description) < 5) {
        $error = 'Проверь данные товара.';
    } else {
        $stmt = db()->prepare('INSERT INTO products(name,category,year,price,stock,subtitle,description,specs,image,source) VALUES(?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$name, $category, $year, $cost, $stock, 'Коллекционный предмет', $description, 'Коллекционный выпуск', $image, $source]);
        message('Товар добавлен в каталог.');
        go('shop.php');
    }
}
$all = all_products();
$category = (string)($_GET['category'] ?? 'all');
$query = trim((string)($_GET['q'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'year');
$filtered = array_values(array_filter($all, fn($p) =>
    ($category === 'all' || $p['category'] === $category)
    && contains($p['name'].' '.$p['description'], $query)));
usort($filtered, match($sort) {
    'price-asc' => fn($a,$b) => $a['price'] <=> $b['price'],
    'price-desc' => fn($a,$b) => $b['price'] <=> $a['price'],
    default => fn($a,$b) => $b['year'] <=> $a['year']
});
page_header('Каталог товаров', 'shop');
?>
<main class="page-main"><section class="catalog-top"><div class="container"><span class="eyebrow">WISP RELICS / SHOP</span><div class="catalog-heading"><h1>КАТАЛОГ <em>ТОВАРОВ</em></h1><span><?=count($all)?> ТОВАРОВ</span></div><p>Двенадцать коллекционных Aegis с 2015 по 2026 год. Нажми на предмет, чтобы посмотреть описание и характеристики.</p></div></section>
<section class="catalog-section"><div class="container"><form class="catalog-filter" action="shop.php" method="get"><label class="filter-search">ПОИСК <input type="search" name="q" placeholder="Название предмета" value="<?=h($query)?>"></label><label>РАЗДЕЛ <select name="category"><option value="all">Все предметы</option><option value="AEGIS" <?=$category==='AEGIS'?'selected':''?>>Коллекционные Aegis</option></select></label><label>СОРТИРОВКА <select name="sort"><option value="year" <?=$sort==='year'?'selected':''?>>Новые сначала</option><option value="price-asc" <?=$sort==='price-asc'?'selected':''?>>Дешевле</option><option value="price-desc" <?=$sort==='price-desc'?'selected':''?>>Дороже</option></select></label><button class="button button-outline" type="submit">ПОКАЗАТЬ</button></form>
<div class="catalog-meta"><span>НАЙДЕНО: <?=count($filtered)?></span><span>AEGIS 2015–2026</span></div>
<div class="catalog-table-wrap"><table class="catalog-table"><thead><tr><th>№ / ИЗОБРАЖЕНИЕ</th><th>ПРЕДМЕТ</th><th>ОПИСАНИЕ</th><th>ЦЕНА</th><th></th></tr></thead><tbody><?php foreach($filtered as $i=>$prod):?><tr><td class="table-preview"><span class="index-small"><?=str_pad((string)($i+1),2,'0',STR_PAD_LEFT)?></span><a href="product.php?id=<?=(int)$prod['id']?>"><img loading="lazy" src="<?=h($prod['image'])?>" alt="<?=h($prod['name'])?>"></a></td><td><span class="micro-label"><?=h($prod['category'])?> / <?=h($prod['year'])?></span><a class="table-name" href="product.php?id=<?=(int)$prod['id']?>"><?=h($prod['name'])?></a></td><td class="desc-cell"><?=h($prod['subtitle'])?></td><td class="price-cell"><?=price($prod['price'])?></td><td><a class="arrow-cell" href="product.php?id=<?=(int)$prod['id']?>" aria-label="Подробнее о <?=h($prod['name'])?>">Подробнее</a></td></tr><?php endforeach;?></tbody></table></div>
<?php if(!$filtered):?><p class="empty">Ничего не найдено. Попробуй другой запрос.</p><?php endif;?></div></section>
<?php if (me() && me()['role'] === 'admin'): ?>
<section class="container admin-area" id="add-product">
  <span class="eyebrow">ADMIN / MYSQL</span>
  <h2>ДОБАВИТЬ ПРЕДМЕТ</h2>
  <p>Новые товары сохраняются в таблице products.</p>
  <?php if ($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
  <form class="auth-form admin-form" method="post" action="shop.php#add-product">
    <input type="hidden" name="token" value="<?=h(token())?>">
    <input type="hidden" name="action" value="add-product">
    <label>НАЗВАНИЕ <input required maxlength="150" name="name"></label>
    <label>КАТЕГОРИЯ <select name="category"><option value="AEGIS">AEGIS</option></select></label>
    <label>ГОД <input type="number" name="year" required min="2011" max="2100" value="2026"></label>
    <label>ЦЕНА, ₽ <input type="number" name="price" required min="0"></label>
    <label>ОСТАТОК <input type="number" name="stock" required min="0"></label>
    <label>ИЗОБРАЖЕНИЕ <select name="image" required><?php for($y=2015;$y<=2026;$y++):?><option value="aegis_<?=$y?>.png">Aegis <?=$y?></option><?php endfor;?></select></label>
    
    <label>ОПИСАНИЕ <textarea name="description" required rows="3"></textarea></label>
    <button class="button button-primary" type="submit">ДОБАВИТЬ В БАЗУ</button>
  </form>
</section>
<?php endif; ?>
</main>
<?php page_footer(); ?>
