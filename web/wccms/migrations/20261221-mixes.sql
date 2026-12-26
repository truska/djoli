-- Complete Mixcloud addresses replace the old slug-only references.
ALTER TABLE feeds MODIFY COLUMN mediaref VARCHAR(512) NOT NULL;
INSERT IGNORE INTO cms_image_profile(id,folder,max_images) VALUES ('mix','mixes',1);
INSERT IGNORE INTO cms_image_size(profile_id,name,max_width,enabled) VALUES
 ('mix','xs',150,1),('mix','sm',300,1),('mix','md',600,0),('mix','lg',1200,0);
