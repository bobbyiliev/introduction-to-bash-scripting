# Running Scripts on Multiple Servers

If you look after more than one server, you often need to run the same check or command on all of them. With SSH and a short Bash loop, you can run a script that lives on your own computer on every server, without copying it to each one and without logging in to each server by hand.

The examples use three servers, `web1.example.com`, `web2.example.com` and `web3.example.com`, and a user called `alex` that exists on all of them.

## Set up SSH keys

A script cannot type a password for you, so first set up SSH key login. Create a key pair on your own computer. Press Enter to accept the default file, and set a passphrase if you want one:

```bash
ssh-keygen -t ed25519 -C "alex@example.com"
```

```text
Generating public/private ed25519 key pair.
...
Your identification has been saved in /home/alex/.ssh/id_ed25519
Your public key has been saved in /home/alex/.ssh/id_ed25519.pub
...
```

Then copy the public key to each server with `ssh-copy-id`. It asks for the server password one last time. The first time you connect to a server, `ssh` also asks you to confirm the server's host key: type `yes`.

```bash
ssh-copy-id alex@web1.example.com
```

```text
/usr/bin/ssh-copy-id: INFO: Source of key(s) to be installed: "/home/alex/.ssh/id_ed25519.pub"
...
Number of key(s) added: 1

Now try logging into the machine, with: "ssh 'alex@web1.example.com'"
and check to make sure that only the key(s) you wanted were added.
```

Repeat this for `web2.example.com` and `web3.example.com`. From now on, `ssh alex@web1.example.com` logs you in without a password. If you set a passphrase, run `ssh-add` once per session so you do not have to type it for every server.

## Run a command on a remote server

Put a command after the host name and `ssh` runs it on the server, prints the output on your screen, and logs out:

```bash
ssh alex@web1.example.com uptime
```

```text
 12:13:12 up 15 days, 8 min,  0 users,  load average: 0.22, 0.16, 0.16
```

Be careful with quotes. In double quotes, your local shell expands variables and `$(...)` before `ssh` sends the command. In single quotes, the remote shell does it:

```bash
ssh alex@web1.example.com "echo Running on $(hostname)"
ssh alex@web1.example.com 'echo Running on $(hostname)'
```

```text
Running on laptop
Running on web1
```

The first line ran `hostname` on your own computer (called `laptop` here). The second ran it on the server.

## Run a local script on a remote server

For more than one command, write a script. Save this as `remote_check.sh`:

```bash
#!/bin/bash
# Print a short health report for the server this runs on.

echo "Host:   $(hostname)"
echo "OS:     $(. /etc/os-release && echo "$PRETTY_NAME")"
echo "Uptime: $(uptime -p)"
echo "Load:   $(cut -d ' ' -f 1-3 /proc/loadavg)"
echo "Memory: $(free -h | awk '/^Mem:/ {print $3 " used of " $2}')"
echo "Disk:   $(df -h / | awk 'NR == 2 {print $5 " of / used"}')"
```

The script stays on your computer. `bash -s` tells the remote Bash to read the script from standard input, and `<` sends the file there:

```bash
ssh alex@web1.example.com 'bash -s' < remote_check.sh
```

```text
Host:   web1
OS:     Ubuntu 26.04.1 LTS
Uptime: up 2 weeks, 1 day, 8 minutes
Load:   0.22 0.16 0.16
Memory: 5.9Gi used of 22Gi
Disk:   35% of / used
```

To pass arguments to the script, add them after `--`, for example `ssh alex@web1.example.com 'bash -s' -- --verbose < remote_check.sh`. Inside the script they are `$1`, `$2` and so on, as usual.

## Loop over a list of servers

Keep the server names in a file, one per line. Save this as `servers.txt`:

```text
web1.example.com
web2.example.com
web3.example.com
```

A `while read` loop goes through the file line by line. There is one trap here. The loop reads the file from standard input, and `ssh` also reads standard input. So the first `ssh` swallows the rest of the file, and the loop stops after one server.

**Incorrect:**

```bash
while read -r server; do
    echo "== $server"
    ssh "alex@$server" uptime
done < servers.txt
```

```text
== web1.example.com
 12:13:20 up 15 days, 8 min,  0 users,  load average: 0.93, 0.31, 0.20
```

The `-n` option tells `ssh` not to read standard input (the same as adding `< /dev/null`). Now the loop reaches every server:

```bash
while read -r server; do
    echo "== $server"
    ssh -n "alex@$server" uptime
done < servers.txt
```

```text
== web1.example.com
 12:13:20 up 15 days, 8 min,  0 users,  load average: 0.93, 0.31, 0.20
== web2.example.com
 12:13:20 up 15 days, 8 min,  0 users,  load average: 0.93, 0.31, 0.20
== web3.example.com
 12:13:20 up 15 days, 8 min,  0 users,  load average: 0.93, 0.31, 0.20
```

When you send a script with `'bash -s' < remote_check.sh`, standard input already comes from the script file, so you do not need `-n`:

```bash
while read -r server; do
    echo "== $server"
    ssh "alex@$server" 'bash -s' < remote_check.sh
done < servers.txt
```

```text
== web1.example.com
Host:   web1
OS:     Ubuntu 26.04.1 LTS
...
== web2.example.com
Host:   web2
OS:     Ubuntu 26.04.1 LTS
...
== web3.example.com
Host:   web3
OS:     Ubuntu 26.04.1 LTS
...
```

## Run on all servers in parallel

The loop above handles one server at a time. With many servers, or a slow script, that takes a long time. Put `&` after a command to run it in the background, and use `wait` to wait until all background jobs have finished.

When jobs run at the same time, their output gets mixed on the screen. So write the output of each server to its own log file, and print one status line per server. Save this as `run-on-all.sh`:

```bash
#!/bin/bash
# Run a local script on every server in a list, in parallel.
# Usage: ./run-on-all.sh servers.txt remote_check.sh

servers_file="$1"
script="$2"
log_dir="logs"

if [[ ! -f "$servers_file" || ! -f "$script" ]]; then
    echo "Usage: $0 SERVERS_FILE SCRIPT" >&2
    exit 1
fi

mkdir -p "$log_dir"

run_on() {
    local server="$1"
    local log="${log_dir}/${server}.log"

    if ssh -o BatchMode=yes -o ConnectTimeout=5 "alex@${server}" 'bash -s' < "$script" > "$log" 2>&1; then
        echo "OK      ${server}"
    else
        echo "FAILED  ${server} (see ${log})"
    fi
}

while read -r server; do
    # Skip empty lines and comments
    [[ -z "$server" || "$server" == \#* ]] && continue
    run_on "$server" &
done < "$servers_file"

wait
echo "Done. Output is in ${log_dir}/"
```

A few details:

* `BatchMode=yes` makes `ssh` fail instead of stopping to ask for a password, which would hang a background job.
* `ConnectTimeout=5` gives up on a server that does not answer within 5 seconds.
* `> "$log" 2>&1` keeps the output and the errors of each server in its own file.
* The `if` checks the exit code of `ssh`, which is the exit code of the remote script, or 255 if the connection failed.

Make it executable and run it:

```bash
chmod +x run-on-all.sh
./run-on-all.sh servers.txt remote_check.sh
```

```text
OK      web2.example.com
OK      web1.example.com
FAILED  web3.example.com (see logs/web3.example.com.log)
Done. Output is in logs/
```

The order of the lines changes from run to run, because the servers answer at different times. Here `web3.example.com` did not respond. Its log file shows why:

```bash
head -n 1 logs/web3.example.com.log
```

```text
Connection timed out during banner exchange
```

The logs of the other servers hold the report from `remote_check.sh`:

```bash
cat logs/web2.example.com.log
```

```text
Host:   web2
OS:     Ubuntu 26.04.1 LTS
Uptime: up 2 weeks, 1 day, 8 minutes
Load:   0.78 0.30 0.20
Memory: 5.9Gi used of 22Gi
Disk:   35% of / used
```

## When to use other tools

A Bash loop over SSH works well for a handful of servers and quick checks. For larger fleets, or when you need to keep servers in a known state, look at a configuration management tool such as [Ansible](https://docs.ansible.com/). It also uses SSH, but adds inventories, retries and repeatable tasks.

In the next chapter, you will learn how to work with JSON data in Bash using `jq`.
