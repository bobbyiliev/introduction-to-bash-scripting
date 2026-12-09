<p align="center"><img src="ebook/en/assets/cover.jpg" height="450" width="auto" alt="Introduction to Bash Scripting cover"></p>

<div align="center">
    <p>
        <a name="stars"><img src="https://img.shields.io/github/stars/bobbyiliev/introduction-to-bash-scripting?style=for-the-badge"></a>
        <a name="forks"><img src="https://img.shields.io/github/forks/bobbyiliev/introduction-to-bash-scripting?logoColor=green&style=for-the-badge"></a>
        <a name="contributions"><img src="https://img.shields.io/github/contributors/bobbyiliev/introduction-to-bash-scripting?logoColor=green&style=for-the-badge"></a>
        <a name="license"><img src="https://img.shields.io/github/license/bobbyiliev/introduction-to-bash-scripting?style=for-the-badge"></a>
    </p>
</div>

# Introduction to Bash Scripting

A free, open-source eBook that teaches you Bash scripting. You will learn how to write scripts that combine Linux commands and automate the repetitive tasks in your daily work.

The book is for developers, system administrators, DevOps engineers and students who are comfortable in a terminal and want to start scripting. Part 1 covers the basics, from variables to functions, safer scripts and debugging, and ends with your first complete script. Part 2, Advanced Bash, covers text processing, JSON and APIs, background jobs and signals, scheduling, portability and testing, and ends with a complete backup script. Every script was run on Bash 5.3 and checked with ShellCheck.

**If the book helps you, please give the repository a star.**

## Download

- **PDF**: [light theme](https://github.com/bobbyiliev/introduction-to-bash-scripting/raw/main/ebook/en/export/introduction-to-bash-scripting-light.pdf) or [dark theme](https://github.com/bobbyiliev/introduction-to-bash-scripting/raw/main/ebook/en/export/introduction-to-bash-scripting-dark.pdf)
- **EPUB** for e-readers: [introduction-to-bash-scripting.epub](https://github.com/bobbyiliev/introduction-to-bash-scripting/raw/main/ebook/en/export/introduction-to-bash-scripting.epub)
- **Website**: [ebook.bobby.sh](https://ebook.bobby.sh)

Released versions are on the [releases page](https://github.com/bobbyiliev/introduction-to-bash-scripting/releases).

## Chapters

- [About the book](ebook/en/content/000-about-the-author.md)

### Part 1: The Basics

- [Introduction to Bash Scripting](ebook/en/content/001-introduction-to-bash.md)
- [Bash Structure](ebook/en/content/002-bash-structure.md)
- [Bash Hello World](ebook/en/content/003-bash-hello-world.md)
- [Bash Variables](ebook/en/content/004-bash-variables.md)
- [Bash User Input](ebook/en/content/005-bash-user-input.md)
- [Bash Comments](ebook/en/content/006-bash-comments.md)
- [Bash Arguments](ebook/en/content/007-bash-arguments.md)
- [Redirection](ebook/en/content/007-bash-redirection.md)
- [Bash Arrays](ebook/en/content/008-bash-arrays.md)
- [Bash Conditional Expressions](ebook/en/content/009-bash-conditional-expressions.md)
- [Bash Conditionals](ebook/en/content/010-bash-conditionals.md)
- [Bash Loops](ebook/en/content/011-bash-loops.md)
- [Bash Functions](ebook/en/content/012-bash-functions.md)
- [Writing Safer Scripts](ebook/en/content/012-writing-safer-scripts.md)
- [Debugging and Testing](ebook/en/content/013-debugging-and-testing.md)
- [Creating Custom Bash Commands](ebook/en/content/014-creating-custom-bash-commands.md)
- [Writing Your First Bash Script](ebook/en/content/015-writing-your-first-bash-script.md)
- [Common Bash Errors and Fixes](ebook/en/content/016-common-bash-errors-and-fixes.md)

### Part 2: Advanced Bash

- [About this part](ebook/en/content/017-advanced-bash.md)
- [Parameter Expansion](ebook/en/content/018-parameter-expansion.md)
- [Pattern Matching and Regular Expressions](ebook/en/content/019-pattern-matching.md)
- [Text Processing with grep, sed and awk](ebook/en/content/020-text-processing.md)
- [JSON and HTTP APIs](ebook/en/content/021-json-and-http-apis.md)
- [File Descriptors and Process Substitution](ebook/en/content/022-file-descriptors-and-process-substitution.md)
- [Subshells, Jobs and Signals](ebook/en/content/023-subshells-jobs-and-signals.md)
- [Automating Tasks](ebook/en/content/024-automating-tasks.md)
- [Portable and Fast Scripts](ebook/en/content/025-portable-and-fast-scripts.md)
- [Testing and CI](ebook/en/content/026-testing-and-ci.md)
- [Project: A Backup Script](ebook/en/content/027-project-backup-script.md)
- [Wrap Up](ebook/en/content/100-bash-wrap-up.md)

## Translations

Community translations of earlier editions of the book:

- [German](ebook/de/content)
- [Spanish](ebook/es/content)
- [French](ebook/fr/content)
- [Hindi](ebook/hi/content)
- [Portuguese (Brazil)](ebook/pt_br/content)

## Sponsors

Thank you to the sponsors who support this book.

- **[DevOps Daily](https://devops-daily.com/)**: hands-on DevOps tutorials, interactive simulators, quizzes and exercises, and a weekly newsletter. A good next step after this book, with topics like Docker, Kubernetes, Terraform and CI/CD.
- **[Materialize](https://materialize.com/)**: a live data layer that you query with PostgreSQL-style SQL. It keeps the results of your views up to date as the data changes.
- **[DigitalOcean](https://m.do.co/c/2a9bba940f39)**: if you need a Linux server to practice your Bash scripts on, you can create one on DigitalOcean with this referral link.
- **[DevDojo](https://devdojo.com?ref=bobbyiliev)**: tutorials, courses and a community for web developers.

## Video course

If you prefer videos, there is a short [Introduction to Bash Scripting video crash course](https://www.youtube.com/playlist?list=PLY7SzAmnEqp78tsHh1kK0gOx_f-uwQZAT) based on the first chapters of this eBook.

## Build the eBook

The eBook is built with [Ibis Next](https://github.com/Hi-Folks/ibis-next). You need PHP 8.2 or newer and Composer.

```bash
composer global require hi-folks/ibis-next
cd ebook/en
ibis-next pdf          # PDF, light theme
ibis-next pdf dark     # PDF, dark theme
ibis-next epub         # EPUB
```

The files are saved in `ebook/en/export/`. To build a translation, run the same commands in its folder, for example `ebook/es`.

Every merge to `main` rebuilds the files. A new release is created by running the "Build eBooks" workflow from the Actions tab.

## About the author

My name is Bobby Iliev, and I have been working as a Linux DevOps Engineer since 2014. I am a Linux lover and a supporter of open source, and I believe in sharing knowledge.

Visit my blog at [bobbyiliev.com](https://bobbyiliev.com), follow me on X [@bobbyiliev\_](https://x.com/bobbyiliev_), or [buy me a coffee](https://www.buymeacoffee.com/bobbyiliev).

## Other eBooks

- [101 Linux Commands](https://github.com/bobbyiliev/101-linux-commands)
- [Introduction to Git and GitHub](https://github.com/bobbyiliev/introduction-to-git-and-github-ebook)
- [Introduction to SQL](https://github.com/bobbyiliev/introduction-to-sql)
- [Introduction to Docker](https://github.com/bobbyiliev/introduction-to-docker-ebook)
- [Introduction to Kubernetes](https://github.com/bobbyiliev/introduction-to-kubernetes-ebook)
- [Introduction to Laravel Go](https://github.com/bobbyiliev/introduction-to-laravel-go-ebook)
- [Introduction to Terraform](https://leanpub.com/introduction-to-terraform)
- [Introduction to Linux](https://leanpub.com/introduction-to-linux)

## Contributing

Contributions are welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md) before you open a pull request.

## Star history

[![Star History Chart](https://api.star-history.com/svg?repos=bobbyiliev/introduction-to-bash-scripting&type=date&legend=top-left)](https://www.star-history.com/#bobbyiliev/introduction-to-bash-scripting&type=date&legend=top-left)

## License

[MIT](LICENSE)
