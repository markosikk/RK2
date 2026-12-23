SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(70) NOT NULL,
  `email` VARCHAR(190) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `category` VARCHAR(30) NOT NULL,
  `year` SMALLINT NOT NULL,
  `price` INT NOT NULL,
  `stock` INT NOT NULL,
  `subtitle` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `specs` TEXT NOT NULL,
  `image` TEXT NOT NULL,
  `source` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `shopping_list` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_list` (`user_id`,`product_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `subject` VARCHAR(120) NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `total_amount` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `order_delivery` (
  `order_id` INT PRIMARY KEY,
  `recipient_name` VARCHAR(80) NOT NULL,
  `phone` VARCHAR(24) NOT NULL,
  `delivery_address` VARCHAR(255) NOT NULL,
  `delivery_date` DATE NOT NULL,
  `delivery_slot` VARCHAR(20) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `price` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ровно 12 коллекционных Aegis. Иллюстрации хранятся рядом с PHP-файлами.
-- Повторный импорт обновляет товары, не сбрасывая остатки и историю заказов.
INSERT INTO `products` (`id`,`name`,`category`,`year`,`price`,`stock`,`subtitle`,`description`,`specs`,`image`,`source`) VALUES
(1,'Collector''s Aegis 2015','AEGIS',2015,89990,3,'Коллекционный выпуск 2015 года','Коллекционный Aegis, посвящённый The International 2015. Металлический трофей в презентационном футляре, фиолетовый цветовой акцент.','Коллекционный Aegis|The International 2015|Цветовая серия: фиолетовый|Витринное оформление','aegis_2015.png',''),
(2,'Collector''s Aegis 2016','AEGIS',2016,74990,4,'Коллекционный выпуск 2016 года','Коллекционный Aegis, посвящённый The International 2016. Металлический трофей в презентационном футляре, красный цветовой акцент.','Коллекционный Aegis|The International 2016|Цветовая серия: красный|Витринное оформление','aegis_2016.png',''),
(3,'Collector''s Aegis 2017','AEGIS',2017,63990,5,'Коллекционный выпуск 2017 года','Коллекционный Aegis, посвящённый The International 2017. Металлический трофей в презентационном футляре, бирюзовый цветовой акцент.','Коллекционный Aegis|The International 2017|Цветовая серия: бирюзовый|Витринное оформление','aegis_2017.png',''),
(4,'Collector''s Aegis 2018','AEGIS',2018,48990,6,'Коллекционный выпуск 2018 года','Коллекционный Aegis, посвящённый The International 2018. Металлический трофей в презентационном футляре, изумрудный цветовой акцент.','Коллекционный Aegis|The International 2018|Цветовая серия: изумрудный|Витринное оформление','aegis_2018.png',''),
(5,'Collector''s Aegis 2019','AEGIS',2019,42990,7,'Коллекционный выпуск 2019 года','Коллекционный Aegis, посвящённый The International 2019. Металлический трофей в презентационном футляре, пурпурный цветовой акцент.','Коллекционный Aegis|The International 2019|Цветовая серия: пурпурный|Витринное оформление','aegis_2019.png',''),
(6,'Collector''s Aegis 2020','AEGIS',2020,37990,2,'Коллекционный выпуск 2020 года','Коллекционный Aegis, посвящённый The International 2020. Металлический трофей в презентационном футляре, сиреневый цветовой акцент.','Коллекционный Aegis|The International 2020|Цветовая серия: сиреневый|Витринное оформление','aegis_2020.png',''),
(7,'Collector''s Aegis 2021','AEGIS',2021,33990,3,'Коллекционный выпуск 2021 года','Коллекционный Aegis, посвящённый The International 2021. Металлический трофей в презентационном футляре, янтарный цветовой акцент.','Коллекционный Aegis|The International 2021|Цветовая серия: янтарный|Витринное оформление','aegis_2021.png',''),
(8,'Collector''s Aegis 2022','AEGIS',2022,31990,4,'Коллекционный выпуск 2022 года','Коллекционный Aegis, посвящённый The International 2022. Металлический трофей в презентационном футляре, алый цветовой акцент.','Коллекционный Aegis|The International 2022|Цветовая серия: алый|Витринное оформление','aegis_2022.png',''),
(9,'Collector''s Aegis 2023','AEGIS',2023,29990,5,'Коллекционный выпуск 2023 года','Коллекционный Aegis, посвящённый The International 2023. Металлический трофей в презентационном футляре, индиго цветовой акцент.','Коллекционный Aegis|The International 2023|Цветовая серия: индиго|Витринное оформление','aegis_2023.png',''),
(10,'Collector''s Aegis 2024','AEGIS',2024,25990,6,'Коллекционный выпуск 2024 года','Коллекционный Aegis, посвящённый The International 2024. Металлический трофей в презентационном футляре, голубой цветовой акцент.','Коллекционный Aegis|The International 2024|Цветовая серия: голубой|Витринное оформление','aegis_2024.png',''),
(11,'Collector''s Aegis 2025','AEGIS',2025,21990,7,'Коллекционный выпуск 2025 года','Коллекционный Aegis, посвящённый The International 2025. Металлический трофей в презентационном футляре, красный цветовой акцент.','Коллекционный Aegis|The International 2025|Цветовая серия: красный|Витринное оформление','aegis_2025.png',''),
(12,'Collector''s Aegis 2026','AEGIS',2026,18990,2,'Коллекционный выпуск 2026 года','Коллекционный Aegis, посвящённый The International 2026. Металлический трофей в презентационном футляре, сине-голубой цветовой акцент.','Коллекционный Aegis|The International 2026|Цветовая серия: сине-голубой|Витринное оформление','aegis_2026.png','')
ON DUPLICATE KEY UPDATE
 `name`=VALUES(`name`), `category`=VALUES(`category`), `year`=VALUES(`year`), `price`=VALUES(`price`), `subtitle`=VALUES(`subtitle`), `description`=VALUES(`description`), `specs`=VALUES(`specs`), `image`=VALUES(`image`), `source`=VALUES(`source`);
