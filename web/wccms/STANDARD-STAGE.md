# Standard page: The Stage

The development Home (`/welcome`, page 1) and About Oli (`/about-djoil`, page 2) use page layout **48 — Standard page: The Stage**. The original layout **2 — Standard Content Page** remains available. Changing a page back to layout 2 restores its former rendering; content rows retain their original layouts and values.

The page renderer presents standard sections through `content-standard-stage.php`, in existing sort/id order, with media alternating left/right. Specialised sections, including the homepage's eight latest blogs, keep their own renderers. Content layout **49 — Standard section: The Stage** is also selectable for individual sections. The earlier `/home-1` preview remains independent.

Existing fields are used directly: heading/showheading, subheading, text, subheading1, text1/text2/text3, legacy and asset-backed galleries, Vimeo video, left_width, halignment, bgcolor, and section padding. Column widths define text/media proportions; 100% stacks both. On tablet/mobile, text comes before media. Text-only sections have a centered reading width. Empty spacer/comment fields are not displayed; their stored HTML remains intact.

Single and multiple photos use the same `renderBlogGallery`/Magic Zoom components as blog detail, with unique gallery IDs and thumbnail selectors only for multiple images. Vimeo, including privacy hashes, uses the shared video renderer. Image associations, source files and content text are never copied or rewritten by this layout.

The public 1320px container and desktop eye-gaze tools lane remain in place. The layout's CSS is scoped to the new page/sections. Controls stay hidden on mobile.

`migrations/20261223-standard-stage.php` registers layouts and switches the two development pages. It defaults to a rolled-back preview; `--apply` commits. It rejects unexpected prior page layouts and checks that all section records remain unchanged. `tests/standard-stage.php` checks field compatibility, galleries, unpublished-image filtering, video-only/text-only rendering, heading visibility and source preservation with rolled-back fixtures. Browser checks cover both pages, desktop alternation and clear tools lane, successful assets, and mobile stacking.
