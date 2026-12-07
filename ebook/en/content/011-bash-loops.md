# Bash Loops

Loops repeat commands: once for each item in a list, or for as long as a condition is true. With loops you can process many files, servers or lines with a few lines of code. Bash has `for`, `while` and `until` loops.

## for loops

A `for` loop runs the commands between `do` and `done` once for each word in a list. Each time, the loop variable holds the next word:

```bash
for user in alex sam kim; do
    echo "Creating a home folder for $user"
done
```

```text
Creating a home folder for alex
Creating a home folder for sam
Creating a home folder for kim
```

To loop over an array, write `for user in "${users[@]}"; do`. The double quotes keep elements with spaces in one piece, as the Bash Arrays chapter shows.

### Looping over files

To loop over files, use a wildcard (a glob) such as `*.txt`. Bash replaces it with the matching file names, sorted by name. File names with spaces work correctly, as long as you quote the variable inside the loop:

```bash
for file in reports/*.txt; do
    echo "Processing: $file"
done
```

```text
Processing: reports/february.txt
Processing: reports/january.txt
Processing: reports/march 2026.txt
```

>{notice} Do not loop over the output of `ls`, as in `for file in $(ls)`. Bash splits that output on spaces, so `march 2026.txt` becomes two items. A glob does not have this problem.

When no file matches, Bash leaves the pattern as it is, and the loop runs once with the text `logs/*.log`. To avoid this, turn on the `nullglob` option, which makes a pattern with no matches expand to nothing, so the loop does not run at all:

```bash
shopt -s nullglob
for file in logs/*.log; do
    echo "Processing: $file"
done
echo "Done"
```

```text
Done
```

Without `shopt -s nullglob`, the same code prints `Processing: logs/*.log` before `Done`. Another common fix is to skip names that do not exist with `[[ -e $file ]] || continue` as the first line of the loop. `continue` is explained at the end of this chapter.

### Number ranges

A brace range creates a list of numbers or letters. You can add a step as a third value, and leading zeros keep the numbers the same width:

```bash
for i in {1..3}; do
    echo "Number $i"
done
echo {0..10..2}
echo {01..03}
```

```text
Number 1
Number 2
Number 3
0 2 4 6 8 10
01 02 03
```

Bash creates brace ranges before it expands variables, so a range cannot use a variable. `{1..$n}` becomes the plain text `{1..3}`:

**Incorrect:**

```bash
n=3
echo {1..$n}
```

```text
{1..3}
```

### C-style for loops

When the start or the end comes from a variable, use a C-style `for` loop. It looks like the loop in C, Java or JavaScript, and has three parts inside `(( ))`: the start value, the condition to keep going, and the step:

```bash
count=3
for (( i = count; i > 0; i-- )); do
    echo "$i..."
done
echo "Liftoff"
```

```text
3...
2...
1...
Liftoff
```

## while loops

A `while` loop runs as long as its condition is true:

```bash
counter=1
while [[ $counter -le 3 ]]; do
    echo "Counter: $counter"
    counter=$((counter + 1))
done
```

```text
Counter: 1
Counter: 2
Counter: 3
```

Make sure that something inside the loop changes the condition. Without `counter=$((counter + 1))`, this loop would never end, and you would have to press `Ctrl+C` to stop it. A `while` loop is also useful for asking again until the user gives a valid answer:

```bash
read -r -p "What is your name? " name
while [[ -z $name ]]; do
    echo "Your name cannot be empty."
    read -r -p "What is your name? " name
done
echo "Hello, $name"
```

Pressing Enter the first time and typing a name the second time gives:

```text
What is your name? 
Your name cannot be empty.
What is your name? Alex
Hello, Alex
```

## until loops

An `until` loop is the opposite of `while`: it runs as long as its condition is false, and stops when it becomes true. It reads well when you wait for something to happen. This script waits until another process creates the file `/tmp/ready`:

```bash
until [[ -f /tmp/ready ]]; do
    echo "Waiting for /tmp/ready..."
    sleep 2
done
echo "Found /tmp/ready"
```

```text
Waiting for /tmp/ready...
Waiting for /tmp/ready...
Found /tmp/ready
```

## Reading a file line by line

To process a file one line at a time, use `while` with `read`. Create a file called `servers.txt`. Its last line starts with two spaces:

```text
web1.example.com
web2.example.com
  db1.example.com
```

Then run this loop in the same folder:

```bash
while IFS= read -r server; do
    echo "Server: [$server]"
done < servers.txt
```

```text
Server: [web1.example.com]
Server: [web2.example.com]
Server: [  db1.example.com]
```

The `< servers.txt` after `done` sends the file into the loop. `IFS=` keeps spaces at the start and end of each line, and `-r` keeps backslashes as they are instead of treating them as escape characters.

If the last line of a file does not end with a newline, `read` returns false for that line and the loop skips it. To also process that line, write the loop as `while IFS= read -r line || [[ -n $line ]]; do`.

### Reading command output

A common first attempt to read the output of a command is to pipe it into the loop. This script tries to count the users whose shell is Bash. `IFS=:` splits each line of the user database on `:` and `_` is a name for fields you do not need:

**Incorrect:**

```bash
count=0
getent passwd | while IFS=: read -r user _ _ _ _ _ shell; do
    if [[ $shell == "/bin/bash" ]]; then
        count=$((count + 1))
    fi
done
echo "Users with Bash as their shell: $count"
```

```text
Users with Bash as their shell: 0
```

The count is `0` because each part of a pipeline runs in a subshell: a separate copy of the shell. The loop changes `count` in that copy, and the change is lost when the loop ends. To fix it, put the command in `< <(command)` after `done`. This is called process substitution. The loop now runs in the main shell, so the variable keeps its value:

```bash
count=0
while IFS=: read -r user _ _ _ _ _ shell; do
    if [[ $shell == "/bin/bash" ]]; then
        count=$((count + 1))
    fi
done < <(getent passwd)
echo "Users with Bash as their shell: $count"
```

```text
Users with Bash as their shell: 3
```

## continue and break

`continue` skips the rest of the current pass and starts the next one. `break` ends the loop:

```bash
for i in {1..10}; do
    if (( i == 3 )); then
        continue
    fi
    if (( i == 6 )); then
        break
    fi
    echo "Number $i"
done
```

```text
Number 1
Number 2
Number 4
Number 5
```

In nested loops, `break` and `continue` only affect the innermost loop. Give them a number to affect outer loops too: `break 2` ends the inner loop and the loop around it.

```bash
for (( a = 1; a <= 3; a++ )); do
    for (( b = 1; b <= 3; b++ )); do
        if (( b == 2 )); then
            break 2
        fi
        echo "a=$a b=$b"
    done
done
echo "Loop finished"
```

```text
a=1 b=1
Loop finished
```

With `break` instead of `break 2`, only the inner loop would stop, and the outer loop would go on to print `a=2 b=1` and `a=3 b=1`.

## Summary

- Use `for` to loop over a list, an array (`"${array[@]}"`), files (`*.txt`) or a range (`{1..5}`), and a C-style `for (( ... ))` loop when the range comes from variables.
- Use `while` to repeat while a condition is true and `until` to repeat until it becomes true.
- Read files with `while IFS= read -r line; do ... done < file`, and command output with `done < <(command)`.
- `continue` skips to the next pass, and `break` ends the loop.

In the next chapter, you will learn how to group commands into functions that you can reuse.
