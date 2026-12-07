# Writing Your First Bash Script

In this chapter, you put together what you have learned so far and write a complete script from start to finish. The script prints a short status report for a server: the kind of thing you want to see first when you log in to a machine that has a problem.

## Planning the script

Before you write any code, list what the script should show:

- The hostname, the kernel version and how long the server has been running
- The load average
- Memory usage
- Disk usage, with a warning when a disk is almost full
- The processes that use the most CPU

Each item becomes one function. That keeps the script easy to read, and you can add or remove checks later without touching the rest.

## Starting the script

Create a file called `status.sh` and open it in your text editor:

```bash
nano status.sh
```

Start with the shebang, a comment that says what the script does, and the safety options from the Writing Safer Scripts chapter:

```bash
#!/bin/bash
#
# status.sh: print a short status report for this server.

set -euo pipefail
```

## Your first function

Every check prints a title first, so start with a small helper function for that. `printf` gives you control over the format, and `\n` adds an empty line before the title:

```bash
section() {
    printf '\n== %s ==\n' "$1"
}
```

Then add the first check. `free -h` shows the memory usage in a human-readable format (`Gi` for gibibytes, `Mi` for mebibytes):

```bash
show_memory() {
    section "Memory"
    free -h
}

show_memory
```

Run the script:

```bash
bash status.sh
```

```text
== Memory ==
               total        used        free      shared  buff/cache   available
Mem:            22Gi       6.0Gi        14Gi       1.2Gi       3.8Gi        16Gi
Swap:           23Gi          0B        23Gi
```

The `available` column is the one to watch: it shows how much memory new programs can still use.

## Adding more functions: a challenge

Before you look at the full script below, try to write the other functions yourself. These commands will help:

- `hostname`, `uname -r` and `uptime -p` for the system information
- `/proc/loadavg` for the load average, and `nproc` for the number of CPUs
- `df -h` for disk usage
- `ps -eo pid,user,%cpu,%mem,comm --sort=-%cpu` for the processes

There is more than one correct way to write each check.

## The complete script

Here is one way to write it:

```bash
#!/bin/bash
#
# status.sh: print a short status report for this server.

set -euo pipefail

disk_warning=80

section() {
    printf '\n== %s ==\n' "$1"
}

show_system() {
    section "System"
    echo "Hostname: $(hostname)"
    echo "Kernel:   $(uname -r)"
    echo "Uptime:   $(uptime -p)"
}

show_load() {
    local load1 load5 load15
    read -r load1 load5 load15 _ < /proc/loadavg
    section "Load average"
    echo "1 min: $load1, 5 min: $load5, 15 min: $load15 ($(nproc) CPUs)"
}

show_memory() {
    section "Memory"
    free -h
}

show_disk() {
    local usage mount
    section "Disk usage"
    df -h /
    while read -r usage mount; do
        usage="${usage%\%}"
        if [[ "$usage" -ge "$disk_warning" ]]; then
            echo "Warning: $mount is ${usage}% full"
        fi
    done < <(df --output=pcent,target -x tmpfs -x devtmpfs | tail -n +2)
}

show_top_processes() {
    section "Top 5 processes by CPU"
    ps -eo pid,user,%cpu,%mem,comm --sort=-%cpu | head -n 6
}

main() {
    show_system
    show_load
    show_memory
    show_disk
    show_top_processes
}

main "$@"
```

A few things to notice:

- All variables are quoted, and the functions use `local` for their own variables.
- `show_load` reads the first three fields of `/proc/loadavg` with `read -r`. The `_` is a throwaway name for the rest of the line.
- `show_disk` loops over every mounted disk. `${usage%\%}` removes the `%` sign, so the number can be compared with `-ge`. The warning limit is a variable at the top, so it is easy to change.
- `ps --sort=-%cpu` sorts by CPU usage, highest first, and `head -n 6` keeps the header line and five processes.
- `main` calls the checks in order. To skip a check, remove one line.

## Running the script

Make the script executable and run it:

```bash
chmod +x status.sh
./status.sh
```

```text
== System ==
Hostname: web1
Kernel:   7.2.12-orbstack-00394-gbecdd6130068
Uptime:   up 2 weeks, 1 day, 14 minutes

== Load average ==
1 min: 0.57, 5 min: 0.49, 15 min: 0.32 (16 CPUs)

== Memory ==
               total        used        free      shared  buff/cache   available
Mem:            22Gi       6.0Gi        14Gi       1.2Gi       3.8Gi        16Gi
Swap:           23Gi          0B        23Gi

== Disk usage ==
Filesystem      Size  Used Avail Use% Mounted on
overlay         152G   53G   99G  35% /

== Top 5 processes by CPU ==
    PID USER     %CPU %MEM COMMAND
      1 alex      0.0  0.0 sleep
     11 alex      0.0  0.0 status.sh
     26 alex      0.0  0.0 ps
     27 alex      0.0  0.0 head
```

This output comes from a small test container, so the numbers are low. If a disk is 80% full or more, the report also prints a line such as `Warning: /var is 91% full` under the disk table.

Run `shellcheck status.sh` after every change. For this script, it prints nothing, which means it found no problems.

## Ideas to extend the script

- Add a check for failed services with `systemctl --failed`.
- Show the number of logged-in users with `who | wc -l`.
- Copy the script to `~/.local/bin/status`, as shown in the previous chapter, so you can run `status` from anywhere.
- Run it every hour from `cron` and save the output to a log file.

In the next chapter, you will build an interactive menu that lets the user pick which of these checks to run.

>{notice} This was initially posted on [DevDojo.com](https://devdojo.com/bobbyiliev/introduction-to-bash-scripting)
