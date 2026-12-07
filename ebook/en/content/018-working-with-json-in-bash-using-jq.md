# Working with JSON Using jq

Most web APIs and many command-line tools return JSON. Bash has no built-in way to read JSON, and tools like `grep` and `cut` break as soon as the formatting changes. `jq` is a small command-line JSON processor that lets you pretty print JSON, pick out values, filter lists and build new JSON from your scripts.

## Installing jq

`jq` is a single program with no dependencies. Install it with your package manager:

```bash
# Debian and Ubuntu
sudo apt install jq

# Fedora, RHEL and similar
sudo dnf install jq

# macOS with Homebrew
brew install jq
```

For other systems, see the [jq download page](https://jqlang.org/download/). Check that it works:

```bash
jq --version
```

```text
jq-1.8.1
```

## Pretty printing JSON

`jq` takes a filter and some JSON input. The simplest filter is `.`, which means "the whole input". `jq` prints it indented, and in color when the output is a terminal:

```bash
echo '{"name":"web1","cpus":2,"tags":["prod","eu"]}' | jq .
```

```text
{
  "name": "web1",
  "cpus": 2,
  "tags": [
    "prod",
    "eu"
  ]
}
```

The `-c` option does the opposite and prints each result on one line.

## A sample file

Most examples in this chapter use the same file, so you can try them and get the same output. Save this as `servers.json`:

```json
{
  "project": "example-shop",
  "updated": "2026-12-01",
  "servers": [
    {
      "name": "web1",
      "ip": "192.0.2.11",
      "role": "web",
      "cpus": 2,
      "online": true,
      "tags": ["prod", "eu"]
    },
    {
      "name": "web2",
      "ip": "192.0.2.12",
      "role": "web",
      "cpus": 2,
      "online": false,
      "tags": ["prod", "eu"]
    },
    {
      "name": "db1",
      "ip": "192.0.2.21",
      "role": "database",
      "cpus": 8,
      "online": true,
      "tags": ["prod"]
    },
    {
      "name": "dev1",
      "ip": "203.0.113.5",
      "role": "web",
      "cpus": 1,
      "online": true,
      "tags": ["dev"]
    }
  ]
}
```

## Selecting fields

Use `.key` to get the value of a key. Put the filter in single quotes so Bash does not change it:

```bash
jq '.project' servers.json
```

```text
"example-shop"
```

`jq` prints JSON, so strings keep their quotes. Add `-r` (raw output) to get plain text, which is what you want in almost every script:

```bash
jq -r '.project' servers.json
```

```text
example-shop
```

Chain keys to go deeper. A key that does not exist gives `null`. Use `//` to give a default value instead:

```bash
jq -r '.servers[0].name' servers.json
jq -r '.servers[0].owner' servers.json
jq -r '.servers[0].owner // "unknown"' servers.json
```

```text
web1
null
unknown
```

## Working with arrays

`.servers[0]` is the first element of the array, and `.servers[-1]` is the last one. `.servers[]` goes through every element, so `.servers[].name` prints the name of each server:

```bash
jq -r '.servers[].name' servers.json
```

```text
web1
web2
db1
dev1
```

The pipe `|` inside a filter works like the pipe in Bash: it sends the result of one filter to the next one. `length` counts the elements of an array:

```bash
jq '.servers | length' servers.json
```

```text
4
```

Wrap a filter in `[ ]` to collect the results into a new array:

```bash
jq -c '[.servers[].name]' servers.json
```

```text
["web1","web2","db1","dev1"]
```

## Filtering with select

`select(condition)` keeps only the elements where the condition is true. This prints the names of all web servers:

```bash
jq -r '.servers[] | select(.role == "web") | .name' servers.json
```

```text
web1
web2
dev1
```

You can combine conditions with `and`, `or` and `not`:

```bash
jq -r '.servers[] | select(.online and .cpus >= 2) | .name' servers.json
```

```text
web1
db1
```

To count matches, collect them in an array first:

```bash
jq '[.servers[] | select(.online)] | length' servers.json
```

```text
3
```

## Using jq output in a script

Use `$(...)` to store a single value in a variable:

```bash
count=$(jq '[.servers[] | select(.online)] | length' servers.json)
echo "Online servers: ${count}"
```

```text
Online servers: 3
```

To loop over several fields per element, let `jq` print one line per element with the fields separated by tabs (`@tsv`), and read them with `while read`:

```bash
while IFS=$'\t' read -r name ip role; do
    echo "Checking ${name} (${role}) at ${ip}"
done < <(jq -r '.servers[] | [.name, .ip, .role] | @tsv' servers.json)
```

```text
Checking web1 (web) at 192.0.2.11
Checking web2 (web) at 192.0.2.12
Checking db1 (database) at 192.0.2.21
Checking dev1 (web) at 203.0.113.5
```

The `< <(...)` part is process substitution: the loop reads the output of `jq` as if it were a file. For simple text you can also build the line in `jq` with string interpolation, for example `jq -r '.servers[] | "\(.name) \(.ip)"' servers.json`.

## Building JSON with jq -n

Sooner or later you need to send JSON, for example in the body of an API request. Building it by hand with `echo` breaks as soon as a value contains a quote:

**Incorrect:**

```bash
note='Added by "deploy" script'
echo "{\"note\": \"$note\"}" | jq .
```

```text
jq: parse error: Invalid numeric literal at line 1, column 27
```

Let `jq` do it instead. `-n` starts with no input, `--arg` passes a Bash value in as a string, and `--argjson` passes it as a JSON value, such as a number or `true`:

```bash
name="web3"
ip="192.0.2.13"
note='Added by "deploy" script'

jq -n --arg name "$name" --arg ip "$ip" --arg note "$note" --argjson cpus 4 \
    '{name: $name, ip: $ip, cpus: $cpus, note: $note}'
```

```text
{
  "name": "web3",
  "ip": "192.0.2.13",
  "cpus": 4,
  "note": "Added by \"deploy\" script"
}
```

`jq` escapes the quotes for you. The same `--arg` option works in normal filters, for example `jq --arg name "$name" '.servers[] | select(.name == $name)' servers.json`. This is safer than putting a Bash variable inside the filter text.

`jq` never changes a file in place. To update a file, write to a temporary file and then move it over the original.

## Using jq with curl and an API

`curl` and `jq` work well together. The GitHub API returns public information about a repository without an API key:

```bash
curl -s https://api.github.com/repos/bobbyiliev/introduction-to-bash-scripting | jq '{name: .full_name, stars: .stargazers_count, license: .license.spdx_id}'
```

```text
{
  "name": "bobbyiliev/introduction-to-bash-scripting",
  "stars": 6408,
  "license": "MIT"
}
```

Your numbers will be different, because the API returns live data. Without a key, GitHub allows 60 requests per hour from one IP address.

Here is a small script that puts it together. Save this as `repo-info.sh`:

```bash
#!/bin/bash
# Show basic information about a GitHub repository.
# Usage: ./repo-info.sh owner/repo

repo="${1:-bobbyiliev/introduction-to-bash-scripting}"

if ! data=$(curl -fsS "https://api.github.com/repos/${repo}"); then
    echo "Could not get information about ${repo}" >&2
    exit 1
fi

jq -r '"Name:     \(.full_name)",
       "Stars:    \(.stargazers_count)",
       "Forks:    \(.forks_count)",
       "License:  \(.license.spdx_id // "none")",
       "Language: \(.language // "unknown")",
       "Topics:   \(.topics | join(", "))"' <<< "$data"
```

The `-f` option makes `curl` fail with a non-zero exit code when the server returns an error such as 404, so the script stops instead of passing an error page to `jq`. `-sS` hides the progress bar but still shows errors.

```bash
chmod +x repo-info.sh
./repo-info.sh
```

```text
Name:     bobbyiliev/introduction-to-bash-scripting
Stars:    6408
Forks:    675
License:  MIT
Language: HTML
Topics:   100daysofcode, bash, bash-script, bash-scripting, devops, ebook, hacktoberfest, introduction-to-bash-scripting
```

With a repository that does not exist:

```bash
./repo-info.sh bobbyiliev/no-such-repo
```

```text
curl: (22) The requested URL returned error: 404
Could not get information about bobbyiliev/no-such-repo
```

## Summary

* `jq .` pretty prints JSON, and `-c` prints it on one line.
* `.key`, `.array[0]` and `.array[]` pick out values. Use `-r` to get plain text in scripts.
* `select(...)` filters elements, and `length` counts them.
* `jq -n --arg` builds valid JSON from Bash variables.

The [jq manual](https://jqlang.org/manual/) lists every filter. In the next chapter, you will use `curl` and `jq` to work with the Cloudflare API.
