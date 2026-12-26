-- Run this schema addition once; per-blog selection leaves all other posts unchanged.
ALTER TABLE layout ADD COLUMN blog_detail TINYINT(1) NOT NULL DEFAULT 0;
INSERT INTO layout(url,name,type,sort,showonweb,blog_detail)
SELECT 'content-blog-detail.php','Blog detail: images and text','content',61,'Yes',1
WHERE NOT EXISTS(SELECT 1 FROM layout WHERE url='content-blog-detail.php');
UPDATE blog SET layout=(SELECT id FROM layout WHERE url='content-blog-detail.php' AND blog_detail=1 ORDER BY id LIMIT 1)
WHERE id=82 AND layout=0;
