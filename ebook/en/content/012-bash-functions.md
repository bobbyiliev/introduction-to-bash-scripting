# Bash Functions

A function is a group of commands with a name. You write the commands once and then run them as often as you need by calling the name. Functions make longer scripts shorter, easier to read and easier to change.

## Defining and calling a function

Write the name, a pair of parentheses and the commands in curly braces. To call the function, write its name like any other command, without parentheses. Save this as `hello.sh`:

```bash
#!/bin/bash

hello() {
    echo "Hello, World"
}

hello
hello
```

```text
Hello, World
Hello, World
```

Bash reads a script from top to bottom, so you must define a function before you call it. This script, saved as `early.sh`, calls the function too early:

**Incorrect:**

```bash
#!/bin/bash

greet

greet() {
    echo "Hello"
}
```

```text
early.sh: line 3: greet: command not found
```

You may also see functions written with the `function` keyword, as in `function hello { ... }`. This works in Bash but not in other shells such as `sh`. This book uses the `hello() { ... }` form.

## Function arguments

You pass arguments to a function the same way you pass them to a script: after the name, separated by spaces. Inside the function, `$1`, `$2` and so on hold the arguments, and `$#` holds their number:

```bash
#!/bin/bash

greet() {
    echo "Hello, $1. You passed $# argument(s)."
}

greet "Alex Doe"
greet Alex Doe
```

```text
Hello, Alex Doe. You passed 1 argument(s).
Hello, Alex. You passed 2 argument(s).
```

As with scripts, quotes decide what one argument is. `"Alex Doe"` is one argument, while `Alex Doe` without quotes is two.

To loop over all arguments, use `"$@"` with double quotes:

```bash
#!/bin/bash

backup_files() {
    for file in "$@"; do
        echo "Backing up $file"
    done
}

backup_files "notes.txt" "annual report.pdf"
```

```text
Backing up notes.txt
Backing up annual report.pdf
```

Inside a function, `$1` and `"$@"` are the arguments of the function, not of the script. If a function needs the script's arguments, pass them on when you call it. Many scripts put their main code in a function called `main` and call it on the last line:

```bash
#!/bin/bash

main() {
    echo "The script got $# argument(s): $*"
}

main "$@"
```

```bash
bash main.sh one two
```

```text
The script got 2 argument(s): one two
```

## Local variables

By default, every variable in Bash is global: a function can read and change any variable in the script, and a variable it creates stays after the function ends. This can cause bugs that are hard to find.

This script should print three rows, each followed by a line:

**Incorrect:**

```bash
#!/bin/bash

print_line() {
    for (( i = 0; i < 10; i++ )); do
        printf '-'
    done
    printf '\n'
}

for (( i = 1; i <= 3; i++ )); do
    echo "Row $i"
    print_line
done
```

```text
Row 1
----------
```

It prints only one row. The main loop and the function both use a variable called `i`. After the first call, the function has set `i` to `10`, so the main loop stops.

Declare the variable with `local` inside the function. A local variable exists only while the function runs and does not change a variable with the same name outside:

```bash
#!/bin/bash

print_line() {
    local i
    for (( i = 0; i < 10; i++ )); do
        printf '-'
    done
    printf '\n'
}

for (( i = 1; i <= 3; i++ )); do
    echo "Row $i"
    print_line
done
```

```text
Row 1
----------
Row 2
----------
Row 3
----------
```

Make it a habit to declare every variable in a function with `local`, for example `local name=$1`.

## Returning values

A Bash function can send back two kinds of results: an exit status and output.

### Exit status with return

`return` ends the function and sets its exit status, a number from `0` to `255`. As with commands, `0` means success and anything else means failure. That means you can use the function directly in an `if` statement:

```bash
#!/bin/bash

user_exists() {
    local user=$1
    if grep -q "^${user}:" /etc/passwd; then
        return 0
    fi
    return 1
}

for user in alex sam; do
    if user_exists "$user"; then
        echo "$user exists"
    else
        echo "$user does not exist"
    fi
done
```

```text
alex exists
sam does not exist
```

Without `return`, a function returns the exit status of its last command. This shorter version works the same way:

```bash
user_exists() {
    grep -q "^${1}:" /etc/passwd
}
```

`return` only accepts a number. It cannot return text, and numbers above `255` wrap around (`return 300` gives `44`).

### Output with echo or printf

To get a value such as a string or a result of a calculation, print it with `echo` or `printf` and capture the output with `$(...)`:

```bash
#!/bin/bash

add() {
    local a=$1
    local b=$2
    echo $(( a + b ))
}

result=$(add 2 3)
echo "2 + 3 = $result"
```

```text
2 + 3 = 5
```

You can use both at once: print the value, and return a non-zero status when something goes wrong. Send messages for the user to standard error with `>&2`, so that they do not end up in the captured value:

```bash
#!/bin/bash

get_extension() {
    local file=$1
    if [[ $file != *.* ]]; then
        echo "Warning: $file has no extension" >&2
        return 1
    fi
    echo "${file##*.}"
}

ext=$(get_extension "photo.jpg")
echo "Extension: $ext"

if ! ext=$(get_extension "Makefile"); then
    echo "Could not get the extension"
fi
```

```text
Extension: jpg
Warning: Makefile has no extension
Could not get the extension
```

The exit codes of a whole script are covered in the next chapter, Writing Safer Scripts.

## Documenting functions

A short comment above a function helps the next person who reads your script. Say what the function does, what arguments it takes and what it prints or returns:

```bash
# Print the extension of a file name.
# Arguments:
#   $1: the file name
# Outputs:
#   the extension, without the dot
# Returns:
#   0 on success, 1 if the file name has no extension
get_extension() {
    local file=$1
    [[ $file == *.* ]] || return 1
    echo "${file##*.}"
}
```

## A function library with source

When several scripts need the same functions, put the functions in their own file and load that file with `source`. `source` runs the file in the current shell, so its functions become available in your script. A single dot (`.`) is another name for `source`.

Save the functions as `utils.sh`. This file only defines functions and is not meant to be run on its own:

```bash
#!/bin/bash
# utils.sh: helper functions. Load this file with source, do not run it.

is_number() {
    [[ $1 =~ ^[0-9]+$ ]]
}

to_lower() {
    echo "${1,,}"
}
```

`${1,,}` changes the text to lowercase and needs Bash 4 or newer.

Then save this as `report.sh` in the same folder:

```bash
#!/bin/bash

source "$(dirname "$0")/utils.sh"

for value in 42 abc; do
    if is_number "$value"; then
        echo "$value is a number"
    else
        echo "$value is not a number"
    fi
done

to_lower "WEB1.EXAMPLE.COM"
```

```text
42 is a number
abc is not a number
web1.example.com
```

`$(dirname "$0")` is the folder that contains the script. With a plain `source utils.sh`, Bash looks for `utils.sh` in your current folder, so the script fails when you run it from somewhere else:

```text
/home/alex/project/report.sh: line 3: utils.sh: No such file or directory
/home/alex/project/report.sh: line 6: is_number: command not found
42 is not a number
/home/alex/project/report.sh: line 6: is_number: command not found
abc is not a number
/home/alex/project/report.sh: line 13: to_lower: command not found
```

The script also keeps running after the first error and prints wrong results. The next chapter shows how to make a script stop at the first error.

## Summary

- Define a function with `name() { ... }` before you call it, and call it by its name without parentheses.
- Inside a function, `$1`, `$2` and `"$@"` are the function's arguments.
- Declare the variables in a function with `local`.
- Use `return` for success or failure, and `echo` or `printf` with `$(...)` to return a value.
- Put shared functions in a file and load it with `source`.

In the next chapter, you will learn how to make your scripts stop on errors, clean up after themselves and handle options.
