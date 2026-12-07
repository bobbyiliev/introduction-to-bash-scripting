# Sending Emails from Bash

A script that runs on its own, for example from cron, needs a way to tell you when something goes wrong. Email is the most common way. In this chapter you will set up `msmtp`, a small SMTP client that hands your messages to a mail provider, and write a script that emails you when a disk is almost full.

Older guides use SSMTP for this. SSMTP is no longer maintained, so use `msmtp` instead. It works the same way: it is not a mail server, it does not receive mail, and it does not keep a queue. It connects to an SMTP server, such as your mail provider's, logs in and sends the message.

## What you need

You need an SMTP server and an account on it: the host name, the port (usually 587) and a user name and password. Your mail provider's help pages list these.

Many providers, including Gmail, do not accept your normal password for SMTP. Turn on two-step verification for your account and create an "app password" for the server instead. If the server is ever compromised, you can revoke that one password without changing your main one.

## Install msmtp

```bash
# Debian and Ubuntu
sudo apt install msmtp

# Fedora (and RHEL with EPEL)
sudo dnf install msmtp

# macOS with Homebrew
brew install msmtp
```

On Debian and Ubuntu, the `msmtp-mta` package also installs `msmtp` as `/usr/sbin/sendmail`, so programs that expect `sendmail`, such as cron or the `mail` command, can use it as well.

## Configure msmtp

Store the password in its own file that only you can read. That way it never appears in a script, and you can share the configuration file without the password:

```bash
mkdir -p ~/.config/msmtp
nano ~/.config/msmtp/password
chmod 600 ~/.config/msmtp/password
```

Then create `~/.msmtprc` with your provider's details:

```conf
# Settings for all accounts
defaults
auth           on
tls            on
tls_starttls   on
logfile        ~/.msmtp.log

# Your mail provider
account        example
host           smtp.example.com
port           587
from           alex@example.com
user           alex@example.com
passwordeval   "cat ~/.config/msmtp/password"

# Use this account when none is given
account default : example
```

`passwordeval` runs a command and uses its output as the password. Instead of `cat`, you can use a password manager or `gpg` to decrypt an encrypted file. To take the password from an environment variable instead, use `passwordeval "printenv SMTP_PASSWORD"`. Keep in mind that cron jobs do not see the variables from your login shell.

The configuration file holds your login details, so make it readable only by you as well:

```bash
chmod 600 ~/.msmtprc
```

## Send a test email

`msmtp` reads the message from standard input and takes the recipient as an argument. The message starts with the headers, then an empty line, then the body:

```bash
msmtp alex@example.com <<EOF
From: alex@example.com
To: alex@example.com
Subject: Test from msmtp

This is a test message from $(hostname).
EOF
```

When the message is sent, `msmtp` prints nothing and exits with code 0. The log file shows what happened:

```bash
tail -n 1 ~/.msmtp.log
```

```text
Dec 07 12:23:58 host=smtp.example.com tls=on auth=on user=alex@example.com from=alex@example.com recipients=alex@example.com mailsize=156 smtpstatus=250 smtpmsg='250 2.0.0 Ok: queued as 6lrSq9gwZleZdwRYTIwDtB' exitcode=EX_OK
```

If something is wrong, `msmtp` prints the reason and exits with a non-zero code. With a wrong password, for example:

```text
msmtp: authentication failed (method PLAIN)
msmtp: server message: 535 5.7.8 Authentication credentials invalid
msmtp: could not send mail (account default from /home/alex/.msmtprc)
```

To test the connection without sending anything, run `msmtp --serverinfo`.

## A disk usage alert script

Now put it to use. This script checks how full a filesystem is and sends an email when the usage is at or above a threshold. Save it as `disk-alert.sh`:

```bash
#!/bin/bash
# Email an alert when a filesystem is at or above a usage threshold.
# Usage: ./disk-alert.sh [MOUNT_POINT] [THRESHOLD_PERCENT]

mount_point="${1:-/}"
threshold="${2:-90}"
sender="alex@example.com"
recipient="alex@example.com"

# "df --output=pcent" prints a header and a value like " 35%". Keep only the digits.
usage=$(df --output=pcent "$mount_point" | tail -n 1 | tr -dc '0-9')

if [[ -z "$usage" ]]; then
    echo "Error: could not read the disk usage of ${mount_point}" >&2
    exit 1
fi

if (( usage < threshold )); then
    echo "${mount_point} is ${usage}% full (threshold ${threshold}%). No alert sent."
    exit 0
fi

host=$(hostname)
subject="Disk alert on ${host}: ${mount_point} is ${usage}% full"
body="The filesystem ${mount_point} on ${host} is ${usage}% full (threshold ${threshold}%).

$(df -h "$mount_point")"

if printf 'From: %s\nTo: %s\nSubject: %s\n\n%s\n' "$sender" "$recipient" "$subject" "$body" | msmtp "$recipient"; then
    echo "Alert sent to ${recipient}: ${mount_point} is ${usage}% full."
else
    echo "Error: could not send the alert email" >&2
    exit 1
fi
```

`printf` builds the message: the headers, an empty line (`\n\n`) and the body. The `if` checks the exit code of `msmtp`, so the script reports a failed send instead of hiding it.

Run it with the default threshold of 90%, and then with a low threshold to test the email:

```bash
chmod +x disk-alert.sh
./disk-alert.sh
./disk-alert.sh / 30
```

```text
/ is 35% full (threshold 90%). No alert sent.
Alert sent to alex@example.com: / is 35% full.
```

The email that arrives looks like this:

```text
Subject: Disk alert on laptop: / is 35% full

The filesystem / on laptop is 35% full (threshold 30%).

Filesystem      Size  Used Avail Use% Mounted on
overlay         152G   53G   99G  35% /
```

To run the check every 30 minutes, add a line like this with `crontab -e`:

```text
*/30 * * * * /home/alex/bin/disk-alert.sh / 90
```

## Sending email with curl

If you cannot install packages, `curl` can send email too. Write the whole message, with its headers, to a file. Save this as `message.txt`:

```text
From: alex@example.com
To: alex@example.com
Subject: Test from curl

This message was sent with curl.
```

Then send it. `smtps://` with port 465 uses a TLS connection from the start. For port 587, use `smtp://` and add `--ssl-reqd` so `curl` refuses to send without encryption:

```bash
curl --silent --show-error --url "smtps://smtp.example.com:465" \
    --user "alex@example.com:${SMTP_PASSWORD}" \
    --mail-from "alex@example.com" \
    --mail-rcpt "alex@example.com" \
    --upload-file message.txt
```

`curl` prints nothing when the message is sent. With a wrong password, it prints `curl: (67) Login denied` and exits with code 67.

Other users on the same server can see command arguments with `ps`, including the password in `--user`. On a shared server, put the login in a `~/.netrc` file with `chmod 600` and replace `--user ...` with `--netrc`:

```conf
machine smtp.example.com login alex@example.com password your-app-password
```

## Summary

* Use `msmtp` with an app password, and keep the password in a file or command that `passwordeval` reads, never in a script.
* Protect `~/.msmtprc` and the password file with `chmod 600`.
* Always check the exit code of `msmtp` or `curl`, so a failed email does not go unnoticed.

The [msmtp documentation](https://marlam.de/msmtp/msmtp.html) lists all configuration options. In the next chapter, you will write a script that generates random passwords.
