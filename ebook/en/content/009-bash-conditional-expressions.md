# Bash Conditional Expressions

A conditional expression is a test that is either true or false: does this file exist, is this string empty, is this number bigger than 10. You use these tests in `if` statements and loops, which the next chapters cover. You do not need to memorize this chapter. Come back to it when you need a test.

## `[[ ]]`, `[ ]` and `test`

A test returns an exit status, like any other command. `0` means true and any other number means false. The special variable `$?` holds the exit status of the last command:

```bash
[[ 5 -gt 3 ]]
echo $?
[[ 5 -gt 10 ]]
echo $?
```

```text
0
1
```

Bash has three ways to write a test:

- `test expression` and `[ expression ]` are the same command. They come from the POSIX standard, so they also work in `sh` and other shells.
- `[[ expression ]]` is a Bash keyword. It is safer and has more features: it does not split variables on spaces, and it supports patterns, regular expressions, `&&` and `||`.

Use `[[ ]]` in Bash scripts. The difference shows up when a variable contains a space. `[` sees `Alex` and `Doe` as two separate words and fails, while `[[` handles the variable correctly:

**Incorrect:**

```bash
name="Alex Doe"
[ $name = "Alex Doe" ] && echo "Hello, Alex"
```

```text
bash: [: too many arguments
```

```bash
name="Alex Doe"
[[ $name == "Alex Doe" ]] && echo "Hello, Alex"
```

```text
Hello, Alex
```

The `&&` runs the `echo` only if the test is true. You will learn more about `&&` and `||` at the end of this chapter.

The spaces after `[[` and before `]]` are required. Without them, Bash looks for a command with a name like `[[Alex`:

**Incorrect:**

```bash
[[$name == "Alex Doe"]]
```

```text
bash: [[Alex: command not found
```

## File tests

| Test | True if |
|------|---------|
| `-e file` | the file exists (any type) |
| `-f file` | the file exists and is a regular file |
| `-d file` | the file exists and is a directory |
| `-r file` | the file exists and you can read it |
| `-w file` | the file exists and you can write to it |
| `-x file` | the file exists and you can execute it |
| `-s file` | the file exists and is not empty |
| `-L file` | the file exists and is a symbolic link (`-h` is the same) |
| `file1 -nt file2` | `file1` is newer than `file2` |

Here are some of them in action, run as a normal user:

```bash
[[ -e /etc/passwd ]] && echo "/etc/passwd exists"
[[ -d /etc ]] && echo "/etc is a directory"
[[ -r /etc/shadow ]] || echo "/etc/shadow is not readable"
[[ -x /usr/bin/bash ]] && echo "/usr/bin/bash is executable"
[[ -L /bin ]] && echo "/bin is a symbolic link"
touch empty.txt
[[ -s empty.txt ]] || echo "empty.txt is empty"
```

```text
/etc/passwd exists
/etc is a directory
/etc/shadow is not readable
/usr/bin/bash is executable
/bin is a symbolic link
empty.txt is empty
```

The `||` runs the `echo` only if the test is false. On many current Linux systems, `/bin` is a symbolic link to `/usr/bin`, which is why the `-L` test is true.

## String tests

| Test | True if |
|------|---------|
| `-z "$str"` | the string is empty |
| `-n "$str"` | the string is not empty |
| `"$a" == "$b"` | the strings are equal (`=` also works) |
| `"$a" != "$b"` | the strings are not equal |
| `"$a" < "$b"` | `a` sorts before `b` (in `[[ ]]` only) |
| `"$a" > "$b"` | `a` sorts after `b` (in `[[ ]]` only) |
| `-v name` | the variable `name` is set, even if it is empty |

```bash
name=""
[[ -z $name ]] && echo "name is empty"
name="Alex"
[[ -n $name ]] && echo "name is set to $name"
[[ $name == "Alex" ]] && echo "Hello, Alex"
[[ $name != "root" ]] && echo "You are not root"
```

```text
name is empty
name is set to Alex
Hello, Alex
You are not root
```

`-v` takes the name of the variable, without a `$`:

```bash
unset city
[[ -v city ]] || echo "city is not set"
city=""
[[ -v city ]] && echo "city is set (but empty)"
```

```text
city is not set
city is set (but empty)
```

Inside `[[ ]]`, Bash does not split the variable on the left side, so quotes there are optional. Many people quote it anyway out of habit, and that is fine. Inside `[ ]`, you must always quote variables.

### Pattern matching

Inside `[[ ]]`, the right side of `==` and `!=` is a pattern when it is not quoted. You can use the same wildcards as for file names: `*` matches any text and `?` matches one character.

```bash
file="backup-2026-12-07.tar.gz"
[[ $file == *.tar.gz ]] && echo "$file is a compressed archive"
[[ $file == backup-* ]] && echo "$file is a backup"
[[ $file == "*.tar.gz" ]] || echo "No match: the quoted pattern is plain text"
```

```text
backup-2026-12-07.tar.gz is a compressed archive
backup-2026-12-07.tar.gz is a backup
No match: the quoted pattern is plain text
```

>{notice} Quote the right side of `==` when you want an exact string comparison, and leave it unquoted when you want a pattern.

### Regular expressions

The `=~` operator matches a string against an extended regular expression. If the regular expression has groups in parentheses, Bash stores the matched parts in the `BASH_REMATCH` array. `${BASH_REMATCH[0]}` is the whole match, `${BASH_REMATCH[1]}` is the first group, and so on.

```bash
version="Bash version 5.3.9"
[[ $version =~ ([0-9]+)\.([0-9]+) ]] && echo "Major: ${BASH_REMATCH[1]}, minor: ${BASH_REMATCH[2]}"
echo "${BASH_REMATCH[0]}"
```

```text
Major: 5, minor: 3
5.3
```

Longer regular expressions are easier to read when you store them in a variable first. Do not quote the variable on the right side of `=~`, or Bash treats it as plain text:

```bash
re='^[0-9]+$'
input="42"
[[ $input =~ $re ]] && echo "$input is a number"
input="4x2"
[[ $input =~ $re ]] || echo "$input is not a number"
```

```text
42 is a number
4x2 is not a number
```

The "Pattern Matching and Regular Expressions" chapter in part 2 explains the regular expression syntax in more detail.

## Numeric comparisons

Bash has two ways to compare numbers: the operators below inside `[[ ]]` (or `[ ]`), or the normal math symbols inside `(( ))`.

| `[[ ]]` | `(( ))` | True if |
|---------|---------|---------|
| `$a -eq $b` | `a == b` | equal |
| `$a -ne $b` | `a != b` | not equal |
| `$a -lt $b` | `a < b` | less than |
| `$a -le $b` | `a <= b` | less than or equal |
| `$a -gt $b` | `a > b` | greater than |
| `$a -ge $b` | `a >= b` | greater than or equal |

Inside `(( ))`, you can leave out the `$` in front of variable names:

```bash
count=12
[[ $count -gt 10 ]] && echo "count is greater than 10"
(( count > 10 )) && echo "count is greater than 10"
```

```text
count is greater than 10
count is greater than 10
```

Do not use `<` and `>` inside `[[ ]]` for numbers. There they compare text, character by character, so `10` comes before `9`:

**Incorrect:**

```bash
[[ 10 < 9 ]] && echo "10 < 9 is true when you compare text"
(( 10 < 9 )) || echo "10 < 9 is false when you compare numbers"
```

```text
10 < 9 is true when you compare text
10 < 9 is false when you compare numbers
```

Bash only works with whole numbers. A test such as `[[ 1.5 -gt 1 ]]` fails with an error:

```text
bash: [[: 1.5: arithmetic syntax error: invalid arithmetic operator (error token is ".5")
```

For decimal numbers, use a tool such as `bc` or `awk`.

## Combining tests

Inside `[[ ]]`, use `&&` for "and", `||` for "or" and `!` for "not". You can group tests with parentheses.

```bash
age=25
[[ $age -ge 18 && $age -lt 65 ]] && echo "Age $age is between 18 and 64"
user="alex"
[[ $user == "alex" || $user == "root" ]] && echo "Welcome, $user"
[[ ! -d /tmp/missing ]] && echo "/tmp/missing does not exist"
```

```text
Age 25 is between 18 and 64
Welcome, alex
/tmp/missing does not exist
```

The same operators work inside `(( ))`, for example `(( age >= 18 && age < 65 ))`.

With `[ ]`, write two separate tests and join them with `&&` or `||` outside the brackets: `[ "$age" -ge 18 ] && [ "$age" -lt 65 ]`. Avoid the old `-a` and `-o` operators, which are deprecated.

## Summary

- A test returns exit status `0` for true and a non-zero status for false.
- Use `[[ ]]` in Bash scripts, and `[ ]` only when a script must run in `sh`.
- Use `-eq`, `-lt` and the other letter operators, or `(( ))`, for numbers. Use `==` and `!=` for strings.
- An unquoted right side of `==` is a pattern, and `=~` matches a regular expression.

The full list of tests is in the [Bash manual](https://www.gnu.org/software/bash/manual/html_node/Bash-Conditional-Expressions.html). In the next chapter, you will use these tests in `if` and `case` statements.
