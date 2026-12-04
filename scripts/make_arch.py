import sys
from PIL import Image, ImageDraw, ImageFilter

src = sys.argv[1] if len(sys.argv) > 1 else "download (4).jpg"
out_dir = sys.argv[2] if len(sys.argv) > 2 else "."

img = Image.open(src).convert("RGB")
w, h = img.size
size = min(int(h * 1.0), w, h)
left = min(int(w * 0.29), w - size)
crop = img.crop((left, 0, left + size, size))


def arch_mask(s):
    ss = 4
    big = s * ss
    dome = int(big * 0.32)
    m = Image.new("L", (big, big), 0)
    d = ImageDraw.Draw(m)
    # A shallower arch preserves the wide chandelier at the top of the photo.
    d.ellipse((0, 0, big - 1, dome - 1), fill=255)
    d.rounded_rectangle((0, dome // 2, big - 1, big - 1), radius=int(big * 0.06), fill=255)
    d.rectangle((0, dome // 2, big - 1, dome), fill=255)
    m = m.resize((s, s), Image.Resampling.LANCZOS)
    return m.filter(ImageFilter.GaussianBlur(max(1, s * 0.002)))


for out_size in (1200, 700):
    s = min(out_size, size)
    im = crop.resize((s, s), Image.Resampling.LANCZOS).convert("RGBA")
    im.putalpha(arch_mask(s))
    path = f"{out_dir}/carolina-lobby-arch-{out_size}.webp"
    im.save(path, "WEBP", quality=85, method=6)
    print("saved", path)
