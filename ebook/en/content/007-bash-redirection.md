# Redirection

Every command reads input and writes output. Redirection lets you choose where that input comes from and where the output goes: a file, another command, or nowhere at all. You will use it in almost every script you write, for example to save logs, hide noisy errors or pass data between commands.

## Standard streams and file descriptors

When a command starts, it gets three open streams. Each one has a number, called a file descriptor:

| Number | Name | Default | Used for |
|--------|------|---------|----------|
| 0 | stdin (standard input) | keyboard | input the command reads |
| 1 | stdout (standard output) | terminal | normal output |
| 2 | stderr (standard error) | terminal | error messages |

Both stdout and stderr go to your terminal, so they look the same. They are separate streams, though, and you can send them to different places. The examples below use `ls` with one file that exists and one that does not, so you get one line on each stream. The first line comes from stderr and the second from stdout:

```bash
ls /etc/hostname /nope
```

```text
ls: cannot access '/nope': No such file or directory
/etc/hostname
```

## Writing output to a file: > and >>

The `>` operator sends stdout to a file. It creates the file if it does not exist and replaces its contents if it does. To add to the end of a file instead, use `>>`:

```bash
echo "Hello" > greeting.txt
echo "Bye" > greeting.txt
echo "Hello again" >> greeting.txt
cat greeting.txt
```

```text
Bye
Hello again
```

The second `>` overwrote `Hello`. `>` is a short form of `1>`, which means "file descriptor 1 to this file". Be careful with `>` on files you care about: it empties the file before the command even runs.

## Redirecting errors: 2>

`>` only moves stdout, so with `ls ... > out.txt` the error still shows on the terminal. To redirect stderr, put its number in front of the operator. `2>>` appends errors, the same way `>>` does for normal output:

```bash
ls /etc/hostname /nope > out.txt 2> err.txt
cat out.txt
cat err.txt
```

```text
/etc/hostname
ls: cannot access '/nope': No such file or directory
```

In your own scripts, send error messages to stderr with `>&2`, as in `echo "Error: config file not found" >&2`. That way a user who saves the output of your script to a file still sees the errors.

## Both streams in one file: 2>&1

To save everything in one file, redirect stdout to the file and then point stderr to the same place as stdout with `2>&1`. It means "send file descriptor 2 to wherever file descriptor 1 goes right now". The `&` tells Bash that `1` is a file descriptor and not a file named `1`.

Bash applies redirections from left to right, so the order matters. The second line below has the parts swapped, which is incorrect:

```bash
ls /etc/hostname /nope > all.txt 2>&1
ls /etc/hostname /nope 2>&1 > stdout.txt
```

```text
ls: cannot access '/nope': No such file or directory
```

The first command printed nothing: both lines are in `all.txt`. In the second command, `2>&1` pointed stderr to where stdout went at that moment, the terminal. Only then did `> stdout.txt` move stdout to the file, so the error was not saved. Bash also has a shorter form: `&> file` does the same as `> file 2>&1`, and `&>> file` appends both streams (Bash 4 or newer). In a script that must run with `sh`, use `> file 2>&1`.

## Discarding output: /dev/null

`/dev/null` is a special file that throws away everything written to it. Use it to hide output you do not need. To only check whether a command worked, discard both streams and look at its exit code in `$?`, where `0` means success. There is no user `sam`, so `id` fails here with exit code `1`. The Conditionals chapter shows how to act on such a result with `if`.

```bash
ls /etc/hostname /nope 2> /dev/null
id sam &> /dev/null
echo "$?"
```

```text
/etc/hostname
1
```

## Reading input from a file: <

The `<` operator connects a file to the stdin of a command:

```bash
printf '%s\n' alex sam kim > names.txt
wc -l < names.txt
```

```text
3
```

Compare it with `wc -l names.txt`, which prints `3 names.txt`. With `<`, the command reads a stream and does not know the file name. The `while IFS= read -r` loop from the User Input chapter uses `< file` in the same way.

## Pipes: | and |&

A pipe `|` connects the stdout of one command to the stdin of the next. Each command does one job, and together they answer a question. This pipeline counts how many users have each login shell:

```bash
cut -d: -f7 /etc/passwd | sort | uniq -c | sort -rn
```

```text
     17 /usr/sbin/nologin
      3 /bin/bash
      1 /bin/sync
```

A pipe only carries stdout, so errors still go to the terminal. To send stderr through the pipe too, use `2>&1 |` or the Bash shortcut `|&` (Bash 4 or newer):

```bash
ls /etc/hostname /nope | wc -l
ls /etc/hostname /nope |& wc -l
```

```text
ls: cannot access '/nope': No such file or directory
1
2
```

## Here-documents: <<

A here-document passes several lines of text to a command as its stdin. The text ends at a line that contains only the delimiter word. `EOF` is the usual choice, but any word works. Variables and command substitutions inside the text are expanded, which makes here-documents a good way to write configuration files from a script:

```bash
server="web1.example.com"
cat > app.conf <<EOF
host=$server
port=8080
created=$(date +%F)
EOF
cat app.conf
```

```text
host=web1.example.com
port=8080
created=2026-12-07
```

Put quotes around the delimiter, as in `<<'EOF'`, to keep the text exactly as written. Use this when the text contains `$` signs that belong to something else, such as a PHP file or another script:

```bash
cat <<'EOF'
host=$server
created=$(date +%F)
EOF
```

```text
host=$server
created=$(date +%F)
```

### Indenting with <<-EOF

With `<<-`, Bash removes leading tab characters from each line and from the closing delimiter, so you can indent a here-document to match the code around it. It does not remove spaces, so this only works if you indent with tabs. In this script, `if [[ -n "$server" ]]; then ... fi` runs the indented lines only when `$server` is not empty (the Conditionals chapter covers `if`).

Save this as `heredoc-tabs.sh` (the indentation uses tabs):

```bash
#!/bin/bash

server="web1.example.com"

if [[ -n "$server" ]]; then
	cat <<-EOF
		Server: $server
		Checked: yes
	EOF
fi
```

When you run it with `bash heredoc-tabs.sh`, the tabs are gone:

```text
Server: web1.example.com
Checked: yes
```

## Here-strings: <<<

A here-string passes one string to the stdin of a command. It is shorter than a here-document for a single line, and it works well with `read` to split a string into variables:

```bash
wc -w <<< "one two three"
read -r host ip status <<< "web1.example.com 203.0.113.10 ok"
echo "$host has IP $ip"
```

```text
3
web1.example.com has IP 203.0.113.10
```

## Writing to the screen and a file: tee

`tee` reads stdin and writes it both to the terminal and to a file. Use it when you want to watch the output and keep a copy. `tee -a` appends instead of overwriting:

```bash
ls /etc/hostname /nope 2>&1 | tee run.log
```

```text
ls: cannot access '/nope': No such file or directory
/etc/hostname
```

The same two lines are now in `run.log`. `tee` also solves a common problem with `sudo`. This incorrect command tries to write to a system file:

```bash
sudo echo "log_level=debug" > /etc/myapp.conf
```

```text
bash: /etc/myapp.conf: Permission denied
```

`sudo` only applies to `echo`. The redirection is done by your own shell, which runs as your normal user and cannot write to `/etc`. Run `tee` with `sudo` instead, so the process that writes the file has root rights. Add `-a` to append and `> /dev/null` to hide the copy that `tee` prints:

```bash
echo "log_level=debug" | sudo tee /etc/myapp.conf
echo "max_connections=50" | sudo tee -a /etc/myapp.conf > /dev/null
```

```text
log_level=debug
```

## Summary

| Operator | What it does |
|----------|--------------|
| `> file`, `>> file` | Write stdout to a file, replacing or appending |
| `2> file` | Write stderr to a file |
| `> file 2>&1`, `&> file` | Write both streams to one file (`&>` is Bash only) |
| `>&2` | Send output to stderr |
| `< file` | Read stdin from a file |
| `cmd1 \| cmd2`, `cmd1 \|& cmd2` | Send stdout (and with `\|&` also stderr) to `cmd2` |
| `<<EOF`, `<<'EOF'`, `<<-EOF` | Here-document: with expansion, without, with tabs removed |
| `<<< "text"` | Here-string |
| `\| tee file` | Show output and save it to a file |
| `/dev/null` | A file that discards everything |

With these operators you can connect commands and files in the way a script needs. The File Descriptors and Process Substitution chapter in part 2 goes further. In the next chapter you learn how to store lists of values in arrays.
