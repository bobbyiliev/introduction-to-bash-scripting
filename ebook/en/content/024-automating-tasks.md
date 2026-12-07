# Automating Tasks

A script is most useful when it runs without you: a backup every night, a disk check every 15 minutes. This chapter shows how to schedule scripts with cron and systemd timers, stop two copies from running at once, log and send alerts, and run a script on several servers. The examples schedule this small script. Save it as `/home/alex/bin/disk-check.sh` and make it executable with `chmod +x`:

```bash
#!/bin/bash
used=$(df --output=pcent / | tail -n 1 | tr -d ' %')
echo "$(date '+%F %T') Disk usage on / is ${used}%"
```

## Scheduling with cron

`cron` is a service that runs commands on a schedule. Each user has a list of jobs called a crontab. Every line has five time fields (minute, hour, day of month, month and day of week) and then the command. A `*` means "every", and `*/5` in the minute field means every 5 minutes. `0 3 * * *` runs at 03:00 every day, `30 8 * * 1-5` at 08:30 from Monday to Friday, and `@reboot` once when the server starts. Run `crontab -e` to edit your jobs and `crontab -l` to print them.

### The cron environment

Most cron problems come from one fact: cron does not run your login shell. A job that writes `env` to a file shows what a job gets:

```text
HOME=/home/alex
LOGNAME=alex
PATH=/usr/bin:/bin
SHELL=/bin/sh
PWD=/home/alex
```

In your terminal, `PATH` also has `~/bin`, `/usr/local/bin` and `/usr/sbin`. In cron, a command from there fails with `/bin/sh: 1: disk-check.sh: not found`, even though it works when you type it. A few rules avoid these problems:

* Use full paths for scripts and files, or set `PATH` at the top of the crontab.
* The job starts in your home directory. If the script reads files next to itself, `cd` there first.
* Send the output to a log file with `>> file 2>&1`. Otherwise cron emails it to `MAILTO`, or throws it away if the server cannot send mail. `MAILTO=""` turns the email off.

A crontab that follows these rules:

```text
MAILTO=alex@example.com
PATH=/usr/local/bin:/usr/bin:/bin

# minute hour day-of-month month day-of-week command
*/5 * * * * /home/alex/bin/disk-check.sh >> /home/alex/disk-check.log 2>&1
0 3 * * * cd /home/alex/app && ./backup.sh >> /home/alex/backup.log 2>&1
```

## Scheduling with systemd timers

systemd timers are the modern option on Linux. They need more setup than one crontab line, but every run gets an exit status and logs in the journal, and a run that was missed while the server was off can run later. A timer needs two unit files. The service says what to run. Save it as `/etc/systemd/system/disk-check.service`:

```ini
[Service]
Type=oneshot
User=alex
ExecStart=/home/alex/bin/disk-check.sh
```

The timer has the same name and says when to run it. Save it as `/etc/systemd/system/disk-check.timer`:

```ini
[Timer]
OnCalendar=*:0/15
Persistent=true

[Install]
WantedBy=timers.target
```

`OnCalendar=*:0/15` means every 15 minutes. Other values are `hourly`, `daily` or `Mon..Fri 08:30`, and `systemd-analyze calendar 'Mon..Fri 08:30'` shows when such a value runs next. `Persistent=true` runs a missed job as soon as the server is back on. The [systemd.timer manual](https://www.freedesktop.org/software/systemd/man/latest/systemd.timer.html) lists all options.

Load the files and start the timer. `systemctl list-timers` then shows when it runs next. To test the job without waiting, start the service by hand. Its output goes to the journal, and `journalctl -u` reads it:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now disk-check.timer
sudo systemctl start disk-check.service
sudo journalctl -u disk-check.service
```

```text
Created symlink '/etc/systemd/system/timers.target.wants/disk-check.timer' → '/etc/systemd/system/disk-check.timer'.
Dec 07 14:37:33 web1 systemd[1]: Starting disk-check.service...
Dec 07 14:37:33 web1 disk-check.sh[397]: 2026-12-07 14:37:33 Disk usage on / is 52%
Dec 07 14:37:33 web1 systemd[1]: disk-check.service: Deactivated successfully.
Dec 07 14:37:33 web1 systemd[1]: Finished disk-check.service.
```

## Only one copy at a time with flock

If a job runs longer than the time between two runs, cron starts a second copy while the first one is still working. Two backups that write the same file at the same time can break it. `flock` takes a lock on a file, and only one process can hold it. With `-n`, it fails at once instead of waiting:

```bash
flock -n /tmp/demo.lock sleep 5 &
sleep 1
flock -n /tmp/demo.lock echo "Second copy"
echo "Exit code: $?"
```

```text
Exit code: 1
```

The second command did not run, because the first one still held the lock. In a crontab, put `flock -n /tmp/disk-check.lock` in front of the command. Inside a script, open the lock file on a spare file descriptor and lock that, as the script in the alert section below does. The lock goes away when the process exits, even after a crash. A systemd timer never starts a service that is still running, so timers do not need `flock`.

## Logging with logger

`logger` writes a message to the system log, which is the journal on systemd systems. `-t` sets a tag, and `-p` sets the priority, such as `user.warning` or `user.err`:

```bash
logger -t disk-check "Disk usage on / is 52%"
logger -t disk-check -p user.warning "Disk usage on / is 91%"
sudo journalctl -t disk-check
```

```text
Dec 07 14:32:38 web1 disk-check[146]: Disk usage on / is 52%
Dec 07 14:32:38 web1 disk-check[147]: Disk usage on / is 91%
```

`sudo journalctl -t disk-check -p warning` shows only the second line. Your messages now sit next to the logs of all other services, with a time stamp, and the system rotates them for you.

## Sending an alert when something fails

A log only helps if someone reads it. For real problems, send an alert. Chat tools such as Slack, Microsoft Teams and Discord, and services such as ntfy, accept a webhook: an HTTP POST with a short JSON message. This version of `disk-check.sh` takes the lock, logs with `logger`, and calls a webhook when the disk is fuller than a limit:

```bash
#!/bin/bash
# Warn when the root file system is fuller than a limit.
set -euo pipefail

limit="${1:-80}"
webhook_url="${WEBHOOK_URL:?Set WEBHOOK_URL to your webhook address}"

# Exit if another copy is still running
exec 9> /tmp/disk-check.lock
flock -n 9 || exit 0

used=$(df --output=pcent / | tail -n 1 | tr -d ' %')
if (( used < limit )); then
    logger -t disk-check "Disk usage on / is ${used}%"
    exit 0
fi

message="$(hostname): disk usage on / is ${used}% (limit ${limit}%)"
logger -t disk-check -p user.warning "$message"

payload=$(jq -nc --arg text "$message" '{text: $text}')
if ! curl -fsS -m 10 -H 'Content-Type: application/json' \
        -d "$payload" "$webhook_url" > /dev/null; then
    logger -t disk-check -p user.err "Could not send the alert"
    exit 1
fi
```

`exec 9>` opens the lock file on file descriptor 9 (see the File Descriptors and Process Substitution chapter). `jq --arg` builds valid JSON even if the message has quotes in it. `curl -f` turns an HTTP error into a non-zero exit code, and `-m 10` gives up after 10 seconds. Set `WEBHOOK_URL` at the top of the crontab, or with `Environment=` in the service. With a limit of 50%, a test server that prints each request receives this. If the webhook cannot be reached, the script logs that and exits with 1, so `systemctl status` shows a failed run.

```text
POST /alert {"text":"web1: disk usage on / is 52% (limit 50%)"}
```

To send email instead, set up [msmtp](https://marlam.de/msmtp/), a small SMTP client, and replace the `curl` call with:

```bash
printf 'To: alex@example.com\nSubject: Disk alert\n\n%s\n' "$message" | msmtp -t
```

## Running a script on several servers

With SSH, you can run a script that lives on your computer on many servers. A script cannot type a password, so set up key login first: create a key with `ssh-keygen -t ed25519`, and copy it to each server with `ssh-copy-id alex@web1.example.com`. Put a command after the host name, and `ssh` runs it on the server. Use single quotes around it, so that variables and `$(...)` expand on the server and not on your computer. To run a whole local script, `bash -s` makes the remote Bash read it from standard input. Save this as `remote_check.sh`:

```bash
#!/bin/bash
echo "Host:   $(hostname)"
echo "Disk:   $(df -h / | awk 'NR == 2 {print $5 " of / used"}')"
```

```bash
ssh alex@web1.example.com 'bash -s' < remote_check.sh
```

```text
Host:   web1
Disk:   52% of / used
```

To go through a list of servers, put one name per line in `servers.txt` and read it with a `while` loop. There is one trap: `ssh` also reads standard input, so it eats the rest of the list and the loop stops after the first server. `ssh -n` stops this:

```bash
while read -r server; do
    ssh -n "alex@$server" hostname
done < servers.txt
```

```text
web1
web2
web3
```

One server at a time is slow when you have many. Run each `ssh` in the background with `&` and `wait` for all of them, as the Subshells, Jobs and Signals chapter shows, and write the output of each server to its own log file. Save this as `run-on-all.sh`:

```bash
#!/bin/bash
# Usage: ./run-on-all.sh servers.txt remote_check.sh
mkdir -p logs

while read -r server; do
    if ssh -o BatchMode=yes -o ConnectTimeout=5 "alex@$server" \
            'bash -s' < "$2" > "logs/$server.log" 2>&1; then
        echo "OK      $server"
    else
        echo "FAILED  $server (see logs/$server.log)"
    fi &
done < "$1"
wait
```

The `&` after `fi` runs the whole `if` in the background. `BatchMode=yes` makes `ssh` fail instead of asking for a password, and `ConnectTimeout=5` gives up on a server that does not answer. Here `web3.example.com` was down, and its log file says `Connection timed out during banner exchange`:

```bash
./run-on-all.sh servers.txt remote_check.sh
```

```text
OK      web1.example.com
OK      web2.example.com
FAILED  web3.example.com (see logs/web3.example.com.log)
```

This works well for a handful of servers and quick checks. When you manage many servers, or need to keep them in a known state, use [Ansible](https://docs.ansible.com/). It also works over SSH, and adds inventories, retries and tasks you can safely run again.

The next chapter shows how to write scripts that run in other shells and on other systems, and how to make them faster.
