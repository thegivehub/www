#!/bin/bash

# Function to display usage information
function display_usage {
    echo "Usage: $0 [-s SUBJECT] [-f FROM] [-t TO] <input_file_or_url>"
    echo ""
    echo "Options:"
    echo " -s SUBJECT Subject of the email (default: HTML Email)"
    echo " -f FROM    Sender email address (default: sender@example.com)"
    echo " -t TO      Recipient email address (default: recipient@example.com)"
    echo " -c CC      CC email address (default: none)"
    echo " -b BCC     BCC email address (default: none)"
    echo " -h        Display this help information"
}

# Check for required dependencies
for cmd in nodejs npm curl file base64 qprint; do
    if ! command -v $cmd &> /dev/null; then
        echo "Error: Required command '$cmd' not found. Please install it first."
        exit 1
    fi
done

# Create package.json and install juice locally in temp directory
cd "$temp_dir"
echo '{"name": "html-email-converter", "version": "1.0.0"}' > package.json
# echo "Installing juice for CSS inlining..."
npm install juice --silent

# Check if input file or URL is provided
if [ $# -eq 0 ]; then
    display_usage
    exit 1
fi

# Default values for command-line arguments
subject="HTML Email"
from="sender@example.com"
to="recipient@example.com"
bcc="cdr@netoasis.net"

# Parse command-line arguments
while getopts ":s:f:c:t:b:h" opt; do
    case $opt in
        s) subject="$OPTARG" ;;
        f) from="$OPTARG" ;;
        t) to="$OPTARG" ;;
        c) cc="$OPTARG" ;;
        b) bcc="$OPTARG" ;;
        h) display_usage
           exit 0 ;;
        \?) echo "Invalid option: -$OPTARG" >&2
            display_usage
            exit 1 ;;
        :) echo "Option -$OPTARG requires an argument." >&2
            display_usage
            exit 1 ;;
    esac
done

shift $((OPTIND - 1))

# Create a temporary directory for processing
temp_dir=$(mktemp -p ./tmp -d)
trap 'rm -rf "$temp_dir"' EXIT

# Function to process URLs and convert to absolute paths
function make_absolute_url() {
    local url="$1"
    local base_url="$2"
    
    if [[ "$url" =~ ^// ]]; then
        url="https:$url"
    elif [[ ! "$url" =~ ^[a-zA-Z]+:// ]]; then
        if [[ "$base_url" =~ ^(https?://[^/]+) ]]; then
            local domain="${BASH_REMATCH[1]}"
            if [[ "$url" == /* ]]; then
                url="${domain}${url}"
            else
                url="${base_url%/*}/$url"
            fi
        fi
    fi
    echo "$url"
}

# Function to download and process CSS
function process_css() {
    local css_url="$1"
    local base_url="$2"
    local css_content

    if [[ "$css_url" == http* ]]; then
        css_content=$(curl -s "$css_url")
    else
        css_content=$(cat "$css_url")
    fi

    # Process relative URLs in CSS (background-image, @import, etc.)
    echo "$css_content" | sed -E "s|url\(['\"]*([^'\")\?]+)['\"]*\)|url('$(make_absolute_url '\1' "$base_url")')|g"
}

# Get the content of the input file or URL
if [[ $1 == http* ]]; then
    base_url="$1"
    content=$(curl -s "$1")
else
    base_url="file://$(cd "$(dirname "$1")" && pwd)/$(basename "$1")"
    content=$(cat "$1")
fi

# Create a temporary file for the HTML content
echo "$content" > "$temp_dir/input.html"

# Extract and process all CSS (external, internal, and inline)
css_content=""

# Process external stylesheets
while read -r link_tag; do
    if [[ -n "$link_tag" ]]; then
        if [[ "$link_tag" =~ href=\"([^\"]+)\" ]]; then
            css_url="${BASH_REMATCH[1]}"
            css_url=$(make_absolute_url "$css_url" "$base_url")
            css_content+=$'\n'"$(process_css "$css_url" "$base_url")"
        fi
    fi
done < <(echo "$content" | grep -o '<link[^>]*rel="stylesheet"[^>]*href="[^"]*"[^>]*>')

# Process internal stylesheets
while read -r style_tag; do
    if [[ -n "$style_tag" ]]; then
        css_content+=$'\n'"$(echo "$style_tag" | sed -n '/<style/,/<\/style>/p' | sed '/<style/d;/<\/style>/d')"
    fi
done < <(echo "$content" | awk '/<style/,/<\/style>/')

# Save combined CSS to temporary file
echo "$css_content" > "$temp_dir/styles.css"

# Create a Node.js script for CSS inlining
cat > "$temp_dir/inline.js" << 'EOF'
const juice = require(process.cwd() + '/node_modules/juice');
const fs = require('fs');

const html = fs.readFileSync(process.argv[2], 'utf8');
const css = fs.readFileSync(process.argv[3], 'utf8');

const options = {
    applyStyleTags: true,
    removeStyleTags: true,
    preserveMediaQueries: true,
    preserveFontFaces: true,
    preserveKeyFrames: true,
    insertPreservedExtraCss: true,
    extraCss: css
};

const inlined = juice(html, options);
console.log(inlined);
EOF

# Inline CSS
content=$(node "$temp_dir/inline.js" "$temp_dir/input.html" "$temp_dir/styles.css")

boundary="Mail=_$(uuidgen)"
downloaded_files=()

# Process images
while read -r img_tag; do
    if [[ -n "$img_tag" ]]; then
        if [[ "$img_tag" =~ src=\"([^\"]+)\" ]]; then
            img_url="${BASH_REMATCH[1]}"
            img_url=$(make_absolute_url "$img_url" "$base_url")
            img_filename="${temp_dir}/$(uuidgen)_$(basename "$img_url")"
            
            if curl -s "$img_url" -o "$img_filename"; then
                cid="$(uuidgen)"
                mimetype=$(file -b --mime-type "$img_filename")
                
                echo "--$boundary
Content-Type: $mimetype
Content-Transfer-Encoding: base64
Content-Disposition: inline; filename=\"$(basename "$img_filename")\"
Content-ID: <$cid>

$(base64 -w 76 "$img_filename")" >> "$temp_dir/attachments"
                
                content=$(echo "$content" | sed "s|src=\"$img_url\"|src=\"cid:$cid\"|g")
                downloaded_files+=("$img_filename")
            fi
        fi
    fi
done < <(echo "$content" | grep -o '<img[^>]*src="[^"]*"[^>]*>')

# Encode the HTML content
encoded_content=$(echo "$content" | qprint --encode)

# Create the email
{
    echo "From: $from"
    echo "To: $to"
    [ -n "$cc" ] && echo "Cc: $cc"
    [ -n "$bcc" ] && echo "Bcc: patrick@dharristoursmail.com, $bcc"
    echo "Subject: $subject"
    echo "MIME-Version: 1.0"
    echo "Content-Type: multipart/alternative; boundary=\"$boundary-alt\""
    echo ""
    echo "--$boundary-alt"
    echo "Content-Type: text/plain; charset=UTF-8"
    echo "Content-Transfer-Encoding: 7bit"
    echo ""
    echo "This is a MIME email with HTML content."
    echo ""
    echo "--$boundary-alt"
    echo "Content-Type: multipart/related; type=\"text/html\"; boundary=\"$boundary\""
    echo ""
    echo "--$boundary"
    echo "Content-Type: text/html; charset=UTF-8"
    echo "Content-Transfer-Encoding: quoted-printable"
    echo ""
    echo "$encoded_content"
    
    # Add attachments if they exist
    if [ -f "$temp_dir/attachments" ]; then
        cat "$temp_dir/attachments"
    fi
    
    echo "--$boundary--"
    echo "--$boundary-alt--"
} > "$temp_dir/email.mime"

# Output the email
cat "$temp_dir/email.mime"
