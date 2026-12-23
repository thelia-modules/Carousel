-- Until 3.0.0 the loop stored the state of a scheduled slide in `disable`. It is now read from the dates.
UPDATE `carousel` SET `disable` = 0 WHERE `limited` = 1;

-- The URL field used to put http:// in front of these.
UPDATE `carousel` SET `url` = SUBSTRING(`url`, 8) WHERE `url` LIKE 'http://mailto:%' OR `url` LIKE 'http://tel:%' OR `url` LIKE 'http://#%' OR `url` LIKE 'http://?%';

-- The 2.x tables were created in utf8, which refuses emojis and other four-byte characters.
ALTER TABLE `carousel` CONVERT TO CHARACTER SET utf8mb4;
ALTER TABLE `carousel_i18n` CONVERT TO CHARACTER SET utf8mb4;
