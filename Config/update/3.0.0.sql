-- Until 3.0.0 the loop stored the state of a scheduled slide in `disable`. It is now read from the dates.
UPDATE `carousel` SET `disable` = 0 WHERE `limited` = 1;
