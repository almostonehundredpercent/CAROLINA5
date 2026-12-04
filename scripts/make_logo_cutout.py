from pathlib import Path

from PIL import Image, ImageChops, ImageDraw, ImageFilter, ImageOps

public = Path(__file__).resolve().parents[1] / "public"
source = Image.open(public / "images/carolina-logo.jpg").convert("RGB")
# Skip the JPEG's black top border and bound the circular seal, excluding
# the unrelated lettering fragments at the bottom corners.
source = source.crop((24, 29, 940, 945))
background = ImageOps.expand(source, border=1, fill="white")
key = (0, 255, 0)
for corner in ((0, 0), (background.width - 1, 0),
               (0, background.height - 1), (background.width - 1, background.height - 1)):
    ImageDraw.floodfill(background, corner, key, thresh=36)
alpha = ImageChops.difference(background, Image.new("RGB", background.size, key))
alpha = alpha.convert("L").point(lambda p: 255 if p else 0)
alpha = alpha.crop((1, 1, alpha.width - 1, alpha.height - 1))
circle = Image.new("L", source.size)
ImageDraw.Draw(circle).ellipse((4, 4, source.width - 5, source.height - 5), fill=255)
alpha = ImageChops.multiply(alpha, circle).filter(ImageFilter.MinFilter(3)).filter(ImageFilter.GaussianBlur(1))
source.putalpha(alpha)
for size in (1200, 700):
    source.resize((size, size), Image.Resampling.LANCZOS).save(
        public / f"images/home-hero/carolina-logo-{size}.webp", quality=92, method=6
    )
