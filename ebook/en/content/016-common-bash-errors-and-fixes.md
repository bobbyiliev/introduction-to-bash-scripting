# Common Bash Errors and Fixes

Every Bash user sees the same error messages again and again. Once you know what they mean, most of them take seconds to fix. This chapter lists the most common ones, with the real message, the cause and the fix.

## Permission denied

```text
bash: ./hello.sh: Permission denied
```

**Cause:** the file does not have the execute permission.

**Fix:** add the permission with `chmod +x hello.sh`, then run `./hello.sh` again. You can also run the file with `bash hello.sh`, which does not need the execute permission.

## bad interpreter: /bin/bash^M

```text
bash: ./hello.sh: /bin/bash^M: bad interpreter: No such file or directory
```

If you run the same file with `bash hello.sh`, you get errors like these instead:

```text
hello.sh: line 2: $'\r': command not found
hello.sh: line 3: cd: $'/tmp\r': No such file or directory
```

**Cause:** the file was saved with Windows line endings (CRLF). Every line ends with an invisible carriage return, shown as `^M` or `\r`, so Bash looks for an interpreter called `/bin/bash\r`. The `file` command shows the problem:

```bash
file hello.sh
```

```text
hello.sh: Bourne-Again shell script, ASCII text executable, with CRLF line terminators
```

**Fix:** convert the file to Unix line endings with `dos2unix hello.sh`, or with `sed` if `dos2unix` is not installed:

```bash
sed -i 's/\r$//' hello.sh
```

On macOS, write `sed -i '' 's/\r$//' hello.sh`.

Set your editor to save files with LF line endings. In Git, a `.gitattributes` line such as `*.sh text eol=lf` keeps them correct for everyone.

## command not found

```text
bash: hello.sh: command not found
```

**Cause:** Bash only looks for commands in the directories listed in `$PATH`, and the current directory is not one of them. The same error appears when you mistype a command (`ech` instead of `echo`) or when the program is not installed.

**Fix:** run the script with its path, such as `./hello.sh`, or move it to a directory in your `PATH`, such as `~/.local/bin`, as shown in the Creating Custom Bash Commands chapter. For a typo, check the spelling. To see where Bash finds a command, use `type -a name`.

A related mistake is putting spaces around `=` in an assignment. Bash then treats the variable name as a command:

```text
bash: name: command not found
```

Write `name="Alex"`, with no spaces.

## unbound variable

```text
./greet.sh: line 4: name: unbound variable
```

**Cause:** the script uses `set -u` and reads a variable that was never set. Without `set -u`, Bash would replace it with an empty string and continue, which often hides a typo.

**Fix:** set the variable before you use it, or give it a default value with `${name:-default}`:

```bash
echo "Hello, ${name:-guest}"
```

```text
Hello, guest
```

## Syntax errors: missing fi, done or then

Every `if` needs a `fi`, every loop needs a `done`, and every opening quote needs a closing quote. This incorrect script has no `fi`:

```bash
#!/bin/bash

count=3
if [[ $count -gt 2 ]]; then
    echo "More than two"
```

```text
./nofi.sh: line 6: syntax error: unexpected end of file from `if' command on line 4
```

Bash reads to the end of the file looking for `fi`. Bash 5.3 tells you which command was left open and on which line; older versions only say `syntax error: unexpected end of file`. A missing `done` gives the same message for `for` or `while`, and a missing quote gives:

```text
./noquote.sh: line 3: unexpected EOF while looking for matching `"'
```

A missing `then` (or a missing `;` before it) shows up at the next keyword. In this incorrect script, `then` is missing on line 3:

```bash
#!/bin/bash

if [[ -f /etc/hostname ]]
    echo "Found"
fi
```

```text
./nothen.sh: line 5: syntax error near unexpected token `fi'
./nothen.sh: line 5: `fi'
```

**Fix:** add the missing keyword. The line number in the message is often after the real mistake, so look at the lines above it. `bash -n script.sh` checks the syntax without running anything.

## Missing spaces in [ ] and [[ ]]

```text
./nospace.sh: line 4: [alex: command not found
```

**Cause:** `[` is a command, so it needs a space after it, like any other command. In this incorrect line, Bash joins `[` and `"$name"` into one word, `[alex`, and tries to run it:

```bash
if ["$name" = "alex"]; then
```

**Fix:** put a space after `[` and before `]`, and around the operator: `if [[ "$name" == "alex" ]]; then`.

## unary operator expected and too many arguments

```text
bash: [: =: unary operator expected
bash: [: too many arguments
```

**Cause:** an unquoted variable inside `[ ]`. If the variable is empty, it disappears, so this incorrect test becomes `[ = "alex" ]` and gives the first error. If it contains spaces, it turns into several words, so the second test becomes `[ Alex Doe = "Alex Doe" ]` and gives the second error:

```bash
name=""
[ $name = "alex" ]
name="Alex Doe"
[ $name = "Alex Doe" ]
```

**Fix:** quote the variable, `[ "$name" = "alex" ]`, or use `[[ ]]`, which does not split or drop variables.

## integer expected

```text
./servers.sh: line 4: [: 5a: integer expected
```

Bash versions before 5.3 print `integer expression expected`.

**Cause:** `-gt`, `-lt`, `-eq` and the other numeric operators only accept whole numbers, and the variable holds something else, often user input such as `5a` or an empty string.

**Fix:** check the value before you compare it:

```bash
if [[ ! "$count" =~ ^[0-9]+$ ]]; then
    echo "Error: '$count' is not a number" >&2
    exit 1
fi
```

## Bad substitution

```text
upper.sh: 4: Bad substitution
```

**Cause:** the script uses a Bash feature, here `${name^^}` to convert text to uppercase, but it runs in a shell without that feature. On Ubuntu and Debian, `sh` is `dash`, so `sh upper.sh` ignores the `#!/bin/bash` line. The macOS `/bin/bash` 3.2 gives the same error, because `${name^^}` needs Bash 4 or newer.

**Fix:** run the script with `./upper.sh` or `bash upper.sh`, never `sh upper.sh`. On macOS, install a newer Bash as described in the Bash Structure chapter.

## No such file or directory with spaces in names

```text
cat: monthly: No such file or directory
cat: report.txt: No such file or directory
```

**Cause:** the file name `monthly report.txt` is stored in an unquoted variable. Bash splits it at the space, so this incorrect command passes two file names to `cat`:

```bash
file="monthly report.txt"
cat $file
```

**Fix:** quote the variable: `cat "$file"`. Quoting every variable prevents this error and the two `[ ]` errors above.

## Find errors before they happen

Most of these errors are caught before you run the script:

* `bash -n script.sh` reports syntax errors such as a missing `fi`.
* [ShellCheck](https://www.shellcheck.net/) warns about unquoted variables, wrong tests and many other mistakes, and links to an explanation for each one.
* `set -x` prints each command before it runs, so you can see where a script goes wrong. The Debugging and Testing chapter covers this in more detail.

When you see an error that is not in this list, read the message slowly: it names the file, the line number and usually the command that failed.

This is the end of part 1: in part 2, Advanced Bash, you build on these basics with parameter expansion, text processing, JSON and HTTP APIs, jobs and signals, automation, and tests for your scripts.
