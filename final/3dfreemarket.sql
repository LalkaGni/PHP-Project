-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Апр 24 2026 г., 12:03
-- Версия сервера: 10.4.32-MariaDB
-- Версия PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `3dfreemarket`
--

-- --------------------------------------------------------

--
-- Структура таблицы `artworks`
--

CREATE TABLE `artworks` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `main_image` varchar(255) DEFAULT NULL,
  `additional_images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_images`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `software` text NOT NULL DEFAULT '[]',
  `category` varchar(64) NOT NULL DEFAULT '',
  `is_for_sale` tinyint(1) NOT NULL DEFAULT 0,
  `price` decimal(10,2) DEFAULT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'USD'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `artworks`
--

INSERT INTO `artworks` (`id`, `user_id`, `title`, `description`, `main_image`, `additional_images`, `created_at`, `software`, `category`, `is_for_sale`, `price`, `currency`) VALUES
(44, 3, 'Jim Hawkins - Treasure Planet', 'Hey guys! Here’s my latest fan art sculpting work of “Jim Hawkins” from Treasure Planet Disney 2D animated movie.', 'main_69eb1c71389f1.jpg', '[\"add_69eb1c7138db6.jpg\"]', '2026-04-24 07:32:01', '[\"Blender\",\"ZBrush\"]', 'Characters', 0, NULL, 'USD'),
(45, 3, 'ENTANGLED Studio In-house Environment Concept Art', '', 'main_69eb1cd36c27d.jpg', '[\"add_69eb1cd36c576.jpg\"]', '2026-04-24 07:33:39', '[\"Blender\"]', 'Architecture', 0, NULL, 'USD'),
(46, 3, 'Mangonel', 'The Mangonel is a C-Class powderless artillery unit, typically fielded in petty wars between minor houses due to its simple and effective nature.', 'main_69eb1d38c1137.jpg', '[\"add_69eb1d38c1419.jpg\",\"add_69eb1d38c168b.jpg\"]', '2026-04-24 07:35:20', '[\"Blender\",\"Substance Painter\",\"Unreal Engine\"]', 'Vehicles', 0, NULL, 'USD'),
(47, 3, '20 Female Celebrity-Inspired Haircard 3D Models | Vol 42', 'This meticulously crafted set offers a diverse array of Female Celebrity-Inspired Hairstyles, perfect for enhancing your 3D character designs. Whether you\'re a game developer, 3D artist, or animator, these Haircards are designed to elevate the realism and versatility of your characters.', 'main_69eb1e619fc9e.jpg', '[\"add_69eb1e619fff0.jpg\",\"add_69eb1e61a0261.jpg\",\"add_69eb1e61a0479.jpg\",\"add_69eb1e61a0693.jpg\"]', '2026-04-24 07:40:17', '[\"Blender\",\"Substance Painter\"]', 'Characters', 1, 0.05, 'EUR');

-- --------------------------------------------------------

--
-- Структура таблицы `blog_posts`
--

CREATE TABLE `blog_posts` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_size` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `blog_posts`
--

INSERT INTO `blog_posts` (`id`, `user_id`, `body`, `file_path`, `file_name`, `file_size`, `created_at`) VALUES
(1, 3, 'пстптптсптпт', NULL, NULL, NULL, '2026-04-23 04:20:01'),
(2, 3, 'ВЫМвыМВЫМВЫМВЫМВЫМЫВ', NULL, NULL, NULL, '2026-04-23 04:33:28'),
(4, 3, 'аивваиваиав', NULL, NULL, NULL, '2026-04-24 02:28:30');

-- --------------------------------------------------------

--
-- Структура таблицы `comments`
--

CREATE TABLE `comments` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `item_type` varchar(20) NOT NULL,
  `item_id` int(10) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `comments`
--

INSERT INTO `comments` (`id`, `user_id`, `item_type`, `item_id`, `body`, `created_at`) VALUES
(1, 3, 'profile', 3, 'пстаптап', '2026-04-23 04:19:51'),
(2, 4, 'profile', 3, 'рьрьрьпрьпрь', '2026-04-23 04:20:50'),
(3, 4, 'artwork', 14, 'ййй', '2026-04-23 04:25:41'),
(4, 4, 'artwork', 40, 'счсчсчсч', '2026-04-23 04:25:49'),
(5, 4, 'artwork', 41, 'счсччссч', '2026-04-23 04:25:56'),
(6, 4, 'artwork', 40, 'ысФСФысФЫС', '2026-04-23 04:32:53'),
(7, 5, 'profile', 5, 'ртвпвпр', '2026-04-23 16:04:35'),
(8, 3, 'artwork', 41, 'авпвапиваи', '2026-04-24 02:28:10'),
(9, 3, 'profile', 3, 'аив', '2026-04-24 02:28:20'),
(10, 3, 'profile', 3, 'ваивиа', '2026-04-24 02:28:26'),
(11, 5, 'artwork', 47, 'Greate', '2026-04-24 09:41:23'),
(12, 5, 'artwork', 46, 'Wow', '2026-04-24 09:41:37');

-- --------------------------------------------------------

--
-- Структура таблицы `likes`
--

CREATE TABLE `likes` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `artwork_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `likes_generic`
--

CREATE TABLE `likes_generic` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `item_id` int(10) UNSIGNED NOT NULL,
  `item_type` varchar(32) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `likes_generic`
--

INSERT INTO `likes_generic` (`id`, `user_id`, `item_id`, `item_type`) VALUES
(1, 3, 7, 'artworks'),
(2, 3, 44, 'artworks'),
(3, 3, 45, 'artworks'),
(4, 5, 46, 'artworks');

-- --------------------------------------------------------

--
-- Структура таблицы `messages`
--

CREATE TABLE `messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(10) UNSIGNED NOT NULL,
  `receiver_id` int(10) UNSIGNED NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `from_user_id` int(10) UNSIGNED NOT NULL,
  `type` varchar(30) NOT NULL,
  `item_id` int(10) UNSIGNED DEFAULT NULL,
  `item_title` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `from_user_id`, `type`, `item_id`, `item_title`, `is_read`, `created_at`) VALUES
(1, 3, 4, 'like', 40, 'цуауацйацуййцау', 1, '2026-04-23 04:30:51'),
(2, 5, 4, 'like', 14, 'fxvbdzfvbg', 1, '2026-04-23 04:30:53'),
(3, 3, 4, 'like', 40, 'цуауацйацуййцау', 1, '2026-04-23 04:32:49'),
(4, 3, 4, 'comment_artwork', 40, 'цуауацйацуййцау', 1, '2026-04-23 04:32:53'),
(5, 3, 5, 'like', 40, 'цуауацйацуййцау', 1, '2026-04-23 04:34:10'),
(6, 3, 5, 'like', 41, 'выаффыва', 1, '2026-04-23 04:34:23'),
(7, 5, 3, 'like', 42, 'аыфмвафп', 1, '2026-04-23 20:33:42'),
(8, 5, 3, 'like', 42, 'аыфмвафп', 1, '2026-04-24 02:27:46'),
(9, 4, 3, 'like', 7, 'ивывтпставптавптавпт', 0, '2026-04-24 09:28:28'),
(10, 3, 5, 'comment_artwork', 47, '20 Female Celebrity-Inspired Haircard 3D Models | Vol 42', 0, '2026-04-24 09:41:23'),
(11, 3, 5, 'like', 46, 'Mangonel', 0, '2026-04-24 09:41:30'),
(12, 3, 5, 'comment_artwork', 46, 'Mangonel', 0, '2026-04-24 09:41:37');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `bio` text DEFAULT NULL,
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `is_pro` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `bio`, `avatar`, `is_pro`) VALUES
(2, 'Demo User', 'user@3dfree.ru', '$2y$10$tiMXwR09LmqVCs4anSCkzeOKuE5hXRLJrUGceZRna.biiByeGhndm', 'user', NULL, '', 0),
(3, 'йыв', 'admin@ex.com', '$2y$10$90jTYIOb6El4Fi2N.oVnQeTBM.IkFSLOgLYbiIxW1E1U8Qxxx1/mu', 'admin', 'кпкупукп', 'uploads/avatars/avatar_69e978b889b5b.jpg', 0),
(4, 'adminka@ex.com', 'gg15ogg15@gmail.com', '$2y$10$dlfknJhYQ3YMStF1zZSYKuqYuK7Zek7kFPlWgrtXMphj8j1kFg23y', 'user', NULL, '', 0),
(5, 'admin12@ex.com', 'admin12@ex.com', '$2y$10$JVtn8nBylyyQYo/D59KfRuqRfSv52CF4RoH2AEPqrSo8K1zAqIN3i', 'user', 'цуаЦУ', '', 1);

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `artworks`
--
ALTER TABLE `artworks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Индексы таблицы `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_item` (`item_type`,`item_id`);

--
-- Индексы таблицы `likes`
--
ALTER TABLE `likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_artwork_unique` (`user_id`,`artwork_id`),
  ADD KEY `fk_likes_artwork` (`artwork_id`);

--
-- Индексы таблицы `likes_generic`
--
ALTER TABLE `likes_generic`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_item_type_unique` (`user_id`,`item_id`,`item_type`);

--
-- Индексы таблицы `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Индексы таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_recipient` (`user_id`,`is_read`,`created_at`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `artworks`
--
ALTER TABLE `artworks`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT для таблицы `blog_posts`
--
ALTER TABLE `blog_posts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `likes`
--
ALTER TABLE `likes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `likes_generic`
--
ALTER TABLE `likes_generic`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `artworks`
--
ALTER TABLE `artworks`
  ADD CONSTRAINT `fk_artworks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `likes`
--
ALTER TABLE `likes`
  ADD CONSTRAINT `fk_likes_artwork` FOREIGN KEY (`artwork_id`) REFERENCES `artworks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_messages_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
