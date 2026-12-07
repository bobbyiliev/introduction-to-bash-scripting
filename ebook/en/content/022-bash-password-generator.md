# A Password Generator Script

You often need a random password: for a new database user, a service account or a test server. In this chapter you will write a short script that generates passwords with a chosen length and count, and you will practice `getopts`, input validation and pipes along the way.

For your personal accounts, use a password manager such as Bitwarden, 1Password or KeePassXC, which generates strong passwords and stores them safely.

## Random characters from /dev/urandom

Linux has a special file, `/dev/urandom`, that returns an endless stream of random bytes from the kernel's random number generator. It is safe to use for passwords.

Most of those bytes are not printable, so you filter them with `tr` and keep only the first few with `head`:

```bash
LC_ALL=C tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 16; echo
```

```text
W63hADb2yNv5MCKm
```

Your output will differ every time you run it. Here is what each part does:

* `tr -dc 'A-Za-z0-9'` deletes (`-d`) every character that is not (`-c`, complement) a letter or a digit.
* `LC_ALL=C` makes `tr` treat the input as plain bytes. Without it, `tr` on macOS stops with an "Illegal byte sequence" error.
* `head -c 16` keeps the first 16 characters and then stops reading, which also stops `tr`.
* `echo` prints a newline, because the password itself does not end with one.

Avoid "random" values built from the current time, such as `date | md5sum`. Anyone who knows roughly when you ran the command can guess the result.

## Using openssl instead

If `openssl` is installed, `openssl rand` gives you random bytes in a printable format:

```bash
openssl rand -base64 18
```

```text
okp5Mnb9hdT2sxvEVfQgsvj/
```

Base64 turns every 3 bytes into 4 characters, so 18 bytes give a 24 character password. The output can contain `+` and `/`. If a system does not accept those, use `openssl rand -hex 16` to get 32 characters made of `0-9` and `a-f`.

## The script

The script accepts three options:

* `-l` for the password length (default 16)
* `-c` for the number of passwords (default 1)
* `-s` to include symbols

Save this as `genpass.sh`:

```bash
#!/bin/bash
# Generate random passwords from /dev/urandom.

usage() {
    echo "Usage: $0 [-l length] [-c count] [-s]" >&2
    echo "  -l  password length, 8 to 128 (default: 16)" >&2
    echo "  -c  number of passwords, 1 to 50 (default: 1)" >&2
    echo "  -s  include symbols" >&2
    exit 1
}

length=16
count=1
chars='A-Za-z0-9'

while getopts ":l:c:s" opt; do
    case "$opt" in
        l) length="$OPTARG" ;;
        c) count="$OPTARG" ;;
        s) chars='A-Za-z0-9!@#%^&*_+=-' ;;
        *) usage ;;
    esac
done

if [[ ! "$length" =~ ^[0-9]+$ ]] || (( length < 8 || length > 128 )); then
    echo "Error: length must be a number from 8 to 128" >&2
    exit 1
fi

if [[ ! "$count" =~ ^[0-9]+$ ]] || (( count < 1 || count > 50 )); then
    echo "Error: count must be a number from 1 to 50" >&2
    exit 1
fi

for (( i = 1; i <= count; i++ )); do
    LC_ALL=C tr -dc "$chars" < /dev/urandom | head -c "$length"
    echo
done
```

A few things to notice:

* In `":l:c:s"`, a colon after a letter means that option needs a value. The leading colon tells `getopts` to stay quiet about bad options, so the `*)` branch can print the usage message instead.
* The regular expression `^[0-9]+$` checks that the value contains only digits before you compare it as a number. Without this check, `-l 10x` would cause a "value too great for base" error inside `(( ))`, and `-l abc` would be read as the name of a variable.
* The `-` in the symbol list is the last character, so `tr` reads it as a dash and not as a range.
* Errors and the usage message go to standard error with `>&2`, and the script exits with status 1. The next chapter explains redirection in detail.

Make the script executable and run it with the defaults:

```bash
chmod +x genpass.sh
./genpass.sh
```

```text
8cHC78Ona6eXTafC
```

Generate three passwords of 24 characters:

```bash
./genpass.sh -l 24 -c 3
```

```text
bRwjyA8YXD9CZeOlg6Jgg9RQ
2PYv0ETYJPLJhPUo3liOYszF
WU7P8lYM3eO9wE00LYgSrjT9
```

Add symbols with `-s`:

```bash
./genpass.sh -l 20 -c 2 -s
```

```text
G%PLlnRiS@15JC&p-xAi
UMAFRSg3gDmz0n4Jj3f7
```

The random values on your machine will be different. Invalid input stops the script with a clear message:

```bash
./genpass.sh -l 5
./genpass.sh -x
```

```text
Error: length must be a number from 8 to 128
Usage: ./genpass.sh [-l length] [-c count] [-s]
  -l  password length, 8 to 128 (default: 16)
  -c  number of passwords, 1 to 50 (default: 1)
  -s  include symbols
```

>{notice} If you add `set -o pipefail` to a script (see the Writing Safer Scripts chapter), the `tr ... | head` pipeline returns status 141. This happens because `head` stops reading and `tr` is ended by a SIGPIPE signal. The password is still correct. Combined with `set -e`, though, the script would exit after the first password, so leave `pipefail` out of this script or use `openssl rand` instead.

## Summary

* `/dev/urandom` with `tr -dc` and `head -c` gives you random characters from a set you choose.
* `openssl rand -base64` or `openssl rand -hex` is a short alternative.
* `getopts` handles options, and a regular expression check keeps bad input out of arithmetic.

Next, you will learn how redirection works, including the `>&2` and `<` operators used in this script.
