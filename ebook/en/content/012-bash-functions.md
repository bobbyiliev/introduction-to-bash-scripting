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

You pass arguments to a function the same way you pass them to a script: after the name, separated by spaces. Inside the function, `$1`, `$2` and so on hold the arguments, `$#` holds their number, and `"$@"` (with the double quotes) is the list of all of them:

```bash
#!/bin/bash

greet() {
    echo "Hello, $1. You passed $# argument(s)."
}

backup_files() {
    for file in "$@"; do
        echo "Backing up $file"
    done
}

greet "Alex Doe"
greet Alex Doe
backup_files "notes.txt" "annual report.pdf"
```

```text
Hello, Alex Doe. You passed 1 argument(s).
Hello, Alex. You passed 2 argument(s).
Backing up notes.txt
Backing up annual report.pdf
```

As with scripts, quotes decide what one argument is. `"Alex Doe"` is one argument, while `Alex Doe` without quotes is two.

Inside a function, `$1` and `"$@"` are the arguments of the function, not of the script. If a function needs the script's arguments, pass them on when you call it. Many scripts put their main code in a function called `main` and call it on the last line. Save this as `main.sh` and run it with `bash main.sh one two`:

```bash
#!/bin/bash

main() {
    echo "The script got $# argument(s): $*"
}

main "$@"
```

```text
The script got 2 argument(s): one two
```

## Local variables

By default, every variable in Bash is global: a function can read and change any variable in the script, and a variable it creates stays after the function ends. This can cause bugs that are hard to find. This script should print three rows, each followed by a line:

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

Declare the variable with `local` inside the function. A local variable exists only while the function runs and does not change a variable with the same name outside. Add `local i` as the first line of `print_line`, and the script prints all three rows:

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

`return` ends the function and sets its exit status, a number from `0` to `255`. As with commands, `0` means success and anything else means failure. Without `return`, a function returns the exit status of its last command. That means you can use a function directly in an `if` statement:

```bash
#!/bin/bash

user_exists() {
    grep -q "^${1}:" /etc/passwd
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

`return` only accepts a number. It cannot return text, and numbers above `255` wrap around (`return 300` gives `44`).

To get a value such as a string or the result of a calculation, print it with `echo` or `printf` and capture the output with `$(...)`. You can use both at once: print the value, and return a non-zero status when something goes wrong. Send messages for the user to standard error with `>&2`, so that they do not end up in the captured value:

```bash
#!/bin/bash

add() {
    echo $(( $1 + $2 ))
}

# Print the extension of a file name, without the dot.
# Returns 1 if the file name has no extension.
get_extension() {
    local file=$1
    if [[ $file != *.* ]]; then
        echo "Warning: $file has no extension" >&2
        return 1
    fi
    echo "${file##*.}"
}

echo "2 + 3 = $(add 2 3)"

ext=$(get_extension "photo.jpg")
echo "Extension: $ext"

if ! ext=$(get_extension "Makefile"); then
    echo "Could not get the extension"
fi
```

```text
2 + 3 = 5
Extension: jpg
Warning: Makefile has no extension
Could not get the extension
```

The comment above `get_extension` is a good habit: say what a function does, what arguments it takes and what it prints or returns, so the next person who reads your script does not have to work it out.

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

The script also keeps running after the first error and prints wrong results. The next chapter, Writing Safer Scripts, shows how to make a script stop on errors, clean up after itself and handle options.
