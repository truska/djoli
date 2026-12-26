-- Additional opt-in blog design; layout 31 remains available.
INSERT INTO layout(url,name,type,sort,showonweb,blog_detail)
SELECT 'content-blog-stage.php','Blog detail: The Stage','content',62,'Yes',1
WHERE NOT EXISTS(SELECT 1 FROM layout WHERE url='content-blog-stage.php');
UPDATE blog SET layout=(SELECT id FROM layout WHERE url='content-blog-stage.php' AND blog_detail=1 ORDER BY id LIMIT 1)
WHERE id=82 AND layout=(SELECT id FROM layout WHERE url='content-blog-detail.php' AND blog_detail=1 ORDER BY id LIMIT 1);
