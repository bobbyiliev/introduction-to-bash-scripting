# Bash Conditionals

Conditionals let your script make decisions: run some commands when a test is true and other commands when it is false. In this chapter, you will use the tests from the previous chapter with `if`, `elif`, `else` and `case`.

## The if statement

An `if` statement runs commands only when a condition is true:

```bash
if [[ condition ]]; then
    commands
fi
```

The `fi` (`if` written backwards) closes the statement. You can also put `then` on its own line instead of after `;`. Both styles work, and this book uses `; then`.

Save this as `name.sh`:

```bash
#!/bin/bash

read -r -p "What is your name? " name

if [[ -z $name ]]; then
    echo "You did not enter a name."
fi
```

Run it and press Enter without typing a name:

```text
What is your name? 
You did not enter a name.
```

## if and else

The `else` part runs when the condition is false. Save this as `hello.sh`:

```bash
#!/bin/bash

read -r -p "What is your name? " name

if [[ -z $name ]]; then
    echo "You did not enter a name."
else
    echo "Hello, $name"
fi
```

```text
What is your name? Alex
Hello, Alex
```

Here is another common check. Some scripts should never run as the `root` user. The `EUID` variable holds the ID of the current user, and `root` has the ID `0`:

```bash
#!/bin/bash

if (( EUID == 0 )); then
    echo "Please do not run this script as root." >&2
    exit 1
fi

echo "Running as $(whoami)"
```

Running it as a normal user and then with `sudo` gives:

```text
Running as alex
Please do not run this script as root.
```

The error message goes to standard error with `>&2`, and `exit 1` stops the script with an exit status that tells the caller something went wrong. Put a check like this at the top of a script, before it does any work.

## elif

Use `elif` (short for "else if") when there are more than two cases. Bash checks the conditions from top to bottom and runs the first one that is true. Save this as `number.sh`:

```bash
#!/bin/bash

read -r -p "Enter a number: " num

if (( num > 0 )); then
    echo "The number is positive"
elif (( num < 0 )); then
    echo "The number is negative"
else
    echo "The number is zero"
fi
```

```text
Enter a number: -7
The number is negative
```

## Nested if statements

You can put an `if` statement inside another one:

```bash
#!/bin/bash

file="/etc/shadow"

if [[ -e $file ]]; then
    if [[ -r $file ]]; then
        echo "You can read $file"
    else
        echo "$file exists but is not readable"
    fi
else
    echo "$file does not exist"
fi
```

```text
/etc/shadow exists but is not readable
```

Keep nesting to one or two levels. Deeper nesting is hard to read, and you can often replace it with `elif` or with one test that uses `&&`, such as `[[ -e $file && -r $file ]]`.

## The case statement

When you compare one value against many options, a `case` statement is shorter and clearer than a long chain of `elif` statements. Save this as `car.sh`:

```bash
#!/bin/bash

read -r -p "Enter the name of your car brand: " car

case $car in
    Tesla)
        echo "$car's car factory is in the USA."
        ;;
    BMW | Mercedes | Audi | Porsche)
        echo "$car's car factory is in Germany."
        ;;
    Toyota | Mazda | Mitsubishi | Subaru)
        echo "$car's car factory is in Japan."
        ;;
    *)
        echo "$car is an unknown car brand."
        ;;
esac
```

```text
Enter the name of your car brand: Audi
Audi's car factory is in Germany.
```

```text
Enter the name of your car brand: Lada
Lada is an unknown car brand.
```

How it works:

- `case $car in` starts the statement with the value you want to check.
- Each option is a pattern followed by `)`. Use `|` to give several patterns for the same commands.
- `;;` ends the commands for an option. Bash runs only the first option that matches.
- `*)` matches anything, so it works as the default option. Put it last.
- `esac` (`case` written backwards) closes the statement.

The patterns are the same wildcards you use for file names: `*` matches any text, `?` matches one character, and `[Yy]` matches one of the listed characters. Save this as `continue.sh`:

```bash
#!/bin/bash

read -r -p "Do you want to continue? [y/n] " answer

case $answer in
    [Yy] | [Yy][Ee][Ss])
        echo "Continuing..."
        ;;
    [Nn] | [Nn][Oo])
        echo "Stopped."
        exit 1
        ;;
    *)
        echo "Please answer yes or no."
        exit 2
        ;;
esac
```

```text
Do you want to continue? [y/n] YES
Continuing...
```

```text
Do you want to continue? [y/n] maybe
Please answer yes or no.
```

You will use `case` again in the Writing Your First Bash Script chapter, to build a small menu.

## Short-circuit with && and ||

For short checks, you can use `&&` and `||` instead of `if`. `&&` runs the next command only if the previous one succeeded, and `||` runs it only if the previous one failed:

```bash
[[ -d /etc ]] && echo "/etc exists" || echo "/etc is missing"
```

```text
/etc exists
```

This looks like `if`/`else`, but there is a catch: the command after `||` also runs when the command after `&&` fails. Here the test is true, but `cp` fails, so the script prints the wrong message:

```bash
[[ -d /etc ]] && cp /etc/hostname /root/ || echo "/etc is missing"
```

```text
cp: cannot stat '/root/hostname': Permission denied
/etc is missing
```

Use `a && b || c` only when `b` cannot fail, such as a simple `echo`. In all other cases, write a full `if` statement.

## Checking if a command succeeded

`if` does not need `[[ ]]`. It runs any command and checks its exit status: `0` means success (true), anything else means failure (false). `[[ ]]` is one command you can use there, but you can use any other command too.

`grep -q` searches without printing anything, so you can use it directly as a condition. Save this as `user-check.sh`:

```bash
#!/bin/bash

user=$1

if grep -q "^${user}:" /etc/passwd; then
    echo "User $user exists"
else
    echo "User $user does not exist"
fi
```

```bash
bash user-check.sh alex
bash user-check.sh sam
```

```text
User alex exists
User sam does not exist
```

Use `!` to run commands when a command fails. This script stops if `rsync` is not installed:

```bash
#!/bin/bash

if ! command -v rsync > /dev/null; then
    echo "rsync is not installed. Install it with: sudo apt install rsync" >&2
    exit 1
fi

echo "rsync is installed"
```

```text
rsync is not installed. Install it with: sudo apt install rsync
```

The same pattern works for any command that can fail:

```bash
#!/bin/bash

backup_dir="/var/backups/myapp"

if ! mkdir -p "$backup_dir"; then
    echo "Could not create $backup_dir" >&2
    exit 1
fi
```

```text
mkdir: Permission denied
Could not create /var/backups/myapp
```

You may see scripts that run a command and then test `$?` on the next line, for example `if [[ $? -eq 0 ]]`. Testing the command directly with `if command; then` is shorter, and it cannot break when someone adds another command between the two lines.

## Summary

- `if`, `elif` and `else` run commands based on a condition, and `fi` closes the statement.
- `case` compares one value against several patterns. Use `|` for more than one pattern, `;;` to end each option and `*)` for the default.
- `a && b || c` is not a safe replacement for `if`/`else` when `b` can fail.
- `if command; then` and `if ! command; then` check whether a command succeeded, without `$?`.

In the next chapter, you will learn how to repeat commands with loops.
