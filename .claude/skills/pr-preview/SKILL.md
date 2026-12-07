---
name: pr-preview
description: Turns the preview of a pull request on or off with its labels, deploys or removes it by hand, and gives the rules for changing the preview workflow (deploy-preview.yml) and its actions. Use before creating a pull request, when updating one without a preview label, when asked about a PR preview, or when editing deploy-preview.yml, .github/actions/ftp-archive-deploy or .github/actions/preview-comment.
---

# PR previews

Each pull request can get a preview, `https://pr-<N>.<site>` (the space is on Altervista), deployed by
`.github/workflows/deploy-preview.yml` with fresh dummy data on every push, and removed when the pull request is closed
or merged. The workflow's header comment and the README ("Example: Altervista") describe its settings: if they differ
from this file, they win.

## Before creating or updating a pull request

Before creating a pull request, or updating one that has neither preview label, **ask the user** whether its preview
should be enabled or disabled, then set the matching label on the pull request:

- `preview: on`: deploy a preview;
- `preview: off`: no preview (e.g. changes to documentation, CI or agent files only).

Set the label with the GitHub tools available (the labels of the issue of the pull request), not by editing anything
in the repository.

## Which pull requests get one

The `PREVIEW_MODE` repository variable sets the default, and the labels of each pull request override it:

| `PREVIEW_MODE` | Previews |
| --- | --- |
| `opt-out` (default) | Every pull request, unless it has `preview: off` |
| `opt-in` | Only the pull requests with `preview: on` |
| `off` | None |

The label names come from the `PREVIEW_OPT_IN_LABEL` / `PREVIEW_OPT_OUT_LABEL` variables, and `preview: off` wins over
`preview: on`. Adding or removing a label makes the `decide` job deploy or remove the preview right away; other labels,
or a push to a pull request without a preview, do nothing.

## Deploying or removing by hand

While the head commit of a pull request has `[skip ci]`, GitHub runs no `pull_request` workflow for it, label changes
included. Then run `deploy-preview.yml` manually (`workflow_dispatch`) with:

- `action`: `deploy` or `destroy` (or `cleanup`, to remove the previews of the pull requests closed or not wanting one);
- `pr`: the number of the pull request (`deploy` and `destroy` only).

The weekly scheduled run also does the `cleanup`.

## Changing the workflow

- The `destroy` job runs the scripts and actions of `main`, so that merged or deleted branches can be cleaned up:
  changes to it, or to `.github/actions/preview-comment`, only take effect on removals once merged. Deployments use the
  ones of the pull request.
- The concurrency group is on the `deploy` and `destroy` jobs, not on the workflow, so that runs with nothing to do
  never cancel them. Keep it there.
- Previews of different pull requests deploy at the same time: `deploy.sh` (`.github/actions/ftp-archive-deploy`)
  installs the files they share on the space (the deployer, the router) under a temporary name, then renames them into
  place. Keep it that way rather than adding a space-wide concurrency group.
- cron-job.org rate limits its API (HTTP 429): deployments and single removals only warn, and the weekly cleanup
  removes the cron jobs left behind. Keep these failures as warnings.
- The tables of each preview are prefixed with `p<N>_` (`DB_PREFIX`), which must stay within 6 characters
  (`max_pr_number`).
- To try a change without pushing, run the job locally with `act` (see "Run workflows locally" in `CONTRIBUTING.md`).
