# Bash Hello World

The first program in most languages prints "Hello, World". In this chapter you write that script, run it, and learn the two commands Bash uses to print text: `echo` and `printf`.

## Your first script

Open `hello.sh` from the previous chapter and add an `echo` line, so that `hello.sh` looks like this:

```bash
#!/bin/bash

echo "Hello, World"
```

Make it executable and run it:

```bash
chmod +x hello.sh
./hello.sh
```

```text
Hello, World
```

You can also type the same `echo` command directly in your terminal and get the same result. A script becomes useful when you want to save several commands and run them together, again and again.

## echo and printf

`echo` prints its arguments followed by a new line. It is fine for simple messages.

`printf` gives you control over the format. It takes a format string, where `%s` is replaced by a string, `%d` by a whole number and `%.2f` by a number with two decimal places. It does not add a new line on its own, so you add `\n` where you want one.

Save this as `print.sh`:

```bash
#!/bin/bash

name="Alex"

echo "Hello, $name"
printf 'Hello, %s\n' "$name"

printf '%-10s %8s\n' "Item" "Price"
printf '%-10s %8.2f\n' "Coffee" 3.5
printf '%-10s %8.2f\n' "Sandwich" 7.25
```

```text
Hello, Alex
Hello, Alex
Item          Price
Coffee         3.50
Sandwich       7.25
```

The `%-10s` pads a string to 10 characters, aligned left, and `%8.2f` makes a number 8 characters wide with two decimal places. This is how you print aligned columns.

Use `echo` for plain messages and `printf` when the exact format matters. `printf` also behaves the same on every system, while `echo` options such as `-e` and `-n` work differently in some shells.

## Terminal shortcuts

You will spend a lot of time at the Bash prompt while you write and test scripts. Most of these shortcuts come from Readline, the library Bash uses to read what you type, and they work in any Bash prompt. `Ctrl+c`, `Ctrl+z`, `Ctrl+s` and `Ctrl+q` are handled by the terminal itself.

| Shortcut | What it does |
|----------|--------------|
| `Ctrl+r` | Search your command history backward. Press it again for older matches. |
| `Ctrl+u` | Delete everything from the cursor to the start of the line. |
| `Ctrl+k` | Delete everything from the cursor to the end of the line. |
| `Ctrl+w` | Delete the word before the cursor. |
| `Ctrl+l` | Clear the screen, like the `clear` command. |
| `Ctrl+c` | Stop the command that is running. |
| `Ctrl+z` | Pause the running command. Use `fg` to bring it back or `bg` to keep it running in the background. |
| `Ctrl+s` / `Ctrl+q` | Stop output to the screen, then start it again. |

In the next chapter you store values in variables and use them in your scripts.
