# Bash Variables

A variable stores a value under a name, so you can use it later in your script. Bash has no data types: a variable holds a string, and Bash treats it as a number only when you do arithmetic with it.

## Assigning and reading variables

To assign a value, write the name, an `=` sign and the value:

```bash
name="Alex"
```

There must be no spaces around the `=` sign.

**Incorrect:**

```bash
name = "Alex"
```

With spaces, Bash thinks `name` is a command and `=` and `Alex` are its arguments:

```text
bash: name: command not found
```

Variable names can contain letters, numbers and underscores, and cannot start with a number. They are case sensitive, so `name` and `NAME` are two different variables. A common convention is lowercase names for your own variables and uppercase names for environment variables, which you learn about below.

To read a variable, put a `$` in front of its name:

```bash
echo "$name"
```

```text
Alex
```

Here is a short script that uses two variables. Save it as `welcome.sh`:

```bash
#!/bin/bash

name="Alex"
greeting="Welcome to the team"

echo "Hi, $name. $greeting."
```

```text
Hi, Alex. Welcome to the team.
```

## Quoting variables

Always put double quotes around variable references: `"$name"`, not `$name`. This is one of the most important habits in Bash.

Without quotes, Bash splits the value into separate words at every space, and it expands wildcards such as `*` and `?` into matching file names. This example shows the problem. Save it as `quotes.sh` and run it in an empty directory:

```bash
#!/bin/bash

filename="my file.txt"

touch $filename    # Wrong: creates two files, "my" and "file.txt"
touch "$filename"  # Right: creates one file, "my file.txt"

ls -1
```

```text
file.txt
my
my file.txt
```

The unquoted `touch $filename` created two files, `my` and `file.txt`. The quoted version created the one file you wanted. The same mistake in an `rm` command can delete the wrong files.

Double quotes keep the value together but still expand variables. Single quotes keep everything exactly as written, so variables are not expanded:

```bash
name="Alex"
echo "Hello, $name"
echo 'Hello, $name'
```

```text
Hello, Alex
Hello, $name
```

>{notice} **Rule of thumb:** Always use double quotes around variables. Inside `[[ ]]` tests Bash does not split words, but quoting there is still a good habit.

## When to use curly braces

You can also write a variable name inside curly braces: `${name}`. You need the braces when the name is followed by characters that could be part of a name:

```bash
greeting="Hello"

echo "$greetings world"
echo "${greeting}s world"
```

```text
 world
Hellos world
```

In the first line, Bash looks for a variable called `greetings`, which does not exist, so it prints an empty string. The braces in the second line tell Bash where the name ends.

Braces are also required for arrays (`${array[0]}`), for default values (`${name:-default}`) and for the string operations later in this chapter. For a variable that stands alone, like `"$name"`, the braces are optional. This book uses them only where they are needed.

## Command substitution

You can store the output of a command in a variable with `$(...)`. Bash runs the command and puts its output in place of the `$(...)`:

```bash
today=$(date +%F)
file_count=$(ls /etc | wc -l)

echo "Today is $today"
echo "There are $file_count entries in /etc"
```

```text
Today is 2026-12-07
There are 93 entries in /etc
```

You may see the older form with backticks, `` `date` ``, in old scripts. Use `$(...)` in new code: it is easier to read and you can nest it.

## Arithmetic

Bash does integer math inside `$(( ))`. You do not need a `$` in front of variable names inside it:

```bash
count=5
count=$((count + 1))
echo "$count"
echo "$(( 7 * 6 ))"
echo "$(( 7 / 2 ))"
```

```text
6
42
3
```

Note that `7 / 2` gives `3`: Bash drops the decimal part. You learn more about arithmetic and comparing numbers in later chapters.

## Shell variables and environment variables

A variable you create in a script or in your terminal is a shell variable. Only the current shell can see it. Programs and scripts that the shell starts do not get it.

An environment variable is passed on to every program the shell starts. You turn a shell variable into an environment variable with `export`:

```bash
city="Sofia"
bash -c 'echo "Child shell sees: [$city]"'

export city
bash -c 'echo "Child shell sees: [$city]"'
```

```text
Child shell sees: []
Child shell sees: [Sofia]
```

`bash -c` starts a new Bash process, a child of the current shell. Before `export`, the child does not see `city`. After `export`, it does.

You can also set an environment variable for one command only, by writing it before the command:

```bash
city="Plovdiv" bash -c 'echo "Child shell sees: [$city]"'
echo "Current shell sees: [$city]"
```

```text
Child shell sees: [Plovdiv]
Current shell sees: []
```

Run `env` to list all environment variables in your current shell.

## Built-in variables

Bash and the system set some variables for you. Here are a few that you will use often. Save this as `info.sh`:

```bash
#!/bin/bash

echo "Home directory: $HOME"
echo "User: $USER"
echo "Current directory: $PWD"
echo "Random number: $RANDOM"
echo "Random number: $RANDOM"
```

```text
Home directory: /home/alex
User: alex
Current directory: /home/alex
Random number: 8019
Random number: 10312
```

`$RANDOM` gives a new number between 0 and 32767 each time you read it. Other useful ones are `$HOSTNAME`, `$SECONDS` (seconds since the shell started) and `$BASH_VERSION`.

## Default values

`${name:-default}` gives you the value of `name`, or the default if `name` is empty or not set:

```bash
echo "Hello, ${name:-stranger}"

name="Alex"
echo "Hello, ${name:-stranger}"
```

```text
Hello, stranger
Hello, Alex
```

This is useful for optional settings and arguments, for example `port="${PORT:-8080}"`.

## Working with strings

Bash can change the value of a variable without calling other programs. Here are the operations you will use most:

```bash
file="backup-2026-12-07.tar.gz"

echo "${#file}"
echo "${file#backup-}"
echo "${file%.tar.gz}"
echo "${file/2026/2027}"
echo "${file:0:6}"
```

```text
24
2026-12-07.tar.gz
backup-2026-12-07
backup-2027-12-07.tar.gz
backup
```

* `${#file}` is the length of the value.
* `${file#backup-}` removes `backup-` from the start.
* `${file%.tar.gz}` removes `.tar.gz` from the end.
* `${file/2026/2027}` replaces the first `2026` with `2027`. Use `//` to replace every match.
* `${file:0:6}` takes 6 characters, starting at position 0.

To change the case of a value, use `,,` for lowercase and `^^` for uppercase. These need Bash 4 or newer:

```bash
name="Alex Doe"
echo "${name,,}"
echo "${name^^}"
```

```text
alex doe
ALEX DOE
```

The [Shell Parameter Expansion](https://www.gnu.org/software/bash/manual/html_node/Shell-Parameter-Expansion.html) page of the Bash manual lists all of these operations.

## Read-only variables

Use `readonly` for values that must not change while the script runs. Save this as `limits.sh`:

```bash
#!/bin/bash

readonly max_retries=3
echo "Max retries: $max_retries"

max_retries=5
echo "Max retries: $max_retries"
```

```text
Max retries: 3
./limits.sh: line 6: max_retries: readonly variable
Max retries: 3
```

Bash refuses the new value, prints an error and keeps the old one.

## Summary

* Assign with `name="value"` and no spaces around `=`. Read with `"$name"`.
* Always double-quote variables. Use `${name}` when the name is followed by other characters.
* `$(command)` stores the output of a command, and `$(( ))` does integer math.
* `export` turns a shell variable into an environment variable that child programs can see.
* `${name:-default}` gives a default value, and `${#name}`, `${name#...}`, `${name%...}` and `${name/old/new}` change strings.

In the next chapter you read values from the user into variables.
