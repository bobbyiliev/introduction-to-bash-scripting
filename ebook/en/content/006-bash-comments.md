# Bash Comments

Comments are notes in your script for the people who read it, including you a few months from now. Bash ignores them when it runs the script.

## Single-line comments

A comment starts with `#` and goes to the end of the line. Save this as `greet.sh`:

```bash
#!/bin/bash

# Ask the user for their name
read -rp "What is your name? " name

echo "Hello, $name"
```

The first line, `#!/bin/bash`, also starts with `#`, but it is the shebang and has a special meaning. Every other line that starts with `#` is a comment.

## Inline comments

A comment can also start after a command on the same line. Put at least one space before the `#`:

```bash
#!/bin/bash

echo "Hello, Alex"  # This part of the line is a comment
echo "Room #4 is free"
echo file#1.txt
```

```text
Hello, Alex
Room #4 is free
file#1.txt
```

A `#` inside quotes, or in the middle of a word, does not start a comment. Bash prints it like any other character.

You can also put a `#` in front of a line of code to turn it off for a moment while you test something:

```bash
# rm -f /tmp/old-report.txt
echo "Cleanup skipped"
```

## Block comments

Bash has no special syntax for comments that span several lines. The usual way is to start each line with `#`:

```bash
# This script backs up the web root to /backup.
# It runs every night from cron.
# It keeps the last 7 backups and deletes older ones.
```

You may see a trick in other scripts that uses a here document as a block comment:

```bash
: <<'COMMENT'
Bash reads these lines
and ignores them.
COMMENT
```

The `:` command does nothing, and the text between the two `COMMENT` lines is passed to it as input. Use this with care: if you leave out the quotes around the first `COMMENT`, Bash still expands `$variables` and runs `$(commands)` inside the block. Editors and tools also do not always treat it as a comment. A `#` on each line is clearer, and most editors can add or remove it for many lines at once.

## What makes a good comment

The code already shows what it does. A good comment explains why it does it, or something the reader cannot see from the code.

A comment that repeats the code does not help:

```bash
# Set retries to 5
retries=5
```

A comment that explains the reason does:

```bash
# The API sometimes fails during deployments, so retry a few times
retries=5
```

Good places for comments are the top of the script (what it does and how to run it), unusual commands, and workarounds for a known problem.

In the next chapter you learn how to pass arguments to your scripts.
