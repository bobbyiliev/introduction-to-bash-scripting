# Contributing

## Pull Requests

### Creating a Pull Request

This book has been designed so that people can easily expand it.
To request us to review changes that you create, you will need to create a pull request.
Creating a pull request is described in
 [this tutorial](https://www.digitalocean.com/community/tutorials/how-to-create-a-pull-request-on-github).

### File Location/Types

### [`ebook`](./ebook)

This directory holds all of the translations of the eBook.

### [`ebook/{LANG}`](./ebook/{LANG})

In the `ebook` directory we have the translations of the eBook in different languages.

If you are adding a new translation, make sure to make a copy of the `./ebook/en` directory and use the language code as the new directory name.

### [`ebook/{LANG}/content`](./ebook/{LANG}/content)

All the Markdown files for the 'Introduction to Bash Scripting' guide are located within the [`content`](./content) directory for the specific language.

For example if you are adding a Bulgarian translation copy the `./ebook/en` folder to `./ebook/bg`, translate the `.md` files in the `content` directory and submit a PR.

### Building the eBook

The eBook is built with [Ibis Next](https://github.com/Hi-Folks/ibis-next). See the [Build the eBook](README.md#build-the-ebook) section of the README for the steps.

### Writing chapters

- Run every script on a current Bash version and paste the real output in a `text` block after it.
- Every `bash` code block is checked with ShellCheck in CI. You can run the same check locally with `./scripts/shellcheck-ebook.sh ebook/en/content`.
- Write in plain English with short sentences, so readers whose first language is not English can follow. Avoid emoji.

## Issue Creation

In the event that you have an issue using the guide or have a suggestion for a change but don't want to contribute changes,
 we are more than happy to help.
Make sure that when you create your issue, it follows the format for the type of issue you select
 (it has individual templates for each issue type).

Issue template types include the following:
 - Bug Reporting
 - Feature Requests
 - Help Requests
