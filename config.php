<?php
declare(strict_types=1);
session_start();

const DB_HOST = 'sql111.infinityfree.com';
const DB_NAME = 'if0_43756051_wisp_relics';
const DB_USER = 'if0_43756051';
const DB_PASS = 'faPonbyfO5QM8';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                 PDO::ATTR_EMULATE_PREPARES => false]
            );
        } catch (PDOException $e) {
            database_error();
        }
    }
    return $pdo;
}

function database_error(): never {
    http_response_code(503);
    exit('<!doctype html><html lang="ru"><head><meta charset="utf-8">'
        .'<meta name="viewport" content="width=device-width,initial-scale=1">'
        .'<link rel="stylesheet" href="style.css"><title>Ошибка базы — Wisp Relics</title></head>'
        .'<body><main class="container simple-page"><h1>НЕТ СОЕДИНЕНИЯ С БАЗОЙ</h1>'
        .'<p>Запусти MySQL в XAMPP и импортируй файл <b>wisp_relics.sql</b> через phpMyAdmin.</p>'
        .'<p>Если MySQL уже запущен, проверь имя базы и настройки в config.php.</p>'
        .'<a class="button button-outline" href="index.php">ПОПРОБОВАТЬ СНОВА</a></main></body></html>');
}

function h(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function price(int|string $number): string {
    return number_format((int)$number, 0, ',', ' ') . ' ₽';
}
function me(): ?array { return $_SESSION['user'] ?? null; }
function token(): string {
    if (empty($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(24));
    return $_SESSION['token'];
}
function valid_token(): bool {
    return isset($_POST['token']) && hash_equals(token(), (string)$_POST['token']);
}
function go(string $url): never { header('Location: '.$url); exit; }
function message(string $value): void { $_SESSION['notice'] = $value; }
function all_products(): array {
    try {
        return db()->query('SELECT * FROM products ORDER BY id')->fetchAll();
    } catch (PDOException $e) { database_error(); }
}
function find_product(int $id): ?array {
    try {
        $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    } catch (PDOException $e) { database_error(); }
}
function lower(string $value): string {
    return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
}
function length(string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}
function contains(string $haystack, string $needle): bool {
    return $needle === '' ||
        (function_exists('mb_stripos') ? mb_stripos($haystack, $needle) !== false : stripos($haystack, $needle) !== false);
}

function page_header(string $title, string $active = ''): void {
    $account = me();
    ?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="description" content="Wisp Relics — коллекционные Aegis и предметы The International.">
  <title><?=h($title)?> — Wisp Relics</title>
  <link rel="stylesheet" href="style.css">
  <script defer src="script.js"></script>
</head>
<body>
<header class="site-header"><div class="container header-inner">
  <a class="brand" href="index.php"><img class="brand-wisp" src="wisp.png" alt="Io — логотип Wisp Relics"><span>WISP<span class="brand-thin">/</span>RELICS</span></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav">МЕНЮ <span>☰</span></button>
  <nav class="main-nav" id="main-nav" aria-label="Навигация">
    <a class="<?=$active === 'home' ? 'active' : ''?>" href="index.php">Главная</a>
    <a class="<?=$active === 'shop' ? 'active' : ''?>" href="shop.php">Каталог товаров</a>
    <a class="<?=$active === 'about' ? 'active' : ''?>" href="about.php">О магазине</a>
  </nav>
  <div class="header-account">
    <?php if ($account): ?>
      <a class="account-link account-top" href="list.php">МОЙ АККАУНТ</a>
    <?php else: ?>
      <a class="account-link" href="login.php">Войти</a>
    <?php endif; ?>
  </div>
</div></header>
<?php if (!empty($_SESSION['notice'])): ?>
  <div class="container"><div class="notice" role="status"><?=h($_SESSION['notice'])?></div></div>
  <?php unset($_SESSION['notice']); ?>
<?php endif; ?>
    <?php
}

function page_footer(): void {
    ?>
<footer class="site-footer"><div class="container footer-grid">
  <div><a class="brand" href="index.php"><img class="brand-wisp" src="wisp.png" alt="Io — логотип Wisp Relics"><span>WISP<span class="brand-thin">/</span>RELICS</span></a><p>Коллекционные вещи, которые хочется хранить.</p></div>
  <div><span class="micro-label">НАВИГАЦИЯ</span><a href="index.php">Главная</a><a href="shop.php">Каталог товаров</a><a href="about.php">О магазине</a></div>
  <div><span class="micro-label">СВЯЗЬ</span><a href="about.php#contacts">Написать нам</a><span>Для коллекционеров Dota 2</span></div>
</div><div class="container footer-bottom"><span>© <?=date('Y')?> WISP RELICS</span><span>DOTA 2 / THE INTERNATIONAL</span></div></footer>
</body></html>
    <?php
}
