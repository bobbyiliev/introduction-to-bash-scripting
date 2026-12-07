# JSON and HTTP APIs

Most web APIs and many command-line tools return JSON. The tools from the previous chapter work on lines and columns, and they break as soon as the JSON formatting changes. In this chapter you will use `jq` to read and build JSON, and `curl` to call HTTP APIs safely from your scripts. Install `jq` with your package manager, for example `sudo apt install jq`, `sudo dnf install jq` or `brew install jq`. The examples use jq 1.8.

## Reading values with jq

The examples use this file. Save it as `servers.json`:

```json
{
  "project": "example-shop",
  "servers": [
    {"name": "web1", "ip": "192.0.2.11", "role": "web", "cpus": 2, "online": true},
    {"name": "web2", "ip": "192.0.2.12", "role": "web", "cpus": 2, "online": false},
    {"name": "db1", "ip": "192.0.2.21", "role": "database", "cpus": 8, "online": true},
    {"name": "dev1", "ip": "203.0.113.5", "role": "web", "cpus": 1, "online": true}
  ]
}
```

`jq` takes a filter and some JSON. The filter `.` is the whole input, so `jq . servers.json` pretty prints the file, and `jq -c .` prints it on one line. `.key` gets the value of a key, and you chain keys to go deeper. `[0]` is the first element of an array and `[-1]` the last. A missing key gives `null`, and `//` replaces it with a default. Put the filter in single quotes so Bash leaves it alone:

```bash
jq '.project' servers.json
jq -r '.project' servers.json
jq -r '.servers[0].name, .servers[-1].ip' servers.json
jq -r '.servers[0].owner // "unknown"' servers.json
```

```text
"example-shop"
example-shop
web1
203.0.113.5
unknown
```

`jq` prints JSON, so strings keep their quotes. `-r` (raw output) prints plain text, which is what you want in almost every script.

`.servers[]` goes through every element of an array. Inside a filter, `|` sends the result of one step to the next, like a pipe in Bash. `length` counts, `select(condition)` keeps only the elements where the condition is true, and `[ ]` collects the results into a new array:

```bash
jq -r '.servers[].name' servers.json
jq '.servers | length' servers.json
jq -c '[.servers[] | select(.online and .cpus >= 2) | .name]' servers.json
```

```text
web1
web2
db1
dev1
4
["web1","db1"]
```

## Passing values in and building JSON

Sooner or later you need to send JSON, for example in the body of an API request. Gluing strings together, as in `echo "{\"note\": \"$note\"}"`, breaks as soon as the value contains a quote, and `jq` then fails with `parse error: Invalid numeric literal`. Let `jq` build the JSON instead. `-n` starts with no input, `--arg` passes a Bash value in as a JSON string, and `--argjson` passes it as a number, `true`, `false` or any other JSON value:

```bash
note='Added by "deploy" script'
jq -nc --arg name web3 --arg note "$note" --argjson cpus 4 \
    '{name: $name, cpus: $cpus, note: $note}'
```

```text
{"name":"web3","cpus":4,"note":"Added by \"deploy\" script"}
```

`jq` escapes the quotes for you. The same options work in any filter, and they are safer than putting a Bash variable inside the filter text: `jq -r --arg role "$role" '.servers[] | select(.role == $role) | .name' servers.json`. Use `--argjson` for numbers. With `--arg min 2`, `$min` would be the string `"2"`, and `.cpus >= $min` would never be true. `jq` never edits a file in place: to change one, write the result to a temporary file and move it over the original.

## Looping over results in Bash

To use several fields per element, let `jq` print one line per element. `@tsv` separates the fields with tabs, and `while IFS=$'\t' read -r` splits them again:

```bash
while IFS=$'\t' read -r name ip online; do
    echo "${name} at ${ip}, online: ${online}"
done < <(jq -r '.servers[] | [.name, .ip, .online] | @tsv' servers.json)
```

```text
web1 at 192.0.2.11, online: true
web2 at 192.0.2.12, online: false
db1 at 192.0.2.21, online: true
dev1 at 203.0.113.5, online: true
```

`< <(...)` lets the loop read the output of `jq` as if it were a file. The File Descriptors and Process Substitution chapter explains it. `@csv` works the same way, but separates the fields with commas and quotes the strings, which is what spreadsheets expect: `[.name, .cpus] | @csv` prints `"web1",2`.

## Calling APIs with curl

To try the `curl` examples without an account anywhere, run the [go-httpbin](https://github.com/mccutchen/go-httpbin) test server with Docker. It listens on port 8080 and echoes back what you send. `-s` hides the progress bar, and `-S` still shows errors, so use `-sS` in scripts:

```bash
docker run -d --name httpbin -p 8080:8080 mccutchen/go-httpbin
curl -sS 'http://localhost:8080/get?name=web1' | jq -c '.args'
```

```text
{"name":["web1"]}
```

Most APIs want a token in an `Authorization` header, which you add with `-H`. Never write the token in the script: scripts end up in Git repositories, backups and screenshots. Read it from an environment variable, or from a file that only you can read. To type a token once for the current shell, use `read -rsp "API token: " API_TOKEN`, which does not show it on the screen or save it in your history:

```bash
chmod 600 ~/.config/example-api/token
API_TOKEN=$(< ~/.config/example-api/token)
curl -sS -H "Authorization: Bearer ${API_TOKEN}" http://localhost:8080/bearer | jq -c .
```

```text
{"authenticated":true,"token":"example-token-123"}
```

To send JSON, build it with `jq -n` and pipe it to `curl --json @-`. `@-` means "read the body from standard input", and `--json` sends it as a `POST` with JSON `Content-Type` and `Accept` headers. It needs curl 7.82 or newer; with an older curl, use `-d @- -H 'Content-Type: application/json'`:

```bash
jq -n --arg name web3 --argjson cpus 4 '{name: $name, cpus: $cpus}' |
    curl -sS --json @- http://localhost:8080/post | jq -c '.json'
```

```text
{"cpus":4,"name":"web3"}
```

## Checking for errors

By default, `curl` exits with `0` even when the server answers `404` or `500`. A script should check three things.

The HTTP status code. `-w '%{http_code}'` prints it, and `-o /dev/null` throws the body away. `--fail-with-body` (curl 7.76 or newer) makes `curl` exit with code `22` for any status of 400 or more, and still prints the body, where most APIs explain what went wrong. The older `--fail` drops the body:

```bash
curl -sS -o /dev/null -w '%{http_code}\n' http://localhost:8080/status/404
curl -sS --fail-with-body http://localhost:8080/bearer
echo "exit code: $?"
```

```text
404
{
  "status_code": 401,
  "error": "Unauthorized"
}
curl: (22) The requested URL returned error: 401
exit code: 22
```

Network problems. `--max-time` stops a request that takes too long, and `--retry` repeats a request after a timeout or a temporary error such as `503`, waiting a little longer each time:

```bash
curl -sS --max-time 2 http://localhost:8080/delay/5
curl -sS --retry 2 --fail http://localhost:8080/status/503
```

```text
curl: (28) Operation timed out after 2002 milliseconds with 0 bytes received
curl: (22) The requested URL returned error: 503
curl: (22) The requested URL returned error: 503
curl: (22) The requested URL returned error: 503
```

Errors in the body. Some APIs answer `200` and report the error inside the JSON. The Cloudflare API, for example, returns `"success": false` and a list of `errors`. `jq -e` sets its exit code from the result, so it fails when the value is `false` or `null`:

```bash
response='{"success": false, "errors": [{"code": 10000, "message": "Authentication error"}]}'
if ! jq -e '.success' <<< "$response" > /dev/null; then
    jq -r '.errors[] | "API error \(.code): \(.message)"' <<< "$response" >&2
fi
```

```text
API error 10000: Authentication error
```

## A script that prints a table

The GitHub API returns public data without a token, up to 60 requests per hour. This script lists the latest releases of a repository. Save this as `releases.sh`:

```bash
#!/bin/bash
# Print the latest releases of a GitHub repository as a table.

repo="${1:?Usage: $0 OWNER/REPO [COUNT]}"
count="${2:-5}"
url="https://api.github.com/repos/${repo}/releases?per_page=${count}"

# A token is optional. It raises the limit to 5,000 requests per hour.
headers=(-H "Accept: application/vnd.github+json")
if [[ -n "${GITHUB_TOKEN:-}" ]]; then
    headers+=(-H "Authorization: Bearer ${GITHUB_TOKEN}")
fi

if ! body=$(curl -sS --fail-with-body --max-time 10 --retry 2 "${headers[@]}" "$url"); then
    echo "GitHub says: $(jq -r '.message // "no details"' <<< "$body" 2>/dev/null)" >&2
    exit 1
fi

printf '%-12s %-12s %s\n' TAG DATE NAME
jq -r '.[] | [.tag_name, .published_at[:10], .name] | @tsv' <<< "$body" |
    while IFS=$'\t' read -r tag date name; do
        printf '%-12s %-12s %s\n' "$tag" "$date" "$name"
    done
```

The headers are in an array, so the `Authorization` header is only sent when `GITHUB_TOKEN` is set. `.published_at[:10]` keeps the first 10 characters of the date. Run it with a real repository and with one that does not exist:

```bash
chmod +x releases.sh
./releases.sh jqlang/jq 4
./releases.sh jqlang/no-such-repo
```

```text
TAG          DATE         NAME
jq-1.8.2     2026-06-20   jq 1.8.2
jq-1.8.1     2025-07-01   jq 1.8.1
jq-1.8.0     2025-06-01   jq 1.8.0
jq-1.7.1     2023-12-13   jq 1.7.1
curl: (22) The requested URL returned error: 404
GitHub says: Not Found
```

Your output shows the releases at the time you run it. For the missing repository, the script prints the error from `curl` and the message from GitHub, and exits with code 1.

The [jq manual](https://jqlang.org/manual/) and the [curl man page](https://curl.se/docs/manpage.html) cover every option. In the next chapter, you will learn more about file descriptors and process substitution.
