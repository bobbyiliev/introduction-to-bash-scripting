# Creating an Interactive Menu

Some scripts are easier to use with a menu: the user picks a number, the script runs that task and shows the menu again. In this chapter, you build a menu for the server checks from the previous chapter, with a little color to make it easier to read.

## Reusing the checks from `status.sh`

The menu needs the functions from `status.sh` (`show_system`, `show_memory` and the others). Instead of copying them, load them with `source`. There is one problem: `status.sh` ends with `main "$@"`, so sourcing it would run all checks at once.

Open `status.sh` and replace the last line, `main "$@"`, with this:

```bash
if [[ "${BASH_SOURCE[0]}" == "$0" ]]; then
    main "$@"
fi
```

`$0` is the name of the script that is running, and `${BASH_SOURCE[0]}` is the name of the file this code is in. They are the same when you run `./status.sh`, so it still prints the full report. When another script sources `status.sh`, they are different, so only the functions are loaded.

## The menu script

Save this as `menu.sh`, in the same directory as `status.sh`:

```bash
#!/bin/bash
#
# menu.sh: an interactive menu for the checks in status.sh.

set -euo pipefail

# Load the check functions without running them.
source "$(dirname "$0")/status.sh"

# Use colors only when the output goes to a terminal.
if [[ -t 1 ]]; then
    green=$'\e[32m' red=$'\e[31m' bold=$'\e[1m' reset=$'\e[0m'
else
    green="" red="" bold="" reset=""
fi

paint() {
    printf '%s%s%s' "$1" "$2" "$reset"
}

show_menu() {
    printf '\n%s\n' "$(paint "$bold" "Server status menu")"
    printf '%s System information\n' "$(paint "$green" "1)")"
    printf '%s Load average\n' "$(paint "$green" "2)")"
    printf '%s Memory usage\n' "$(paint "$green" "3)")"
    printf '%s Disk usage\n' "$(paint "$green" "4)")"
    printf '%s Top processes\n' "$(paint "$green" "5)")"
    printf '%s All checks\n' "$(paint "$green" "6)")"
    printf '%s Exit\n' "$(paint "$green" "0)")"
}

while true; do
    show_menu
    printf 'Choose an option: '
    read -r choice || exit 0

    case "$choice" in
        1) show_system ;;
        2) show_load ;;
        3) show_memory ;;
        4) show_disk ;;
        5) show_top_processes ;;
        6) main ;;
        0) echo "Bye"; exit 0 ;;
        *) printf '%s\n' "$(paint "$red" "Invalid option: $choice")" ;;
    esac
done
```

How it works:

- `source` loads the functions from `status.sh`. `$(dirname "$0")` is the directory of `menu.sh`, so the script finds `status.sh` even when you start it from another directory.
- The color variables hold ANSI escape codes: `\e[32m` turns the text green, `\e[31m` red, `\e[1m` bold, and `\e[0m` resets it. `[[ -t 1 ]]` is true when the output goes to a terminal. When you redirect the output to a file, the variables are empty, so the file does not fill up with escape codes.
- `paint` prints a text in a color and resets the color after it.
- The `while true` loop shows the menu, reads the answer with `read -r`, and runs the matching function with `case`. The `*)` branch catches everything else.
- `read -r choice || exit 0` ends the script when there is no more input, for example when the user presses `Ctrl+D`.

If you prefer, `tput` gives you the same codes by name, and works with more terminal types: `green=$(tput setaf 2)`, `bold=$(tput bold)`, `reset=$(tput sgr0)`.

## Running the menu

```bash
chmod +x menu.sh
./menu.sh
```

Here is a session where the user picks `3`, then types a wrong option, and then exits with `0`:

```text
Server status menu
1) System information
2) Load average
3) Memory usage
4) Disk usage
5) Top processes
6) All checks
0) Exit
Choose an option: 3

== Memory ==
               total        used        free      shared  buff/cache   available
Mem:            22Gi       6.1Gi        13Gi       1.2Gi       4.6Gi        16Gi
Swap:           23Gi          0B        23Gi

Server status menu
...
Choose an option: 9
Invalid option: 9

Server status menu
...
Choose an option: 0
Bye
```

In the terminal, the numbers are green and the title is bold.

## A shorter menu with `select`

Bash also has a built-in `select` command that numbers the options and reads the answer for you. The `PS3` variable sets the prompt. Save this as `select.sh`:

```bash
#!/bin/bash

PS3="Choose a check: "

select check in "Memory" "Disk" "Quit"; do
    case "$check" in
        Memory) free -h ;;
        Disk) df -h / ;;
        Quit) break ;;
        *) echo "Invalid option: $REPLY" ;;
    esac
done
```

```text
1) Memory
2) Disk
3) Quit
Choose a check: 2
Filesystem      Size  Used Avail Use% Mounted on
overlay         152G   52G  100G  35% /
Choose a check: 7
Invalid option: 7
Choose a check: 3
```

`select` stores the chosen text in `check` and the number the user typed in `REPLY`. It shows the list only once; the user presses `Enter` on an empty line to see it again. `select` is good for quick menus. The `read` and `case` version gives you full control over how the menu looks.

In the next chapter, you will run scripts like these on many servers at once.
