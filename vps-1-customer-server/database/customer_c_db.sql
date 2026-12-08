
CREATE TABLE IF NOT EXISTS `announcements` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar(150) DEFAULT NULL,
    `content` text DEFAULT NULL,
    `published_at` date DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB
  AUTO_INCREMENT=4
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;

