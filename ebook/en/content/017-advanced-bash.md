# Part 2: Advanced Bash

The first part of this book covered the building blocks: variables, input, arguments, redirection, arrays, conditions, loops and functions, and how to make scripts safer and debug them. With those, you can already write useful scripts.

This part takes you further. Each chapter covers one topic that comes up as soon as your scripts grow, or when they run on servers without you watching:

* **Parameter Expansion**: change and check values without calling external commands.
* **Pattern Matching and Regular Expressions**: globs, `[[ =~ ]]` and validating input.
* **Text Processing with grep, sed and awk**: search, edit and summarize text and log files.
* **JSON and HTTP APIs**: call APIs with `curl` and read their answers with `jq`.
* **File Descriptors and Process Substitution**: more control over where input and output go.
* **Subshells, Jobs and Signals**: run work in the background and in parallel, and stop cleanly.
* **Automating Tasks**: run scripts with cron and systemd timers, and on many servers over SSH.
* **Portable and Fast Scripts**: write scripts that run on other systems and do not waste time.
* **Testing and CI**: test scripts with Bats and check them on every change.
* **Project: A Backup Script**: one complete script that uses the ideas from the whole part.

The chapters build on each other, so read them in order the first time. The examples were tested with Bash 5.3 on Ubuntu 26.04. Where a feature needs Bash 4 or newer, the chapter says so.
