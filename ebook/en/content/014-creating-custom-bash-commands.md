# Creating Custom Bash Commands

If you work in the terminal every day, you type some long commands again and again. You can turn them into short custom commands of your own. Bash gives you three ways to do that: aliases, functions and scripts in your `PATH`.

## Aliases

An alias is a short name for a longer command. As an example, a system administrator might often check how many connections a web server has on ports 80 and 443. This `ss` command counts them:

```bash
ss -plant | grep '80\|443' | grep -v LISTEN | wc -l
```

>{notice} `ss` comes with the `iproute2` package, which is installed by default on most modern Linux distributions. It replaces the older `netstat` command from `net-tools`, which is no longer installed by default on Ubuntu or Debian.

Typing that every time is slow. Create an alias called `conn` (short for connections) instead:

```bash
alias conn="ss -plant | grep '80\|443' | grep -v LISTEN | wc -l"
```

Now `conn` runs the whole command. You can also add a message before the number:

```bash
alias conn="echo 'Total connections on port 80 and 443:' ; ss -plant | grep '80\|443' | grep -v LISTEN | wc -l"
```

```bash
conn
```

```text
Total connections on port 80 and 443:
6
```

## Making aliases permanent

An alias that you type in the terminal is lost when you close it. To keep it, add the `alias` line to your shell startup file. On Ubuntu and most Linux systems, that is `~/.bashrc`:

```bash
nano ~/.bashrc
```

Add the alias at the end of the file, save it and exit. New terminals load the file automatically. To load it in the terminal that is already open, run `source ~/.bashrc`.

>{notice} On macOS, the default shell is zsh, which reads `~/.zshrc` instead. The same `alias` lines work there.

To list all aliases in your current shell, run `alias` with no arguments. To see what one name does, use `type`:

```bash
type conn
```

```text
conn is aliased to `echo 'Total connections on port 80 and 443:' ; ss -plant | grep '80\|443' | grep -v LISTEN | wc -l'
```

This helps when a command behaves in a way you do not expect: it may be an alias. To run the original command once, put a backslash in front of it, for example `\ls`. To remove an alias from the current shell, use `unalias conn`.

## Functions instead of aliases

An alias only replaces text at the start of a command. It cannot use arguments in the middle of the command, and it cannot have more than one step with logic. For that, use a function. This one creates a directory and moves into it:

```bash
mkcd() {
    mkdir -p "$1" && cd "$1" || return
}
```

Add it to `~/.bashrc` the same way as an alias, then run `source ~/.bashrc`:

```bash
mkcd projects/demo
pwd
```

```text
/home/alex/projects/demo
```

A good rule: use an alias for a short command with fixed options, and a function as soon as you need arguments, `if` statements or more than one line. A function in `~/.bashrc` runs in your current shell, so it can change the directory or set variables, which a script cannot do.

## Your own scripts as commands

For anything longer, write a script and put it in a directory that is in your `PATH`. Then you can run it by name from anywhere, like any other command. The usual place for your own commands is `~/.local/bin`, and you do not need `sudo` for it. Create the directory first:

```bash
mkdir -p ~/.local/bin
```

Then save this as `~/.local/bin/connections` (no `.sh` extension, so it looks like a normal command):

```bash
#!/bin/bash
#
# connections: count open TCP connections to a local port.

port="${1:-443}"
count=$(ss -Htn state established "( sport = :$port )" | wc -l)
echo "Open connections on port $port: $count"
```

Make it executable:

```bash
chmod +x ~/.local/bin/connections
```

On Ubuntu and Debian, the default `~/.profile` adds `~/.local/bin` to your `PATH` if the directory exists when you log in. After you create the directory for the first time, log out and back in, or run `source ~/.profile`. Now the script works from any directory:

```bash
connections
connections 22
```

```text
Open connections on port 443: 6
Open connections on port 22: 0
```

On other systems, check with `echo "$PATH"`. If `~/.local/bin` is missing, add this line to `~/.bashrc`:

```bash
export PATH="$HOME/.local/bin:$PATH"
```

Use `command -v connections` to see which file runs when you type a command name. To share a command with all users on a server, put it in `/usr/local/bin` instead, which needs `sudo`.

## Summary

- Use an alias for a short command with fixed options.
- Use a function when you need arguments or more than one step.
- Use a script in `~/.local/bin` for anything longer.
- Put aliases and functions in `~/.bashrc`, and reload it with `source ~/.bashrc`.

In the next chapter, you will put everything together and write a complete script from start to finish.

>{notice} This was initially posted on [DevDojo.com](https://devdojo.com/bobbyiliev/how-to-create-custom-bash-commands)
