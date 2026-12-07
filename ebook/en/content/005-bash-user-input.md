# Bash User Input

Scripts often need information from the person who runs them: a name, a choice or a password. The `read` command waits for the user to type a line and stores it in a variable.

## Reading a line with read

Save this as `greet.sh`:

```bash
#!/bin/bash

echo "What is your name?"
read -r name

echo "Hello, $name. Welcome to the team."
```

When you run it, the script waits until you type your name and press Enter:

```text
What is your name?
Alex
Hello, Alex. Welcome to the team.
```

## Why you should use read -r

Without `-r`, `read` treats a backslash as a special character and removes it. With `-r`, it keeps the input exactly as the user typed it:

```bash
read path <<< 'C:\Users\alex'
echo "$path"

read -r path <<< 'C:\Users\alex'
echo "$path"
```

```text
C:Usersalex
C:\Users\alex
```

The `<<<` sends a string to the command as its input, so you can test `read` without typing. Always use `read -r` unless you have a reason not to.

## Showing a prompt with -p

The `-p` option prints a prompt on the same line where the user types, so you do not need a separate `echo`. Change `greet.sh` to this:

```bash
#!/bin/bash

read -rp "What is your name? " name
echo "Hello, $name. Welcome to the team."
```

```text
What is your name? Alex
Hello, Alex. Welcome to the team.
```

## Reading several values

If you give `read` more than one variable name, it splits the line at spaces. The last variable gets the rest of the line. Save this as `fullname.sh`:

```bash
#!/bin/bash

read -rp "First and last name: " first last
echo "First: $first"
echo "Last: $last"
```

```text
First and last name: Alex Doe
First: Alex
Last: Doe
```

## Hiding passwords with -s

The `-s` option stops the terminal from showing what the user types. Save this as `login.sh`:

```bash
#!/bin/bash

read -rp "Username: " username
read -rsp "Password: " password
echo

echo "Logging in as $username (password is ${#password} characters long)"
```

```text
Username: alex
Password:
Logging in as alex (password is 11 characters long)
```

The password does not appear on the screen. Because the Enter key is not shown either, the empty `echo` after `read` moves the cursor to a new line.

## Setting a timeout with -t

The `-t` option sets how many seconds `read` waits. If the user types nothing in that time, `read` fails, and you can handle that with `if`. Save this as `confirm.sh`:

```bash
#!/bin/bash

if read -rt 5 -p "Continue? [y/N] " answer; then
    echo "You answered: $answer"
else
    echo
    echo "No answer after 5 seconds. Stopping."
    exit 1
fi
```

If the user does not answer:

```text
Continue? [y/N]
No answer after 5 seconds. Stopping.
```

This is useful in scripts that can also run without a person at the keyboard. You learn more about `if` in the Conditionals chapter.

## Default values

If the user presses Enter without typing anything, the variable is empty. Use `${variable:-default}` from the previous chapter to fall back to a default. Show the default in the prompt so the user knows about it. Save this as `port.sh`:

```bash
#!/bin/bash

read -rp "Port [8080]: " port
port=${port:-8080}

echo "Starting the server on port $port"
```

When the user only presses Enter:

```text
Port [8080]:
Starting the server on port 8080
```

When the user types a value:

```text
Port [8080]: 3000
Starting the server on port 3000
```

## Reading a file line by line

`read` can also read from a file instead of the keyboard. Put it in a `while` loop to process a file one line at a time. Say you have a file `servers.txt`:

```text
web1.example.com
web2.example.com
db1.example.com
```

Save this as `check-servers.sh`:

```bash
#!/bin/bash

while IFS= read -r server; do
    echo "Checking $server"
done < servers.txt
```

```text
Checking web1.example.com
Checking web2.example.com
Checking db1.example.com
```

The `< servers.txt` at the end sends the file to the loop. `IFS=` keeps spaces at the start and end of each line, and `-r` keeps backslashes. The Loops chapter explains `while` loops in more detail.

## Summary

* `read -r name` reads one line into `name`. Always use `-r`.
* `-p` shows a prompt, `-s` hides the input and `-t` sets a timeout in seconds.
* `${name:-default}` gives a default when the user only presses Enter.
* `while IFS= read -r line; do ...; done < file` reads a file line by line.

In the next chapter you learn how to add comments to your scripts.
