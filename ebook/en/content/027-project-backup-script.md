# Project: A Backup Script

This project puts part 2 together in one script that you can run every night on a real server. `backup.sh` archives a directory, compresses it, writes a checksum, and keeps only the newest N archives.

## How the script is built

**Step 1: the skeleton.** Start from the template in the Writing Safer Scripts chapter: `set -euo pipefail`, a `log` function, `getopts` and `usage`. Add a `die` function that logs an error and exits with a code, so each check fits on one line, such as `flock -n 9 || die 3 "..."`. The exit codes are 0 for success, 1 when the backup failed, 2 for a usage error and 3 when another backup is running, so cron and monitoring can tell them apart. `log` also sends each line to the system log with `logger` when a syslog socket exists (the Automating Tasks chapter).

**Step 2: settings.** Options are `-s` source, `-d` destination, `-k` how many archives to keep, `-c` config file and `-n` dry run. `load_config` reads `key=value` lines with `while IFS='=' read -r` instead of `source`, so a config file cannot run commands. `${source_dir:-$value}` (the Parameter Expansion chapter) keeps the value from the command line when there is one, and `keep` is checked with a regular expression (the Pattern Matching and Regular Expressions chapter).

**Step 3: the lock.** `exec 9>` opens the lock file on file descriptor 9 for the rest of the script (the File Descriptors and Process Substitution chapter). `flock -n 9` gives up at once if another copy holds it (the Automating Tasks chapter).

**Step 4: the archive.** `tar` writes to a pipe, and `zstd` (or `gzip` when zstd is not installed) writes to a `mktemp` file in the destination. The compressor is an array, so both are called the same way. Only a complete archive gets its final name, `name-YYYYMMDD-HHMMSS.tar.zst`, and the `EXIT` trap deletes the temporary file if the script fails or is stopped with `Ctrl+C` or `kill` (the Subshells, Jobs and Signals chapter). `sha256sum` then writes a checksum file next to it.

**Step 5: rotation.** Do not parse `ls` output to find old files. A glob, `"$dest_dir/$name"-????????-??????.tar.@(zst|gz)`, puts the archives in an array, sorted by name, and the timestamp in the name makes that oldest first. `@(zst|gz)` is an extended glob, so the script turns on `extglob`, and `nullglob` makes the array empty when nothing matches. The array keeps names with spaces intact, and the pattern matches only this source name followed by a timestamp, so other files in the destination are safe. Everything except the last `keep` entries is deleted. In a dry run (`dry_run=1`), the files are only listed, and the count includes the archive that a real run would have created.

## The full script

Save this as `backup.sh` and make it executable with `chmod +x backup.sh`:

```bash
#!/bin/bash
#
# backup.sh: archive a directory and keep the newest N archives.
# Exit codes: 0 success, 1 backup failed, 2 usage error, 3 already running.

set -euo pipefail
shopt -s nullglob extglob

source_dir="" dest_dir="" keep="" dry_run=0 tmp_file=""
config="${XDG_CONFIG_HOME:-$HOME/.config}/backup.conf" config_required=false

log() {
    printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >&2
    if [[ -S /dev/log ]] && command -v logger > /dev/null; then
        logger -t backup -- "$*"
    fi
}

die() {
    log "Error: $2"
    exit "$1"
}

usage() {
    echo "Usage: ${0##*/} [-n] [-c config] [-k keep] -s source -d destination" >&2
    exit 2
}

# Read key=value lines. Options from the command line win.
load_config() {
    local key value
    while IFS='=' read -r key value; do
        case "$key" in
            source) source_dir="${source_dir:-$value}" ;;
            dest) dest_dir="${dest_dir:-$value}" ;;
            keep) keep="${keep:-$value}" ;;
            '' | '#'*) ;;
            *) die 2 "unknown setting '$key' in $config" ;;
        esac
    done < "$config"
}

create_archive() {
    tmp_file=$(mktemp "$dest_dir/.partial.XXXXXX")
    if ! tar -C "$parent" -cf - "$name" | "${compress[@]}" > "$tmp_file"; then
        die 1 "could not archive $source_dir"
    fi
    mv -- "$tmp_file" "$dest_dir/$archive"
    tmp_file=""
    (cd "$dest_dir" && sha256sum -- "$archive" > "$archive.sha256")
    log "Created $archive ($(du -h "$dest_dir/$archive" | cut -f1))"
}

# Keep the newest $keep archives. The glob sorts them oldest first.
rotate() {
    local archives=("$dest_dir/$name"-????????-??????.tar.@(zst|gz)) file
    # A dry run also counts the archive it would have created.
    local count=$((${#archives[@]} + dry_run - keep))
    ((count > 0)) || return 0
    for file in "${archives[@]:0:count}"; do
        if ((dry_run)); then
            log "Would delete ${file##*/}"
        else
            rm -f -- "$file" "$file.sha256"
            log "Deleted ${file##*/}"
        fi
    done
}

while getopts ":s:d:k:c:n" opt; do
    case "$opt" in
        s) source_dir="$OPTARG" ;;
        d) dest_dir="$OPTARG" ;;
        k) keep="$OPTARG" ;;
        c) config="$OPTARG" config_required=true ;;
        n) dry_run=1 ;;
        *) usage ;;
    esac
done

if [[ -r "$config" ]]; then
    load_config
elif [[ "$config_required" == true ]]; then
    die 2 "cannot read $config"
fi
keep="${keep:-7}"

[[ -n "$source_dir" && -n "$dest_dir" ]] || usage
[[ -d "$source_dir" && -d "$dest_dir" ]] || die 2 "$source_dir and $dest_dir must be directories"
[[ "$keep" =~ ^[1-9][0-9]*$ ]] || die 2 "keep must be a number above 0, got '$keep'"

exec 9> "$dest_dir/.backup.lock"
flock -n 9 || die 3 "another backup is running"
trap '[[ -z "$tmp_file" ]] || rm -f -- "$tmp_file"' EXIT

source_dir=$(cd "$source_dir" && pwd)
parent=$(dirname "$source_dir")
name="${source_dir##*/}"

compress=(gzip) ext="gz"
if command -v zstd > /dev/null; then
    compress=(zstd -q -T0) ext="zst"
fi
archive="$name-$(date +%Y%m%d-%H%M%S).tar.$ext"

log "Backing up $source_dir to $dest_dir, keeping $keep"
if ((dry_run)); then
    log "Would create $archive"
else
    create_archive
fi
rotate
log "Done in ${SECONDS}s"
```

It needs GNU `tar`, `sha256sum` and `flock`, which every Linux system has. The Portable and Fast Scripts chapter explains what is different on macOS.

## Running it

The first three runs create three archives. The fourth run creates one more and deletes the oldest:

```bash
./backup.sh -s "project files" -d backups -k 3
```

```text
2026-12-07 14:38:11 Backing up /home/alex/project files to backups, keeping 3
2026-12-07 14:38:11 Created project files-20261207-143811.tar.zst (4.0K)
2026-12-07 14:38:11 Deleted project files-20261207-143808.tar.zst
2026-12-07 14:38:11 Done in 0s
```

`sha256sum -c` checks an archive against its checksum file, for example after you copy it to another server. Next, a dry run shows what would happen and changes nothing. Then the `flock` command holds the lock in the background, the way a running backup does, and a second backup gives up with exit code 3:

```bash
./backup.sh -n -s "project files" -d backups -k 2
flock backups/.backup.lock sleep 5 &
./backup.sh -s "project files" -d backups
echo "Exit code: $?"
```

```text
2026-12-07 14:38:12 Backing up /home/alex/project files to backups, keeping 2
2026-12-07 14:38:12 Would create project files-20261207-143812.tar.zst
2026-12-07 14:38:12 Would delete project files-20261207-143809.tar.zst
2026-12-07 14:38:12 Would delete project files-20261207-143810.tar.zst
2026-12-07 14:38:12 Done in 0s
2026-12-07 14:38:12 Error: another backup is running
Exit code: 3
```

For a nightly cron job, put the settings in `~/.config/backup.conf` and run `./backup.sh` with no options. Options on the command line still win over the file.

```ini
source=/home/alex/project files
dest=/home/alex/backups
keep=3
```

## Testing it

Save the tests as `backup.bats` next to the script. Each test gets fresh directories in `$BATS_TEST_TMPDIR`, and `XDG_CONFIG_HOME` points there too, so your own config file does not change the results:

```bash
#!/usr/bin/env bats

setup() {
    script="$BATS_TEST_DIRNAME/backup.sh"
    src="$BATS_TEST_TMPDIR/my files"
    dest="$BATS_TEST_TMPDIR/backups"
    mkdir -p "$src" "$dest"
    echo "hello" > "$src/notes.txt"
    export XDG_CONFIG_HOME="$BATS_TEST_TMPDIR"
}

@test "creates an archive with a valid checksum" {
    run "$script" -s "$src" -d "$dest"
    [ "$status" -eq 0 ]
    cd "$dest"
    sha256sum -c -- *.sha256
}

@test "keeps only the newest archives" {
    for day in 01 02 03 04; do
        touch "$dest/my files-202612${day}-120000.tar.zst"
    done
    touch "$dest/other-20261201-120000.tar.zst"
    run "$script" -s "$src" -d "$dest" -k 2
    [ "$status" -eq 0 ]
    [ ! -e "$dest/my files-20261203-120000.tar.zst" ]
    [ -e "$dest/my files-20261204-120000.tar.zst" ]
    [ -e "$dest/other-20261201-120000.tar.zst" ]
}

@test "exits with 3 while another backup holds the lock" {
    run flock "$dest/.backup.lock" "$script" -s "$src" -d "$dest"
    [ "$status" -eq 3 ]
}
```

Run them with `bats backup.bats`:

```text
1..3
ok 1 creates an archive with a valid checksum
ok 2 keeps only the newest archives
ok 3 exits with 3 while another backup holds the lock
```

`shellcheck backup.sh backup.bats` and `shfmt -i 4 -ci -sr -d backup.sh backup.bats` print nothing, so the GitHub Actions workflow from the Testing and CI chapter passes for this project too.

Copy the archives to another machine or to object storage as well: a backup on the same disk does not help when that disk fails.
