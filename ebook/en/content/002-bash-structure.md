# Bash Structure

Every Bash script is a plain text file with a special first line and permission to run. This chapter shows how to create one, make it executable and run it.

## Creating a script file

Create a new file with your text editor. For example, with `nano`:

```bash
nano hello.sh
```

You can also create an empty file with `touch` and open it later in any editor:

```bash
touch hello.sh
```

The `.sh` extension is only a convention. Bash does not need it, but it tells you and other people that the file is a shell script. Most editors also use it to turn on syntax highlighting.

## The shebang line

The first line of a script tells the system which program should run it. This line is called the [shebang](https://en.wikipedia.org/wiki/Shebang_(Unix)), because it starts with `#!` ("hash" and "bang"):

```bash
#!/bin/bash
```

When you run the script, the system reads this line and starts `/bin/bash` to run the rest of the file.

You will also see this form:

```bash
#!/usr/bin/env bash
```

Here `env` looks for the first `bash` in your `PATH` and runs that one. This helps on systems where a newer Bash is installed somewhere other than `/bin/bash`, such as macOS with Homebrew or FreeBSD.

This book uses `#!/bin/bash` in all examples, because it works on every Linux system. If your scripts also need to run on macOS or BSD with a newer Bash, use `#!/usr/bin/env bash` instead.

The shebang must be the very first line of the file, with no empty lines or spaces before it.

## Making the script executable

A new file is not allowed to run as a program. Add the execute permission with `chmod`:

```bash
chmod +x hello.sh
```

## Running the script

There are two common ways to run a script.

Run it as a program. The `./` tells Bash that the file is in the current directory:

```bash
./hello.sh
```

This needs the execute permission and uses the interpreter from the shebang line. If you forget `chmod +x`, you get this error:

```text
bash: ./hello.sh: Permission denied
```

If you leave out the `./`, Bash looks for `hello.sh` only in the directories in your `PATH`, not in the current directory:

```text
bash: hello.sh: command not found
```

The second way is to pass the file to `bash`:

```bash
bash hello.sh
```

This does not need the execute permission, and Bash ignores the shebang line. It is useful for a quick test, but scripts that you keep and share should have a shebang and the execute permission.

## Checking your Bash version

Some features in this book need Bash 4 or newer. Check which version you have with:

```bash
bash --version
```

The first line of the output shows the version:

```text
GNU bash, version 5.3.9(1)-release (aarch64-unknown-linux-gnu)
```

Inside a script, the same information is in the `BASH_VERSION` variable:

```bash
echo "$BASH_VERSION"
```

```text
5.3.9(1)-release
```

### Bash on macOS

macOS ships Bash 3.2 as `/bin/bash`, and the default shell in the Terminal app is zsh. To get a current Bash, install it with [Homebrew](https://brew.sh/):

```bash
brew install bash
```

Homebrew installs it as `/opt/homebrew/bin/bash` on Apple silicon Macs and as `/usr/local/bin/bash` on Intel Macs. The old `/bin/bash` stays in place, so scripts that start with `#!/bin/bash` still use version 3.2. Use `#!/usr/bin/env bash` in scripts that need the newer version, or run them with `bash script.sh` from a shell where the new Bash comes first in your `PATH`.

Now that you know how a script is built, the next chapter puts some code in it.
