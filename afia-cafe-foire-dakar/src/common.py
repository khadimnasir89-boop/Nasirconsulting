"""Chemins et lecture vidéo partagés."""
import os, subprocess
import numpy as np
WORK = os.environ.get("AFIA_WORK", "/tmp/claude-0/s/347417312609/scratchpad")
RAW = f"{WORK}/raw"; TRACK = f"{WORK}/track"; CACHE = f"{WORK}/cache"
W, H, FPS = 1080, 1920, 30

def read(clip, start=0, count=None, scale=1.0, depth=8):
    """Itère les images RGB du clip mezzanine, à partir de l'image `start`."""
    w, h = int(W * scale) // 2 * 2, int(H * scale) // 2 * 2
    fmt, dt, n = ("rgb24", np.uint8, 3) if depth == 8 else ("rgb48le", np.uint16, 6)
    vf = f"trim=start_frame={start}" + (f":end_frame={start+count}" if count else "") + ",setpts=PTS-STARTPTS"
    if scale != 1: vf += f",scale={w}:{h}:flags=area"
    p = subprocess.Popen(["ffmpeg", "-v", "error", "-threads", "2", "-i", f"{RAW}/{clip}.mp4", "-vf", vf,
                          "-f", "rawvideo", "-pix_fmt", fmt, "-"], stdout=subprocess.PIPE, bufsize=10**8)
    size = w * h * n
    while True:
        b = p.stdout.read(size)
        if len(b) < size: break
        yield np.frombuffer(b, dt).reshape(h, w, 3)
    p.stdout.close(); p.wait()
