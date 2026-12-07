# Summarizing Web Server Logs

When a website is slow or your server load goes up, the access log often tells you why: one IP address sending thousands of requests, a bot scanning for WordPress files, or a page that keeps failing. A large log is hard to read line by line, so in this chapter you will write a short script that summarizes it with `awk`, `sort`, `uniq` and `head`. These tools are installed on every Linux server.

## The combined log format

Nginx and Apache both write access logs in the "combined" format by default. On Ubuntu, you find them in `/var/log/nginx/access.log` and `/var/log/apache2/access.log`. Each request is one line:

```text
192.0.2.10 - - [07/Dec/2026:09:12:01 +0000] "GET / HTTP/1.1" 200 5120 "-" "Mozilla/5.0 (X11; Linux x86_64) Firefox/146.0"
```

The parts are the client IP address, two fields that are usually `-`, the time, the request line, the status code, the response size in bytes, the referrer and the user agent.

`awk` splits each line on spaces and calls the parts `$1`, `$2` and so on. For this format, the fields you need most are:

* `$1`: the IP address
* `$4`: the date and time, with a leading `[`
* `$7`: the requested path
* `$9`: the status code

```bash
head -n 2 access.log | awk '{print $1, $4, $7, $9}'
```

```text
192.0.2.10 [07/Dec/2026:09:12:01 / 200
192.0.2.10 [07/Dec/2026:09:12:02 /css/app.css 200
```

## A sample log

To try the script without a real server, save these lines as `access.log`:

```text
192.0.2.10 - - [07/Dec/2026:09:12:01 +0000] "GET / HTTP/1.1" 200 5120 "-" "Mozilla/5.0 (X11; Linux x86_64) Firefox/146.0"
192.0.2.10 - - [07/Dec/2026:09:12:02 +0000] "GET /css/app.css HTTP/1.1" 200 18342 "https://example.com/" "Mozilla/5.0 (X11; Linux x86_64) Firefox/146.0"
192.0.2.25 - - [07/Dec/2026:09:30:44 +0000] "GET /blog/bash-loops HTTP/1.1" 200 9431 "https://www.google.com/" "Mozilla/5.0 (Macintosh) Safari/605.1.15"
203.0.113.7 - - [07/Dec/2026:09:47:13 +0000] "GET /wp-login.php HTTP/1.1" 404 162 "-" "Mozilla/5.0"
203.0.113.7 - - [07/Dec/2026:09:47:14 +0000] "POST /xmlrpc.php HTTP/1.1" 404 162 "-" "Mozilla/5.0"
203.0.113.7 - - [07/Dec/2026:09:47:15 +0000] "GET /.env HTTP/1.1" 404 162 "-" "Mozilla/5.0"
192.0.2.33 - - [07/Dec/2026:10:05:09 +0000] "GET / HTTP/1.1" 200 5120 "-" "Mozilla/5.0 (Windows NT 10.0) Chrome/143.0"
192.0.2.33 - - [07/Dec/2026:10:05:11 +0000] "GET /pricing HTTP/1.1" 200 7350 "https://example.com/" "Mozilla/5.0 (Windows NT 10.0) Chrome/143.0"
192.0.2.33 - - [07/Dec/2026:10:06:40 +0000] "POST /login HTTP/1.1" 302 0 "https://example.com/login" "Mozilla/5.0 (Windows NT 10.0) Chrome/143.0"
192.0.2.33 - - [07/Dec/2026:10:06:41 +0000] "GET /dashboard HTTP/1.1" 200 12044 "https://example.com/login" "Mozilla/5.0 (Windows NT 10.0) Chrome/143.0"
192.0.2.25 - - [07/Dec/2026:10:22:57 +0000] "GET /blog/bash-arrays HTTP/1.1" 200 8812 "https://example.com/blog/bash-loops" "Mozilla/5.0 (Macintosh) Safari/605.1.15"
192.0.2.25 - - [07/Dec/2026:10:23:30 +0000] "GET /blog/old-post HTTP/1.1" 404 162 "https://example.com/blog/bash-arrays" "Mozilla/5.0 (Macintosh) Safari/605.1.15"
203.0.113.50 - - [07/Dec/2026:10:41:02 +0000] "GET /robots.txt HTTP/1.1" 200 68 "-" "Googlebot/2.1"
203.0.113.50 - - [07/Dec/2026:10:41:03 +0000] "GET /blog/bash-loops HTTP/1.1" 200 9431 "-" "Googlebot/2.1"
192.0.2.10 - - [07/Dec/2026:11:02:18 +0000] "GET /pricing HTTP/1.1" 200 7350 "-" "Mozilla/5.0 (X11; Linux x86_64) Firefox/146.0"
192.0.2.10 - - [07/Dec/2026:11:02:50 +0000] "GET /api/status HTTP/1.1" 500 87 "-" "curl/8.17.0"
203.0.113.7 - - [07/Dec/2026:11:15:31 +0000] "POST /xmlrpc.php HTTP/1.1" 404 162 "-" "Mozilla/5.0"
203.0.113.7 - - [07/Dec/2026:11:15:32 +0000] "POST /xmlrpc.php HTTP/1.1" 404 162 "-" "Mozilla/5.0"
192.0.2.41 - - [07/Dec/2026:11:48:05 +0000] "GET / HTTP/2.0" 200 5120 "-" "Mozilla/5.0 (iPhone) Safari/604.1"
192.0.2.41 - - [07/Dec/2026:11:48:07 +0000] "GET /blog/bash-loops HTTP/2.0" 304 0 "https://example.com/" "Mozilla/5.0 (iPhone) Safari/604.1"
```

## Counting with sort and uniq

Every part of the summary uses the same pipeline. Here it is for the IP addresses:

```bash
awk '{print $1}' access.log | sort | uniq -c | sort -rn | head -n 3
```

```text
      5 203.0.113.7
      4 192.0.2.33
      4 192.0.2.10
```

Step by step:

1. `awk '{print $1}'` prints only the IP address of each line.
2. `sort` puts equal lines next to each other, because `uniq` only compares neighboring lines.
3. `uniq -c` collapses equal lines into one and puts the count in front.
4. `sort -rn` sorts by that count, as a number (`-n`), largest first (`-r`).
5. `head -n 3` keeps the top three.

Change `$1` to `$7` and you get the most requested paths. Add a condition before the braces, such as `$9 == 404`, and `awk` only prints the lines that match.

## The script

Save this as `log-summary.sh`:

```bash
#!/bin/bash
# Summarize a web server access log in the combined format.
# Usage: ./log-summary.sh ACCESS_LOG [COUNT]

log="${1:-}"
top="${2:-5}"

if [[ ! -r "$log" ]]; then
    echo "Usage: $0 ACCESS_LOG [COUNT]" >&2
    exit 1
fi

# Count the values of one field and show the most common first.
count() {
    sort | uniq -c | sort -rn | head -n "$top"
}

echo "Total requests: $(wc -l < "$log")"

echo
echo "== Top ${top} IP addresses"
awk '{print $1}' "$log" | count

echo
echo "== Top ${top} requested paths"
awk '{print $7}' "$log" | count

echo
echo "== Status codes"
awk '{print $9}' "$log" | sort | uniq -c | sort -rn

echo
echo "== Top ${top} paths that returned 404"
awk '$9 == 404 {print $7}' "$log" | count

echo
echo "== Requests per hour"
awk '{print substr($4, 2, 14) ":00"}' "$log" | uniq -c
```

The `count` function holds the pipeline from the previous section, so each report needs only one line. The last part takes the day and hour from the time field (`07/Dec/2026:09`) and adds `:00`. It does not need `sort`, because the lines in an access log are already in time order.

Run it with the log file and, if you want, the number of lines per list:

```bash
chmod +x log-summary.sh
./log-summary.sh access.log
```

```text
Total requests: 20

== Top 5 IP addresses
      5 203.0.113.7
      4 192.0.2.33
      4 192.0.2.10
      3 192.0.2.25
      2 203.0.113.50

== Top 5 requested paths
      3 /xmlrpc.php
      3 /blog/bash-loops
      3 /
      2 /pricing
      1 /wp-login.php

== Status codes
     11 200
      6 404
      1 500
      1 304
      1 302

== Top 5 paths that returned 404
      3 /xmlrpc.php
      1 /wp-login.php
      1 /blog/old-post
      1 /.env

== Requests per hour
      6 07/Dec/2026:09:00
      8 07/Dec/2026:10:00
      6 07/Dec/2026:11:00
```

On a real server, point it at the real log. You may need `sudo` to read it:

```bash
sudo ./log-summary.sh /var/log/nginx/access.log 10
```

## Reading the summary

In the sample, `203.0.113.7` sent the most requests, and all of them were for `/wp-login.php`, `/xmlrpc.php` and `/.env`. The site does not run WordPress, so this is a bot looking for weak spots. One `awk` command confirms it, by counting the 404 responses per IP address:

```bash
awk '$9 == 404 {print $1}' access.log | sort | uniq -c | sort -rn
```

```text
      5 203.0.113.7
      1 192.0.2.25
```

You could block that address in your firewall or in the web server. The single `500` for `/api/status` is also worth a look in the application's error log.

## Summary

* The combined log format puts the IP in `$1`, the path in `$7` and the status code in `$9`.
* `sort | uniq -c | sort -rn | head` turns a column of values into a top list.
* An `awk` condition such as `$9 == 404` filters lines before you count them.

For older, rotated logs that end in `.gz`, use `zcat` to read them, for example `zcat /var/log/nginx/access.log.2.gz | awk '{print $1}'`. If your server uses a custom log format, check its `log_format` (Nginx) or `LogFormat` (Apache) line and adjust the field numbers. The [Nginx log module](https://nginx.org/en/docs/http/ngx_http_log_module.html) and [Apache log files](https://httpd.apache.org/docs/current/logs.html) pages describe the formats.

In the next chapter, you will learn how to send email from Bash, so a script like this one can mail you its report.
