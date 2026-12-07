# Writing Safer Scripts

By default, Bash keeps going when a command fails, and it treats a misspelled variable as an empty string. In a script, that can turn a small mistake into a deleted directory. This chapter shows the habits that make scripts stop early, clean up after themselves, and tell you what went wrong.

## Exit codes

Every command returns an exit code when it finishes. `0` means success, and any other number (1 to 255) means a failure. The special variable `$?` holds the exit code of the last command:

```bash
ls /nope
echo "Exit code: $?"
```

```text
ls: cannot access '/nope': No such file or directory
Exit code: 2
```

Your scripts should return a meaningful exit code too: `exit 0` for success and `exit 1` (or another non-zero number) for failure. Without an `exit`, a script returns the exit code of the last command it ran. Other scripts, `cron` and CI systems all use this code to decide whether your script worked.

```bash
config="/etc/myapp.conf"

if [[ ! -f "$config" ]]; then
    echo "Error: $config does not exist" >&2
    exit 1
fi
```

The `>&2` sends the error message to stderr, so it does not mix with the normal output.

## Stop on errors with `set -e`

Save this as `deploy.sh`. The directory does not exist, so `cd` fails, but Bash runs the next line anyway, in the wrong directory.

**Incorrect:**

```bash
#!/bin/bash

cd /var/www/myapp
echo "Deleting old files in $(pwd)"
```

```text
deploy.sh: line 3: cd: /var/www/myapp: No such file or directory
Deleting old files in /home/alex
```

If the second line were `rm -rf ./*`, it would delete the files in your home directory. Add `set -e` as the second line of the script, and Bash stops at the first command that fails, with that command's exit code:

```text
deploy.sh: line 4: cd: /var/www/myapp: No such file or directory
```

## Catch typos with `set -u`

Without `set -u`, a variable that was never set expands to an empty string. In this `clean.sh` script, `backup_dri` is a typo for `backup_dir`:

```bash
#!/bin/bash
set -u

backup_dir="/tmp/backups"
echo "Cleaning ${backup_dri}/"
```

Without `set -u` the script prints `Cleaning /`. With it, Bash stops with an error:

```text
clean.sh: line 5: backup_dri: unbound variable
```

If a variable is allowed to be empty, give it a default value, for example `"${1:-}"` or `"${name:-guest}"`.

## Catch failures in pipes with `set -o pipefail`

A pipeline returns the exit code of its last command. Here `grep` fails, but `sort` succeeds, so `set -e` sees a success and the script continues:

```bash
#!/bin/bash
set -e

grep "error" /var/log/missing.log | sort
echo "Exit code of the pipeline: $?"
```

```text
grep: /var/log/missing.log: No such file or directory
Exit code of the pipeline: 0
```

With `set -o pipefail`, the pipeline fails if any command in it fails, and the script stops after the `grep` error. You can turn on all three options in one line, right after the shebang. I recommend this line for most scripts:

```bash
#!/bin/bash
set -euo pipefail
```

The [Bash manual](https://www.gnu.org/software/bash/manual/html_node/The-Set-Builtin.html) lists all options of `set`.

## Things `set -e` does not catch

`set -e` has a few surprises:

- It does not stop the script when the failing command is a test: in an `if` or `while` condition, or before `||` or `&&`. That is on purpose, because your code already handles the result.
- `(( count++ ))` returns 1 when the value is 0, so it stops the script. Use `count=$((count + 1))` instead.
- A failure inside `$(...)` is lost when you assign it with `local` on the same line, because you get the exit code of `local`, which always succeeds:

**Incorrect:**

```bash
get_version() {
    local version=$(cat /etc/app-version)
    echo "$version"
}
```

Write `local version` on one line and `version=$(cat /etc/app-version)` on the next. Now `set -e` stops the script when `cat` fails.

To let a command fail on purpose, add `|| true`. For example, `grep -c` returns 1 when it finds no matches. Here, a log file without errors is good news, not a failure:

```bash
errors=$(grep -c "ERROR" app.log || true)
echo "Errors found: $errors"
```

```text
Errors found: 0
```

## Clean up with `trap` and `mktemp`

Create temporary files with `mktemp`, which picks a unique name in `/tmp`, so two runs never share a file. `mktemp -d` creates a directory. To remove them again, even when the script fails half way, use `trap`. The `EXIT` trap runs whenever the script ends, for any reason.

Save this as `cleanup.sh`:

```bash
#!/bin/bash
set -euo pipefail

tmp_file=$(mktemp)
work_dir=$(mktemp -d)

cleanup() {
    rm -rf "$tmp_file" "$work_dir"
    echo "Removed $tmp_file and $work_dir"
}
trap cleanup EXIT

echo "Working in $work_dir"
ls /etc/missing-config
echo "This line does not run"
```

```text
Working in /tmp/tmp.1zJuCbx1Ax
ls: cannot access '/etc/missing-config': No such file or directory
Removed /tmp/tmp.Ue5WxUIE6H and /tmp/tmp.1zJuCbx1Ax
```

`ls` failed and `set -e` stopped the script, but the cleanup still ran. In Bash, the `EXIT` trap also runs when the script is stopped with `Ctrl+C` (the `INT` signal) or `kill` (the `TERM` signal). Nothing runs on `kill -9`. To do something extra on `Ctrl+C`, add a second trap, for example `trap 'echo "Interrupted" >&2; exit 130' INT`.

## Options with `getopts`

`getopts` is built into Bash and reads short options like `-v` and `-o file`. In the option string `":vo:h"`, a colon after a letter means that option takes a value, which you get in `$OPTARG`. The colon at the start lets you print your own error messages. `usage` is a function that prints help and exits (see the template below):

```bash
while getopts ":vo:h" opt; do
    case "$opt" in
        v) verbose=true ;;
        o) output="$OPTARG" ;;
        :) echo "Option -$OPTARG needs a value" >&2; usage ;;
        *) usage ;;
    esac
done
shift $((OPTIND - 1))
```

After the loop, `shift $((OPTIND - 1))` removes the options, so `$1` is the first argument that is left. The template at the end of this chapter shows the loop in a full script.

`getopts` does not support long options like `--verbose`. For those, write your own loop over the arguments with `while [[ $# -gt 0 ]]` and a `case` on `"$1"`, and `shift` after each option.

## Logging and timing

A small `log` function adds a timestamp to each message and writes it to stderr, so it does not mix with the script's real output. To measure time, Bash has a `SECONDS` variable that counts the seconds since the script started. To time one step, save `date +%s` (the current time in seconds) before the step and subtract it after.

Save this as `timing.sh`:

```bash
#!/bin/bash
set -euo pipefail

log() {
    printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >&2
}

log "Starting backup"

step_start=$(date +%s)
sleep 2
log "Copied files in $(( $(date +%s) - step_start )) seconds"

sleep 1
log "Done in ${SECONDS} seconds"
```

```text
2026-12-07 12:14:14 Starting backup
2026-12-07 12:14:16 Copied files in 2 seconds
2026-12-07 12:14:17 Done in 3 seconds
```

In bigger setups, you can send the same log lines and timings to a central log system or a tracing tool, to see which step of which script is slow or failing.

## A script template

This `backup.sh` script puts the ideas of this chapter together. Use it as a starting point for your own scripts. It passes ShellCheck, which you will meet in the next chapter.

```bash
#!/bin/bash
#
# backup.sh: create a compressed archive of a directory.

set -euo pipefail

tar_options="-czf"
output="backup.tar.gz"

usage() {
    echo "Usage: ${0##*/} [-v] [-o file] directory" >&2
    exit 1
}

log() {
    printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >&2
}

while getopts ":vo:h" opt; do
    case "$opt" in
        v) tar_options="-czvf" ;;
        o) output="$OPTARG" ;;
        :) log "Option -$OPTARG needs a value"; usage ;;
        *) usage ;;
    esac
done
shift $((OPTIND - 1))

if [[ $# -ne 1 ]]; then
    usage
fi
source_dir="$1"

if [[ ! -d "$source_dir" ]]; then
    log "Error: $source_dir is not a directory"
    exit 1
fi

# Build the archive in a temporary directory, so a failed run
# never leaves a half-written file behind.
work_dir=$(mktemp -d)
trap 'rm -rf "$work_dir"' EXIT

log "Archiving $source_dir"
tar "$tar_options" "$work_dir/archive.tar.gz" "$source_dir"
mv "$work_dir/archive.tar.gz" "$output"
log "Created $output in ${SECONDS} seconds"
```

```bash
./backup.sh -v -o notes.tar.gz notes
./backup.sh photos
./backup.sh -o
```

```text
2026-12-07 12:23:53 Archiving notes
notes/
notes/ideas.txt
notes/todo.txt
2026-12-07 12:23:53 Created notes.tar.gz in 0 seconds
2026-12-07 12:23:53 Error: photos is not a directory
2026-12-07 12:23:53 Option -o needs a value
Usage: backup.sh [-v] [-o file] directory
```

In the next chapter, you will see how to find bugs in your scripts with `bash -x` and ShellCheck.
