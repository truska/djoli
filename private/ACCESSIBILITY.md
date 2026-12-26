# Public site accessibility requirements

The site primarily serves people with physical, cognitive and visual disabilities, including eye-gaze users. Apply these requirements to every public page and future change.

- Large readable text: 20px default and at least 18px secondary text at standard browser settings. Use relative units and preserve browser font preferences and zoom.
- Normal weight text, comfortable line height and modest paragraph gaps (.55em), particularly for one-line paragraphs.
- Generous controls (56px minimum where practical), spacing, keyboard access and visible focus. Preserve the existing larger eye-gaze scrolling controls.
- Let text wrap and grow; avoid clipped titles, summaries and attribution or fixed text heights.
- Respect reduced motion. Check narrow layouts and enlarged text.

Shared public defaults: `web/css/accessibility.css`. Component styles must preserve these requirements. Continue testing with assistive technology and users; these defaults do not establish full accessibility compliance.

Link styling preference: no underlines, including hover, footer and Cookie settings. Preserve clear colours, control shapes and keyboard focus outlines.

CMS layout preference: reduce scrolling by combining related heading, action, search and pagination rows and tightening empty space. Keep readable text and generous controls; compactness must come from layout rather than shrinking buttons.
