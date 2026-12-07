# Cover

`cover.html` is the source of `ebook/en/assets/cover.jpg`. It is an SVG drawing that uses the Inter and JetBrains Mono fonts from Google Fonts.

To change the cover, edit `cover.html`, then render it at 1654x2339 pixels (A4) and save it as a JPEG. For example, with Google Chrome and ImageMagick:

```bash
google-chrome --headless=new --hide-scrollbars --virtual-time-budget=8000 \
  --window-size=1654,2339 --screenshot=cover.png "file://$PWD/ebook/cover/cover.html"
magick cover.png -quality 88 -strip -interlace JPEG ebook/en/assets/cover.jpg
```

`social.html` is the source of `ebook/cover/social.jpg`, the preview image that sites like X and LinkedIn show for [ebook.bobby.sh](https://ebook.bobby.sh). Render it the same way at 1200x630 pixels.
