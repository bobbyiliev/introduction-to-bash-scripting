# Subshells, Jobs and Signals

A script often starts other processes: in a subshell, in the background, or many at once. This chapter shows where a variable change is lost and why, how to run work in parallel and collect the results, and how a script can stop cleanly when someone presses `Ctrl+C` or a service manager stops it.

## Subshells: ( ) and { }

Both `( )` and `{ }` group commands. The difference is where they run. `( )` starts a subshell, a copy of the current shell. Variables and `cd` inside it do not change the main script. `{ }` runs the commands in the current shell:

```bash
name="Alex"
( name="Sam"; cd /etc && echo "Inside ( ): $name in $PWD" )
echo "After ( ):  $name in $PWD"
{ name="Sam"; cd /etc && echo "Inside { }: $name in $PWD"; }
echo "After { }:  $name in $PWD"
```

```text
Inside ( ): Sam in /etc
After ( ):  Alex in /home/alex
Inside { }: Sam in /etc
After { }:  Sam in /etc
```

`{ }` needs a space after `{` and a `;` or a new line before `}`. Use `( )` when you want to change directory for a few commands only, as in `(cd /var/www && tar -czf /tmp/site.tar.gz .)`. Use `{ }` to send the output of several commands to one place, as in `{ date; df -h; } > report.txt`.

### What runs in a subshell

A subshell starts for `( )`, but also for each part of a pipeline, for `$( )`, for a command with `&` and for process substitution. That is why a `while` loop at the end of a pipe loses its variables (see the File Descriptors and Process Substitution chapter). A subshell gets a copy of all variables, even those that are not exported, but it cannot change the originals. `$$` always holds the process ID (PID) of the main script, even inside a subshell. `$BASHPID` holds the PID of the current process:

```bash
echo "Main shell: \$\$=$$ BASHPID=$BASHPID"
( echo "( ):        \$\$=$$ BASHPID=$BASHPID" )
echo "\$( ):       $(echo "\$\$=$$ BASHPID=$BASHPID")"
```

```text
Main shell: $$=627 BASHPID=627
( ):        $$=627 BASHPID=628
$( ):       $$=627 BASHPID=629
```

## Background jobs

A command that ends with `&` runs in the background. The script goes on with the next line at once, and `$!` holds the PID of the job it started. `wait PID` waits for that job and returns its exit code, even if the job already finished. In this script, `sleep` stands in for real work, and the report job fails with exit code 3. Save it as `background.sh`:

```bash
#!/bin/bash

sleep 2 &
backup_pid=$!
(sleep 1; exit 3) &
report_pid=$!
echo "Started backup ($backup_pid) and report ($report_pid)"

wait "$backup_pid"
echo "backup exit code: $?"
wait "$report_pid"
echo "report exit code: $?"
echo "Total time: $SECONDS seconds"
```

```text
Started backup (632) and report (633)
backup exit code: 0
report exit code: 3
Total time: 2 seconds
```

The two tasks ran at the same time, so the script took 2 seconds and not 3. `wait` without arguments waits for all jobs, but always returns `0`, so use `wait PID` when you need to know whether a job failed. `wait -n` (Bash 4.3 or newer) waits for the next job to finish, whichever it is, and returns its exit code.

### Job control in the terminal

In an interactive shell you can manage jobs by hand. `jobs` lists them, `fg` brings a job to the foreground, `Ctrl+Z` stops the job in the foreground, and `bg` lets a stopped job continue in the background. `disown` removes a job from the list, so the shell does not stop it when you close the terminal. In this session, `$` is the prompt and `^Z` is `Ctrl+Z`:

```text
$ sleep 300 &
[1] 334
$ jobs
[1]+  Running                    sleep 300 &
$ fg
sleep 300
^Z
[1]+  Stopped                    sleep 300
$ bg
[1]+ sleep 300 &
$ disown %1
$ jobs
```

`%1` means job number 1. To start a long command that keeps running after you log out, use `nohup`, which ignores the hang-up signal: `nohup ./import.sh > import.log 2>&1 &`. For anything that must run for a long time, a systemd service is the better choice (see the Automating Tasks chapter).

## Running work in parallel with a limit

Starting hundreds of jobs at once can overload a server. `xargs -P` runs a command for each input line, with at most the given number of copies at a time. The `_` fills `$0` of the small `bash -c` script, so the server name lands in `$1`:

```bash
printf '%s\n' web1 web2 web3 web4 |
    xargs -P 2 -I {} bash -c 'sleep 1; echo "$(date +%T) checked $1"' _ {}
```

```text
14:36:39 checked web2
14:36:39 checked web1
14:36:40 checked web4
14:36:40 checked web3
```

Two checks ran in each second, and the order inside each pair is random. When the work is a function in your script, use `wait -n` and count the running jobs. This also counts the failures. Save this as `check-all.sh`:

```bash
#!/bin/bash

max_jobs=2
running=0
failed=0

check() {
    sleep 1
    echo "$(date +%T) checked $1"
    [[ $1 != web3 ]]    # web3 fails, to show the counting
}

for server in web1 web2 web3 web4 web5; do
    if (( running >= max_jobs )); then
        wait -n || failed=$((failed + 1))
        running=$((running - 1))
    fi
    check "$server" &
    running=$((running + 1))
done

for (( ; running > 0; running-- )); do
    wait -n || failed=$((failed + 1))
done

echo "Failed checks: $failed"
```

```text
14:39:05 checked web1
14:39:05 checked web2
14:39:06 checked web3
14:39:06 checked web4
14:39:07 checked web5
Failed checks: 1
```

## Stopping slow commands: timeout

`timeout` stops a command that runs too long. When the time is up, it sends the `TERM` signal and exits with code `124`. Some programs ignore `TERM`, so `timeout -k 10 300 ./backup.sh` sends `KILL` 10 seconds after the first 300 if the script still runs:

```bash
timeout 2 sleep 10
echo "Exit code: $?"
```

```text
Exit code: 124
```

## Signals

A signal is a short message from the system or another process, such as "stop now". `kill -l` lists all of them. These four are the ones you meet most:

| Signal | Number | Sent by | Can a script catch it |
|--------|--------|---------|-----------------------|
| `HUP` | 1 | closing the terminal | yes |
| `INT` | 2 | `Ctrl+C` | yes |
| `KILL` | 9 | `kill -9` | no |
| `TERM` | 15 | `kill`, `systemctl stop`, `docker stop` | yes |

`kill PID` sends `TERM`. Use `kill -INT PID` or `kill -HUP PID` for others. Only use `kill -9` when a process ignores `TERM`, because the process gets no chance to clean up.

### A clean stop with trap

The Writing Safer Scripts chapter used `trap ... EXIT` to remove temporary files. A trap on `INT` and `TERM` lets a long-running script finish its current work before it stops, instead of stopping in the middle. Save this as `worker.sh`:

```bash
#!/bin/bash

stop=0
trap 'echo "Got INT, finishing job $job"; stop=130' INT
trap 'echo "Got TERM, finishing job $job"; stop=143' TERM

job=1
while (( stop == 0 )); do
    echo "Working on job $job"
    sleep 1
    job=$((job + 1))
done

echo "Stopped cleanly"
exit "$stop"
```

Start it in the background, send it `TERM` after a few seconds and check how it ended. Bash runs the trap when the current command, here `sleep`, has finished. `Ctrl+C` in a terminal works the same way, because it sends `INT` to the script and to the `sleep` it runs:

```bash
bash worker.sh &
pid=$!
sleep 2.5
kill "$pid"
wait "$pid"
echo "Exit code: $?"
```

```text
Working on job 1
Working on job 2
Working on job 3
Got TERM, finishing job 3
Stopped cleanly
Exit code: 143
```

A process that a signal stops exits with code 128 plus the signal number: 130 for `INT` (2) and 143 for `TERM` (15). A script without a trap gets these codes on its own. `worker.sh` exits with the same codes, so the caller, for example a loop or a CI job, can tell that the script was stopped and did not finish all its work.

## Summary

- `( )` runs commands in a subshell, `{ }` in the current shell. Pipes, `$( )` and `&` also create subshells. `$BASHPID` shows the current process, `$$` the main script.
- `&` starts a background job, `$!` is its PID, and `wait PID` returns its exit code. `wait -n` waits for the next job.
- `xargs -P` or a `wait -n` loop runs work in parallel with a limit. `timeout` stops slow commands and exits with `124`.
- `trap '...' INT TERM` lets a script stop cleanly. Signals give exit codes 128 plus the signal number: 130 for `INT`, 143 for `TERM`.

See [Job Control](https://www.gnu.org/software/bash/manual/html_node/Job-Control.html) and [Signals](https://www.gnu.org/software/bash/manual/html_node/Signals.html) in the Bash manual for the details. The next chapter uses background jobs, `wait` and `timeout` to automate tasks on many servers.
