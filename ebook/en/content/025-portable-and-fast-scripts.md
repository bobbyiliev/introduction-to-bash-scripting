# Portable and Fast Scripts

A script that works on your laptop can fail on a server with a different shell, or on a Mac. A script that is fast on 10 lines can take minutes on 100,000. This chapter shows what to watch for when a script must run on other systems, and how to make loops fast.

## Bash and POSIX sh

POSIX is a standard that describes a basic shell, `sh`. Bash supports all of it and adds many features, such as `[[ ]]`, arrays and `{1..5}`. Which program `/bin/sh` is depends on the system: `dash` on Debian and Ubuntu, Bash on Fedora and RHEL, BusyBox on Alpine, and Bash 3.2 on macOS. So a script that starts with `#!/bin/sh`, or that you start with `sh script.sh`, may not run in Bash. Save this as `greet.sh`. It says `sh` in the first line but uses Bash features:

```bash
#!/bin/sh
name="Alex"

if [[ $name == A* ]]; then
    echo "Name starts with A"
fi

for i in {1..3}; do
    echo "Item $i"
done
```

Run it with Bash, and then with `sh`, which is `dash` on Ubuntu:

```bash
bash greet.sh
sh greet.sh
echo "Exit code: $?"
```

```text
Name starts with A
Item 1
Item 2
Item 3
greet.sh: 4: [[: not found
Item {1..3}
Exit code: 0
```

`dash` has no `[[` command and no brace expansion, so the test fails and the loop runs once with the text `{1..3}`. The exit code is still 0, so nothing tells you that the script went wrong. The rule: if a script uses Bash features, start it with `#!/bin/bash` and run it with `bash`. Use `#!/bin/sh` only for scripts that must run where Bash may not be installed, such as small containers.

ShellCheck reads the first line of a script and checks it for that shell. For `greet.sh`, it finds every Bash feature:

```bash
shellcheck greet.sh
```

```text
In greet.sh line 4:
if [[ $name == A* ]]; then
   ^---------------^ SC3010 (warning): In POSIX sh, [[ ]] is undefined.
            ^-- SC3014 (warning): In POSIX sh, == in place of = is undefined.


In greet.sh line 8:
for i in {1..3}; do
         ^----^ SC3009 (warning): In POSIX sh, brace expansion is undefined.
...
```

This POSIX version passes ShellCheck. Save it as `greet-posix.sh`. Both `dash greet-posix.sh` and `busybox sh greet-posix.sh` print the same four lines as the Bash run above:

```bash
#!/bin/sh
name="Alex"
case $name in
    A*) echo "Name starts with A" ;;
esac
i=1
while [ "$i" -le 3 ]; do
    echo "Item $i"
    i=$((i + 1))
done
```

Testing in one `sh` is not enough, though: `busybox sh` accepts `[[ ]]`, while `dash` does not. ShellCheck checks against the standard, so run it on every `#!/bin/sh` script.

## Bash features to avoid in sh scripts

These Bash features most often end up in `sh` scripts by mistake:

| Bash | POSIX sh |
|------|----------|
| `[[ $a == b* ]]` | `[ "$a" = "b" ]`, and `case` for patterns |
| `{1..5}` | a `while` loop with `$((i + 1))` |
| arrays | `set -- a b c` and `"$@"` |
| `source file` | `. file` |
| `echo -e`, `echo -n` | `printf` |
| `&> file` | `> file 2>&1` |
| `<<< "$text"`, `<(command)` | a pipe or a temporary file |
| `${var,,}`, `${var/a/b}` | `tr`, `sed` (`${var#x}` and `${var%x}` are POSIX) |

Some of these fail without an error. In `dash`, `ls &> /dev/null` runs `ls` in the background and prints its output, because `dash` reads it as `ls &` followed by `> /dev/null`.

## macOS differences

macOS ships Bash 3.2 as `/bin/bash`, so associative arrays, `mapfile` and `${var,,}` fail there (the Bash Structure chapter shows how to install a newer Bash). It also ships the BSD versions of `sed`, `date` and `grep`, which differ from the GNU versions on Linux:

* `sed -i` needs a backup suffix on macOS. `sed -i 's/80/8080/' app.conf` fails there with the unclear error `command a expects \ followed by text`, because BSD `sed` takes `s/80/8080/` as the suffix. The macOS form `sed -i ''` fails on Linux. `sed -i.bak 's/80/8080/' app.conf` works on both, and you remove `app.conf.bak` afterwards.
* GNU `date -d '2 days ago'` is `date -v-2d` on macOS.
* `readlink -f` is missing before macOS 12.3. For the directory of a script, use `script_dir=$(cd "$(dirname "$0")" && pwd -P)`.
* `grep -P` does not exist on macOS. Use `grep -E` from the Pattern Matching and Regular Expressions chapter.

When you need GNU and BSD behavior in one script, test which version you have. GNU `date` knows `--version`, BSD `date` does not. This function prints the same date on Ubuntu and on macOS:

```bash
days_ago() {
    if date --version > /dev/null 2>&1; then
        date -d "$1 days ago" +%F
    else
        date -v-"$1"d +%F
    fi
}
days_ago 2
```

```text
2026-12-05
```

## Builtins are faster than external commands

Every external command, such as `expr`, `basename` or `sed`, starts a new process. That takes less than a millisecond, but it adds up in a loop. Builtins and parameter expansion (see the Parameter Expansion chapter) run inside the shell. Save this as `speed.sh`. `TIMEFORMAT` tells the `time` keyword to print only the elapsed seconds:

```bash
#!/bin/bash
TIMEFORMAT='%R seconds'
path="/var/log/nginx/access.log"

echo "expr:"
time for i in {1..1000}; do n=$(expr "$i" + 1); done
echo "\$(( )):"
time for i in {1..1000}; do n=$((i + 1)); done

echo "basename:"
time for i in {1..1000}; do name=$(basename "$path"); done
echo "\${path##*/}:"
time for i in {1..1000}; do name=${path##*/}; done
```

Running `bash speed.sh` prints:

```text
expr:
0.678 seconds
$(( )):
0.001 seconds
basename:
0.696 seconds
${path##*/}:
0.002 seconds
```

The builtins are several hundred times faster. `sed` on one string shows the same gap against `${path/nginx/apache2}`. Outside a loop, the difference does not matter, so use whatever is clearer there.

## Avoid a subshell for every line

The same problem hides in loops that read a file. To try the next examples, create a file with 5,000 users in the `/etc/passwd` format, and a web server log with 100,000 lines from 200 addresses:

```bash
seq 1 5000 | awk '{printf "user%d:x:%d:%d::/home/user%d:/bin/bash\n", $1, $1 + 500, $1 + 500, $1}' > users.txt
awk 'BEGIN {srand(1); for (i = 0; i < 100000; i++)
    printf "192.0.2.%d - - [07/Dec/2026:10:00:00 +0000] \"GET / HTTP/1.1\" 200 512\n", int(rand() * 200) + 1}' > access.log
```

The three commands below count the users with an ID of 5000 or more. The first loop starts two subshells and two `cut` processes for every line. In the second, `read` splits the line itself: with `IFS=:` it puts each field in its own variable, and `_` takes the fields you do not need. For a filter like this, one `awk` command is shorter still:

```bash
TIMEFORMAT='%R seconds'
time while IFS= read -r line; do
    user=$(echo "$line" | cut -d: -f1)
    uid=$(echo "$line" | cut -d: -f3)
    if (( uid >= 5000 )); then echo "$user"; fi
done < users.txt | wc -l
time while IFS=: read -r user _ uid _; do
    if (( uid >= 5000 )); then echo "$user"; fi
done < users.txt | wc -l
time awk -F: '$3 >= 5000 {print $1}' users.txt | wc -l
```

```text
501
9.105 seconds
501
0.016 seconds
501
0.002 seconds
```

To read a whole file into an array, `mapfile` (from the Bash Arrays chapter) is much faster than a `while read` loop that adds one element at a time. On a file with 200,000 lines:

```bash
seq 1 200000 > numbers.txt
time { lines=(); while IFS= read -r line; do lines+=("$line"); done < numbers.txt; }
time mapfile -t lines < numbers.txt
```

```text
0.540 seconds
0.013 seconds
```

The same idea helps with pipelines. A loop that runs a pipeline for every item reads the input again each time. This finds the IP address with the most requests in `access.log`, and `grep` reads the file once for each of the 200 addresses. The `awk` command below it counts all addresses in one pass with an associative array, as the Text Processing with grep, sed and awk chapter shows:

```bash
time for ip in $(cut -d' ' -f1 access.log | sort -u); do
    printf '%s %s\n' "$(grep -c "^$ip " access.log)" "$ip"
done | sort -rn | head -n 1
time awk '{count[$1]++} END {for (ip in count) print count[ip], ip}' access.log | sort -rn | head -n 1
```

```text
560 192.0.2.102
1.005 seconds
560 192.0.2.102
0.012 seconds
```

## When to use another language

Bash is good at starting programs, connecting them with pipes and working with files. Consider another language when a script needs:

* Nested data, a lot of JSON, math with decimals, or dates in many time zones.
* Careful error handling across many steps, or unit tests for many functions.
* More than a few hundred lines, or many people working on it.

Python is installed on most Linux systems and is a common next step. Go is a good choice when you want to ship one binary without dependencies. A Bash script that runs a few commands in order is still the right tool for that job, so do not rewrite a working script only because it is in Bash.

Portable scripts use the right shebang and pass ShellCheck. Fast scripts let Bash and `awk` do the work instead of starting a process for every line. The next chapter shows how to test your scripts and run those tests in CI.
