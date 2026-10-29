#!/usr/bin/env python3
"""Build silent captioned photo stories from the site's own existing images."""
from pathlib import Path
import subprocess
root=Path(__file__).resolve().parents[1]
pictures=root/'public/assets/images'
dest=root/'database/seed-assets/news-videos'
dest.mkdir(parents=True,exist_ok=True)
stories={
 'airport-journey':['airport-hero.png','airport-interior.png','airport-coast.png'],
 'airport-facilities':['airport-parking.png','haneul-family-lounge-v1.webp','haneul-meeting-a-v1.webp'],
 'airport-together':['haneul-airport-classroom-v1.webp','airport-culture.png','haneul-runway-inspection-v1.png'],
}
for name,files in stories.items():
    args=['ffmpeg','-y','-hide_banner','-loglevel','error']
    for f in files: args += ['-loop','1','-framerate','24','-t','4','-i',str(pictures/f)]
    filters=';'.join(f'[{i}:v]scale=960:540:force_original_aspect_ratio=increase,crop=960:540,setsar=1,format=yuv420p[v{i}]' for i in range(3))+';[v0][v1][v2]concat=n=3:v=1:a=0[out]'
    args += ['-filter_complex',filters,'-map','[out]','-an','-c:v','libx264','-preset','veryfast','-crf','27','-movflags','+faststart',str(dest/(name+'.mp4'))]
    subprocess.run(args,check=True)
