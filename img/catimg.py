#!/usr/bin/env python3

import subprocess
import sys
import os
from tempfile import NamedTemporaryFile

def get_terminal_size():
    return map(int, os.popen('stty size', 'r').read().split())

def set_bg_color(r, g, b):
    return f"\x1b[48;2;{r};{g};{b}m"

def reset_colors():
    return "\x1b[0m"

def get_pnm_data(image_file, max_width, max_height):
    """Convert image to PNM format and get RGB data"""
    with NamedTemporaryFile() as temp:
        # Account for terminal character aspect ratio (typically 2:1)
        adj_height = max_height * 1
        adj_width = max_width * 2
        
        # Convert and scale the image using netpbm tools
        cmd = f"anytopnm '{image_file}' 2>/dev/null | pnmscale -xysize {adj_width} {adj_height} | pnmtoplainpnm"
        subprocess.run(cmd, shell=True, stdout=temp)
        temp.seek(0)
        
        # Parse PPM header
        magic = temp.readline().decode().strip()
        width, height = map(int, temp.readline().decode().strip().split())
        maxval = int(temp.readline().decode().strip())
        
        # Read RGB values
        data = temp.read().decode()
        values = [int(x) for x in data.split()]
        
        # Group into RGB triplets
        pixels = [(values[i], values[i+1], values[i+2]) 
                 for i in range(0, len(values), 3) 
                 if i + 2 < len(values)]
                
        return width, height, pixels

def display_image(image_file):
    # Get terminal size
    term_height, term_width = get_terminal_size()
    display_width = term_width // 2  # Use half width for better aspect ratio
    
    # Clear screen and hide cursor
    print("\x1b[2J\x1b[H\x1b[?25l", end='')
    
    try:
        # Get image data
        width, height, pixels = get_pnm_data(image_file, display_width, term_height - 1)
        
        # Calculate padding for centering
        padding = (term_width - width) // 2
        pad_str = " " * padding
        
        # Display pixels
        for y in range(height):
            print(pad_str, end='')
            for x in range(width):
                idx = y * width + x
                if idx < len(pixels):
                    r, g, b = pixels[idx]
                    print(f"{set_bg_color(r,g,b)} ", end='')
            print(f"{reset_colors()}")
            
    except Exception as e:
        print(f"Error: {e}")
    finally:
        # Show cursor and reset colors
        print("\x1b[?25h" + reset_colors(), end='')

if __name__ == "__main__":
    if len(sys.argv) != 2:
        print(f"Usage: {sys.argv[0]} <image_file>")
        sys.exit(1)
    
    display_image(sys.argv[1])
