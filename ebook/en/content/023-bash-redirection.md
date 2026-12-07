# Redirection

Every command reads input and writes output. Redirection lets you choose where that input comes from and where the output goes: a file, another command, or nowhere at all. You will use it in almost every script you write, for example to save logs, hide noisy errors or pass data between commands.

## Standard streams and file descriptors

When a command starts, it gets three open streams. Each one has a number, called a file descriptor:

| Number | Name | Default | Used for |
|--------|------|---------|----------|
| 0 | stdin (standard input) | keyboard | input the command reads |
| 1 | stdout (standard output) | terminal | normal output |
| 2 | stderr (standard error) | terminal | error messages |

Both stdout and stderr go to your terminal, so they look the same. They are separate streams, though, and you can send them to different places.

The examples below use `ls` with one file that exists and one that does not, so you get one line on each stream:

```bash
ls /etc/hostname /nope
```

```text
ls: cannot access '/nope': No such file or directory
/etc/hostname
```

The first line came from stderr and the second line from stdout.

## Writing output to a file: > and >>

The `>` operator sends stdout to a file. It creates the file if it does not exist and replaces its contents if it does:

```bash
echo "Hello" > greeting.txt
echo "Bye" > greeting.txt
cat greeting.txt
```

```text
Bye
```

The first line was overwritten. To add to the end of a file instead, use `>>`:

```bash
echo "Hello again" >> greeting.txt
cat greeting.txt
```

```text
Bye
Hello again
```

`>` is a short form of `1>`, which means "file descriptor 1 to this file". Be careful with `>` on files you care about: it empties the file before the command even runs.

## Redirecting errors: 2>

Now redirect only stdout of the `ls` command:

```bash
ls /etc/hostname /nope > out.txt
```

```text
ls: cannot access '/nope': No such file or directory
```

The error still shows on the terminal, because `>` only moves stdout. To redirect stderr, put its number in front of the operator:

```bash
ls /etc/hostname /nope > out.txt 2> err.txt
cat out.txt
cat err.txt
```

```text
/etc/hostname
ls: cannot access '/nope': No such file or directory
```

`2>>` appends errors to a file, the same way `>>` does for normal output.

In your own scripts, send error messages to stderr with `>&2`. That way a user who saves the output of your script to a file still sees the errors:

```bash
echo "Error: config file not found" >&2
```

## Both streams in one file: 2>&1

To save everything in one file, redirect stdout to the file and then point stderr to the same place as stdout:

```bash
ls /etc/hostname /nope > all.txt 2>&1
cat all.txt
```

```text
ls: cannot access '/nope': No such file or directory
/etc/hostname
```

`2>&1` means "send file descriptor 2 to wherever file descriptor 1 goes right now". The `&` tells Bash that `1` is a file descriptor and not a file named `1`.

### Why the order matters

Bash applies redirections from left to right. If you swap the two parts, the result is incorrect and the error is not saved:

```bash
ls /etc/hostname /nope 2>&1 > all.txt
```

```text
ls: cannot access '/nope': No such file or directory
```

Here is what happened:

1. `2>&1` points stderr to where stdout goes at that moment: the terminal.
2. `> all.txt` then moves stdout to the file. Stderr stays on the terminal.

So `> file 2>&1` puts both streams in the file, while `2>&1 > file` puts only stdout in the file.

### The &> shortcut

Bash has a shorter form that redirects both streams at once:

```bash
ls /etc/hostname /nope &> all.txt
```

It does the same thing as `> all.txt 2>&1`. To append both streams, use `&>>`:

```bash
ls /etc/hostname /nope &>> all.txt
cat all.txt
```

```text
ls: cannot access '/nope': No such file or directory
/etc/hostname
ls: cannot access '/nope': No such file or directory
/etc/hostname
```

`&>` and `&>>` are Bash features (`&>>` needs Bash 4 or newer). In a script that must run with `sh`, use `> file 2>&1`.

## Discarding output: /dev/null

`/dev/null` is a special file that throws away everything written to it. Use it to hide output you do not need:

```bash
ls /etc/hostname /nope 2> /dev/null
```

```text
/etc/hostname
```

To hide all output and only check whether a command worked, discard both streams and test the exit status:

```bash
if id alex &> /dev/null; then
    echo "User alex exists"
fi
```

```text
User alex exists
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

Compare it with `wc -l names.txt`, which prints `3 names.txt`. With `<`, the command reads a stream and does not know the file name.

You will often see `<` at the end of a `while` loop that reads a file line by line:

```bash
while read -r name; do
    echo "Hello, $name"
done < names.txt
```

```text
Hello, alex
Hello, sam
Hello, kim
```

## Pipes: | and |&

A pipe `|` connects the stdout of one command to the stdin of the next. Each command does one job, and together they answer a question. This pipeline counts how many users have each login shell:

```bash
cut -d: -f7 /etc/passwd | sort | uniq -c | sort -rn
```

```text
     16 /usr/sbin/nologin
      3 /bin/bash
      1 /bin/sync
```

A pipe only carries stdout. Errors still go to the terminal:

```bash
ls /etc/hostname /nope | wc -l
```

```text
ls: cannot access '/nope': No such file or directory
1
```

To send stderr through the pipe too, use `2>&1 |` or the Bash shortcut `|&` (Bash 4 or newer):

```bash
ls /etc/hostname /nope |& wc -l
```

```text
2
```

## Here-documents: <<

A here-document passes several lines of text to a command as its stdin. The text ends at a line that contains only the delimiter word. `EOF` is the usual choice, but any word works:

```bash
name="Alex"
cat <<EOF
Hello, $name
Today is $(date +%A)
EOF
```

```text
Hello, Alex
Today is Monday
```

Variables and command substitutions are expanded inside the text. This makes here-documents a good way to write configuration files from a script:

```bash
server="web1.example.com"
cat > app.conf <<EOF
host=$server
port=8080
EOF
cat app.conf
```

```text
host=web1.example.com
port=8080
```

### Turning off expansion: <<'EOF'

Put quotes around the delimiter to keep the text exactly as written. Use this when the text contains `$` signs that belong to something else, such as a PHP file or another script:

```bash
cat <<'EOF'
Hello, $name
Today is $(date +%A)
EOF
```

```text
Hello, $name
Today is $(date +%A)
```

### Indenting with <<-EOF

Inside an `if` block or a function, you may want to indent the here-document so it matches your code. With `<<-`, Bash removes leading tab characters from each line and from the closing delimiter. It does not remove spaces, so this only works if you indent with tabs.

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

```bash
bash heredoc-tabs.sh
```

```text
Server: web1.example.com
Checked: yes
```

## Here-strings: <<<

A here-string passes one string to the stdin of a command. It is shorter than a here-document for a single line:

```bash
wc -w <<< "one two three"
```

```text
3
```

It works well with `read` to split a string into variables:

```bash
read -r host ip status <<< "web1.example.com 203.0.113.10 ok"
echo "$host has IP $ip"
```

```text
web1.example.com has IP 203.0.113.10
```

## Writing to the screen and a file: tee

`tee` reads stdin and writes it both to the terminal and to a file. Use it when you want to watch the output and keep a copy:

```bash
ls /etc/hostname /nope 2>&1 | tee run.log
```

```text
ls: cannot access '/nope': No such file or directory
/etc/hostname
```

The same two lines are now in `run.log`. Use `tee -a` to append instead of overwriting.

### Writing to root-owned files with sudo tee

A common mistake is this incorrect way to write to a system file:

```bash
sudo echo "log_level=debug" > /etc/myapp.conf
```

```text
bash: /etc/myapp.conf: Permission denied
```

`sudo` only applies to `echo`. The redirection is done by your own shell, which runs as your normal user and cannot write to `/etc`. The fix is to run `tee` with `sudo`, so the process that writes the file has root rights:

```bash
echo "log_level=debug" | sudo tee /etc/myapp.conf
```

```text
log_level=debug
```

To append and hide the copy that `tee` prints to the terminal:

```bash
echo "max_connections=50" | sudo tee -a /etc/myapp.conf > /dev/null
```

## Summary

| Operator | What it does |
|----------|--------------|
| `> file` | Write stdout to a file, replacing its contents |
| `>> file` | Append stdout to a file |
| `2> file` | Write stderr to a file |
| `> file 2>&1` | Write stdout and stderr to the same file |
| `&> file` | Same as `> file 2>&1` (Bash only) |
| `&>> file` | Append stdout and stderr (Bash 4+) |
| `>&2` | Send output to stderr |
| `< file` | Read stdin from a file |
| `cmd1 \| cmd2` | Send stdout of `cmd1` to stdin of `cmd2` |
| `cmd1 \|& cmd2` | Send stdout and stderr to `cmd2` (Bash 4+) |
| `<<EOF` | Here-document with expansion |
| `<<'EOF'` | Here-document without expansion |
| `<<-EOF` | Here-document with leading tabs removed |
| `<<< "text"` | Here-string |
| `\| tee file` | Show output and save it to a file |
| `/dev/null` | A file that discards everything |

With these operators you can connect commands and files in any way a script needs. The next chapter uses several of them, including here-documents, to install WordPress with a single script.
