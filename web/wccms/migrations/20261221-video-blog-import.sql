-- Migration provenance and idempotency; original feeds are retained unchanged.
CREATE TABLE IF NOT EXISTS cms_video_blog_import (
    feed_id INT NOT NULL PRIMARY KEY,
    blog_id INT NOT NULL,
    outcome VARCHAR(32) NOT NULL,
    source_json LONGTEXT NOT NULL,
    notes_json LONGTEXT NOT NULL,
    imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY blog_id (blog_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
