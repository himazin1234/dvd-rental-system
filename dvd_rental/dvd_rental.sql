-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- ホスト: 127.0.0.1
-- 生成日時: 2026-02-09 02:16:37
-- サーバのバージョン： 10.4.32-MariaDB
-- PHP のバージョン: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- データベース: `dvd_rental`
--

-- --------------------------------------------------------

--
-- テーブルの構造 `category`
--

CREATE TABLE `category` (
  `cat_id` int(11) NOT NULL COMMENT 'カテゴリ番号',
  `cat_name` varchar(50) NOT NULL COMMENT 'カテゴリ名'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `category`
--

INSERT INTO `category` (`cat_id`, `cat_name`) VALUES
(11, '国内アニメ'),
(12, '国内映画'),
(13, '国内ドラマ'),
(21, '国外アニメ'),
(22, '国外映画'),
(23, '国外ドラマ'),
(41, '国内音楽'),
(99, 'その他');

-- --------------------------------------------------------

--
-- テーブルの構造 `dvd`
--

CREATE TABLE `dvd` (
  `dvd_id` int(11) NOT NULL COMMENT 'DVD番号',
  `title` varchar(100) NOT NULL COMMENT 'タイトル名',
  `cat_id` int(11) NOT NULL COMMENT 'カテゴリ番号',
  `arrival_date` date NOT NULL COMMENT '入荷日',
  `release_date` date DEFAULT NULL,
  `actor` varchar(100) DEFAULT NULL COMMENT '主演',
  `director` varchar(100) DEFAULT NULL COMMENT '監督',
  `lead_actor` varchar(255) DEFAULT NULL,
  `synopsis` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `dvd`
--

INSERT INTO `dvd` (`dvd_id`, `title`, `cat_id`, `arrival_date`, `release_date`, `actor`, `director`, `lead_actor`, `synopsis`) VALUES
(4, '映画ドラえもん のび太の宝島', 11, '2018-03-03', NULL, 'ドラえもん', '今井一暁', NULL, 'ドラえもんの「宝探し地図」で宝島を探すべく太平洋に漕ぎ出したのび太たち。しかし、突然しずかが海賊にさらわれてしまう。オウム型ロボットを連れた少年と出会った一行は、彼らの助力を得てしずかの救出に向かう。'),
(5, '映画ドラえもん のび太の月面探査記', 11, '2019-03-01', NULL, 'ドラえもん', '八鍬新之介', NULL, 'のび太はひみつ道具で月の裏側に「ウサギ王国」を作る。転校生ルカや不思議な力を持つ子供たちと出会うが、彼らは突如現れた宇宙船に連れ去られてしまった。のび太たちは大切な友達を救うため、月を舞台にした決死の救出作戦と大冒険に身を投じる。'),
(6, 'キングダム', 12, '2019-04-19', NULL, '山崎賢人', '佐藤信介', NULL, '紀元前、春秋戦国時代の中国。大将軍を夢見る戦災孤児の信は、暗殺された親友の遺志を継ぎ、瓜二つの若き王・嬴政と出会う。弟のクーデターにより王座を追われた政と共に、信は過酷な王座奪還の戦いへ。中華統一を目指す壮大な物語の幕が上がる。'),
(7, 'キングダム2 遥かなる大地へ', 12, '2022-07-15', NULL, '山崎賢人', '佐藤信介', NULL, '春秋戦国時代の中国。天下の大将軍を目指す信は、秦軍の一員として初陣「蛇甘平原の戦い」に挑む。そこで出会った謎の剣士・羌瘣らと共に、圧倒的劣勢の戦場を生き抜こうとする。'),
(8, 'モアナと伝説の海', 21, '2017-03-10', NULL, 'モアナ', 'ロン・クレメンツ', NULL, '命の女神テ・フィティの「心」が盗まれ、世界に闇が広がる。海に選ばれた少女モアナは、伝説の英雄マウイと共に、「心」を返し世界を救う冒険の旅に出る。'),
(9, 'ミッション:インポッシブル デッドレコニング', 22, '2023-07-21', NULL, 'トム・クルーズ', 'クリストファー・M', NULL, '全人類を脅かすAI「エンティティ」を制御する鍵を巡り、イーサン・ハントとIMFチームは世界中を奔走。過去の因縁がイーサンに迫り、仲間を守るための究極の決断を迫られる。'),
(10, 'ブレイキング・バッド', 23, '2008-01-20', NULL, 'B・クランストン', 'ヴィンス・ギリガン', NULL, '余命宣告を受けた真面目な化学教師ウォルターは、家族に財産を残すため、元教え子のジェシーと組み高純度の麻薬製造に手を染める。裏社会でのし上がりながら、次第に悪へと変貌していく。'),
(11, 'トップガン マーヴェリック', 22, '2022-05-27', NULL, 'トム・クルーズ', 'ジョセフ・コシンスキー', NULL, 'アメリカ海軍のエリートパイロット養成学校トップガンに、伝説のパイロット・マーヴェリックが教官として帰ってきた。若きパイロットたちと共に、不可能なミッションに挑む。'),
(12, '千と千尋の神隠し', 11, '2001-07-20', NULL, '柊瑠美（声）', '宮崎駿', NULL, '不思議なトンネルを抜けた先は、神々が住む世界だった。豚に変えられた両親を救うため、少女・千尋は湯屋で働くことになる。ジブリ不朽の名作。'),
(13, 'ショーシャンクの空に', 22, '1994-09-10', NULL, 'ティム・ロビンス', 'フランク・ダラボン', NULL, '無実の罪で投獄された銀行員アンディ。絶望的な刑務所生活の中で、彼は希望を捨てずに生き抜き、やがて受刑者たちの心を掴んでいく感動のヒューマンドラマ。'),
(14, 'アナと雪の女王', 21, '2014-03-14', NULL, 'クリステン・ベル（声）', 'クリス・バック', NULL, '触れたものを凍らせる力を持つ姉エルサと、彼女を救おうとする妹アナ。雪と氷に閉ざされた王国を救うため、真実の愛を探す旅に出るディズニー・アニメーション。'),
(15, 'マトリックス', 22, '1999-09-11', NULL, 'キアヌ・リーブス', 'ウォシャウスキー姉妹', NULL, 'プログラマのトーマスは、起きているのに夢を見ているような感覚に悩まされていた。ある日、謎の男モーフィアスと出会い、世界の真実を知らされるSFアクションの金字塔。'),
(16, 'ゴジラ-1.0', 12, '2023-11-03', NULL, '神木隆之介', '山崎貴', NULL, '戦後の日本。焦土と化した国に、追い打ちをかけるように現れたゴジラ。戦争を生き延びた人々は、絶望の中で抗う術を模索する。'),
(17, 'VIVANT', 13, '2023-07-16', NULL, '堺雅人', '福澤克雄', NULL, '自衛隊の影の諜報部隊「別班」のエージェント・乃木が、世界を巻き込むテロ組織に立ち向かう。モンゴルでの長期ロケを敢行した壮大な冒険活劇。'),
(18, '24 -TWENTY FOUR-', 23, '2001-11-06', NULL, 'キーファー・サザーランド', '（製作総指揮）ジョエル・サーノウ', NULL, 'CTU（テロ対策ユニット）の捜査官ジャック・バウアーが、24時間以内に起こる大統領候補暗殺計画などのテロ事件を解決するために奔走するリアルタイム・サスペンス。'),
(19, '劇場版 鬼滅の刃 無限列車編', 11, '2020-10-16', NULL, '花江夏樹（声）', '外崎春雄', NULL, '無限列車に乗り込んだ炭治郎たち。そこで炎柱・煉獄杏寿郎と共に、乗客を次々と眠らせる鬼・魘夢との死闘を繰り広げる。'),
(20, 'ジョーカー', 22, '2019-10-04', NULL, 'ホアキン・フェニックス', 'トッド・フィリップス', 'おおたれお', '孤独で心優しいアーサーは、母の言葉を胸にコメディアンを目指していた。しかし、冷淡な社会の中で彼は次第に狂気へと堕ちていき、悪のカリスマに変貌する。'),
(21, '小川の勇敢な一日', 22, '2026-02-02', NULL, NULL, 'いみたいせい', '小川たつや', 'VRに囚われたお話');

-- --------------------------------------------------------

--
-- テーブルの構造 `favorite`
--

CREATE TABLE `favorite` (
  `fav_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `dvd_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- テーブルの構造 `member`
--

CREATE TABLE `member` (
  `id` int(11) NOT NULL COMMENT '会員番号',
  `name` varchar(50) NOT NULL COMMENT '氏名',
  `password` varchar(255) DEFAULT NULL,
  `address` varchar(255) NOT NULL COMMENT '住所',
  `tel` varchar(20) NOT NULL COMMENT '電話番号',
  `birthday` date NOT NULL COMMENT '生年月日',
  `join_date` date NOT NULL COMMENT '入会日',
  `expiry_date` date NOT NULL COMMENT '有効期限',
  `mad` varchar(100) DEFAULT NULL COMMENT 'メールアドレス',
  `pw` varchar(255) DEFAULT NULL COMMENT 'パスワード',
  `p` int(11) DEFAULT 0 COMMENT 'ポイント',
  `wd` date DEFAULT NULL COMMENT '退会日',
  `wr` varchar(255) DEFAULT NULL COMMENT '退会理由'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `member`
--

INSERT INTO `member` (`id`, `name`, `password`, `address`, `tel`, `birthday`, `join_date`, `expiry_date`, `mad`, `pw`, `p`, `wd`, `wr`) VALUES
(1, '山田 太郎', NULL, 'アメリカ', '090-0000-0000', '2000-01-01', '2026-01-07', '2027-01-07', 'test@example.com', 'password123', 500, NULL, NULL),
(2, 'いみたいせい', '1111', '福岡県', '09000001111', '2026-01-01', '2026-01-07', '2027-01-07', 'aaaa@aaa', '1111', 22, NULL, NULL),
(3, 'おがわ(退会済)', '', '福岡県ああ', '', '0000-00-00', '2026-01-14', '1000-01-01', NULL, '12345', 0, NULL, NULL),
(4, 'おおた(退会済)', '', 'ああああ', '', '0000-00-00', '2026-01-16', '1000-01-01', NULL, 'abcd', 0, NULL, NULL),
(5, 'おがわ', NULL, 'qaaaaa', '1111111111', '0000-00-00', '2026-01-19', '2027-01-19', NULL, '12345', 26, NULL, NULL),
(6, '小川', NULL, '福岡県北九州市小倉南区', '00011113333', '0000-00-00', '2026-02-04', '2027-02-04', NULL, 'ogawa', 0, NULL, NULL);

-- --------------------------------------------------------

--
-- テーブルの構造 `rental`
--

CREATE TABLE `rental` (
  `rent_id` int(11) NOT NULL COMMENT '貸出番号',
  `dvd_id` int(11) NOT NULL COMMENT 'DVD番号',
  `rent_date` date NOT NULL COMMENT '貸出日',
  `due_date` date NOT NULL COMMENT '返却予定日',
  `return_date` date DEFAULT NULL COMMENT '返却日(NULLなら貸出中)',
  `sales_id` int(11) NOT NULL COMMENT '売上番号'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `rental`
--

INSERT INTO `rental` (`rent_id`, `dvd_id`, `rent_date`, `due_date`, `return_date`, `sales_id`) VALUES
(1, 4, '2026-01-07', '2026-01-14', '2026-01-07', 1),
(2, 4, '2026-01-07', '2026-01-14', '2026-01-07', 3),
(3, 4, '2026-01-07', '2026-01-14', '2026-01-07', 4),
(4, 5, '2026-01-07', '2026-01-14', '2026-01-07', 4),
(5, 4, '2026-01-14', '2026-01-21', '2026-01-14', 5),
(6, 4, '2026-01-14', '2026-01-21', '2026-01-26', 6),
(7, 5, '2026-01-16', '2026-01-23', '2026-01-16', 7),
(8, 5, '2026-01-16', '2026-01-23', '2026-01-16', 8),
(9, 6, '2026-01-16', '2026-01-23', '2026-01-16', 9),
(10, 6, '2026-01-16', '2026-01-23', '2026-01-16', 10),
(11, 5, '2026-01-16', '2026-01-23', '2026-01-16', 11),
(12, 6, '2026-01-16', '2026-01-23', '2026-01-16', 12),
(13, 7, '2026-01-16', '2026-01-23', '2026-01-16', 12),
(14, 6, '2026-01-19', '2026-01-26', '2026-01-19', 13),
(15, 7, '2026-01-19', '2026-01-26', '2026-01-28', 14),
(16, 8, '2026-01-26', '2026-02-02', '2026-01-28', 15),
(17, 6, '2026-01-28', '2026-02-04', '2026-01-28', 17),
(18, 4, '2026-01-28', '2026-02-04', '2026-01-28', 18),
(19, 20, '2026-01-28', '2026-02-04', '2026-01-28', 19),
(20, 19, '2026-01-28', '2026-02-04', '2026-01-28', 19),
(21, 6, '2026-01-28', '2026-02-04', '2026-01-28', 20),
(22, 9, '2026-01-28', '2026-02-04', '2026-01-28', 21),
(24, 11, '2026-01-23', '2026-01-25', '2026-01-26', 25),
(25, 11, '2026-01-28', '2026-01-30', '2026-01-28', 26),
(26, 14, '2026-01-18', '2026-01-25', '2026-01-19', 25),
(27, 14, '2026-01-28', '2026-02-04', '2026-01-28', 27),
(28, 20, '2026-01-28', '2026-02-04', '2026-01-28', 27),
(29, 4, '2026-01-28', '2026-01-28', '2026-01-28', 28),
(30, 4, '2026-01-28', '2026-01-28', '2026-01-28', 28),
(31, 4, '2026-01-28', '2026-02-04', '2026-01-28', 28),
(32, 5, '2026-01-28', '2026-01-28', '2026-01-28', 28),
(33, 5, '2026-01-28', '2026-01-28', '2026-01-28', 28),
(34, 6, '2026-01-28', '2026-01-28', '2026-01-28', 28),
(35, 4, '2026-01-27', '2026-01-27', '2026-01-28', 29),
(36, 4, '2026-01-27', '2026-01-27', '2026-01-28', 29),
(37, 4, '2026-01-28', '2026-02-04', '2026-01-28', 29),
(38, 5, '2026-01-27', '2026-01-27', '2026-01-28', 29),
(39, 5, '2026-01-27', '2026-01-27', '2026-01-28', 29),
(40, 6, '2026-01-27', '2026-01-27', '2026-01-28', 29),
(41, 4, '2026-01-27', '2026-01-27', '2026-01-28', 31),
(42, 4, '2026-01-27', '2026-01-27', '2026-01-28', 31),
(43, 4, '2026-01-28', '2026-02-04', NULL, 31),
(44, 5, '2026-01-27', '2026-01-27', '2026-01-28', 31),
(45, 5, '2026-01-27', '2026-01-27', '2026-01-28', 31),
(46, 6, '2026-01-27', '2026-01-27', '2026-01-28', 31),
(47, 5, '2026-01-28', '2026-02-04', NULL, 32),
(48, 6, '2026-01-28', '2026-02-04', NULL, 32),
(49, 7, '2026-01-28', '2026-02-04', NULL, 32),
(50, 8, '2026-01-28', '2026-02-04', NULL, 32),
(51, 20, '2026-02-02', '2026-02-09', NULL, 33),
(52, 9, '2026-02-04', '2026-02-11', '2026-02-04', 34);

-- --------------------------------------------------------

--
-- テーブルの構造 `review`
--

CREATE TABLE `review` (
  `review_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `dvd_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL DEFAULT 3,
  `comment` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `review`
--

INSERT INTO `review` (`review_id`, `member_id`, `dvd_id`, `rating`, `comment`, `created_at`) VALUES
(1, 2, 21, 1, 'なんだこのごみみたいな、映画', '2026-02-04 10:36:17'),
(2, 6, 21, 2, '起承転結がちゃんとしていない。面白いところがない作品', '2026-02-04 12:18:11');

-- --------------------------------------------------------

--
-- テーブルの構造 `sales`
--

CREATE TABLE `sales` (
  `sales_id` int(11) NOT NULL COMMENT '売上番号',
  `type` int(11) NOT NULL COMMENT '売上区分(1:売上, 2:入会, 3:延滞, 4:延長)',
  `member_id` int(11) NOT NULL COMMENT '会員番号',
  `sales_date` datetime NOT NULL COMMENT '売上日',
  `amount` int(11) NOT NULL COMMENT '売上金額'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `sales`
--

INSERT INTO `sales` (`sales_id`, `type`, `member_id`, `sales_date`, `amount`) VALUES
(1, 1, 1, '2026-01-07 12:11:09', 165),
(2, 2, 2, '2026-01-07 12:20:11', 330),
(3, 1, 2, '2026-01-07 12:21:42', 165),
(4, 1, 2, '2026-01-07 14:34:56', 330),
(5, 1, 3, '2026-01-14 11:44:33', 165),
(6, 1, 2, '2026-01-14 11:47:37', 165),
(7, 1, 2, '2026-01-16 19:33:50', 165),
(8, 1, 2, '2026-01-16 19:34:11', 165),
(9, 1, 4, '2026-01-16 19:35:29', 165),
(10, 1, 4, '2026-01-16 19:41:04', 165),
(11, 1, 4, '2026-01-16 19:42:01', 165),
(12, 1, 4, '2026-01-16 19:42:59', 330),
(13, 1, 5, '2026-01-19 09:44:45', 350),
(14, 1, 5, '2026-01-19 09:52:38', 350),
(15, 1, 5, '2026-01-26 11:54:07', 350),
(16, 3, 2, '2026-01-26 12:15:24', 1650),
(17, 1, 2, '2026-01-28 13:39:41', 350),
(18, 1, 2, '2026-01-28 13:52:34', 350),
(19, 1, 2, '2026-01-28 13:53:02', 700),
(20, 1, 2, '2026-01-28 14:21:33', 350),
(21, 1, 2, '2026-01-28 14:21:40', 350),
(22, 0, 1, '2026-01-28 14:28:45', 1000),
(23, 0, 2, '2026-01-28 14:28:46', 500),
(24, 0, 3, '2026-01-28 14:28:46', 800),
(25, 0, 1, '2026-01-28 14:30:03', 1000),
(26, 0, 2, '2026-01-28 14:30:03', 500),
(27, 0, 3, '2026-01-28 14:30:04', 800),
(28, 0, 1, '2026-01-28 14:32:36', 1000),
(29, 0, 1, '2026-01-28 14:34:21', 1000),
(30, 3, 5, '2026-01-28 14:35:04', 660),
(31, 0, 1, '2026-01-28 14:39:07', 1000),
(32, 1, 5, '2026-01-28 14:43:20', 1400),
(33, 1, 5, '2026-02-02 10:33:36', 350),
(34, 1, 2, '2026-02-04 11:23:27', 350);

-- --------------------------------------------------------

--
-- テーブルの構造 `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `name` varchar(50) DEFAULT NULL,
  `value` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `settings`
--

INSERT INTO `settings` (`id`, `name`, `value`, `description`) VALUES
(1, 'point_rate', '1', 'ポイント還元率(%)');

-- --------------------------------------------------------

--
-- テーブルの構造 `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL COMMENT '店員ID',
  `name` varchar(50) NOT NULL COMMENT '店員名',
  `role` int(11) DEFAULT 0,
  `permissions` text DEFAULT NULL,
  `password` varchar(255) NOT NULL COMMENT 'パスワード'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `staff`
--

INSERT INTO `staff` (`staff_id`, `name`, `role`, `permissions`, `password`) VALUES
(1, '店長１', 9, 'rental,return,inquiry', '1111'),
(2, 'imi', 0, 'rental,return,inquiry', '1111'),
(3, 'ありとく', 0, 'rental,return,member_edit', '1234'),
(4, 'おがわ', 5, 'rental,return,inquiry', '1111');

-- --------------------------------------------------------

--
-- テーブルの構造 `staff_log`
--

CREATE TABLE `staff_log` (
  `log_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `action_type` varchar(50) DEFAULT NULL,
  `detail` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- テーブルのデータのダンプ `staff_log`
--

INSERT INTO `staff_log` (`log_id`, `staff_id`, `action_type`, `detail`, `ip_address`, `created_at`) VALUES
(1, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-14 12:24:11'),
(2, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-14 12:24:26'),
(3, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 0', '::1', '2026-01-14 12:25:23'),
(4, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 0', '::1', '2026-01-14 12:25:37'),
(5, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 0', '::1', '2026-01-14 12:25:38'),
(6, 1, 'STAFF_CREATE', '対象ID: 2 / Role: 9', '::1', '2026-01-14 12:25:50'),
(7, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 9', '::1', '2026-01-14 12:26:22'),
(8, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 5', '::1', '2026-01-14 12:26:33'),
(9, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 0', '::1', '2026-01-14 12:26:44'),
(10, 1, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-16 11:14:22'),
(11, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 11:14:52'),
(12, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 5', '::1', '2026-01-16 11:15:08'),
(13, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 11:15:20'),
(14, 2, 'STAFF_UPDATE', '対象ID: 1 / Role: 0', '::1', '2026-01-16 11:15:27'),
(15, 2, 'STAFF_UPDATE', '対象ID: 1 / Role: 9', '::1', '2026-01-16 11:15:33'),
(16, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:16:32'),
(17, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:21:14'),
(18, 2, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-16 19:23:12'),
(19, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:23:14'),
(20, 2, 'STAFF_CREATE', '対象ID: 3 / Role: 0', '::1', '2026-01-16 19:23:40'),
(21, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:24:32'),
(22, 1, 'STAFF_UPDATE', '対象ID: 3 / Role: 0', '::1', '2026-01-16 19:24:58'),
(23, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:25:11'),
(24, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:25:34'),
(25, 2, 'STAFF_UPDATE', '対象ID: 3 / Role: 5', '::1', '2026-01-16 19:25:46'),
(26, 3, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:25:57'),
(27, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:26:36'),
(28, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 9', '::1', '2026-01-16 19:26:41'),
(29, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 5', '::1', '2026-01-16 19:26:45'),
(30, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 5', '::1', '2026-01-16 19:27:34'),
(31, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 0', '::1', '2026-01-16 19:27:44'),
(32, 1, 'STAFF_UPDATE', '対象ID: 3 / Role: 0', '::1', '2026-01-16 19:27:47'),
(33, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 0', '::1', '2026-01-16 19:27:50'),
(34, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 5', '::1', '2026-01-16 19:27:55'),
(35, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 9', '::1', '2026-01-16 19:28:03'),
(36, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 9', '::1', '2026-01-16 19:28:42'),
(37, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 9', '::1', '2026-01-16 19:28:58'),
(38, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:29:24'),
(39, 2, 'STAFF_UPDATE', '対象ID: 1 / Role: 9', '::1', '2026-01-16 19:29:31'),
(40, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-16 19:46:09'),
(41, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 20:54:18'),
(42, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:01:56'),
(43, 1, 'STAFF_UPDATE', '対象ID: 1 / Role: 0', '::1', '2026-01-18 21:02:02'),
(44, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:02:16'),
(45, 2, 'STAFF_UPDATE', '対象ID: 1 / Role: 5', '::1', '2026-01-18 21:02:21'),
(46, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:06:14'),
(47, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 9', '::1', '2026-01-18 21:06:37'),
(48, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:06:47'),
(49, 2, 'STAFF_UPDATE', '対象ID: 1 / Role: 9', '::1', '2026-01-18 21:06:53'),
(50, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:10:10'),
(51, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:11:09'),
(52, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:11:22'),
(53, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:21:59'),
(54, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-18 21:23:07'),
(55, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-19 09:37:31'),
(56, 2, 'STAFF_CREATE', '対象ID: 4 / Role: 5', '::1', '2026-01-19 09:37:44'),
(57, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-19 09:49:37'),
(58, 2, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-19 09:49:48'),
(59, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-19 09:57:37'),
(60, 1, 'STAFF_CREATE', '対象ID: 5 / Role: 0', '::1', '2026-01-19 09:57:51'),
(61, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-19 09:58:37'),
(62, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-19 09:58:57'),
(63, 1, 'STAFF_UPDATE', '対象ID: 5 / Role: 0', '::1', '2026-01-19 09:59:03'),
(64, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-19 10:02:02'),
(65, 1, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-26 11:54:32'),
(66, 1, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-26 11:54:37'),
(67, 1, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-26 11:54:42'),
(68, 1, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-26 11:55:02'),
(69, 1, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-26 11:55:06'),
(70, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-26 11:55:32'),
(71, 5, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-26 11:55:46'),
(72, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-26 11:55:48'),
(73, 1, 'STAFF_DELETE', '削除実行: valoおもんない (ID:5)', '::1', '2026-01-26 11:55:59'),
(74, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-26 11:59:55'),
(75, 1, 'STAFF_UPDATE', '対象ID: 3 / Role: 0', '::1', '2026-01-26 12:00:03'),
(76, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-26 12:01:06'),
(77, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 10:20:55'),
(78, 1, 'STAFF_CREATE', '対象ID: 6 / Role: 0', '::1', '2026-01-28 10:21:39'),
(79, 6, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-01-28 10:21:51'),
(80, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 10:21:54'),
(81, 4, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 10:22:41'),
(82, 4, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 10:23:34'),
(83, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 13:41:44'),
(84, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 13:56:53'),
(85, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 14:36:47'),
(86, 1, 'STAFF_UPDATE', '対象ID: 3 / Role: 0', '::1', '2026-01-28 14:37:08'),
(87, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 14:47:27'),
(88, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-28 14:56:04'),
(89, 1, 'STAFF_UPDATE', '対象ID: 2 / Role: 0', '::1', '2026-01-28 14:56:28'),
(90, 4, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-29 10:45:24'),
(91, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-30 11:20:04'),
(92, 1, 'STAFF_DELETE', '削除実行: aaaa (ID:6)', '::1', '2026-01-30 11:20:11'),
(93, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-30 11:22:55'),
(94, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-01-30 11:23:19'),
(95, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-02 11:28:36'),
(96, 4, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-02 11:28:58'),
(97, 4, 'STAFF_UPDATE', '対象ID: 4 / Role: 0', '::1', '2026-02-02 11:29:10'),
(98, 4, 'STAFF_UPDATE', '対象ID: 4 / Role: 5', '::1', '2026-02-02 11:29:19'),
(99, 4, 'STAFF_UPDATE', '対象ID: 4 / Role: 0', '::1', '2026-02-02 11:29:24'),
(100, 4, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-02-02 11:29:34'),
(101, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-02 11:29:36'),
(102, 1, 'STAFF_UPDATE', '対象ID: 4 / Role: 5', '::1', '2026-02-02 11:29:45'),
(103, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-02 11:36:51'),
(104, 1, 'SETTING_CHANGE', 'ポイント率を 3% に変更', '::1', '2026-02-02 11:37:12'),
(105, 1, 'SETTING_CHANGE', 'ポイント率を 1% に変更', '::1', '2026-02-02 11:37:15'),
(106, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-02 11:39:27'),
(107, 4, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-02 11:39:37'),
(108, 1, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-02-04 10:04:36'),
(109, 1, 'LOGIN_FAIL', '管理画面へのログイン失敗', '::1', '2026-02-04 10:04:36'),
(110, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 10:04:40'),
(111, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 11:02:35'),
(112, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 11:11:16'),
(113, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 11:11:44'),
(114, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 11:14:35'),
(115, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 11:24:44'),
(116, 4, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 12:14:32'),
(117, 4, 'STAFF_UPDATE', '対象ID: 3 / Role: 0', '::1', '2026-02-04 12:14:42'),
(118, 4, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 12:14:55'),
(119, 4, 'STAFF_UPDATE', '対象ID: 3 / Role: 0', '::1', '2026-02-04 12:15:05'),
(120, 4, 'STAFF_UPDATE', '対象ID: 3 / Role: 0', '::1', '2026-02-04 12:15:12'),
(121, 4, 'STAFF_UPDATE', '対象ID: 3 / Role: 0', '::1', '2026-02-04 12:15:18'),
(122, 1, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 12:15:43'),
(123, 4, 'MANAGER_LOGIN', '管理画面にログイン', '::1', '2026-02-04 12:16:06');

--
-- ダンプしたテーブルのインデックス
--

--
-- テーブルのインデックス `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`cat_id`);

--
-- テーブルのインデックス `dvd`
--
ALTER TABLE `dvd`
  ADD PRIMARY KEY (`dvd_id`),
  ADD KEY `cat_id` (`cat_id`);

--
-- テーブルのインデックス `favorite`
--
ALTER TABLE `favorite`
  ADD PRIMARY KEY (`fav_id`),
  ADD UNIQUE KEY `member_id` (`member_id`,`dvd_id`);

--
-- テーブルのインデックス `member`
--
ALTER TABLE `member`
  ADD PRIMARY KEY (`id`);

--
-- テーブルのインデックス `rental`
--
ALTER TABLE `rental`
  ADD PRIMARY KEY (`rent_id`),
  ADD KEY `dvd_id` (`dvd_id`),
  ADD KEY `sales_id` (`sales_id`);

--
-- テーブルのインデックス `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`review_id`),
  ADD UNIQUE KEY `member_id` (`member_id`,`dvd_id`);

--
-- テーブルのインデックス `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`sales_id`),
  ADD KEY `member_id` (`member_id`);

--
-- テーブルのインデックス `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- テーブルのインデックス `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`);

--
-- テーブルのインデックス `staff_log`
--
ALTER TABLE `staff_log`
  ADD PRIMARY KEY (`log_id`);

--
-- ダンプしたテーブルの AUTO_INCREMENT
--

--
-- テーブルの AUTO_INCREMENT `dvd`
--
ALTER TABLE `dvd`
  MODIFY `dvd_id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'DVD番号', AUTO_INCREMENT=22;

--
-- テーブルの AUTO_INCREMENT `favorite`
--
ALTER TABLE `favorite`
  MODIFY `fav_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- テーブルの AUTO_INCREMENT `member`
--
ALTER TABLE `member`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '会員番号', AUTO_INCREMENT=7;

--
-- テーブルの AUTO_INCREMENT `rental`
--
ALTER TABLE `rental`
  MODIFY `rent_id` int(11) NOT NULL AUTO_INCREMENT COMMENT '貸出番号', AUTO_INCREMENT=53;

--
-- テーブルの AUTO_INCREMENT `review`
--
ALTER TABLE `review`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- テーブルの AUTO_INCREMENT `sales`
--
ALTER TABLE `sales`
  MODIFY `sales_id` int(11) NOT NULL AUTO_INCREMENT COMMENT '売上番号', AUTO_INCREMENT=35;

--
-- テーブルの AUTO_INCREMENT `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- テーブルの AUTO_INCREMENT `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT COMMENT '店員ID', AUTO_INCREMENT=7;

--
-- テーブルの AUTO_INCREMENT `staff_log`
--
ALTER TABLE `staff_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- ダンプしたテーブルの制約
--

--
-- テーブルの制約 `dvd`
--
ALTER TABLE `dvd`
  ADD CONSTRAINT `dvd_ibfk_1` FOREIGN KEY (`cat_id`) REFERENCES `category` (`cat_id`);

--
-- テーブルの制約 `rental`
--
ALTER TABLE `rental`
  ADD CONSTRAINT `rental_ibfk_1` FOREIGN KEY (`dvd_id`) REFERENCES `dvd` (`dvd_id`),
  ADD CONSTRAINT `rental_ibfk_2` FOREIGN KEY (`sales_id`) REFERENCES `sales` (`sales_id`);

--
-- テーブルの制約 `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
