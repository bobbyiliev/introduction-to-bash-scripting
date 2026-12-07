# Testing and CI

The Debugging and Testing chapter showed a first test with Bats. This chapter goes further: how to write a script that is easy to test, how to test single functions, errors and commands you do not control, how to keep the code formatted with `shfmt`, and how to run all of these checks on GitHub on every push.

## Structure a script so it can be tested

A script that does all its work at the top level can only be tested as a whole. Put the work in functions, and start them from a `main` function at the end. Save this as `check_disk.sh`:

```bash
#!/bin/bash
#
# check_disk.sh: warn about file systems that are fuller than a limit.

# Read "Use% Mounted-on" lines and print a warning for each one over the limit.
over_limit() {
    local limit="$1" usage mount
    while read -r usage mount; do
        usage="${usage%\%}"
        if ((usage >= limit)); then
            echo "Warning: $mount is ${usage}% full"
        fi
    done
}

main() {
    local limit="${1:-80}" warnings
    if [[ ! "$limit" =~ ^[0-9]+$ ]]; then
        echo "Error: the limit must be a number, got '$limit'" >&2
        return 2
    fi
    warnings=$(df --output=pcent,target | tail -n +2 | over_limit "$limit")
    if [[ -n "$warnings" ]]; then
        echo "$warnings"
        return 1
    fi
    echo "All file systems are below ${limit}%"
}

if [[ "${BASH_SOURCE[0]}" == "$0" ]]; then
    set -euo pipefail
    main "$@"
fi
```

The `if` at the end is the important part. `$0` is the name of the script that is running, and `${BASH_SOURCE[0]}` is the name of the file that this code is in. When you run `./check_disk.sh`, they are the same, so `main` runs. When a test file loads the script with `source`, they are different, so only the functions are defined. `set -euo pipefail` is inside the `if` for the same reason: the options apply when the script runs, but they do not change the shell of the test that sources it.

```bash
./check_disk.sh
echo "Exit code: $?"
./check_disk.sh 90%
echo "Exit code: $?"
```

```text
All file systems are below 80%
Exit code: 0
Error: the limit must be a number, got '90%'
Exit code: 2
```

## Bats in more depth

Install Bats with `sudo apt install bats` or `brew install bats-core`. The examples here use Bats 1.13. Save the tests as `check_disk.bats`, next to the script:

```bash
#!/usr/bin/env bats

bats_require_minimum_version 1.5.0

setup() {
    source "$BATS_TEST_DIRNAME/check_disk.sh"
}

@test "over_limit warns only about full file systems" {
    run over_limit 80 < <(printf '%s\n' ' 91% /var' ' 12% /' ' 80% /home')
    [ "$status" -eq 0 ]
    [ "${#lines[@]}" -eq 2 ]
    [ "${lines[0]}" = "Warning: /var is 91% full" ]
    [ "${lines[1]}" = "Warning: /home is 80% full" ]
}

@test "main rejects a limit that is not a number" {
    run --separate-stderr main abc
    [ "$status" -eq 2 ]
    [ "$output" = "" ]
    [ "$stderr" = "Error: the limit must be a number, got 'abc'" ]
}

@test "main warns when df reports a full disk" {
    df() {
        printf '%s\n' 'Use% Mounted on' ' 95% /var'
    }
    run main 90
    [ "$status" -eq 1 ]
    [ "$output" = "Warning: /var is 95% full" ]
}

@test "the script works with a fake df in PATH" {
    mkdir "$BATS_TEST_TMPDIR/bin"
    cat > "$BATS_TEST_TMPDIR/bin/df" << 'END'
#!/bin/bash
printf '%s\n' 'Use% Mounted on' ' 10% /'
END
    chmod +x "$BATS_TEST_TMPDIR/bin/df"
    PATH="$BATS_TEST_TMPDIR/bin:$PATH" run "$BATS_TEST_DIRNAME/check_disk.sh"
    [ "$status" -eq 0 ]
    [ "$output" = "All file systems are below 80%" ]
}
```

Run one file by name, or all test files in the current directory with `bats .`:

```bash
bats check_disk.bats
```

```text
1..4
ok 1 over_limit warns only about full file systems
ok 2 main rejects a limit that is not a number
ok 3 main warns when df reports a full disk
ok 4 the script works with a fake df in PATH
```

### `run`, `$status`, `$output` and `$lines`

`run` runs a command, catches its exit code and its output, and never fails itself. After it, `$status` holds the exit code, `$output` holds everything the command printed to stdout and stderr, and the `$lines` array holds the same output split into lines. `${#lines[@]}` is the number of lines, as in the Bash Arrays chapter. The first test feeds `over_limit` three lines of input with `< <(printf ...)`, the process substitution from the File Descriptors and Process Substitution chapter.

Each line in a test is a check. A test fails at the first command that fails, and Bats shows you which one. In this run, a copy of the file named `broken.bats` expects `90%` instead of `91%` in the first test:

```text
1..4
not ok 1 over_limit warns only about full file systems
# (in test file broken.bats, line 13)
#   `[ "${lines[0]}" = "Warning: /var is 90% full" ]' failed
...
```

### `setup`, `teardown` and `BATS_TEST_TMPDIR`

`setup` runs before each test. Here it sources the script, so every test can call `over_limit` and `main` directly. `$BATS_TEST_DIRNAME` is the directory of the test file, so the tests work from any directory.

`teardown` runs after each test, also when the test failed. Use it to stop a background process or remove files outside the test directory. Most tests do not need `teardown`, because every test gets its own empty directory in `$BATS_TEST_TMPDIR`, and Bats deletes it after the test. Write all temporary files of a test there, as the fourth test does.

### Test errors and stderr

Test the error paths of a script as carefully as the normal ones. `run --separate-stderr` keeps the two streams apart: `$output` gets stdout and `$stderr` gets stderr. The second test checks that the error message goes to stderr and nothing goes to stdout. Flags like `--separate-stderr` need the `bats_require_minimum_version 1.5.0` line at the top of the file, otherwise Bats prints a warning.

### Replace commands with stubs

`main` calls `df`, and its output depends on the machine. To test what the script does when a disk is full, replace `df` with a stub that prints fixed output.

When the test sources the script, a function is enough. Bash runs a function before a program with the same name, so the third test defines a `df` function, and `main` calls it instead of the real `df`.

When the test runs the script as a separate program, functions from the test are not visible. Put a fake program with the same name in a directory at the front of `PATH`, as the fourth test does. `PATH="..." run ...` changes `PATH` only for that one command.

## Format the code with `shfmt`

[shfmt](https://github.com/mvdan/sh) formats shell scripts in one consistent style, so reviews are about the code and not about spaces. Install it with `sudo apt install shfmt` or `brew install shfmt`. Its options set the style. This book uses `-i 4` to indent with four spaces (the default is tabs), `-ci` to indent the branches of `case`, and `-sr` to put a space after redirections such as `>`. You can also put these settings in an `.editorconfig` file in the project; the [shfmt documentation](https://github.com/mvdan/sh/blob/master/cmd/shfmt/shfmt.1.scd) lists the names.

`shfmt -d` shows the changes it would make as a diff, and exits with `1` when there are any. Here it checks `messy.sh`, a short loop with mixed indentation:

```bash
shfmt -i 4 -ci -sr -d messy.sh
```

```text
diff messy.sh.orig messy.sh
--- messy.sh.orig
+++ messy.sh
@@ -1,7 +1,6 @@
 #!/bin/bash
-for f in *.log;do
-if [ -s "$f" ]
-then
-  echo "$f has data" >>report.txt
-fi
+for f in *.log; do
+    if [ -s "$f" ]; then
+        echo "$f has data" >> report.txt
+    fi
 done
```

`shfmt -i 4 -ci -sr -w messy.sh` writes the changes to the file. With a directory, such as `.`, shfmt finds all shell scripts and Bats files in it.

## Run the checks on every push with GitHub Actions

A test that nobody runs does not protect you. GitHub Actions can run ShellCheck, shfmt and Bats every time someone pushes a commit or opens a pull request. Save this as `.github/workflows/test.yml` in the repository:

```yaml
name: Test

on:
  push:
  pull_request:

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7
      - name: Install tools
        run: sudo apt-get update && sudo apt-get install -y shellcheck shfmt bats
      - name: ShellCheck
        run: shellcheck *.sh *.bats
      - name: Check formatting
        run: shfmt -i 4 -ci -sr -d .
      - name: Run tests
        run: bats .
```

Each `run` line is a normal shell command, so run the same three checks on your machine before you push. ShellCheck understands Bats files too. If any of them exits with a code other than 0, the job fails, and GitHub marks the commit or pull request with a red cross. The [GitHub Actions documentation](https://docs.github.com/en/actions) explains the file format.

With functions, a `main` guard, Bats tests and a CI workflow, you can change a script months later and know at once if you broke something. In the next chapter, you will put all of part 2 together in a backup script, with tests.
