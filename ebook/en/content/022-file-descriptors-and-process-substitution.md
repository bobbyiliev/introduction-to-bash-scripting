# File Descriptors and Process Substitution

The Redirection chapter showed the three standard streams: stdin (0), stdout (1) and stderr (2). This chapter shows how to treat the output of a command as a file, how to open your own file descriptors, and how to send all output of a script to a log file with one line.

## Process substitution: <( )

`<(command)` runs a command and gives you a file name, such as `/dev/fd/63`, that you can read its output from. This is useful with commands that only accept file names, like `diff`. To compare two lists of servers without creating sorted copies first:

```bash
printf '%s\n' web1.example.com db1.example.com web2.example.com > servers-old.txt
printf '%s\n' web2.example.com web1.example.com web3.example.com > servers-new.txt
diff <(sort servers-old.txt) <(sort servers-new.txt)
```

```text
1d0
< db1.example.com
3a3
> web3.example.com
```

`db1` was removed and `web3` was added. The same works for any two commands, for example `diff <(ssh web1.example.com cat /etc/hosts) <(ssh web2.example.com cat /etc/hosts)`.

### Looping over command output

The Bash Loops chapter showed that piping a command into a `while` loop loses the variables you set inside the loop, because each part of a pipeline runs in a subshell. Process substitution fixes this. The loop reads from `< <(command)` and runs in the main shell:

```bash
count=0
find /etc -maxdepth 1 -name '*.conf' | while IFS= read -r file; do
    count=$((count + 1))
done
echo "After the pipe: $count"

count=0
while IFS= read -r file; do
    count=$((count + 1))
done < <(find /etc -maxdepth 1 -name '*.conf')
echo "With process substitution: $count"
```

```text
After the pipe: 0
With process substitution: 20
```

The first `<` is a normal input redirection and `<(...)` is the file name, so the space between them is needed. The same pattern fills an array: `mapfile -t files < <(find ...)`.

## Writing to a command: >( )

`>(command)` works the other way: what you write to that file name goes to the stdin of the command. This example sends only stderr through `sed`, which adds a prefix, and leaves stdout alone:

```bash
ls /etc/hostname /nope 2> >(sed 's/^/ERROR: /' >&2)
```

```text
/etc/hostname
ERROR: ls: cannot access '/nope': No such file or directory
```

The command inside `>( )` runs in the background, so its output can appear a moment after the next command has already started. Keep that in mind when you read a file that such a command writes.

## Opening your own file descriptors with exec

`exec` with only a redirection and no command changes the redirections of the current shell. Numbers 3 to 9 are free for your own use. `exec 3> file` opens a file for writing on file descriptor 3, `>&3` writes to it, and `exec 3>&-` closes it. The file stays open between the commands, which is faster than opening it again with `>>` for every line. `exec 3< file` opens a file for reading. Each `read` continues where the last one stopped, and `read -u 3` is the same as `read <&3`:

```bash
exec 3> report.txt
echo "line one" >&3
echo "line two" >&3
exec 3>&-

exec 3< report.txt
read -r first <&3
read -r -u 3 second
exec 3<&-
echo "First: $first, second: $second"
```

```text
First: line one, second: line two
```

### Reading a file and the keyboard in one loop

Take the `servers.txt` file from the User Input chapter, with the lines `web1.example.com`, `web2.example.com` and `db1.example.com`. A `while` loop that reads it with `done < servers.txt` sends the file to every command inside the loop. A `read` that should ask the user takes the next line of the file instead. This script is incorrect:

```bash
#!/bin/bash

while IFS= read -r server; do
    read -rp "Restart $server? [y/N] " answer
    echo "$server: ${answer:-n}"
done < servers.txt
```

```text
web1.example.com: web2.example.com
db1.example.com: n
```

The question never shows up and `web2` was used as an answer. Give the file its own file descriptor and read it with `read -u 3`. Stdin stays connected to the keyboard. Save this as `restart.sh`:

```bash
#!/bin/bash

while IFS= read -r -u 3 server; do
    read -rp "Restart $server? [y/N] " answer
    echo "$server: ${answer:-n}"
done 3< servers.txt
```

```text
Restart web1.example.com? [y/N] y
web1.example.com: y
Restart web2.example.com? [y/N] n
web2.example.com: n
Restart db1.example.com? [y/N] y
db1.example.com: y
```

The same problem happens with `ssh` inside such a loop, because `ssh` also reads stdin. Use `ssh -n` or a separate file descriptor there too.

### Letting Bash pick the number: {fd}>

Fixed numbers like 3 can clash in larger scripts. Write a variable name in braces and Bash picks a free number (10 or higher) and stores it in the variable. This needs Bash 4.1 or newer:

```bash
exec {log}>> app.log
echo "Started" >&"$log"
echo "Using file descriptor $log"
exec {log}>&-
```

```text
Using file descriptor 10
```

## Sending a whole script to a log file

One `exec` line near the top of a script can show all output on the screen and also append it to a log file. Save this as `deploy.sh`:

```bash
#!/bin/bash

log_file="deploy.log"
exec > >(tee -a "$log_file") 2>&1

echo "Deploy started at $(date +%T)"
ls /opt/app/release
echo "Deploy finished"
```

Run it with `bash deploy.sh`:

```text
Deploy started at 14:34:47
ls: cannot access '/opt/app/release': No such file or directory
Deploy finished
```

`deploy.log` now has the same three lines, and each run adds three more. `exec > >(tee ...)` sends stdout of the rest of the script to `tee`, and `2>&1` sends stderr to the same place. Use `exec >> "$log_file" 2>&1` instead if the script runs from cron and nobody watches the screen.

## Swapping stdout and stderr

A pipe only carries stdout. To filter only the errors of a command, swap the two streams with a spare file descriptor:

```bash
ls /etc/hostname /nope 3>&1 1>&2 2>&3 3>&- | sed 's/^/piped: /'
```

```text
/etc/hostname
piped: ls: cannot access '/nope': No such file or directory
```

Read it from left to right, like the order example in the Redirection chapter. `3>&1` saves the pipe in file descriptor 3. `1>&2` points stdout to where stderr goes, the terminal. `2>&3` points stderr to the saved pipe, and `3>&-` closes the spare descriptor. You need this trick with tools like `whiptail` and `dialog`, which draw on stdout and write the user's answer to stderr.

## Named pipes: mkfifo

A named pipe is a pipe with a name in the file system. One process writes to it, another reads from it, and nothing is stored on disk, so two separate scripts can use it to talk to each other. `mkfifo` creates one, and each side waits until the other side opens it. The `&` at the end of the `wc` line runs it in the background, so the next line can write to the pipe (the next chapter covers `&` and `wait`):

```bash
dir=$(mktemp -d)
mkfifo "$dir/pipe"
wc -l < "$dir/pipe" &
printf '%s\n' one two three > "$dir/pipe"
wait
rm -r "$dir"
```

```text
3
```

## Summary

- `<(command)` turns the output of a command into a file name. Use `done < <(command)` to loop over output without losing variables.
- `>(command)` turns a file name into the input of a command.
- `exec 3> file` and `exec 3< file` open file descriptors, `>&3` and `read -u 3` use them, and `exec 3>&-` closes them. `{fd}>` picks a free number.
- `exec > >(tee -a log) 2>&1` copies all output of a script to a log file.
- `3>&1 1>&2 2>&3` swaps stdout and stderr, and `mkfifo` creates a named pipe.

See the [Redirections](https://www.gnu.org/software/bash/manual/html_node/Redirections.html) and [Process Substitution](https://www.gnu.org/software/bash/manual/html_node/Process-Substitution.html) pages of the Bash manual for every form. The next chapter looks at subshells, background jobs and signals.
