# Debugging and Testing

When a script does not do what you expect, you need to see what Bash actually runs. This chapter shows how to trace a script line by line, check it for syntax errors, find common bugs with ShellCheck, and write small tests for it.

## Trace a script with `bash -x`

Save this as `greet.sh`:

```bash
#!/bin/bash

name="${1:-World}"
hour=$(date +%H)

if [[ "$hour" -lt 12 ]]; then
    greeting="Good morning"
else
    greeting="Hello"
fi

echo "$greeting, $name"
```

Run it with `bash -x`, and Bash prints each command before it runs it, with the variables already expanded:

```bash
bash -x greet.sh Alex
```

```text
+ name=Alex
++ date +%H
+ hour=12
+ [[ 12 -lt 12 ]]
+ greeting=Hello
+ echo 'Hello, Alex'
Hello, Alex
```

Lines that start with `+` are the trace. `++` means the command ran inside `$(...)`. Here you can see that `hour` is `12`, so the test `12 -lt 12` is false and the script says `Hello`.

## Trace only part of a script with `set -x`

In a long script, tracing everything is too much. Put `set -x` before the part you want to see and `set +x` after it.

Save this as `sizes.sh`:

```bash
#!/bin/bash

echo "Checking disk usage"

set -x
dir="/var/log"
size=$(du -sh "$dir" 2>/dev/null | cut -f1)
set +x

echo "$dir uses $size"
```

```text
Checking disk usage
+ dir=/var/log
++ du -sh /var/log
++ cut -f1
+ size=356K
+ set +x
/var/log uses 356K
```

The trace goes to stderr, so it does not mix with the normal output of the script.

## Add line numbers to the trace

The `+` at the start of each trace line comes from the `PS4` variable. Set it to show the file name and line number, and you know exactly where each command is:

```bash
PS4='+ ${BASH_SOURCE}:${LINENO}: ' bash -x greet.sh Alex
```

```text
+ greet.sh:3: name=Alex
++ greet.sh:4: date +%H
+ greet.sh:4: hour=12
+ greet.sh:6: [[ 12 -lt 12 ]]
+ greet.sh:9: greeting=Hello
+ greet.sh:12: echo 'Hello, Alex'
Hello, Alex
```

Use single quotes, so the variables expand for each line of the trace and not once when you set `PS4`. You can also put the `PS4=...` line at the top of a script, before `set -x`.

## Check the syntax with `bash -n`

`bash -n` reads the script and reports syntax errors without running any command. Save this as `broken.sh`. The `done` at the end of the loop is missing:

**Incorrect:**

```bash
#!/bin/bash

for file in *.log; do
    echo "Found $file"
```

```bash
bash -n broken.sh
```

```text
broken.sh: line 5: syntax error: unexpected end of file from `for' command on line 3
```

If the syntax is correct, `bash -n` prints nothing and returns `0`. It does not find mistakes in logic, such as a wrong variable name. For those, use ShellCheck.

## Find bugs with ShellCheck

[ShellCheck](https://www.shellcheck.net/) reads a script and warns you about common mistakes: missing quotes, wrong tests, commands that do not do what they seem to do. It is the most useful tool for anyone who writes Bash. Install it with your package manager:

```bash
sudo apt install shellcheck     # Ubuntu and Debian
sudo dnf install ShellCheck     # Fedora and RHEL
brew install shellcheck         # macOS
```

Save this as `clean_backups.sh`. It has a dangerous bug:

**Incorrect:**

```bash
#!/bin/bash

backup_dir=$1
rm -rf $backup_dir/*
```

```bash
shellcheck clean_backups.sh
```

```text
In clean_backups.sh line 4:
rm -rf $backup_dir/*
       ^-----------^ SC2115 (warning): Use "${var:?}" to ensure this never expands to /* .
       ^---------^ SC2086 (info): Double quote to prevent globbing and word splitting.

Did you mean:
rm -rf "$backup_dir"/*

For more information:
  https://www.shellcheck.net/wiki/SC2115 -- Use "${var:?}" to ensure this nev...
  https://www.shellcheck.net/wiki/SC2086 -- Double quote to prevent globbing ...
```

If you run this script without an argument, `$backup_dir` is empty and the command becomes `rm -rf /*`. ShellCheck finds both problems. Each warning has a code like `SC2086`, and the wiki page for each code explains the problem and the fix. Here is the fixed script. `${backup_dir:?}` stops the script with an error when the variable is empty:

```bash
#!/bin/bash

backup_dir="$1"
rm -rf "${backup_dir:?}"/*
```

```bash
bash clean_backups.sh
```

```text
clean_backups.sh: line 4: backup_dir: parameter null or not set
```

If you cannot install anything, paste your script into the editor on [shellcheck.net](https://www.shellcheck.net/). Most code editors also have a ShellCheck extension that shows the warnings while you type. The ShellCheck source code and documentation are on [GitHub](https://github.com/koalaman/shellcheck).

## Test scripts with Bats

For scripts that you change often, automated tests help you catch bugs before your users do. [Bats](https://github.com/bats-core/bats-core) (Bash Automated Testing System) lets you write tests in Bash. Install it with `sudo apt install bats` or `brew install bats-core`.

Save a small script as `hello.sh`:

```bash
#!/bin/bash

echo "Hello, ${1:-World}"
```

Then save the tests as `hello.bats`. The `run` command runs the script and stores its exit code in `$status` and its output in `$output`:

```bash
#!/usr/bin/env bats

@test "greets the world by default" {
    run bash hello.sh
    [ "$status" -eq 0 ]
    [ "$output" = "Hello, World" ]
}

@test "greets a name" {
    run bash hello.sh Alex
    [ "$output" = "Hello, Alex" ]
}
```

```bash
bats hello.bats
```

```text
1..2
ok 1 greets the world by default
ok 2 greets a name
```

Each `@test` block passes if all of its commands succeed. This is only a first look. The Testing and CI chapter in part 2 covers Bats in depth: testing single functions, temporary files, fake commands, and running the tests on every push with GitHub Actions.

## Summary

- `bash -x script.sh` traces every command, and `set -x` / `set +x` trace one part of a script.
- `PS4='+ ${BASH_SOURCE}:${LINENO}: '` adds the file name and line number to the trace.
- `bash -n script.sh` checks the syntax without running the script.
- Run `shellcheck` on every script you write, and fix what it reports.
- Use Bats when a script is important enough to need tests. Part 2 has a full chapter on it.

In the next chapter, you will turn your commands and scripts into custom commands that you can run from anywhere.
