#!/bin/bash

# First argument is the Python script path
SCRIPT_PATH="./catimg.py"

if [ $# -eq 0 ]; then
    echo "Usage: $(basename "$0") [image files...]"
    exit 1
fi

# Check if Python script exists
if [ ! -f "$SCRIPT_PATH" ]; then
    echo "Error: Python script not found at $SCRIPT_PATH"
    exit 1
fi

# Process each file
for img in "$@"; do
    if [ -f "$img" ]; then
        echo -e "\nDisplaying: $img"
        echo "Press any key to continue..."
        "$SCRIPT_PATH" "$img"
        read -n 1
        clear
    else
        echo "Warning: File not found - $img"
    fi
done
