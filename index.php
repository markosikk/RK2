<?php
require 'config.php';
$products = all_products();
$featured = array_values(array_filter($products, fn($p) => in_array((int)$p['year'], [2023, 2024, 2025, 2026], true)));
usort($featured, fn($a, $b) => (int)$b['year'] <=> (int)$a['year']);
page_header('Главная', 'home');
?>
<main>
  <section class="home-intro">
    <div class="container">
      <span class="eyebrow">DOTA 2 / THE INTERNATIONAL</span>
      <h1>Wisp Relics</h1>
      <p>Коллекционные Aegis с 2015 по 2026 год. Небольшой магазин памятных предметов для поклонников The International.</p>
      <a class="button button-primary" href="shop.php">Перейти в каталог</a>
    </div>
  </section>

  <section class="feature-section" id="selection">
    <div class="container">
      <div class="section-heading">
        <div><span class="eyebrow">НАША КОЛЛЕКЦИЯ</span><h2>Популярные товары</h2></div>
        <a class="section-link" href="shop.php">Все товары</a>
      </div>
      <div class="featured-grid">
        <?php foreach ($featured as $product): ?>
          <a class="featured-item" href="product.php?id=<?=(int)$product['id']?>">
            <div class="featured-picture"><img loading="lazy" src="<?=h($product['image'])?>" alt="<?=h($product['name'])?>"></div>
            <div class="featured-data">
              <div><span class="micro-label">THE INTERNATIONAL <?=h($product['year'])?></span><h3><?=h($product['name'])?></h3></div>
              <span class="price"><?=price($product['price'])?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="slideshow-section" id="slideshow">
    <div class="container">
      <div class="section-heading"><div><span class="eyebrow">THE INTERNATIONAL</span><h2>История турнира</h2></div></div>
      <div class="slider" data-slider>
        <div class="slider-display">
          <div class="slider-image">
            <img class="slide-photo" id="slideImage" alt="" decoding="async">
            <div class="slider-placeholder" id="slidePlaceholder">Загружаем фотографии турнира...</div>
          </div>
          <div class="slide-caption"><span id="slideKicker">THE INTERNATIONAL / 2023</span><h3 id="slideTitle">Team Spirit</h3></div>
        </div>
        <div class="slider-controls">
          <span class="slider-counter"><b id="slideIndex">01</b> / 04</span><span class="slider-loading" id="slideLoading" aria-live="polite"></span>
          <div class="slider-progress"><span id="slideProgress"></span></div>
          <div class="slider-buttons">
            <button type="button" id="slidePrev" aria-label="Предыдущий кадр">‹</button>
            <button type="button" id="slideNext" aria-label="Следующий кадр">›</button>
          </div>
        </div>
      </div>
      <div id="slideData" hidden>
        <span data-year="2023" data-name="Team Spirit" data-photo="https://img.championat.com/s/1350x900/news/big/v/c/v-gosdume-pozdravili-team-spirit-s-pobedoj-na-the-international-2023-po-dota-2_16986742181206979705.jpg" data-photo-alt="https://clan.fastly.steamstatic.com/images/3703047/04db0e2af5e77d1d501e46d48b7b86e0a173c421.jpg"></span>
        <span data-year="2024" data-name="Team Liquid" data-photo="https://cdn.sanity.io/images/6znhzi10/production/9c1f9dd6bdd8deac94a07065e9cf29c104283d8d-2048x1365.jpg" data-photo-alt="https://cdn.medcom.id/dynamic/content/2024/09/16/1713842/HGTXw4LM5o.jpeg?w=1024"></span>
        <span data-year="2025" data-name="Team Falcons" data-photo="https://cdn-img.thethao247.vn/origin_1366x0/storage/files/kythanhgaming1/2025/09/15/ti2-68c74e7a4a02f.jpg" data-photo-alt="https://blix.gg/wp-content/uploads/2025/09/54787193116_d4365976a4_k.jpg"></span>
        <span data-year="2026" data-name="Team Spirit" data-photo="https://escorenews.com/media/news/n80606.jpeg" data-photo-alt="https://img.championat.ru/GR6Ed4DB4ZF_uwoZzhK0gu-t8OFpjOYdk5BQTfMWbGE/p%28w%3A1350/h%3A900%29/news/big/o/l/rezultaty-the-international-2026-po-dota-2_17874939861305464366.jpg"></span>
      </div>
    </div>
  </section>

  <section class="home-bottom"><div class="container"><h2>Все двенадцать выпусков — в каталоге.</h2><p>Посмотри год, цену, описание и наличие каждого Aegis.</p><a class="button button-outline" href="shop.php">Смотреть каталог</a></div></section>
</main>
<?php page_footer(); ?>
