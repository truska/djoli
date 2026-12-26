-- A normal content layout, selectable through both old and simplified CMS editors.
INSERT INTO layout(url,name,type,sort,showonweb,blog_detail)
SELECT 'content-blog-related.php','Recent blogs: eight cards','content',63,'Yes',0
WHERE NOT EXISTS(SELECT 1 FROM layout WHERE url='content-blog-related.php');
-- The list beneath article content is its own element, independent of detail layout 32.
UPDATE content SET layout=(SELECT id FROM layout WHERE url='content-blog-related.php' ORDER BY id LIMIT 1),
    title='Other blogs below article',heading='See Recent Blogs'
WHERE id=60 AND page=8 AND layout IN (21,(SELECT id FROM layout WHERE url='content-blog-related.php' ORDER BY id LIMIT 1));
