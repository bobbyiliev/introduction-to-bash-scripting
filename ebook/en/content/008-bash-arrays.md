# Bash Arrays

A variable holds one value. An array holds a list of values under one name, for example a list of servers, users or files. Arrays let you keep related values together and loop over them.

## Creating an array and reading elements

To create an array, put the values in parentheses and separate them with spaces. As with normal variables, there are no spaces around the `=` sign. Quote each value, so that values with spaces stay in one piece.

Each element has a numeric index. The first element has the index `0`. A negative index counts from the end, so `-1` is the last element (Bash 4.3 or newer):

```bash
servers=("web1.example.com" "web2.example.com" "db1.example.com")

echo "${servers[0]}"
echo "${servers[2]}"
echo "${servers[-1]}"
```

```text
web1.example.com
db1.example.com
db1.example.com
```

The curly braces are required. Without them, Bash expands `$servers` (the first element) and prints `[1]` as plain text.

**Incorrect:**

```bash
echo "$servers[1]"
```

```text
web1.example.com[1]
```

## All elements and the length

Use `[@]` to get all elements, and `#` in front of the name to get the number of elements:

```bash
echo "${servers[@]}"
echo "${#servers[@]}"
```

```text
web1.example.com web2.example.com db1.example.com
3
```

Always put double quotes around `"${array[@]}"`. With the quotes, each element stays one separate word, even if it contains spaces. This example uses `printf`, which prints its format once for each argument, so you can see how many words Bash passed to it:

```bash
files=("annual report.pdf" "notes.txt")
printf 'File: %s\n' "${files[@]}"
```

```text
File: annual report.pdf
File: notes.txt
```

Without the quotes, Bash splits `annual report.pdf` into two words:

**Incorrect:**

```bash
printf 'File: %s\n' ${files[@]}
```

```text
File: annual
File: report.pdf
File: notes.txt
```

## Adding elements

Use `+=` with parentheses to add one or more elements to the end of an array:

```bash
servers+=("cache1.example.com")
echo "${#servers[@]}"
echo "${servers[3]}"
```

```text
4
cache1.example.com
```

Do not forget the parentheses. Without them, `+=` adds the text to the end of the first element instead of adding a new element.

**Incorrect:**

```bash
servers+="backup1"
echo "${servers[0]}"
```

```text
web1.example.combackup1
```

## Slices

To get part of an array, give a start index and, optionally, the number of elements: `"${array[@]:start:count}"`.

```bash
servers=("web1.example.com" "web2.example.com" "db1.example.com" "cache1.example.com")

echo "${servers[@]:1:2}"
echo "${servers[@]:2}"
```

```text
web2.example.com db1.example.com
db1.example.com cache1.example.com
```

The second number is a count, not an end index. `:1:2` means "2 elements, starting at index 1". On a string, the same syntax counts characters, as you saw in the Bash Variables chapter.

## Removing an element

Use `unset` to remove an element. Put the name in single quotes, so that Bash does not treat the square brackets as a file name pattern:

```bash
unset 'servers[1]'
echo "${servers[@]}"
echo "${#servers[@]}"
echo "${!servers[@]}"
```

```text
web1.example.com db1.example.com cache1.example.com
3
0 2 3
```

The other elements keep their indexes, so there is now a gap at index `1`. The last line shows this: `!` in front of the name gives the indexes that are in use. To delete the whole array, use `unset servers`.

## Looping over an array

A `for` loop over `"${array[@]}"` runs once for each element. If you also need the index, loop over `"${!array[@]}"` instead. Save this as `check-servers.sh`:

```bash
#!/bin/bash

servers=("web1.example.com" "web2.example.com" "db1.example.com")

for server in "${servers[@]}"; do
    echo "Checking $server"
done

for i in "${!servers[@]}"; do
    echo "Server $i: ${servers[i]}"
done
```

```text
Checking web1.example.com
Checking web2.example.com
Checking db1.example.com
Server 0: web1.example.com
Server 1: web2.example.com
Server 2: db1.example.com
```

## Reading lines into an array with mapfile

`mapfile` reads lines from a file or from a command into an array, one line per element. The `-t` option removes the newline at the end of each line. `mapfile` needs Bash 4 or newer, and `readarray` is another name for the same command.

Below, the first `mapfile` reads a file `servers.txt` that holds the three server names from above, one per line. The second one reads the output of a command with `< <(command)`, which the Bash Loops chapter explains.

```bash
mapfile -t servers < servers.txt
echo "Found ${#servers[@]} servers, the first one is ${servers[0]}"

mapfile -t users < <(cut -d: -f1 /etc/passwd | head -n 3)
printf 'User: %s\n' "${users[@]}"
```

```text
Found 3 servers, the first one is web1.example.com
User: root
User: daemon
User: bin
```

## Associative arrays

An associative array uses text keys instead of numbers, like a dictionary or a map in other languages. You must create it with `declare -A` first. Associative arrays need Bash 4 or newer. Save this as `ports.sh`:

```bash
#!/bin/bash

declare -A ports=(
    [http]=80
    [https]=443
    [ssh]=22
)

ports[postgres]=5432

echo "SSH uses port ${ports[ssh]}"
echo "Number of services: ${#ports[@]}"

for service in "${!ports[@]}"; do
    echo "$service -> ${ports[$service]}"
done

[[ -v ports[ssh] ]] && echo "ssh is in the list"
[[ -v ports[ftp] ]] || echo "ftp is not in the list"
```

```text
SSH uses port 22
Number of services: 4
postgres -> 5432
ssh -> 22
https -> 443
http -> 80
ssh is in the list
ftp is not in the list
```

`"${!ports[@]}"` gives the keys and `"${ports[@]}"` gives the values. Bash does not keep the keys in the order you added them, so do not rely on the order. To check if a key exists, use `[[ -v ports[key] ]]`, as in the last two lines.

If you forget `declare -A`, Bash creates a normal indexed array. Text keys then count as index `0`, so every assignment overwrites the same element. `declare -p` prints a variable with its type and value, which helps when an array does not behave as you expect:

**Incorrect:**

```bash
colors[red]=1
colors[blue]=2
declare -p colors
```

```text
declare -a colors=([0]="2")
```

## Summary

- Create an array with `name=("a" "b" "c")` and read an element with `"${name[0]}"`.
- Use `"${name[@]}"` for all elements, `"${#name[@]}"` for the length and `"${!name[@]}"` for the indexes or keys.
- Add elements with `name+=("d")` and remove one with `unset 'name[1]'`.
- Use `mapfile -t` to read lines into an array, and `declare -A` for arrays with text keys (both need Bash 4 or newer).

In the next chapter, you will learn the conditional expressions that Bash uses to test files, strings and numbers.
