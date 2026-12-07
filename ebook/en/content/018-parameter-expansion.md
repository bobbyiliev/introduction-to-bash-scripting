# Parameter Expansion

Parameter expansion is everything Bash can do inside `${...}`. The Bash Variables chapter showed the basics: defaults, length, removing a prefix or suffix, replacing text and slicing. This chapter covers the rest of what you need in real scripts: required settings, optional flags, paths, whole arrays and variables passed by name.

## Defaults, required values and alternatives

| Form | When `var` is unset or empty |
|------|------------------------------|
| `${var:-word}` | gives `word`, and `var` stays as it is |
| `${var:=word}` | gives `word` and also assigns it to `var` |
| `${var:?message}` | prints `message` and stops the script |
| `${var:+word}` | gives nothing (when `var` has a value, it gives `word`) |

With the colon, an empty variable counts the same as an unset one. Without it (`${var-word}`, `${var=word}` and so on), only an unset variable counts. Most scripts want the colon, because an empty setting is rarely useful:

```bash
empty=""
echo "[${name-unset}] [${empty-unset}] [${empty:-unset or empty}]"
echo "Log dir: ${LOG_DIR:=/var/log/myapp}"
echo "LOG_DIR is now $LOG_DIR"
```

```text
[unset] [] [unset or empty]
Log dir: /var/log/myapp
LOG_DIR is now /var/log/myapp
```

### Required settings with :?

`:?` stops the script with an error when a required value is missing. The `:` command does nothing, but Bash still expands its arguments, so it is a good place for the check. Save this as `deploy.sh`:

```bash
#!/bin/bash

: "${API_TOKEN:?API_TOKEN must be set}"
echo "Token is set"
```

```bash
bash deploy.sh; echo "exit: $?"
API_TOKEN=abc123 bash deploy.sh
```

```text
deploy.sh: line 3: API_TOKEN: API_TOKEN must be set
exit: 1
Token is set
```

### Optional flags with :+

`:+` gives a value only when the variable is set. Use it to add a command option only when a setting is on:

```bash
verbose=1
echo rsync -a ${verbose:+"--verbose"} src/ dst/
unset verbose
echo rsync -a ${verbose:+"--verbose"} src/ dst/
```

```text
rsync -a --verbose src/ dst/
rsync -a src/ dst/
```

Put the quotes inside the braces. With `"${verbose:+--verbose}"`, an unset `verbose` would pass an empty argument `""` instead of no argument at all.

## Removing the longest match

`#` and `%` remove the shortest match from the start or the end. Doubled, `##` and `%%` remove the longest match. With a `*` in the pattern, they replace `basename` and `dirname` and make extensions easy:

```bash
path="/var/backups/site/db-2026-12-07.sql.gz"
echo "${path##*/}"
echo "${path%/*}"
echo "${path%.*}"
echo "${path%%.*}"
```

```text
db-2026-12-07.sql.gz
/var/backups/site
/var/backups/site/db-2026-12-07.sql
/var/backups/site/db-2026-12-07
```

`${path##*/}` removes everything up to the last `/`, like `basename`, and `${path%/*}` removes the last `/` and what follows, like `dirname`. `${path%.*}` removes the last extension and `${path%%.*}` removes all of them. These run inside Bash, so they are much faster than starting `basename` for each of thousands of files. One difference: for a name without a `/`, such as `notes.txt`, `dirname` prints `.` but `${path%/*}` returns the name unchanged.

## Replacing at the start or the end

`${var/old/new}` replaces the first match anywhere. Add `#` to match only at the start, or `%` to match only at the end. A single `^` or `,` changes the case of the first letter only (Bash 4 or newer):

```bash
file="catalog.log"
echo "${file/log/txt} ${file/%log/txt} ${file/#cat/dog} ${file^}"
```

```text
catatxt.log catalog.txt dogalog.log Catalog.log
```

## Changing every element of an array

With `[@]`, Bash applies the operation to each element, so you can change a list of files without a loop:

```bash
files=("report.txt" "notes.txt" "todo list.txt")
echo "${files[@]%.txt}"
printf '%s\n' "${files[@]/#/backup/}"
```

```text
report notes todo list
backup/report.txt
backup/notes.txt
backup/todo list.txt
```

An empty pattern after `#` or `%` adds text to the start or the end of every element. Elements with spaces stay in one piece as long as you quote the expansion.

## Using a variable by name

`${!name}` reads the variable whose name is stored in `name`:

```bash
port_web=8080
port_db=5432
for service in web db; do
    var="port_$service"
    echo "$service uses port ${!var}"
done
```

```text
web uses port 8080
db uses port 5432
```

For lookups like this, an associative array (see the Bash Arrays chapter) is usually clearer. To write to a variable by name, use a nameref. `local -n` (or `declare -n`) makes a second name for another variable, and everything you do to the nameref happens to the real variable. This lets a function fill an array that the caller names, which `echo` and `$(...)` cannot do. Namerefs need Bash 4.3 or newer:

```bash
# Split $2 on commas into the array named in $1.
split_csv() {
    local -n out=$1
    IFS=, read -r -a out <<< "$2"
}

split_csv hosts "web1.example.com,web2.example.com,db1.example.com"
echo "Got ${#hosts[@]} hosts, the last is ${hosts[-1]}"
```

```text
Got 3 hosts, the last is db1.example.com
```

Pick a nameref name that callers are unlikely to use: `split_csv out "a,b"` makes Bash print `circular name reference` warnings.

## Formatting into a variable with printf -v

`printf -v name` stores the formatted text in a variable instead of printing it. It works like `name=$(printf ...)` without starting a subshell. `%(...)T` formats a date, and `-1` means now:

```bash
printf -v today '%(%F)T' -1
printf -v padded '%05d' 42
echo "$today $padded"
```

```text
2026-12-07 00042
```

## Safe quoting in logs with @Q

`${var@Q}` prints the value quoted the way you would type it in a shell. In log messages, this shows exactly where a value starts and ends, including spaces and hidden newlines. Other `@` operators, such as `${var@U}` and `${var@L}` (Bash 5.1), do the same as `^^` and `,,`. The [Shell Parameter Expansion](https://www.gnu.org/software/bash/manual/html_node/Shell-Parameter-Expansion.html) page of the Bash manual lists all operators.

```bash
file="my report (final).txt"
msg=$'line one\nline two'
echo "Deleting ${file@Q}"
echo "Message: ${msg@Q}"
```

```text
Deleting 'my report (final).txt'
Message: $'line one\nline two'
```

## Example: renaming files in bulk

This script makes file names lowercase, replaces spaces with dashes and changes `.jpeg` to `.jpg`. By default it only prints what it would do. With `--run` it renames the files, and it never overwrites a file. Save this as `tidy-names.sh`:

```bash
#!/bin/bash
# Tidy file names. Prints the plan, or renames with --run.

set -euo pipefail

dry_run=1
[[ ${1:-} == --run ]] && dry_run=0

for file in *; do
    [[ -f $file ]] || continue
    new="${file,,}"
    new="${new// /-}"
    new="${new/%.jpeg/.jpg}"
    [[ $new == "$file" ]] && continue
    if [[ -e $new ]]; then
        echo "Skipping ${file@Q}: ${new@Q} already exists" >&2
    elif (( dry_run )); then
        echo "Would rename ${file@Q} to ${new@Q}"
    else
        mv -n -- "$file" "$new"
        echo "Renamed ${file@Q} to ${new@Q}"
    fi
done
```

In a folder with `Beach Day.JPEG`, `IMG 001.jpeg`, `Notes.txt`, `notes.txt` and `cat.jpg`, a first run of `bash tidy-names.sh` prints this plan:

```text
Would rename 'Beach Day.JPEG' to 'beach-day.jpg'
Would rename 'IMG 001.jpeg' to 'img-001.jpg'
Skipping 'Notes.txt': 'notes.txt' already exists
```

When it looks right, run it again with `--run`. The `--` after `mv -n` makes sure that a file name starting with `-` is not read as an option.

With these forms, most string work in a script stays inside Bash, without `sed`, `basename` or extra subshells. In the next chapter, you will match strings against glob patterns and regular expressions.
