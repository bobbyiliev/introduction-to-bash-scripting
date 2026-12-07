# Bash Arguments

Arguments are values you pass to a script when you run it, like `./backup.sh /var/www`. They let one script work with different files, names or settings without changing its code.

## Positional arguments

Write the arguments after the script name, separated by spaces. Inside the script, `$1` is the first argument, `$2` the second, and so on. `$0` is the name of the script as you called it, and `$#` is the number of arguments.

Save this as `args.sh`:

```bash
#!/bin/bash

echo "Script name: $0"
echo "First argument: $1"
echo "Second argument: $2"
echo "Third argument: $3"
echo "Number of arguments: $#"
```

Make it executable and run it with three arguments:

```bash
chmod +x args.sh
./args.sh dog cat bird
```

```text
Script name: ./args.sh
First argument: dog
Second argument: cat
Third argument: bird
Number of arguments: 3
```

To pass an argument that contains spaces, put it in quotes:

```bash
./args.sh "New York" Paris
```

```text
Script name: ./args.sh
First argument: New York
Second argument: Paris
Third argument: 
Number of arguments: 2
```

An argument that you did not pass, like `$3` here, is empty.

## Arguments after the ninth

`$1` to `$9` work without braces. From the tenth argument on, you need curly braces: `${10}`, `${11}` and so on. Without them, Bash reads `$10` as `$1` followed by a `0`. This script shows the incorrect and the correct form. Save it as `tenth.sh`:

```bash
#!/bin/bash

echo "With \$10:   $10"
echo "With \${10}: ${10}"
```

```bash
./tenth.sh a b c d e f g h i j
```

```text
With $10:   a0
With ${10}: j
```

## All arguments: "$@" and $*

`"$@"` gives you all arguments, each one as a separate word, exactly as they were passed. `$*` also gives you all arguments, but the result depends on quotes:

* Without quotes, `$*` splits every argument again at spaces.
* With quotes, `"$*"` joins all arguments into one string.

This script prints each word it gets in square brackets, and shows the incorrect forms next to the correct one. Save it as `show-args.sh`:

```bash
#!/bin/bash

echo 'Using "$@":'
printf '  [%s]\n' "$@"

echo 'Using $*:'
printf '  [%s]\n' $*

echo 'Using "$*":'
printf '  [%s]\n' "$*"
```

Run it with one argument that contains a space:

```bash
./show-args.sh "my file.txt" notes.txt
```

```text
Using "$@":
  [my file.txt]
  [notes.txt]
Using $*:
  [my]
  [file.txt]
  [notes.txt]
Using "$*":
  [my file.txt notes.txt]
```

Only `"$@"` keeps `my file.txt` as one argument. Use `"$@"` whenever you pass the arguments on to another command or loop over them. `"$*"` is fine when you want one string for a message, like `echo "You passed: $*"`.

## Shifting arguments with shift

`shift` removes the first argument and moves the others one place down: `$2` becomes `$1`, `$3` becomes `$2`, and `$#` gets smaller by one. This is useful when the first argument has a special meaning, like an action, and the rest is a list.

Save this as `files.sh`:

```bash
#!/bin/bash

action="$1"
shift

echo "Action: $action"
for file in "$@"; do
    echo "File: $file"
done
```

```bash
./files.sh backup notes.txt "my file.txt"
```

```text
Action: backup
File: notes.txt
File: my file.txt
```

## Checking the number of arguments

A script that needs arguments should check that it got them. If not, it should print a usage message and stop. Send the message to standard error with `>&2`, so it does not mix with normal output, and exit with a non-zero code to show that something went wrong.

Save this as `copy.sh`:

```bash
#!/bin/bash

if [[ $# -ne 2 ]]; then
    echo "Usage: $(basename "$0") SOURCE DESTINATION" >&2
    exit 1
fi

cp -- "$1" "$2"
echo "Copied $1 to $2"
```

Run it without arguments, then check the exit code with `$?`:

```bash
./copy.sh
echo "$?"
```

```text
Usage: copy.sh SOURCE DESTINATION
1
```

With two arguments, it does its job:

```bash
./copy.sh notes.txt notes.bak
```

```text
Copied notes.txt to notes.bak
```

`basename "$0"` removes the directory part, so the message shows `copy.sh` and not `./copy.sh` or `/usr/local/bin/copy.sh`. The `--` tells `cp` that no options follow, so a file name that starts with `-` is not read as an option.

Options like `-v` or `-o file` need more work than positional arguments. The "Writing Safer Scripts" chapter shows how to handle them with `getopts`.

## Summary

* `$1`, `$2` and so on are the arguments, `${10}` and up need braces, `$0` is the script name and `$#` is the number of arguments.
* Use `"$@"` to pass on or loop over all arguments.
* `shift` drops the first argument.
* Check `$#`, print a usage message to standard error with `>&2` and `exit 1` when the arguments are wrong.

In the next chapter you learn how to send the output of your scripts to files and other commands with redirection.
