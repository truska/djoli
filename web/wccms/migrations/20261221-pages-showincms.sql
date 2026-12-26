-- Visibility in the simplified CMS page chooser; public website is unaffected.
-- Existing and newly created pages are shown by default.
ALTER TABLE `pages`
    ADD COLUMN `showincms` TINYINT(1) NOT NULL DEFAULT 1
    COMMENT 'Show in simplified CMS page chooser: 1=yes, 0=no';
