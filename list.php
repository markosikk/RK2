<?php
require 'config.php';
if (!me()) go('login.php');
$userId = (int)me()['id'];
$checkoutError = '';
$recipientName = trim((string)($_POST['recipient_name'] ?? me()['name']));
$phone = trim((string)($_POST['phone'] ?? ''));
$deliveryAddress = trim((string)($_POST['delivery_address'] ?? ''));
$deliveryDate = trim((string)($_POST['delivery_date'] ?? ''));
$deliverySlot = trim((string)($_POST['delivery_slot'] ?? ''));
$deliverySlots = ['10:00–14:00', '14:00–18:00', '18:00–22:00'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_token()) { http_response_code(400); exit('Форма устарела. Обнови страницу.'); }
    $action = (string)($_POST['action'] ?? 'remove');

    if ($action === 'checkout') {
        $digits = preg_replace('/\D/', '', $phone);
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $deliveryDate);
        if (length($recipientName) < 2 || length($recipientName) > 80
            || !preg_match('/^[+0-9()\-\s]{7,24}$/', $phone)
            || strlen($digits) < 10 || strlen($digits) > 15
            || length($deliveryAddress) < 8 || length($deliveryAddress) > 255
            || !$day || $day->format('Y-m-d') !== $deliveryDate
            || $deliveryDate < date('Y-m-d') || $deliveryDate > date('Y-m-d', strtotime('+60 days'))
            || !in_array($deliverySlot, $deliverySlots, true)) {
            $checkoutError = 'Проверь имя, телефон, адрес, дату и время доставки.';
        } else {
            $pdo = db();
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('SELECT p.id, p.name, p.price, p.stock FROM shopping_list s JOIN products p ON p.id=s.product_id WHERE s.user_id=? ORDER BY p.id FOR UPDATE');
                $stmt->execute([$userId]);
                $basket = $stmt->fetchAll();
                if (!$basket) throw new RuntimeException('Корзина пуста.');
                foreach ($basket as $item) {
                    if ((int)$item['stock'] < 1) throw new RuntimeException('Нет в наличии: '.$item['name']);
                }

                $total = array_sum(array_map(fn($p) => (int)$p['price'], $basket));
                $stmt = $pdo->prepare('INSERT INTO orders (user_id,total_amount) VALUES (?,?)');
                $stmt->execute([$userId, $total]);
                $orderId = (int)$pdo->lastInsertId();
                $deliveryStmt = $pdo->prepare('INSERT INTO order_delivery (order_id,recipient_name,phone,delivery_address,delivery_date,delivery_slot) VALUES (?,?,?,?,?,?)');
                $deliveryStmt->execute([$orderId, $recipientName, $phone, $deliveryAddress, $deliveryDate, $deliverySlot]);

                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,price,quantity) VALUES (?,?,?,?,1)');
                $stockStmt = $pdo->prepare('UPDATE products SET stock=stock-1 WHERE id=? AND stock>0');
                foreach ($basket as $item) {
                    $stockStmt->execute([(int)$item['id']]);
                    if ($stockStmt->rowCount() !== 1) throw new RuntimeException('Товар закончился: '.$item['name']);
                    $itemStmt->execute([$orderId, (int)$item['id'], $item['name'], (int)$item['price']]);
                }
                $stmt = $pdo->prepare('DELETE FROM shopping_list WHERE user_id=?');
                $stmt->execute([$userId]);
                $pdo->commit();
                message('Заказ №'.$orderId.' оформлен.');
                go('list.php#orders');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $checkoutError = $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось оформить заказ. Попробуй снова.';
            }
        }
    }

    if ($action === 'remove') {
        $productId = (int)($_POST['product_id'] ?? 0);
        if ($productId > 0) {
            $stmt = db()->prepare('DELETE FROM shopping_list WHERE user_id=? AND product_id=?');
            $stmt->execute([$userId, $productId]);
            message('Товар удалён из корзины.');
        }
    }
    if ($action !== 'checkout' || $checkoutError === '') go('list.php#cart');
}

$stmt = db()->prepare('SELECT p.* FROM shopping_list s JOIN products p ON p.id=s.product_id WHERE s.user_id=? ORDER BY s.id DESC');
$stmt->execute([$userId]);
$basket = $stmt->fetchAll();
$total = array_sum(array_map(fn($p) => (int)$p['price'], $basket));
$stmt = db()->prepare('SELECT o.id, o.created_at, o.total_amount,
    d.recipient_name, d.phone, d.delivery_address, d.delivery_date, d.delivery_slot,
    (SELECT GROUP_CONCAT(i.product_name ORDER BY i.id SEPARATOR ", ") FROM order_items i WHERE i.order_id=o.id) AS items
    FROM orders o LEFT JOIN order_delivery d ON d.order_id=o.id
    WHERE o.user_id=? ORDER BY o.id DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();
page_header('Мой аккаунт');
?>
<main class="page-main"><div class="container simple-page account-page">
  <span class="eyebrow">WISP RELICS / ACCOUNT</span>
  <h1>Мой <em>аккаунт</em></h1>
  <div class="profile-strip">
    <div><span class="micro-label">ИМЯ</span><strong><?=h(me()['name'])?></strong></div>
    <div><span class="micro-label">EMAIL</span><strong><?=h(me()['email'])?></strong></div>
    <div><span class="micro-label">В КОРЗИНЕ</span><strong><?=count($basket)?></strong></div>
  </div>

  <section id="cart" class="account-cart">
    <div class="account-cart-heading"><h2>Корзина (<?=count($basket)?>)</h2><a class="button button-outline" href="shop.php">Каталог</a></div>
    <?php if (!$basket): ?>
      <div class="empty-list"><img src="wisp.png" class="empty-wisp" alt=""><h2>Корзина пуста</h2><p>Выбери Aegis в каталоге и добавь его сюда.</p><a class="button button-primary" href="shop.php">Выбрать товар</a></div>
    <?php else: ?>
      <div class="list-items">
        <?php foreach ($basket as $p): ?>
          <div class="list-item">
            <a href="product.php?id=<?=(int)$p['id']?>"><img src="<?=h($p['image'])?>" alt="<?=h($p['name'])?>"></a>
            <div><span class="micro-label">THE INTERNATIONAL <?=h($p['year'])?></span><h2><a href="product.php?id=<?=(int)$p['id']?>"><?=h($p['name'])?></a></h2><p><?=price($p['price'])?></p></div>
            <form method="post" action="list.php#cart"><input type="hidden" name="token" value="<?=h(token())?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?=(int)$p['id']?>"><button class="button button-outline" type="submit">Удалить</button></form>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="cart-total"><span>Итого</span><strong><?=price($total)?></strong></div>
      <form class="checkout-panel" method="post" action="list.php#cart">
        <h3>Оформление заказа</h3>
        <p>Укажи, куда и когда доставить выбранные товары.</p>
        <?php if ($checkoutError): ?><div class="error" role="alert"><?=h($checkoutError)?></div><?php endif; ?>
        <input type="hidden" name="token" value="<?=h(token())?>"><input type="hidden" name="action" value="checkout">
        <div class="delivery-fields">
          <label>Получатель
            <input type="text" name="recipient_name" value="<?=h($recipientName)?>" required minlength="2" maxlength="80" autocomplete="name" placeholder="Имя и фамилия">
          </label>
          <label>Телефон
            <input type="tel" name="phone" value="<?=h($phone)?>" required maxlength="24" autocomplete="tel" placeholder="+7 999 123-45-67">
          </label>
          <label class="delivery-address">Адрес доставки
            <input type="text" name="delivery_address" value="<?=h($deliveryAddress)?>" required minlength="8" maxlength="255" autocomplete="street-address" placeholder="Город, улица, дом, квартира">
          </label>
          <label>Дата доставки
            <input type="date" name="delivery_date" value="<?=h($deliveryDate)?>" required min="<?=date('Y-m-d')?>" max="<?=date('Y-m-d', strtotime('+60 days'))?>">
          </label>
          <label>Удобное время
            <select name="delivery_slot" required>
              <option value="" <?=$deliverySlot === '' ? 'selected' : ''?> disabled>Выбрать время</option>
              <?php foreach ($deliverySlots as $slot): ?><option value="<?=h($slot)?>" <?=$deliverySlot === $slot ? 'selected' : ''?>><?=h($slot)?></option><?php endforeach; ?>
            </select>
          </label>
        </div>
        <div class="checkout-actions"><button class="button button-primary" type="submit">Подтвердить заказ</button></div>
      </form>
    <?php endif; ?>
  </section>

  <section class="order-history" id="orders"><h2>История заказов</h2>
    <?php if (!$orders): ?><p class="small-muted">Пока нет оформленных заказов.</p>
    <?php else: ?><?php foreach ($orders as $order): ?>
      <div class="order-row">
        <div><strong>Заказ №<?=(int)$order['id']?></strong><p><?=h($order['items'])?></p>
          <?php if ($order['delivery_address']): ?>
            <p>Получатель: <?=h($order['recipient_name'])?> · <?=h($order['phone'])?></p>
            <p>Доставка: <?=h($order['delivery_address'])?></p>
            <p><?=h(date('d.m.Y', strtotime($order['delivery_date'])))?>, <?=h($order['delivery_slot'])?></p>
          <?php endif; ?>
        </div><div><strong><?=price($order['total_amount'])?></strong><small><?=h(date('d.m.Y H:i', strtotime($order['created_at'])))?></small></div>
      </div>
    <?php endforeach; ?><?php endif; ?>
  </section>

  <div class="account-bottom"><span class="micro-label">УПРАВЛЕНИЕ АККАУНТОМ</span><form class="logout-form" method="post" action="login.php"><input type="hidden" name="token" value="<?=h(token())?>"><input type="hidden" name="action" value="logout"><button class="account-logout" type="submit">Выйти из аккаунта</button></form></div>
</div></main>
<?php page_footer(); ?>
