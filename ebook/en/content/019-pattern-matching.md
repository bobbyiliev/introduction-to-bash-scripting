# Pattern Matching and Regular Expressions

Bash has two pattern languages. Globs, such as `*.txt`, match file names and are used in `[[ == ]]` and `case`. Regular expressions, such as `^[0-9]+$`, describe text more precisely and are used with `=~` and with tools like `grep`, `sed` and `awk`. The Bash Conditional Expressions chapter showed a first example of each. This chapter teaches both properly.

## Globs and regular expressions

| Meaning | Glob | Regular expression |
|---------|------|--------------------|
| any text | `*` | `.*` |
| one character | `?` | `.` |
| not a, b or c | `[!abc]` | `[^abc]` |
| match the whole string | always | only with `^` and `$` |

A glob always matches the whole string: `*.log` matches `app.log` but not `app.log.1`. A regular expression matches anywhere in the string unless you anchor it.

## Glob patterns in [[ ]] and case

Besides `*`, `?` and `[...]`, globs know character classes such as `[[:digit:]]`, `[[:upper:]]` and `[[:space:]]`. In `case`, each branch is a glob, and `|` separates several patterns:

```bash
for file in report.pdf IMG_0042.JPG notes.txt.bak sales-2026.csv; do
    case $file in
        *.bak | *~)                echo "$file: backup" ;;
        *.[Jj][Pp][Gg])            echo "$file: image" ;;
        *[0-9][0-9][0-9][0-9].csv) echo "$file: yearly data" ;;
        *)                         echo "$file: other" ;;
    esac
done
answer="Yes please"
[[ $answer == [Yy]* ]] && echo "Answer starts with y or Y"
```

```text
report.pdf: other
IMG_0042.JPG: image
notes.txt.bak: backup
sales-2026.csv: yearly data
Answer starts with y or Y
```

## Shell options for globs

`shopt -s name` turns on a shell option and `shopt -u name` turns it off. Five options change how globs on file names behave. To try them, create this folder, go into it with `cd project` and run the examples there, in order:

```bash
mkdir -p project/docs project/src/lib
touch project/{.env,README.md,notes.txt,notes.txt.bak,docs/guide.md,src/main.sh,src/lib/log.sh,src/lib/util.sh}
```

```bash
echo *.log
shopt -s nullglob
echo "[" *.log "]"
echo *
shopt -s dotglob
echo *
shopt -u nullglob dotglob
```

```text
*.log
[ ]
README.md docs notes.txt notes.txt.bak src
.env README.md docs notes.txt notes.txt.bak src
```

- `nullglob` makes a pattern with no matches expand to nothing instead of staying as plain text. The Bash Loops chapter uses it to skip a loop when there are no files.
- `failglob` makes a pattern with no matches an error instead: the command does not run and its exit status is `1`. This stops a command such as `rm -- *.log` from getting the text `*.log` as a file name.
- `dotglob` makes `*` also match hidden files, whose names start with a dot.

The other two add new pattern syntax:

```bash
shopt -s globstar extglob
printf '%s\n' **/*.sh
echo !(*.bak)
echo *.@(md|txt)
```

```text
src/lib/log.sh
src/lib/util.sh
src/main.sh
README.md docs notes.txt src
README.md notes.txt
```

- `globstar` makes `**` match any number of folders, so you can find files at any depth without `find`.
- `extglob` adds patterns with alternatives: `!(pattern)` matches anything except the pattern, and `@(a|b)` matches one of the alternatives. In a script, turn it on near the top, before the lines that use it.

## Regular expressions

Bash uses extended regular expressions (ERE), the same kind as `grep -E`, `sed -E` and `awk`. These are the parts you need most:

| Syntax | Meaning |
|--------|---------|
| `.` | any one character |
| `[abc]`, `[a-z]`, `[^0-9]` | one character from a set, a range, or not in a set |
| `[[:digit:]]`, `[[:alpha:]]`, `[[:space:]]` | one character from a class |
| `^` and `$` | the start and the end of the string |
| `*`, `+`, `?` | the item before it zero or more times, one or more times, zero or one time |
| `{3}`, `{1,3}` | the item before it exactly 3 times, or 1 to 3 times |
| `(...)` | a group, which a quantifier can repeat and `BASH_REMATCH` can return |
| `a\|b` | `a` or `b` |
| `\.` | a real dot (a backslash turns off the special meaning) |

The best way to learn these is to try them. Save this as `regex-test.sh`:

```bash
#!/bin/bash

# Show which names each regular expression matches.
names=(web1 web12 web db1 Web1 my-web1)
patterns=('web' '^web' '^web[0-9]$' '^web[0-9]+$' '^web[0-9]*$'
          '^(web|db)[0-9]$' '^[[:alpha:]]+[0-9]{1,2}$' '^[^0-9]+$')

for re in "${patterns[@]}"; do
    matched=()
    for name in "${names[@]}"; do
        [[ $name =~ $re ]] && matched+=("$name")
    done
    printf '%-26s %s\n' "$re" "${matched[*]}"
done
```

```text
web                        web1 web12 web my-web1
^web                       web1 web12 web
^web[0-9]$                 web1
^web[0-9]+$                web1 web12
^web[0-9]*$                web1 web12 web
^(web|db)[0-9]$            web1 db1
^[[:alpha:]]+[0-9]{1,2}$   web1 web12 db1 Web1
^[^0-9]+$                  web
```

Without anchors, `web` matches every name that contains `web`, including `my-web1`. With `^` and `$`, the whole name has to fit the pattern. The quantifiers decide how many digits are allowed: exactly one, one or more, or any number including none.

## Pulling out parts with BASH_REMATCH

Each group in parentheses captures the text it matched. After a successful match, `${BASH_REMATCH[0]}` holds the whole match and `${BASH_REMATCH[1]}` and up hold the groups, counted by their opening parenthesis from the left. Here `\[` and `\]` match real square brackets, and `(.*)$` takes the rest of the line:

```bash
line='2026-12-07 14:03:11 ERROR [db] Connection refused'
re='^([0-9-]+) ([0-9:]+) ([A-Z]+) \[([a-z]+)\] (.*)$'
if [[ $line =~ $re ]]; then
    echo "Date:    ${BASH_REMATCH[1]}"
    echo "Level:   ${BASH_REMATCH[3]}"
    echo "Service: ${BASH_REMATCH[4]}"
    echo "Message: ${BASH_REMATCH[5]}"
fi
```

```text
Date:    2026-12-07
Level:   ERROR
Service: db
Message: Connection refused
```

## Keep the regular expression in a variable

Always store the regular expression in a variable and write the variable unquoted after `=~`. Written directly, a space in the pattern breaks the test. This is `count.sh`:

**Incorrect:**

```bash
input="3 items"
[[ $input =~ ^[0-9]+ items$ ]] && echo "match"
```

```text
count.sh: line 2: syntax error in conditional expression: unexpected token `items$'
count.sh: line 2: syntax error near `items$'
```

Quoting the pattern does not help, because any quoted part of the right side is plain text: `[[ abc =~ "a.c" ]]` is false. With `re='a.c'` and an unquoted `$re`, the dot is a regular expression again. Single quotes around the value of `re` keep backslashes and `$` exactly as you wrote them.

## Validating input

Regular expressions are a good first check for input from users, files and arguments. This script checks an IPv4 address, a date and a version number. Save it as `validate.sh`:

```bash
#!/bin/bash

is_ipv4() {
    local re='^([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})$'
    [[ $1 =~ $re ]] || return 1
    local part
    for part in "${BASH_REMATCH[@]:1}"; do
        (( 10#$part <= 255 )) || return 1
    done
}

is_date() {
    local re='^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$'
    [[ $1 =~ $re ]]
}

is_version() {
    local re='^v?(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)(-[0-9A-Za-z.]+)?$'
    [[ $1 =~ $re ]]
}

check() {
    local result="invalid"
    "$1" "$2" && result="valid"
    printf '%-8s %-14s %s\n' "${1#is_}" "$2" "$result"
}

check is_ipv4 192.0.2.10
check is_ipv4 192.0.2.300
check is_date 2026-12-07
check is_version v2.0.0-rc.1
check is_version 1.02.3
```

```text
ipv4     192.0.2.10     valid
ipv4     192.0.2.300    invalid
date     2026-12-07     valid
version  v2.0.0-rc.1    valid
version  1.02.3         invalid
```

Some rules are easier in Bash than in the regular expression. `is_ipv4` uses the regular expression for the shape and arithmetic for the range of each number. `10#` reads `010` as ten, not as an octal number. `is_date` checks the shape only, so it accepts `2026-02-31`. For a real calendar check, also run `date -d "$1"`, which fails on dates that do not exist.

The `grep`, `sed` and `awk` tools in the next chapter use the same regular expression syntax, so everything here carries over.
