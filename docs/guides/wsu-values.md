---
title: WSU values (Playbook)
description: ROLLCALL_GITLAB_URL may come from Playbook when the environment has none; the token never does.
---

# WSU values (Playbook)

This page says which setting may come from Playbook, and how to get Playbook into your app. Next: [Metrics](metrics.md).

`ROLLCALL_GITLAB_URL` is a Wayne State value, so it may come from Playbook (`waynestate/playbook`) when the
environment has none. The environment always wins; Playbook only fills what the environment leaves out. The GitLab
token never comes through Playbook and stays an environment variable.

| Setting | Value |
|---|---|
| `ROLLCALL_GITLAB_URL` | The `https://` base URL of the GitLab instance |

<!-- playbook:wsu-values:begin -->
## Get Playbook with your own git.wayne.edu sign-in

Playbook is private to Wayne State: it lives on git.wayne.edu as a private
project and never goes to GitHub. Authenticate to git.wayne.edu first: your
normal sign-in for the browser, or a personal access token of your own for the
command lines. The scopes each token path needs:

| Path | Token scopes |
|---|---|
| curl, PowerShell | `read_api` (the repository files API) |
| Clone | `read_repository` |

Composer has no row: it signs in with your own git credentials, not a token.
Then pick a path.

### Composer (a plain git repository)

Point Composer at the instance:

```json
{
    "repositories": [
        {
            "type": "git",
            "url": "https://git.wayne.edu/enterprise-apps/playbook.git"
        }
    ],
    "require": {
        "waynestate/playbook": "^0.3"
    }
}
```

No token and no `auth.json`: Composer clones the repository with your own
git sign-in (an SSH key on your git.wayne.edu profile, or HTTPS through Git's
credential manager).

Use a caret on a tag you trust, as above; never `*` or `dev-main`.

### curl (Linux and macOS)

```sh
curl --fail -H "PRIVATE-TOKEN: $GITLAB_TOKEN" \
    "https://git.wayne.edu/api/v4/projects/enterprise-apps%2Fplaybook/repository/files/playbook.env/raw?ref=main" \
    -o .env.playbook
```

A fetched `.env.playbook` is plain `KEY=value` lines to copy into the app's
`.env` (gitignore it in your app).

### PowerShell (Windows)

```powershell
Invoke-WebRequest `
    -Headers @{ 'PRIVATE-TOKEN' = $env:GITLAB_TOKEN } `
    -Uri "https://git.wayne.edu/api/v4/projects/enterprise-apps%2Fplaybook/repository/files/playbook.env/raw?ref=main" `
    -OutFile .env.playbook
```

### Browser

Sign in at git.wayne.edu, open the repo, open `playbook.env`, copy it. This
path is for a human checking a value, not for scripts.

### Clone

```sh
git clone https://git.wayne.edu/enterprise-apps/playbook.git
```

### In a CI pipeline

An app that requires Playbook needs read access in CI too, or
`composer install` stops at the private repository. There is one recipe: the
job's own CI token as an http-basic login for git.wayne.edu, at the top level
of the app's `.gitlab-ci.yml`:

```yaml
variables:
  # Playbook is private on git.wayne.edu: the job's own CI token is the password of an http-basic
  # login for git.wayne.edu, so Composer's git clone of the private Playbook package signs in with it.
  # Top level, so the included Preflight jobs get it too. No stored secret.
  COMPOSER_AUTH: '{"http-basic":{"git.wayne.edu":{"username":"gitlab-ci-token","password":"$CI_JOB_TOKEN"}}}'
```

The app's project must also be on Playbook's CI/CD job token allowlist; an
owner of the Playbook project adds it. A package that only suggests Playbook
never needs this: its CI installs without it.

Any token is your own; keep it out of the repo. Playbook is private, so on a
404 ask the Enterprise Applications team for read access.
<!-- playbook:wsu-values:end -->
