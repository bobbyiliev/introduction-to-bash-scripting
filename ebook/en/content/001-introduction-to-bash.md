# Introduction to Bash Scripting

This book teaches you the basics of Bash scripting, so you can write your own scripts and automate the tasks you repeat every day.

## What Bash is

Bash is a Unix shell and command language. The name stands for Bourne-Again SHell. You can use it in two ways:

* Interactively: you type commands in a terminal and Bash runs them one by one.
* As a scripting language: you save commands in a file and run the whole file as a program.

Bash is the default shell on most Linux systems. The current version is Bash 5.3.

## Where Bash runs

* **Linux**: Bash is installed on almost every distribution, including Ubuntu, Debian, Fedora and Arch Linux.
* **macOS**: The default shell is zsh, but Bash is still installed as `/bin/bash`. That copy is Bash 3.2 from 2007, and some features in this book need Bash 4 or newer. The next chapter shows how to install a current version.
* **Windows**: Use the [Windows Subsystem for Linux (WSL)](https://learn.microsoft.com/en-us/windows/wsl/install). It runs a real Linux system, such as Ubuntu, with a current Bash.

## What scripts are good for

A Bash script is a text file with a list of commands. Scripts are good for jobs that you would otherwise do by hand again and again: installing packages, creating users, taking backups, checking servers or cleaning up old files.

For example, say your team has five developers, and each one needs to install the same tools and set the same configuration before they can work on a project. Instead of five people following a long setup guide, you write the steps once in a script. Each developer runs the script, and they all end up with the same setup.

## What this book covers

The first part of the book covers the building blocks: variables, user input, comments, arguments, arrays, conditions, loops and functions. Then you learn how to write safer scripts and how to debug and test them.

The second part, Advanced Bash, takes you further: parameter expansion, regular expressions, text processing with grep, sed and awk, JSON and HTTP APIs, background jobs and signals, automating tasks with cron and systemd timers, portable scripts, and testing. It ends with a complete backup script that uses all of it.

## What you need

* A terminal with Bash. Any Linux system, a Mac or WSL on Windows works.
* A text editor. A graphical editor like [VS Code](https://code.visualstudio.com/) works well, and so does a terminal editor like `nano` or `vim`.

In the next chapter you create your first script file.
