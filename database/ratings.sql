-- Участник и событие выводятся из регистрации, поэтому таблицы в 3НФ
CREATE TABLE IF NOT EXISTS `event_ratings` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `registration_id` int(11) NOT NULL,
  `rating` tinyint unsigned NOT NULL,
  `comment` text,
  `rated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_event_rating` (`registration_id`),
  CONSTRAINT `chk_event_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `fk_event_ratings_reg` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `session_ratings` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `registration_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `rating` tinyint unsigned NOT NULL,
  `rated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_session_rating` (`registration_id`,`session_id`),
  CONSTRAINT `chk_session_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `fk_session_ratings_reg` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`),
  CONSTRAINT `fk_session_ratings_session` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
