CREATE TABLE IF NOT EXISTS cms_image_profile (
 id VARCHAR(32) PRIMARY KEY, folder VARCHAR(64) NOT NULL,
 quality TINYINT UNSIGNED NOT NULL DEFAULT 82,
 max_bytes INT UNSIGNED NOT NULL DEFAULT 12582912,
 max_pixels INT UNSIGNED NOT NULL DEFAULT 24000000,
 max_images SMALLINT UNSIGNED NOT NULL DEFAULT 20
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cms_image_size (
 profile_id VARCHAR(32) NOT NULL, name VARCHAR(16) NOT NULL,
 max_width INT UNSIGNED NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 1,
 PRIMARY KEY(profile_id,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cms_image_asset (
 id CHAR(32) PRIMARY KEY, profile_id VARCHAR(32) NOT NULL,
 upload_name VARCHAR(255) NOT NULL, mime VARCHAR(32) NOT NULL,
 width INT UNSIGNED NOT NULL, height INT UNSIGNED NOT NULL,
 original_path VARCHAR(255) NOT NULL, variants_json LONGTEXT NOT NULL,
 owner_key CHAR(64) NOT NULL, draft_token CHAR(48) NOT NULL,
 state ENUM('staged','ready') NOT NULL DEFAULT 'staged',
 created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX staging_lookup(state,created), INDEX draft_lookup(draft_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cms_image_profile(id,folder) VALUES ('content','content');
INSERT IGNORE INTO cms_image_size(profile_id,name,max_width,enabled) VALUES
 ('content','xs',200,0),('content','sm',400,1),('content','md',800,1),('content','lg',1500,1);

-- Run this schema addition once on an existing installation.
ALTER TABLE gallery ADD COLUMN asset_id CHAR(32) NULL, ADD INDEX gallery_asset(asset_id);
