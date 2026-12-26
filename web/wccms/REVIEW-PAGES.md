# Public review pages

`/review-index` lists published, nonarchived testimonials. `/dj-oli-review/{id}` displays their existing name, full HTML text, reviewer, company, website, valid date, available images and optional Vimeo video. The testimonial table has no Additional text field; the old template referenced fields and image counters that did not exist.

The detail page was blank because content element 62 (page 29, layout 29) was archived. It is now restored; the existing `content-review.php` renderer was replaced with a clean version, with its predecessor saved as `content-review-original.php`. No testimonial records were rewritten. Missing or unpublished review IDs return 404; the bare review route falls back to the listing.

The Reviews menu was a relative `review-index` link, so opening it from a nested detail URL produced the wrong path. Direct main-menu page links now use the site base URL. Footer review links also had double slashes, now removed. The database has one Reviews menu entry; no duplicate entry needed deletion.

`review-media.php` reads published review gallery rows, existing asset metadata and legacy filenames. It selects available image sizes and resolves old blog-folder images referenced by testimonials, avoiding broken hard-coded review paths. Detail galleries share the existing Magic Zoom component; a single picture has no thumbnails. Stored text and image associations remain intact. Website links allow HTTP(S) only; invalid dates are omitted.

Run `php web/wccms/tests/reviews.php` for rendering, image, visibility and navigation checks. **The legacy testimonial table is MyISAM:** visibility tests use an isolated temporary InnoDB copy, never transactional writes to the real table. Gallery checks use rollback. Browser checks covered all five listing/detail links, nested menu navigation, back/footer links, available images, mobile sizing and missing-ID 404s.


## Matching public listing

The review index now shares `blog-index.css` and the configurable `blog-index-search.js` with blogs and mixes: a navy/orange header and search, three cards across on desktop, responsive columns, and pagination above/below the grid when needed. `PublicReviewIndex.php` limits pages to 24 cards (eight desktop rows) and searches review title, reviewer, organisation, summary and full text. The five current published reviews fit on one page. Automatic filtering starts at five characters, retaining the input focus; manual Search/Enter and no-JavaScript GET search remain available.

Each card shows available artwork without cropping, a title, short excerpt, attribution and a Read full review link. Invalid legacy dates are omitted. The previous listing is preserved as `content-reviews-home-original.php`. No review records or detail-page layout assignments change. `tests/public-review-index.php` uses an isolated temporary InnoDB copy to test pagination beyond 24 records, search fields, publication filtering, result links and empty states; the real MyISAM table is never modified.
