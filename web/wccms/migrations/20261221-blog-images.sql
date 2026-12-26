-- Cover images can be shared with the article gallery, or used only in listings.
ALTER TABLE gallery ADD COLUMN is_cover TINYINT(1) NOT NULL DEFAULT 0,
 ADD COLUMN cover_only TINYINT(1) NOT NULL DEFAULT 0;
INSERT IGNORE INTO cms_image_profile(id,folder) VALUES ('blog','blog');
INSERT IGNORE INTO cms_image_size(profile_id,name,max_width,enabled) VALUES
 ('blog','xs',150,1),('blog','sm',300,1),('blog','md',600,1),('blog','lg',1200,1);
