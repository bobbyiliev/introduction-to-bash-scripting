# Text Processing with grep, sed and awk

Logs, configuration files and the output of other commands are all text. Three tools that are installed on every Linux system do most of the work with it: `grep` finds lines, `sed` changes them, and `awk` works with their columns. This chapter teaches the parts of each tool you will use most, then combines them in a script that summarizes a web server log. The regular expressions they use are explained in the Pattern Matching and Regular Expressions chapter.

## A sample log

Nginx and Apache write access logs in the "combined" format, one request per line: the client IP address, two fields that are usually `-`, the time, the request, the status code, the size in bytes, the referrer and the user agent. On Ubuntu, you find them in `/var/log/nginx/access.log` or `/var/log/apache2/access.log`. Save these lines as `access.log` to follow along:

```text
192.0.2.10 - - [07/Dec/2026:09:12:01 +0000] "GET / HTTP/1.1" 200 5120 "-" "Mozilla/5.0 (X11; Linux x86_64) Firefox/146.0"
192.0.2.10 - - [07/Dec/2026:09:12:02 +0000] "GET /css/app.css HTTP/1.1" 200 18342 "https://example.com/" "Mozilla/5.0 (X11; Linux x86_64) Firefox/146.0"
192.0.2.25 - - [07/Dec/2026:09:30:44 +0000] "GET /blog/bash-loops HTTP/1.1" 200 9431 "https://www.google.com/" "Mozilla/5.0 (Macintosh) Safari/605.1.15"
203.0.113.7 - - [07/Dec/2026:09:47:13 +0000] "GET /wp-login.php HTTP/1.1" 404 162 "-" "Mozilla/5.0"
203.0.113.7 - - [07/Dec/2026:09:47:14 +0000] "POST /xmlrpc.php HTTP/1.1" 404 162 "-" "Mozilla/5.0"
203.0.113.7 - - [07/Dec/2026:09:47:15 +0000] "GET /.env HTTP/1.1" 404 162 "-" "Mozilla/5.0"
192.0.2.33 - - [07/Dec/2026:10:05:09 +0000] "GET / HTTP/1.1" 200 5120 "-" "Mozilla/5.0 (Windows NT 10.0) Chrome/143.0"
192.0.2.33 - - [07/Dec/2026:10:06:40 +0000] "POST /login HTTP/1.1" 302 0 "https://example.com/login" "Mozilla/5.0 (Windows NT 10.0) Chrome/143.0"
192.0.2.25 - - [07/Dec/2026:10:23:30 +0000] "GET /blog/old-post HTTP/1.1" 404 162 "https://example.com/blog/bash-loops" "Mozilla/5.0 (Macintosh) Safari/605.1.15"
203.0.113.50 - - [07/Dec/2026:10:41:02 +0000] "GET /robots.txt HTTP/1.1" 200 68 "-" "Googlebot/2.1"
192.0.2.10 - - [07/Dec/2026:11:02:50 +0000] "GET /api/status HTTP/1.1" 500 87 "-" "curl/8.17.0"
203.0.113.7 - - [07/Dec/2026:11:15:31 +0000] "POST /xmlrpc.php HTTP/1.1" 404 162 "-" "Mozilla/5.0"
203.0.113.7 - - [07/Dec/2026:11:15:32 +0000] "POST /xmlrpc.php HTTP/1.1" 404 162 "-" "Mozilla/5.0"
192.0.2.41 - - [07/Dec/2026:11:48:05 +0000] "GET / HTTP/2.0" 200 5120 "-" "Mozilla/5.0 (iPhone) Safari/604.1"
```

## grep: find lines

`grep PATTERN FILE` prints every line that matches the pattern. Options change what it matches or prints: `-c` prints the number of matching lines, `-i` ignores case, `-v` keeps the lines that do not match, and `-w` matches whole words only. `-E` turns on extended regular expressions, and `-o` prints only the part of the line that matched (`sort -u` then removes the repeats). `-r` searches all files in a folder and its subfolders, and `-n` adds line numbers:

```bash
grep -c ' 404 ' access.log
grep -ci 'googlebot' access.log
grep -vc ' 200 ' access.log
grep -cw '192.0.2.4' access.log
grep -oE 'HTTP/[0-9.]+' access.log | sort -u
grep -rn 'HISTSIZE=' /etc/skel
```

```text
6
1
8
0
HTTP/1.1
HTTP/2.0
/etc/skel/.bashrc:19:HISTSIZE=1000
```

The fourth count is `0` because `192.0.2.4` appears only as part of `192.0.2.41`, which `-w` does not match. A dot in a pattern means "any character", so use `-F` when the pattern is plain text. In scripts, `if grep -q 'pattern' file; then` checks for a match without printing anything.

## cut and counting with sort and uniq

`cut` prints columns: `-d` sets the delimiter and `-f` picks the fields. In the log, field 1 is the IP address. This pipeline finds the most common values in a column, and you will see it in many scripts:

```bash
cut -d' ' -f1 access.log | sort | uniq -c | sort -rn | head -n 3
```

```text
      5 203.0.113.7
      3 192.0.2.10
      2 192.0.2.33
```

`sort` puts equal lines next to each other, because `uniq` only compares neighboring lines. `uniq -c` collapses them into one line with the count in front. `sort -rn` sorts by that count as a number, largest first, and `head` keeps the top lines.

## sed: change text

`sed` reads text line by line, changes it and prints the result. The examples use this file, saved as `app.ini`:

```ini
# Example app settings
[server]
port=8080
debug=true

[database]
host=db1.example.com
```

`s/old/new/` replaces the first match on each line, and a `g` at the end replaces every match. With `-E`, you can use extended regular expressions and groups. In the replacement, `\1`, `\2` and so on are the text each group matched. The last command keeps the IP address, the method and the path of each request:

```bash
echo 'web1 web2 web3' | sed 's/web/app/'
echo 'web1 web2 web3' | sed 's/web/app/g'
sed -E 's/^([0-9.]+) .*"(GET|POST) ([^ ]+).*/\1 \2 \3/' access.log | head -n 3
```

```text
app1 web2 web3
app1 app2 app3
192.0.2.10 GET /
192.0.2.10 GET /css/app.css
192.0.2.25 GET /blog/bash-loops
```

`/pattern/d` deletes the lines that match. `-n` stops `sed` from printing every line, and `p` prints the lines you select. A range is two line numbers, such as `10,20`, or two patterns, and `$` is the last line. The first command shows only the real settings, and the second one prints the `[database]` section:

```bash
sed '/^#/d; /^$/d' app.ini
sed -n '/^\[database\]/,$p' app.ini
```

```text
[server]
port=8080
debug=true
[database]
host=db1.example.com
[database]
host=db1.example.com
```

`-i` writes the result back to the file. With a suffix, such as `-i.bak`, `sed` keeps a copy of the original. On macOS and BSD, `-i` always takes a suffix argument, so write `sed -i '' 's/a/b/' file` there for no backup; `-i.bak` works on both:

```bash
sed -i.bak 's/^debug=true/debug=false/' app.ini
grep -n 'debug' app.ini app.ini.bak
```

```text
app.ini:4:debug=false
app.ini.bak:4:debug=true
```

## awk: work with columns

`awk` splits each line into fields on spaces and tabs. `$1` is the first field, `$NF` is the last one and `$0` is the whole line. `-F` sets a different field separator, such as the double quote that surrounds the request. A condition before the braces runs the action only for the lines that match, and `~` matches a field against a regular expression:

```bash
awk -F'"' '{print $2}' access.log | head -n 2
awk '$9 >= 500 || $7 ~ /^\/wp-/ {print $9, $1, $7}' access.log
```

```text
GET / HTTP/1.1
GET /css/app.css HTTP/1.1
404 203.0.113.7 /wp-login.php
500 192.0.2.10 /api/status
```

`awk` arrays use any text as the key, like the associative arrays in the Bash Arrays chapter. `hits[$1]++` counts the requests for each IP address, and `bytes[$1] += $10` adds up their sizes. `BEGIN` runs before the first line, `END` runs after the last one, and `NR` is the number of lines read. `printf` works like the Bash `printf`. `for (ip in hits)` goes through the keys in no fixed order, so pipe the output to `sort` when the order matters:

```bash
awk 'BEGIN {printf "%-14s %5s %8s\n", "IP", "HITS", "BYTES"}
{hits[$1]++; bytes[$1] += $10; total += $10}
END {
    for (ip in hits) printf "%-14s %5d %8d\n", ip, hits[ip], bytes[ip]
    printf "Total: %d requests, %.1f KB\n", NR, total / 1024
}' access.log
```

```text
IP              HITS    BYTES
192.0.2.33         2     5120
192.0.2.25         2     9593
203.0.113.50       1       68
192.0.2.10         3    23549
203.0.113.7        5      810
192.0.2.41         1     5120
Total: 14 requests, 43.2 KB
```

## Summarizing an access log

Now combine the tools in one script. Save this as `log-summary.sh`:

```bash
#!/bin/bash
# Summarize a web server access log in the combined format.

log="${1:-}"
top="${2:-3}"

if [[ ! -r "$log" ]]; then
    echo "Usage: $0 ACCESS_LOG [COUNT]" >&2
    exit 1
fi

top_list() {
    sort | uniq -c | sort -rn | head -n "$top"
}

printf 'Requests: %d, errors (4xx and 5xx): %d\n' \
    "$(wc -l < "$log")" "$(grep -cE '" [45][0-9]{2} ' "$log")"

printf '\n== Top %s IP addresses\n' "$top"
cut -d' ' -f1 "$log" | top_list
printf '\n== Top %s status codes\n' "$top"
cut -d' ' -f9 "$log" | top_list
printf '\n== Top %s hours\n' "$top"
awk '{print substr($4, 14, 2) ":00"}' "$log" | top_list
printf '\n== Top %s paths that returned 404\n' "$top"
awk '$9 == 404 {print $7}' "$log" | top_list
```

The `grep` pattern counts the status codes that start with 4 or 5 and follow the closing quote of the request. `substr($4, 14, 2)` takes the two digits of the hour from the time field, `[07/Dec/2026:09:12:01`.

```bash
chmod +x log-summary.sh
./log-summary.sh access.log
```

```text
Requests: 14, errors (4xx and 5xx): 7

== Top 3 IP addresses
      5 203.0.113.7
      3 192.0.2.10
      2 192.0.2.33

== Top 3 status codes
      6 404
      6 200
      1 500

== Top 3 hours
      6 09:00
      4 11:00
      4 10:00

== Top 3 paths that returned 404
      3 /xmlrpc.php
      1 /wp-login.php
      1 /blog/old-post
```

The summary shows a problem: `203.0.113.7` sent the most requests, all for WordPress files and `/.env` on a site that does not run WordPress. That is a bot looking for weak spots, and you could block it in your firewall. On a server, run `sudo ./log-summary.sh /var/log/nginx/access.log 10`, and read rotated `.gz` logs with `zcat`. If your server uses a custom log format, adjust the field numbers to its `log_format` (Nginx) or `LogFormat` (Apache) line.

The [GNU grep](https://www.gnu.org/software/grep/manual/grep.html), [GNU sed](https://www.gnu.org/software/sed/manual/sed.html) and [GNU awk](https://www.gnu.org/software/gawk/manual/gawk.html) manuals cover every option. In the next chapter, you will work with JSON and web APIs, where `jq` does the job of these tools.
